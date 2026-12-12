<?php

namespace App\Support;

use App\Models\AccountEvent;
use App\Models\Canary\PlayerOnline;
use App\Models\ItemRestore;
use App\Models\ItemSnapshot;
use App\Models\StaffAuditLog;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cópias dos itens dos personagens e devolução do que se perdeu.
 *
 * Devolver SOMA itens à caixa de entrada; nada do que o personagem tem hoje é trocado. O Canary só lê a caixa no login e,
 * em todo save, apaga e regrava a tabela. Por isso os itens entram com um sid alto (FIRST_SID), que o jogo nunca usa: se
 * essas linhas ainda existem, ninguém carregou nem salvou por cima. checkWaiting() descobre o que aconteceu depois.
 */
class ItemBackup
{
    /** O save do Canary numera a partir de 101; daqui para cima só o site escreve. */
    private const FIRST_SID = 1_000_000;

    private const STACK = 100;

    /** Pilhas e peças por devolução. */
    private const MAX_ROWS = 300;

    /** O Canary atualiza players_online a cada 10 minutos: um login mais novo que isso pode ainda não estar lá. */
    private const LOGIN_MARGIN_MINUTES = 15;

    /** Primeiro byte de attributes no Canary (items_definitions.hpp): ATTR_STORE e ATTR_COUNT. */
    private const ATTR_STORE = "\x01";

    private const ATTR_COUNT = "\x0F";

    private const STORE_INBOX_SLOT = 11;

    // ------------------------------------------------------------ cópias

    /** Copia quem jogou desde a última cópia. Devolve quantas cópias foram criadas. */
    public static function captureActive(): int
    {
        $created = 0;
        $online = PlayerOnline::pluck('player_id')->flip();

        self::db()->table('players')->where('deletion', 0)->select(['id', 'account_id', 'lastlogin', 'lastlogout'])->orderBy('id')
            ->chunkById(500, function (Collection $players) use (&$created, $online) {
                $last = ItemSnapshot::whereIn('player_id', $players->pluck('id'))->groupBy('player_id')->selectRaw('player_id, MAX(taken_at) as taken')->toBase()->pluck('taken', 'player_id');
                foreach ($players as $player) {
                    $taken = isset($last[$player->id]) ? strtotime($last[$player->id]) : null;
                    if ($taken === null || isset($online[$player->id]) || max((int) $player->lastlogin, (int) $player->lastlogout) >= $taken) {
                        $created += (int) (self::capture($player)->wasRecentlyCreated);
                    }
                }
            });

        return $created;
    }

    /** Copia os itens como estão no banco (último save do jogo). Se nada mudou desde a última cópia, devolve ela. */
    public static function capture(object $player, string $reason = 'auto'): ItemSnapshot
    {
        $playerId = (int) $player->id;
        $rows = self::current($playerId);
        $data = ItemSnapshot::encode($rows);
        $hash = sha1($data);
        $latest = ItemSnapshot::where('player_id', $playerId)->latest('taken_at')->latest('id')->first();

        return $latest?->hash === $hash && $latest->account_id === (int) $player->account_id ? $latest : ItemSnapshot::create([
            'player_id' => $playerId, 'account_id' => $player->account_id, 'reason' => $reason, 'items' => count($rows), 'hash' => $hash, 'data' => $data, 'taken_at' => now(),
        ]);
    }

    /** Apaga as cópias antigas, menos a última de cada personagem que ainda existe. */
    public static function prune(int $days): int
    {
        $kept = ItemSnapshot::groupBy('player_id')->selectRaw('MAX(id) as id, player_id')->toBase()->pluck('id', 'player_id')
            ->chunk(1000)->flatMap(fn (Collection $chunk) => $chunk->only(self::db()->table('players')->whereIn('id', $chunk->keys())->pluck('id')->all())->values());
        $old = ItemSnapshot::where('taken_at', '<', now()->subDays($days))->pluck('id')->diff($kept);
        $old->chunk(1000)->each(fn (Collection $ids) => ItemSnapshot::whereIn('id', $ids)->delete());

        return $old->count();
    }

    /**
     * Itens do personagem no banco do jogo, lidos de uma vez só (sem pegar um save pela metade).
     *
     * @return list<array{place: string, pid: int, sid: int, id: int, count: int, attributes: string}>
     */
    private static function current(int $playerId): array
    {
        return self::db()->transaction(function (Connection $db) use ($playerId) {
            $rows = [];
            foreach (ItemSearch::PLACES as $place => [$table, $idColumn, $countColumn]) {
                $stash = $place === 'stash';
                foreach ($db->table($table)->where('player_id', $playerId)->orderBy($stash ? $idColumn : 'sid')->get() as $row) {
                    $rows[] = [
                        'place' => $place, 'pid' => $stash ? 0 : (int) $row->pid, 'sid' => $stash ? 0 : (int) $row->sid,
                        'id' => (int) $row->{$idColumn}, 'count' => (int) $row->{$countColumn}, 'attributes' => $stash ? '' : (string) $row->attributes,
                    ];
                }
            }

            return $rows;
        });
    }

