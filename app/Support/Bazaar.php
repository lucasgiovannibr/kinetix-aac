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

    /** Vocação base => ids do Canary (sem promoção e promovida). */
    public const VOCATIONS = [1 => ['Sorcerer', [1, 5]], 2 => ['Druid', [2, 6]], 3 => ['Paladin', [3, 7]], 4 => ['Knight', [4, 8]], 9 => ['Monk', [9, 10]], 0 => ['Sem vocação', [0]]];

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
        return $q
            ->when($f['vocation'] !== null, fn ($q) => $q->whereIn('players.vocation', self::VOCATIONS[$f['vocation']][1]))
            ->when($f['level_min'], fn ($q, $v) => $q->where('players.level', '>=', $v))
            ->when($f['level_max'], fn ($q, $v) => $q->where('players.level', '<=', $v))
            ->when($f['bid_min'], fn ($q, $v) => $q->whereRaw(self::BID.' >= ?', [$v]))
            ->when($f['bid_max'], fn ($q, $v) => $q->whereRaw(self::BID.' <= ?', [$v]))
            ->when($f['search'] !== '', fn ($q) => $q->where('players.name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $f['search']).'%'))
            ->orderByRaw([
                'end' => 'character_auctions.end_at', 'start' => 'character_auctions.start_at', 'bid' => self::BID,
                'level' => 'players.level', 'name' => 'players.name',
            ][$f['sort']].' '.$f['dir'])
            ->orderBy('character_auctions.id', $f['dir']);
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
            'status' => array_key_exists($st = $request->query('status'), self::HISTORY_FILTERS) ? $st : null,
        ];
    }

    /** Junta os destaques de texto (skills, charms...) e prepara os campos de exibição. */
    public static function decorate(LengthAwarePaginator $page, ?int $accountId = null): LengthAwarePaginator
    {
        $ids = $page->getCollection()->pluck('id');
        $highlights = DB::connection('canary')->table('character_auction_highlights')
            ->whereIn('auction_id', $ids)->where('kind', 2)->where('text', '!=', '')
            ->orderBy('position')->get(['auction_id', 'text'])->groupBy('auction_id');
        $watched = $accountId ? BazaarWatch::where('account_id', $accountId)->whereIn('auction_id', $ids)->pluck('auction_id')->all() : [];
        $tz = config('app.timezone');

        $page->getCollection()->transform(function ($a) use ($highlights, $watched, $tz) {
            $a->vocation_name = config('ot.vocations')[$a->vocation] ?? '—';
            $a->sex_name = (int) $a->sex === 1 ? 'Masculino' : 'Feminino';
            $a->start = Carbon::createFromTimestamp($a->start_at)->setTimezone($tz)->locale('pt_BR');
            $a->end = Carbon::createFromTimestamp($a->end_at)->setTimezone($tz)->locale('pt_BR');
            $a->highlights = ($highlights[$a->id] ?? collect())->pluck('text')->take(5)->all();
            $a->watched = in_array($a->id, $watched, true);
            // Status 1 já vencido: o servidor só processa no server save.
            $a->open = (int) $a->status === 1 && (int) $a->start_at <= time() && (int) $a->end_at > time();
            $a->status_label = (int) $a->status === 1 && ! $a->open && (int) $a->end_at <= time() ? 'Processando' : (self::STATUS_LABELS[$a->status] ?? '—');
            $a->min_bid = BazaarBidding::minimumBid((int) $a->start_bid, (int) $a->current_bid);

            return $a;
        });

        return $page;
    }

    /** "1h 56m", "3d 4h" ou "Encerrado". */
    public static function remaining(Carbon $end): string
    {
        $s = $end->getTimestamp() - time();
        if ($s <= 0) {
            return 'Encerrado';
        }
        $d = intdiv($s, 86400);
        $h = intdiv($s % 86400, 3600);
        $m = intdiv($s % 3600, 60);

        return $d ? "{$d}d {$h}h" : ($h ? "{$h}h {$m}m" : "{$m}m");
    }
}
