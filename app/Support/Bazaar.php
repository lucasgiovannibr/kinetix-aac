<?php

namespace App\Support;

use App\Models\BazaarWatch;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Char Bazaar do Canary (character_auctions). Os lances são dados no jogo; o site só mostra os leilões.
 * status: 0 aguardando início, 1 em andamento, 2 aguardando pagamento, 3 finalizado, 4 cancelado, 5 anulado.
 */
class Bazaar
{
    public const STATUS_LABELS = [0 => 'Aguardando início', 1 => 'Em andamento', 2 => 'Processando', 3 => 'Finalizado', 4 => 'Cancelado', 5 => 'Cancelado'];

    public const HISTORY_FILTERS = ['finished' => ['Finalizado', [3]], 'processing' => ['Processando', [2]], 'cancelled' => ['Cancelado', [4, 5]]];

    /** Status dos leilões observados: os do histórico e mais "Em andamento". */
    public const WATCHED_FILTERS = ['active' => ['Em andamento', [1]]] + self::HISTORY_FILTERS;

    /** Vocação base => ids do Canary (sem promoção e promovida). */
    public const VOCATIONS = [1 => ['Sorcerer', [1, 5]], 2 => ['Druid', [2, 6]], 3 => ['Paladin', [3, 7]], 4 => ['Knight', [4, 8]], 9 => ['Monk', [9, 10]], 0 => ['Sem vocação', [0]]];

    /** Skills do filtro "Skills" => coluna em players. */
    public const SKILLS = [
        'fist' => ['Fist Fighting', 'skill_fist'], 'club' => ['Club Fighting', 'skill_club'], 'sword' => ['Sword Fighting', 'skill_sword'],
        'axe' => ['Axe Fighting', 'skill_axe'], 'distance' => ['Distance Fighting', 'skill_dist'], 'shielding' => ['Shielding', 'skill_shielding'],
        'fishing' => ['Fishing', 'skill_fishing'],
    ];

    /** Tipos de PvP do filtro de mundos (o servidor tem um mundo só: os outros tipos não trazem resultados). */
    public const PVP_TYPES = ['Optional PvP', 'Open PvP', 'Retro Open PvP', 'Hardcore PvP', 'Retro Hardcore PvP'];

    /** Abas do formulário de filtros. */
    public const FILTER_TABS = ['general' => ['Geral', 'sliders-horizontal'], 'skills' => ['Skills', 'swords'], 'extras' => ['Extras', 'sparkles']];

    public const SORTS = ['end' => 'Data de Término', 'start' => 'Data de Início', 'bid' => 'Lance Atual', 'level' => 'Nível', 'name' => 'Nome'];

    private const BID = 'CASE WHEN character_auctions.current_bid > 0 THEN character_auctions.current_bid ELSE character_auctions.start_bid END';

    public static function query(): Builder
    {
        return DB::connection('canary')->table('character_auctions')
            ->join('players', 'players.id', '=', 'character_auctions.player_id')
            ->select('character_auctions.*', 'players.name', 'players.level', 'players.vocation', 'players.sex')
            ->selectRaw(self::BID.' as bid_value');
    }

