<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lances do Char Bazaar (lance por procuração, como no Tibia oficial).
 *
 * O jogador informa o limite que aceita pagar e paga só o necessário para ficar na frente.
 * Ao dar o lance, uma parte do limite fica reservada (coins_transferable -> coins_reserved).
 * O servidor lê o que fica gravado aqui no server save: cobra o vencedor, devolve as reservas e transfere o personagem.
 *
 * Contrato com o servidor (character_auction_cycle.cpp):
 * - character_auctions: current_bid (preço do líder), bid_limit (limite do líder), bidder_account_id (líder).
 * - character_auction_bids: uma linha por lance; `reserved` é a reserva acrescentada por aquele lance.
 */
class BazaarBidding
{
    /** Menor lance aceito de quem não é o líder. */
    public static function minimumBid(int $startBid, int $currentBid): int
    {
        return $currentBid > 0 ? $currentBid + 1 : $startBid;
    }

    /** Reserva total que um limite exige (10% arredondado para cima, mínimo 51). */
    public static function reserveFor(int $limit): int
    {
        $percent = (int) config('ot.bazaar.reserve_percent', 10);

        return max((int) config('ot.bazaar.reserve_minimum', 51), intdiv($limit * $percent + 99, 100));
    }

    /**
     * Novo estado do leilão depois do lance `$limit` da conta `$account`.
     * O lance já deve estar validado (acima do mínimo, ou acima do próprio limite se for o líder).
     *
     * @param  array{leader: int, current_bid: int, bid_limit: int, start_bid: int}  $state
     * @return array{leader: int, current_bid: int, bid_limit: int, outbid: int}
     *                                                                           `outbid` = conta que deixou de liderar (0 = ninguém)
     */
    public static function resolve(array $state, int $account, int $limit): array
    {
        $leader = $state['leader'];

        if ($leader === 0 || $state['current_bid'] === 0) {
            return ['leader' => $account, 'current_bid' => $state['start_bid'], 'bid_limit' => $limit, 'outbid' => 0];
        }
        if ($leader === $account) {
            return ['leader' => $account, 'current_bid' => $state['current_bid'], 'bid_limit' => $limit, 'outbid' => 0];
        }
        if ($limit > $state['bid_limit']) {
            return ['leader' => $account, 'current_bid' => min($state['bid_limit'] + 1, $limit), 'bid_limit' => $limit, 'outbid' => $leader];
        }

        // O líder continua: o preço sobe até cobrir o lance novo (empate fica com quem deu primeiro).
        return ['leader' => $leader, 'current_bid' => min($limit + 1, $state['bid_limit']), 'bid_limit' => $state['bid_limit'], 'outbid' => $account];
    }

