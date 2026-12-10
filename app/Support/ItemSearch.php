<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * "Quem tem o item X?": procura um item no inventário (com as mochilas), no depot, na caixa de entrada e no stash
 * de todos os personagens. O nome vem do items.xml do servidor; sem ele só dá para buscar pelo número do item.
 */
class ItemSearch
{
    /** Personagens mostrados na lista (os que têm mais unidades primeiro). */
    public const LIMIT = 100;

    /** Sugestões quando o nome digitado bate com vários itens. */
    public const SUGGESTIONS = 24;

    /** Onde procurar: lugar => [tabela, coluna do item, coluna da quantidade, rótulo]. */
    public const PLACES = [
        'equipment' => ['player_items', 'itemtype', 'count', 'Inventário'],
        'depot' => ['player_depotitems', 'itemtype', 'count', 'Depot'],
        'inbox' => ['player_inboxitems', 'itemtype', 'count', 'Caixa de entrada'],
        'stash' => ['player_stash', 'item_id', 'item_count', 'Stash'],
    ];

    /**
     * Entende o que foi digitado: um número de item, um nome exato ou parte de um nome.
     * item fica null quando o texto bate com vários itens (as opções vão em suggestions) ou com nenhum.
     *
     * @return array{item: ?array{name: string, ids: list<int>}, suggestions: list<string>, catalog: bool}
     */
    public static function resolve(string $query): array
    {
        $names = CanaryData::itemNames();
        $query = trim($query);
        $result = ['item' => null, 'suggestions' => [], 'catalog' => $names !== []];

        if ($query === '') {
            return $result;
        }

        if (ctype_digit($query)) {
            $id = (int) $query;
            $result['item'] = ['name' => $names[$id] ?? "Item #{$id}", 'ids' => [$id]];

            return $result;
        }

        $byName = [];
        foreach ($names as $id => $name) {
            $byName[mb_strtolower($name)][] = $id;
        }

        $needle = mb_strtolower($query);
        if (isset($byName[$needle])) {
            $result['item'] = ['name' => $names[$byName[$needle][0]], 'ids' => $byName[$needle]];

            return $result;
        }

        $matches = array_values(array_filter(array_keys($byName), fn (string $name) => str_contains($name, $needle)));
        usort($matches, fn (string $a, string $b) => [mb_strlen($a), $a] <=> [mb_strlen($b), $b]);

        if (count($matches) === 1) {
            $result['item'] = ['name' => $names[$byName[$matches[0]][0]], 'ids' => $byName[$matches[0]]];
        } else {
            $result['suggestions'] = array_map(fn (string $name) => $names[$byName[$name][0]], array_slice($matches, 0, self::SUGGESTIONS));
        }

        return $result;
    }

    /**
     * Personagens que têm o item, com quantas unidades em cada lugar. Personagens apagados ficam de fora.
     * Item sem quantidade (equipamento) conta 1 por peça; em itens com cargas, a quantidade é o número de cargas.
     *
     * @param  list<int>  $ids
     * @return array{holders: list<array{id: int, name: string, level: int, vocation: int, account_id: int, places: array<string, int>, total: int}>, characters: int, accounts: int, units: int, places: array<string, int>}
     */
    public static function holders(array $ids): array
    {
        $canary = DB::connection('canary');
        $amounts = [];

        foreach (self::PLACES as $place => [$table, $itemColumn, $countColumn]) {
            $rows = $canary->table($table)->whereIn($itemColumn, $ids)
                ->selectRaw("player_id, SUM(CASE WHEN {$countColumn} > 0 THEN {$countColumn} ELSE 1 END) AS amount")
                ->groupBy('player_id')->get();
            foreach ($rows as $row) {
                $amounts[(int) $row->player_id][$place] = (int) $row->amount;
            }
        }

        $players = collect();
        foreach (array_chunk(array_keys($amounts), 1000) as $chunk) {
            $players = $players->merge($canary->table('players')->whereIn('id', $chunk)->where('deletion', 0)
                ->get(['id', 'name', 'level', 'vocation', 'account_id']));
        }

        $holders = $players->map(fn ($p) => [
            'id' => (int) $p->id, 'name' => $p->name, 'level' => (int) $p->level, 'vocation' => (int) $p->vocation,
            'account_id' => (int) $p->account_id, 'places' => $amounts[$p->id], 'total' => array_sum($amounts[$p->id]),
        ])->sortBy([['total', 'desc'], ['name', 'asc']])->values();

        $places = [];
        foreach (array_keys(self::PLACES) as $place) {
            $places[$place] = (int) $holders->sum(fn ($h) => $h['places'][$place] ?? 0);
        }

        return [
            'holders' => $holders->take(self::LIMIT)->all(),
            'characters' => $holders->count(),
            'accounts' => $holders->pluck('account_id')->unique()->count(),
            'units' => (int) $holders->sum('total'),
            'places' => $places,
        ];
    }
}