    // ------------------------------------------------------------ comparação

    /**
     * O que estava na cópia e não está mais com o personagem. Itens da Store (que não saem da conta) ficam de fora.
     * Um item conta como presente mesmo que tenha mudado (encantado, melhorado, com menos cargas ou equipado).
     *
     * @return list<array{key: string, id: int, name: string, place: string, stack: bool, missing: int, available: int, count: int, attributes: string}>
     */
    public static function missing(ItemSnapshot $snapshot): array
    {
        $names = CanaryData::itemNames();
        $name = fn (int $id) => $names[$id] ?? "Item #{$id}";
        $then = self::playable($snapshot->rows());
        $now = self::playable(self::current($snapshot->player_id));
        $returned = [];
        foreach (ItemRestore::where('player_id', $snapshot->player_id)->whereIn('status', ItemRestore::GIVEN)->where('created_at', '>=', $snapshot->taken_at)->get() as $restore) {
            foreach ($restore->items as $item) {
                $returned[$item['id']] = ($returned[$item['id']] ?? 0) + $item['count'];
            }
        }

        $stacks = [];
        $pieces = [];
        $thenUnits = [];
        foreach ($then as $index => $row) {
            $thenUnits[$row['id']] = ($thenUnits[$row['id']] ?? 0) + self::units($row);
            self::isStack($row) ? $stacks[$row['id']][] = $row['place'] : $pieces[$index] = $row;
        }
        $nowUnits = [];
        $pool = [];
        foreach ($now as $row) {
            $nowUnits[$row['id']] = ($nowUnits[$row['id']] ?? 0) + self::units($row);
            if (! self::isStack($row)) {
                $pool[] = $row;
            }
        }

        // Da comparação mais exata para a mais solta: igual em tudo, mesmo número, mesmo nome (anel equipado muda de número).
        foreach ([
            fn (array $r) => $r['id'].'|'.$r['attributes'],
            fn (array $r) => (string) $r['id'],
            fn (array $r) => $name($r['id']),
        ] as $same) {
            $byKey = [];
            foreach ($pool as $i => $row) {
                $byKey[$same($row)][] = $i;
            }
            foreach ($pieces as $index => $row) {
                if (! empty($byKey[$same($row)])) {
                    unset($pool[array_pop($byKey[$same($row)])], $pieces[$index]);
                }
            }
        }

        $lines = [];
        $allowance = [];
        foreach ($pieces as $index => $row) {
            $allowance[$row['id']] ??= max(0, $thenUnits[$row['id']] - ($returned[$row['id']] ?? 0));
            $available = $allowance[$row['id']] > 0 ? 1 : 0;
            $allowance[$row['id']] -= $available;
            $lines[] = ['key' => "p{$index}", 'id' => $row['id'], 'name' => $name($row['id']), 'place' => ItemSearch::PLACES[$row['place']][3], 'stack' => false,
                'missing' => 1, 'available' => $available, 'count' => $row['count'], 'attributes' => $row['attributes']];
        }
        foreach ($stacks as $id => $places) {
            $missing = $thenUnits[$id] - ($nowUnits[$id] ?? 0);
            if ($missing > 0) {
                $lines[] = ['key' => "s{$id}", 'id' => $id, 'name' => $name($id), 'place' => implode(', ', array_map(fn (string $p) => ItemSearch::PLACES[$p][3], array_unique($places))),
                    'stack' => true, 'missing' => $missing, 'available' => min($missing, max(0, $thenUnits[$id] - ($returned[$id] ?? 0))), 'count' => 0, 'attributes' => ''];
            }
        }

        return collect($lines)->sortBy([['stack', 'asc'], ['name', 'asc']])->values()->all();
    }

