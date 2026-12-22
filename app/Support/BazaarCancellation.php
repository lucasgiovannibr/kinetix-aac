<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancelamento de um leilão do Char Bazaar pelo vendedor.
 *
 * Mesmas regras do servidor (CharacterAuctionRules::cancelOutcome e CharacterAuction::cancelAuction):
 * - antes de começar: cancela e devolve a taxa;
 * - em andamento sem lance: cancela, mas a taxa não volta;
 * - com lance, aguardando pagamento ou encerrado: não cancela.
 */
class BazaarCancellation
{
    public static function allowed(object $auction): bool
    {
        $hasBid = (int) $auction->bidder_account_id !== 0 && (int) $auction->current_bid > 0;

        return (int) $auction->status === 0 || ((int) $auction->status === 1 && ! $hasBid);
    }

    /** A taxa só volta se o leilão ainda não começou. */
    public static function refundsFee(object $auction): bool
    {
        return (int) $auction->status === 0;
    }

    /**
     * Grava o cancelamento numa transação, travando o leilão e a conta (o servidor trava as mesmas linhas).
     *
     * @return array{name: string, refunded: int}
     *
     * @throws ValidationException
     */
    public static function cancel(int $auctionId, int $accountId): array
    {
        return DB::connection('canary')->transaction(function (Connection $db) use ($auctionId, $accountId) {
            $auction = $db->table('character_auctions')->where('id', $auctionId)->lockForUpdate()->first();
            // De outra conta: responde como se não existisse.
            abort_if(! $auction || (int) $auction->seller_account_id !== $accountId, 404);
            if (! self::allowed($auction)) {
                throw ValidationException::withMessages(['amount' => (int) $auction->status === 1
                    ? 'Este leilão já recebeu um lance e não pode mais ser cancelado.'
                    : 'Este leilão não pode mais ser cancelado.']);
            }

            $name = (string) $db->table('players')->where('id', $auction->player_id)->value('name');
            $fee = (int) $auction->fee;
            $refunded = self::refundsFee($auction) ? $fee : 0;

            $reserved = (int) $db->table('accounts')->where('id', $accountId)->lockForUpdate()->value('coins_reserved');
            $db->table('accounts')->where('id', $accountId)->update([
                'coins_reserved' => max(0, $reserved - $fee),
                'coins_transferable' => $db->raw('coins_transferable + '.$refunded),
            ]);
            if ($refunded > 0) {
                BazaarBidding::record($db, $accountId, $refunded, "Character Auction fee returned ({$name})");
            }

            $db->table('character_auctions')->where('id', $auctionId)->update(['status' => 4, 'finished_at' => time()]);

            return ['name' => $name, 'refunded' => $refunded];
        });
    }
}