    /** Filtros comuns da busca (vocação, nível, lance, nome) e ordenação. */
    public static function filter(Builder $q, array $f): Builder
    {
        $range = fn (Builder $q, string $column, ?int $min, ?int $max) => $q
            ->when($min, fn ($q, $v) => $q->where($column, '>=', $v))
            ->when($max, fn ($q, $v) => $q->where($column, '<=', $v));
        $charms = fn (Builder $q) => $q->whereIn('players.id', fn ($sub) => $range($sub->from('player_charms')->select('player_id'), 'max_charm_points', $f['charm_min'], $f['charm_max']));

        $otherWorld = ($f['world'] !== '' && $f['world'] !== Worlds::default()->name)
            || ($f['pvp'] !== '' && $f['pvp'] !== CanaryWorld::pvpTypeName());

        return $q
            ->when($otherWorld, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($f['vocation'] !== null, fn ($q) => $q->whereIn('players.vocation', self::VOCATIONS[$f['vocation']][1]))
            ->tap(fn ($q) => $range($q, 'players.level', $f['level_min'], $f['level_max']))
            ->when($f['bid_min'], fn ($q, $v) => $q->whereRaw(self::BID.' >= ?', [$v]))
            ->when($f['bid_max'], fn ($q, $v) => $q->whereRaw(self::BID.' <= ?', [$v]))
            ->when($f['skill'], fn ($q, $skill) => $range($q, 'players.'.self::SKILLS[$skill][1], $f['skill_min'], $f['skill_max']))
            ->tap(fn ($q) => $range($q, 'players.maglevel', $f['ml_min'], $f['ml_max']))
            ->when($f['charm_min'] || $f['charm_max'], $charms)
            ->tap(fn ($q) => $range($q, 'players.boss_points', $f['boss_min'], $f['boss_max']))
            ->when($f['bought'], fn ($q) => $q->where('character_auctions.current_bid', '>', 0)->where('character_auctions.status', 3))
            ->when($f['search'] !== '' && $f['search_by'] === 'item', fn ($q) => self::whereHasItem($q, $f['search']))
            ->when($f['search'] !== '' && $f['search_by'] === 'name', fn ($q) => $q->where('players.name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $f['search']).'%'))
            ->orderByRaw([
                'end' => 'character_auctions.end_at', 'start' => 'character_auctions.start_at', 'bid' => self::BID,
                'level' => 'players.level', 'name' => 'players.name',
            ][$f['sort']].' '.$f['dir'])
            ->orderBy('character_auctions.id', $f['dir']);
    }

    /** Leilões cujo personagem leva um item com esse nome (no inventário ou nos itens em destaque do leilão). */
    private static function whereHasItem(Builder $q, string $search): Builder
    {
        $ids = array_slice(array_keys(array_filter(CanaryData::itemNames(), fn ($name) => stripos($name, $search) !== false)), 0, 500);
        if ($ids === []) {
            return $q->whereRaw('1 = 0');
        }

        return $q->where(fn ($q) => $q
            ->whereIn('players.id', fn ($sub) => $sub->from('player_items')->whereIn('itemtype', $ids)->select('player_id'))
            ->orWhereIn('character_auctions.id', fn ($sub) => $sub->from('character_auction_highlights')->whereIn('kind', [0, 1])->whereIn('item_id', $ids)->select('auction_id')));
    }

    public static function filters(Request $request, string $defaultDir = 'asc'): array
    {
        $int = fn ($k) => max(0, (int) $request->query($k, 0)) ?: null;
        $voc = $request->query('vocation');

        return [
            'vocation' => $voc !== null && $voc !== '' && array_key_exists((int) $voc, self::VOCATIONS) ? (int) $voc : null,
            'level_min' => $int('level_min'), 'level_max' => $int('level_max'),
            'bid_min' => $int('bid_min'), 'bid_max' => $int('bid_max'),
            'search' => trim(mb_substr((string) $request->query('search', ''), 0, 30)),
            'sort' => array_key_exists($s = $request->query('sort'), self::SORTS) ? $s : 'end',
            'dir' => in_array($d = $request->query('dir'), ['asc', 'desc'], true) ? $d : $defaultDir,
            'status' => array_key_exists($st = (string) $request->query('status'), self::WATCHED_FILTERS) ? $st : null,
            'skill' => array_key_exists($sk = (string) $request->query('skill'), self::SKILLS) ? $sk : null,
            'skill_min' => $int('skill_min'), 'skill_max' => $int('skill_max'),
            'ml_min' => $int('ml_min'), 'ml_max' => $int('ml_max'),
            'charm_min' => $int('charm_min'), 'charm_max' => $int('charm_max'),
            'boss_min' => $int('boss_min'), 'boss_max' => $int('boss_max'),
            'bought' => $request->boolean('bought'),
            'world' => (string) $request->query('world', ''),
            'pvp' => in_array($pvp = (string) $request->query('pvp', ''), self::PVP_TYPES, true) ? $pvp : '',
            'search_by' => $request->query('search_by') === 'item' ? 'item' : 'name',
            'tab' => array_key_exists($t = (string) $request->query('tab'), self::FILTER_TABS) ? $t : 'general',
        ];
    }

    /**
     * Filtros em uso, para as etiquetas acima dos resultados (<x-filter-chips>).
     *
     * @param  array<string, mixed>  $f  resultado de filters()
     * @return list<array{label: string, params: list<string>}>
     */
    public static function activeFilters(array $f): array
    {
        $range = function (string $label, string $key) use ($f): ?array {
            [$min, $max] = [$f[$key.'_min'], $f[$key.'_max']];
            if ($min === null && $max === null) {
                return null;
            }
            $text = match (true) {
                $min !== null && $max !== null => DisplayNumber::format($min).' a '.DisplayNumber::format($max),
                $min !== null => 'a partir de '.DisplayNumber::format($min),
                default => 'até '.DisplayNumber::format($max),
            };

            return ['label' => "{$label}: {$text}", 'params' => [$key.'_min', $key.'_max']];
        };
        $statusFilters = self::WATCHED_FILTERS;
        $skill = null;
        if ($f['skill'] !== null) {
            $skillName = self::SKILLS[$f['skill']][0];
            $skillRange = $range($skillName, 'skill');
            $skill = ['label' => $skillRange['label'] ?? 'Skill: '.$skillName, 'params' => ['skill', 'skill_min', 'skill_max']];
        }

        return array_values(array_filter([
            $f['search'] !== '' ? ['label' => ($f['search_by'] === 'item' ? 'Item: ' : 'Nome: ').'"'.$f['search'].'"', 'params' => ['search', 'search_by']] : null,
            $f['world'] !== '' ? ['label' => 'Mundo: '.$f['world'], 'params' => ['world']] : null,
            $f['pvp'] !== '' ? ['label' => 'PvP: '.$f['pvp'], 'params' => ['pvp']] : null,
            $f['vocation'] !== null ? ['label' => 'Vocação: '.self::VOCATIONS[$f['vocation']][0], 'params' => ['vocation']] : null,
            $range('Nível', 'level'),
            $range('Lance', 'bid'),
            $skill,
            $range('Magic Level', 'ml'),
            $range('Charm Points', 'charm'),
            $range('Boss Points', 'boss'),
            $f['status'] !== null ? ['label' => 'Situação: '.$statusFilters[$f['status']][0], 'params' => ['status']] : null,
            $f['bought'] ? ['label' => 'Apenas comprados', 'params' => ['bought']] : null,
        ]));
    }

    /** Junta os destaques de texto (skills, charms...) e prepara os campos de exibição. */
    public static function decorate(LengthAwarePaginator $page, ?int $accountId = null): LengthAwarePaginator
    {
        $ids = $page->getCollection()->pluck('id');
        $rows = DB::connection('canary')->table('character_auction_highlights')
            ->whereIn('auction_id', $ids)->whereIn('kind', [0, 2])
            ->orderBy('position')->get(['auction_id', 'kind', 'item_id', 'tier', 'amount', 'text']);
        $highlights = $rows->where('kind', 2)->where('text', '!=', '')->groupBy('auction_id');
        // Itens em destaque (até 4): o site não tem os sprites, então vão com o nome.
        $itemNames = CanaryData::itemNames();
        $items = $rows->where('kind', 0)->groupBy('auction_id')->map(fn ($list) => $list->take(4)->map(fn ($i) => [
            'name' => $itemNames[$i->item_id] ?? "Item #{$i->item_id}", 'amount' => (int) $i->amount, 'tier' => (int) $i->tier,
        ])->values()->all());
        $watched = $accountId ? BazaarWatch::where('account_id', $accountId)->whereIn('auction_id', $ids)->pluck('auction_id')->all() : [];
        $tz = config('app.timezone');

        $page->getCollection()->transform(function ($a) use ($highlights, $items, $watched, $tz) {
            $a->vocation_name = config('ot.vocations')[$a->vocation] ?? '—';
            $a->sex_name = (int) $a->sex === 1 ? 'Masculino' : 'Feminino';
            $a->start = Carbon::createFromTimestamp($a->start_at)->setTimezone($tz)->locale('pt_BR');
            $a->end = Carbon::createFromTimestamp($a->end_at)->setTimezone($tz)->locale('pt_BR');
            $a->highlights = ($highlights[$a->id] ?? collect())->pluck('text')->take(5)
                ->map(fn ($text) => ['text' => $text, 'icon' => stripos($text, 'charm') !== false ? 'clover' : 'chart-column'])->all();
            $a->items = $items[$a->id] ?? [];
            $a->watched = in_array($a->id, $watched, true);
            // Status 1 já vencido: o servidor só processa no server save.
            $a->open = (int) $a->status === 1 && (int) $a->start_at <= time() && (int) $a->end_at > time();
            $a->status_label = (int) $a->status === 1 && ! $a->open && (int) $a->end_at <= time() ? 'Processando' : (self::STATUS_LABELS[$a->status] ?? '—');
            $a->min_bid = BazaarBidding::minimumBid((int) $a->start_bid, (int) $a->current_bid);

            return $a;
        });

        return $page;
    }
}