    /**
     * Onde mais o item pode estar, para não criar uma segunda cópia: outros personagens da conta e o market.
     *
     * @param  list<int>  $ids
     * @return array<int, list<string>> id do item => lugares
     */
    public static function elsewhere(object $player, array $ids): array
    {
        $others = self::db()->table('players')->where('account_id', $player->account_id)->where('id', '!=', $player->id)->where('deletion', 0)->pluck('name', 'id');
        $found = [];
        foreach (ItemSearch::PLACES as [$table, $idColumn]) {
            foreach (self::db()->table($table)->whereIn('player_id', $others->keys())->whereIn($idColumn, $ids)->distinct()->get(['player_id', "{$idColumn} as item"]) as $row) {
                $found[(int) $row->item][] = $others[$row->player_id];
            }
        }
        foreach (self::db()->table('market_offers')->whereIn('player_id', [$player->id, ...$others->keys()])->where('sale', 1)->whereIn('itemtype', $ids)->distinct()->pluck('itemtype') as $id) {
            $found[(int) $id][] = 'à venda no market';
        }

        return array_map(fn (array $places) => array_values(array_unique($places)), $found);
    }

    // ------------------------------------------------------------ devolução

    /** Por que não dá para mexer na caixa de entrada agora (null = pode). */
    public static function blocked(object $player): ?string
    {
        return match (true) {
            (int) $player->deletion !== 0 => 'O personagem foi excluído.',
            PlayerOnline::where('player_id', $player->id)->exists() => 'O personagem está no jogo. Ele precisa sair antes.',
            AccountEvent::where('account_id', $player->account_id)->where('type', 'game_login')->where('created_at', '>=', now()->subMinutes(self::LOGIN_MARGIN_MINUTES))->exists() => 'A conta entrou pelo client há menos de '.self::LOGIN_MARGIN_MINUTES.' minutos e pode estar no jogo. Peça para o jogador sair e espere um pouco.',
            self::db()->table('character_auctions')->where('player_id', $player->id)->whereIn('status', [0, 1, 2])->exists() => 'O personagem está em leilão no Char Bazaar.',
            default => null,
        };
    }

    /**
     * Põe os itens escolhidos na caixa de entrada.
     *
     * @param  array<string, int>  $chosen  key de missing() => quantidade
     *
     * @throws ValidationException
     */
    public static function restore(ItemSnapshot $snapshot, object $player, array $chosen, string $reason, int $staffId): ItemRestore
    {
        return self::locked($player, function () use ($snapshot, $player, $chosen, $reason, $staffId) {
            $lines = array_column(self::missing($snapshot), null, 'key');
            $rows = [];
            $items = [];
            foreach ($chosen as $key => $amount) {
                $line = $lines[$key] ?? null;
                if (! $line || $amount < 1 || $amount > $line['available']) {
                    self::fail('Os itens do personagem mudaram, ou a quantidade passa do que falta. Confira a lista de novo.');
                }
                $items[$line['id']] = ['id' => $line['id'], 'name' => $line['name'], 'count' => ($items[$line['id']]['count'] ?? 0) + $amount];
                for ($left = $amount; $left > 0; $left -= self::STACK) {
                    $count = min(self::STACK, $left);
                    $rows[] = ['itemtype' => $line['id'], 'count' => $line['stack'] ? $count : $line['count'],
                        'attributes' => $line['stack'] ? self::ATTR_COUNT.chr($count) : $line['attributes']];
                }
            }
            if (! $rows || count($rows) > self::MAX_ROWS) {
                self::fail($rows ? 'São itens demais de uma vez. Devolva em partes (até '.self::MAX_ROWS.' pilhas).' : 'Escolha pelo menos um item.');
            }

            self::capture($player, 'restore');

            return DB::transaction(fn () => self::db()->transaction(function (Connection $db) use ($snapshot, $player, $rows, $items, $reason, $staffId) {
                $db->table('players')->where('id', $player->id)->lockForUpdate()->first(['id']);
                if ($blocked = self::blocked($player)) {
                    self::fail($blocked);
                }
                $first = max(self::FIRST_SID, (int) $db->table('player_inboxitems')->where('player_id', $player->id)->max('sid') + 1);
                $restore = ItemRestore::create([
                    'player_id' => $player->id, 'player_name' => $player->name, 'account_id' => $player->account_id,
                    'snapshot_id' => $snapshot->id, 'snapshot_taken_at' => $snapshot->taken_at, 'items' => array_values($items),
                    'first_sid' => $first, 'last_sid' => $first + count($rows) - 1, 'reason' => $reason, 'created_by' => $staffId,
                ]);
                self::audit('items.restore', $restore, $reason);
                $db->table('player_inboxitems')->insert(array_map(fn (array $row, int $i) => $row + ['player_id' => $player->id, 'pid' => 0, 'sid' => $first + $i], $rows, array_keys($rows)));

                return $restore;
            }));
        });
    }