    /**
     * Grava o lance numa transação, travando o leilão e a conta (o servidor trava as mesmas linhas).
     *
     * @return array{leading: bool, current_bid: int, reserved: int, name: string}
     *
     * @throws ValidationException
     */
    public static function place(int $auctionId, int $accountId, int $limit): array
    {
        return DB::connection('canary')->transaction(function (Connection $db) use ($auctionId, $accountId, $limit) {
            $auction = $db->table('character_auctions')->where('id', $auctionId)->lockForUpdate()->first();
            if (! $auction) {
                abort(404);
            }

            $now = time();
            if ((int) $auction->status !== 1 || (int) $auction->start_at > $now || (int) $auction->end_at <= $now) {
                self::fail('Este leilão não está recebendo lances.');
            }
            if ((int) $auction->seller_account_id === $accountId) {
                self::fail('Você não pode dar lances no seu próprio leilão.');
            }
            if ($limit > (int) config('ot.bazaar.max_bid')) {
                self::fail('Seu lance passa do valor máximo permitido.');
            }

            $state = [
                'leader' => (int) $auction->bidder_account_id, 'current_bid' => (int) $auction->current_bid,
                'bid_limit' => (int) $auction->bid_limit, 'start_bid' => (int) $auction->start_bid,
            ];
            $isLeader = $state['leader'] === $accountId && $state['current_bid'] > 0;
            if ($isLeader && $limit <= $state['bid_limit']) {
                self::fail('Você já está vencendo. Para subir seu limite, dê um lance maior que '.self::coins($state['bid_limit']).'.');
            }
            $minimum = self::minimumBid($state['start_bid'], $state['current_bid']);
            if (! $isLeader && $limit < $minimum) {
                self::fail('Seu lance foi muito baixo. O lance mínimo é '.self::coins($minimum).'.');
            }

            $next = self::resolve($state, $accountId, $limit);
            $leading = $next['leader'] === $accountId;
            $already = (int) $db->table('character_auction_bids')->where('auction_id', $auctionId)->where('account_id', $accountId)->sum('reserved');
            $needed = max(0, self::reserveFor($limit) - $already);

            $balance = (int) $db->table('accounts')->where('id', $accountId)->lockForUpdate()->value('coins_transferable');
            if ($balance < $needed) {
                self::fail('Você precisa de '.self::coins($needed).' transferíveis para a reserva deste lance (você tem '.self::coins($balance).').');
            }

            $name = (string) $db->table('players')->where('id', $auction->player_id)->value('name');
            // Quem perde na hora não fica com nada reservado.
            $reserved = $leading ? $needed : 0;

            $db->table('character_auction_bids')->insert([
                'auction_id' => $auctionId, 'account_id' => $accountId, 'bid_limit' => $limit, 'reserved' => $reserved, 'created_at' => $now,
            ]);
            if ($reserved > 0) {
                $db->table('accounts')->where('id', $accountId)->update([
                    'coins_transferable' => $db->raw('coins_transferable - '.$reserved),
                    'coins_reserved' => $db->raw('coins_reserved + '.$reserved),
                ]);
                self::record($db, $accountId, -$reserved, "Character Auction bid reserve ({$name})");
            }
            if ($next['outbid'] !== 0) {
                self::release($db, $auctionId, $next['outbid'], $name);
            }

            $db->table('character_auctions')->where('id', $auctionId)->update([
                'bidder_account_id' => $next['leader'], 'current_bid' => $next['current_bid'], 'bid_limit' => $next['bid_limit'],
            ]);

            return ['leading' => $leading, 'current_bid' => $next['current_bid'], 'reserved' => $reserved, 'name' => $name];
        });
    }

    /** Devolve para transferível a reserva de quem foi superado. */
    private static function release(Connection $db, int $auctionId, int $accountId, string $name): void
    {
        $amount = (int) $db->table('character_auction_bids')->where('auction_id', $auctionId)->where('account_id', $accountId)->sum('reserved');
        if ($amount <= 0) {
            return;
        }

        $reservedNow = (int) $db->table('accounts')->where('id', $accountId)->lockForUpdate()->value('coins_reserved');
        $db->table('accounts')->where('id', $accountId)->update([
            'coins_reserved' => max(0, $reservedNow - $amount),
            'coins_transferable' => $db->raw('coins_transferable + '.$amount),
        ]);
        $db->table('character_auction_bids')->where('auction_id', $auctionId)->where('account_id', $accountId)->update(['reserved' => 0]);
        self::record($db, $accountId, $amount, "Character Auction bid reserve returned ({$name})");
    }

    /** Mesmo registro que o servidor faz (recordCoins): aparece no histórico da loja do jogador. */
    private static function record(Connection $db, int $accountId, int $amount, string $description): void
    {
        $db->table('coins_transactions')->insert([
            'account_id' => $accountId, 'type' => $amount < 0 ? 2 : 1, 'coin_type' => 3, 'amount' => abs($amount), 'description' => $description,
        ]);
        $db->table('store_history')->insert([
            'account_id' => $accountId, 'mode' => 0, 'description' => $description, 'coin_type' => 1, 'coin_amount' => $amount, 'time' => time(),
        ]);
    }

    private static function coins(int $value): string
    {
        return number_format($value, 0, ',', '.').' coins';
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['amount' => $message]);
    }
}