    /**
     * Tira os itens da caixa de entrada, se o jogador ainda não entrou.
     *
     * @throws ValidationException
     */
    public static function undo(ItemRestore $restore, object $player, int $staffId): void
    {
        self::locked($player, fn () => DB::transaction(fn () => self::db()->transaction(function (Connection $db) use ($restore, $player, $staffId) {
            $db->table('players')->where('id', $player->id)->lockForUpdate()->first(['id']);
            if ($blocked = self::blocked($player)) {
                self::fail($blocked);
            }
            if ($restore->fresh()->status !== 'waiting' || self::deliveryRows($db, $restore)->count() !== $restore->last_sid - $restore->first_sid + 1) {
                self::fail('O jogo já carregou esses itens. Não dá mais para desfazer por aqui.');
            }
            $restore->update(['status' => 'undone', 'undone_by' => $staffId]);
            self::audit('items.undo', $restore);
            self::deliveryRows($db, $restore)->delete();
        })));
    }

    /**
     * Confere as devoluções que esperam o jogador. Sumiram as linhas do site: o jogo carregou (entregue) ou salvou por
     * cima um personagem que já estava dentro (não chegou).
     */
    public static function checkWaiting(?int $playerId = null): void
    {
        foreach (ItemRestore::where('status', 'waiting')->when($playerId, fn ($q) => $q->where('player_id', $playerId))->get() as $restore) {
            if (self::deliveryRows(self::db(), $restore)->exists()) {
                continue;
            }
            $loggedIn = (int) self::db()->table('players')->where('id', $restore->player_id)->value('lastlogin') >= $restore->created_at->timestamp;
            $restore->update(['status' => $loggedIn || self::inInbox($restore) ? 'delivered' : 'lost']);
        }
    }

    /** O market carrega e salva personagens offline: as linhas mudam de sid, mas os itens continuam na caixa de entrada. */
    private static function inInbox(ItemRestore $restore): bool
    {
        $inbox = [];
        foreach (self::current($restore->player_id) as $row) {
            if ($row['place'] === 'inbox') {
                $inbox[$row['id']] = ($inbox[$row['id']] ?? 0) + self::units($row);
            }
        }

        return collect($restore->items)->every(fn (array $item) => ($inbox[$item['id']] ?? 0) >= $item['count']);
    }

    // ------------------------------------------------------------ apoio

    /**
     * Sem a caixa da Store (e o que está nela) e sem itens comprados na Store.
     *
     * @param  list<array{place: string, pid: int, sid: int, id: int, count: int, attributes: string}>  $rows
     * @return array<int, array{place: string, pid: int, sid: int, id: int, count: int, attributes: string}>
     */
    private static function playable(array $rows): array
    {
        $store = [];
        foreach ($rows as $index => $row) {
            // Em player_items o pai sempre vem antes (sid menor), então basta uma passada.
            $inStore = $row['place'] === 'equipment' && ($row['pid'] === self::STORE_INBOX_SLOT || isset($store[$row['pid']]));
            if ($inStore) {
                $store[$row['sid']] = true;
            }
            if ($inStore || str_starts_with($row['attributes'], self::ATTR_STORE)) {
                unset($rows[$index]);
            }
        }

        return $rows;
    }

    /** Item que junta em pilha: o Canary grava só a quantidade em attributes. */
    private static function isStack(array $row): bool
    {
        return $row['place'] === 'stash' || (strlen($row['attributes']) === 2 && $row['attributes'][0] === self::ATTR_COUNT);
    }

    private static function units(array $row): int
    {
        return self::isStack($row) ? max(1, $row['count']) : 1;
    }

    private static function deliveryRows(Connection $db, ItemRestore $restore): Builder
    {
        return $db->table('player_inboxitems')->where('player_id', $restore->player_id)->whereBetween('sid', [$restore->first_sid, $restore->last_sid]);
    }

    private static function locked(object $player, callable $work): mixed
    {
        try {
            return Cache::lock("item-restore.{$player->id}", 30)->block(5, $work);
        } catch (LockTimeoutException) {
            self::fail('Outra devolução deste personagem está em andamento. Tente de novo.');
        }
    }

    private static function audit(string $action, ItemRestore $restore, ?string $reason = null): void
    {
        StaffAuditLog::record($action, ['type' => 'account', 'id' => $restore->account_id, 'label' => self::db()->table('accounts')->where('id', $restore->account_id)->value('name')], $reason,
            ['character' => $restore->player_name, 'items' => $restore->itemsText(), 'copy' => $restore->snapshot_taken_at->format('d/m/Y H:i')], Worlds::default());
    }

    private static function db(): Connection
    {
        return DB::connection('canary');
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['items' => $message]);
    }
}
