<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Bazaar;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Char Bazaar pelo painel: só consulta. Cancelar ou devolver um leilão mexe com o estado do servidor
 * (coins reservadas, personagem preso), então fica para quando o servidor tiver um comando para isso.
 */
class BazaarController extends Controller
{
    /** Filtros rápidos => status do Canary. */
    private const FILTERS = ['active' => ['Em andamento', [1]], 'waiting' => ['Aguardando início', [0]], 'processing' => ['Processando', [2]], 'finished' => ['Finalizados', [3]], 'cancelled' => ['Cancelados', [4, 5]]];

    /** Ordenações da lista. */
    private const SORTS = ['end' => 'Término', 'bid' => 'Maior lance', 'bids' => 'Mais lances', 'level' => 'Level'];

    public function index(Request $request): View
    {
        $f = $this->filters($request);
        $db = DB::connection('canary');

        $auctions = $this->filtered($f)->paginate(30)->withQueryString();

        $counts = $db->table('character_auctions')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $monthStart = now()->startOfMonth();
        $finished = fn () => $db->table('character_auctions')->where('status', 3)->where('bidder_account_id', '>', 0);
        $month = $finished()->where('finished_at', '>=', $monthStart->timestamp);
        // Mesmo trecho do mês passado (do dia 1 até agora), para comparar sem esperar o mês acabar.
        $lastMonthStart = $monthStart->copy()->subMonthNoOverflow();
        $lastMonthSoFar = $finished()->whereBetween('finished_at', [$lastMonthStart->timestamp, $lastMonthStart->timestamp + (now()->timestamp - $monthStart->timestamp)])->count();
        $soldMonth = (clone $month)->count();
        $volume = (int) (clone $month)->sum('current_bid');

        return view('admin.bazaar.index', [
            'auctions' => $auctions,
            ...$f,
            'filters' => collect(self::FILTERS)->map(fn ($x) => ['label' => $x[0], 'count' => collect($x[1])->sum(fn ($s) => $counts[$s] ?? 0)])->all(),
            'sorts' => self::SORTS,
            'vocations' => collect(Bazaar::VOCATIONS)->map(fn ($v) => $v[0])->all(),
            'stats' => [
                'active' => (int) ($counts[1] ?? 0),
                'ending_soon' => $db->table('character_auctions')->where('status', 1)->whereBetween('end_at', [now()->timestamp, now()->addDay()->timestamp])->count(),
                'sold_month' => $soldMonth,
                'sold_change' => $lastMonthSoFar > 0 ? (int) round(($soldMonth - $lastMonthSoFar) / $lastMonthSoFar * 100) : null,
                'volume_month' => $volume,
                'average_month' => $soldMonth ? intdiv($volume, $soldMonth) : 0,
                // Coins que saem de circulação: taxa de anúncio + comissão sobre o valor vendido.
                'sink_month' => (int) $db->table('character_auctions')->where('created_at', '>=', $monthStart->timestamp)->sum('fee')
                    + (int) (clone $month)->sum(DB::raw('current_bid * commission_percent / 100')),
                'reserved' => (int) $db->table('accounts')->sum('coins_reserved'),
            ],
            'daily' => $this->dailySales(),
            'byVocation' => $this->salesByVocation($monthStart->timestamp),
            'pairs' => $this->frequentPairs(),
            'stuck' => $db->table('character_auctions')->where('status', 2)->where('end_at', '<', now()->subDay()->timestamp)->count(),
        ]);
    }

    /** Planilha (CSV) dos leilões com os mesmos filtros da lista. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($this->filters($request));
        $tz = config('app.timezone');
        $vocations = config('ot.vocations');

        return response()->streamDownload(function () use ($query, $tz, $vocations) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Leilão', 'Personagem', 'Level', 'Vocação', 'Vendedor', 'Maior lance', 'Lance', 'Lances', 'Início', 'Término', 'Situação'], ';');
            $date = fn ($ts) => $ts ? Carbon::createFromTimestamp((int) $ts)->setTimezone($tz)->format('d/m/Y H:i') : '';
            $query->chunk(500, function ($rows) use ($out, $date, $vocations) {
                foreach ($rows as $a) {
                    fputcsv($out, [
                        $a->id, $a->name, $a->level, $vocations[$a->vocation] ?? '', $a->seller_name, $a->bidder_name, $a->bid_value, $a->bids,
                        $date($a->start_at), $date($a->end_at), Bazaar::STATUS_LABELS[$a->status] ?? $a->status,
                    ], ';');
                }
            });
            fclose($out);
        }, 'bazaar-'.now()->setTimezone($tz)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(int $auction): View
    {
        $db = DB::connection('canary');
        $row = Bazaar::query()
            ->leftJoin('accounts as seller', 'seller.id', '=', 'character_auctions.seller_account_id')
            ->leftJoin('accounts as bidder', 'bidder.id', '=', 'character_auctions.bidder_account_id')
            ->addSelect('seller.name as seller_name', 'bidder.name as bidder_name')
            ->where('character_auctions.id', $auction)
            ->first();
        abort_if(! $row, 404);

        $bids = $db->table('character_auction_bids')
            ->leftJoin('accounts', 'accounts.id', '=', 'character_auction_bids.account_id')
            ->where('auction_id', $auction)
            ->orderByDesc('character_auction_bids.bid_limit')
            ->get(['character_auction_bids.*', 'accounts.name as account_name']);

        $date = fn ($value) => $value ? Carbon::createFromTimestamp((int) $value)->setTimezone(config('app.timezone')) : null;

        return view('admin.bazaar.show', [
            'auction' => $row,
            'bids' => $bids,
            'dates' => [
                'Criado' => $date($row->created_at), 'Início' => $date($row->start_at), 'Término' => $date($row->end_at),
                'Prazo de pagamento' => $date($row->payment_due_at), 'Finalizado' => $date($row->finished_at),
            ],
            'vocation' => config('ot.vocations')[$row->vocation] ?? 'Desconhecida',
            'commission' => (int) floor($row->current_bid * $row->commission_percent / 100),
            'sellerOther' => Bazaar::query()->where('character_auctions.seller_account_id', $row->seller_account_id)
                ->where('character_auctions.id', '!=', $row->id)->orderByDesc('character_auctions.id')->limit(5)->get(),
            'pairCount' => $row->bidder_account_id ? $db->table('character_auctions')->where('status', 3)
                ->where('seller_account_id', $row->seller_account_id)->where('bidder_account_id', $row->bidder_account_id)->count() : 0,
        ]);
    }

    /**
     * Filtros da lista vindos da URL.
     *
     * @return array{filter: string, search: string, vocation: ?int, ending: bool, sort: string}
     */
    private function filters(Request $request): array
    {
        $vocation = $request->query('vocation');

        return [
            'filter' => array_key_exists($f = (string) $request->query('status'), self::FILTERS) ? $f : 'active',
            'search' => mb_substr(trim((string) $request->query('search')), 0, 60),
            'vocation' => $vocation !== null && $vocation !== '' && array_key_exists((int) $vocation, Bazaar::VOCATIONS) ? (int) $vocation : null,
            'ending' => $request->boolean('ending'),
            'sort' => array_key_exists($s = (string) $request->query('sort'), self::SORTS) ? $s : 'end',
        ];
    }

    /** @param  array{filter: string, search: string, vocation: ?int, ending: bool, sort: string}  $f */
    private function filtered(array $f): Builder
    {
        $open = in_array($f['filter'], ['active', 'waiting', 'processing'], true);

        return Bazaar::query()
            ->leftJoin('accounts as seller', 'seller.id', '=', 'character_auctions.seller_account_id')
            ->leftJoin('accounts as bidder', 'bidder.id', '=', 'character_auctions.bidder_account_id')
            ->addSelect('seller.name as seller_name', 'bidder.name as bidder_name')
            ->selectSub(fn ($q) => $q->from('character_auction_bids')->selectRaw('count(*)')->whereColumn('auction_id', 'character_auctions.id'), 'bids')
            ->whereIn('character_auctions.status', self::FILTERS[$f['filter']][1])
            ->when($f['vocation'] !== null, fn ($q) => $q->whereIn('players.vocation', Bazaar::VOCATIONS[$f['vocation']][1]))
            ->when($f['ending'], fn ($q) => $q->whereBetween('character_auctions.end_at', [now()->timestamp, now()->addDay()->timestamp]))
            ->when($f['search'] !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('players.name', 'like', '%'.addcslashes($f['search'], '%_\\').'%')
                ->orWhere('seller.name', $f['search'])
                ->orWhere('bidder.name', $f['search'])))
            ->when($f['sort'] === 'bid', fn ($q) => $q->orderByDesc('bid_value'))
            ->when($f['sort'] === 'bids', fn ($q) => $q->orderByDesc('bids'))
            ->when($f['sort'] === 'level', fn ($q) => $q->orderByDesc('players.level'))
            ->orderBy('character_auctions.end_at', $open ? 'asc' : 'desc');
    }

    /**
     * Vendas finalizadas por dia nos últimos 30 dias.
     *
     * @return list<array{date: Carbon, sold: int, volume: int}>
     */
    private function dailySales(): array
    {
        $tz = config('app.timezone');
        $start = now()->setTimezone($tz)->subDays(29)->startOfDay();
        $rows = DB::connection('canary')->table('character_auctions')->where('status', 3)->where('bidder_account_id', '>', 0)
            ->where('finished_at', '>=', $start->timestamp)->get(['finished_at', 'current_bid'])
            ->groupBy(fn ($r) => Carbon::createFromTimestamp((int) $r->finished_at)->setTimezone($tz)->format('Y-m-d'));

        return collect(range(0, 29))->map(function (int $i) use ($start, $rows) {
            $date = $start->copy()->addDays($i);
            $day = $rows[$date->format('Y-m-d')] ?? collect();

            return ['date' => $date, 'sold' => $day->count(), 'volume' => (int) $day->sum('current_bid')];
        })->all();
    }

    /**
     * Vendas do mês por vocação (quantidade e preço médio), da que mais vendeu para a que menos vendeu.
     *
     * @return list<array{label: string, sold: int, average: int}>
     */
    private function salesByVocation(int $since): array
    {
        $rows = DB::connection('canary')->table('character_auctions')
            ->join('players', 'players.id', '=', 'character_auctions.player_id')
            ->where('character_auctions.status', 3)->where('character_auctions.bidder_account_id', '>', 0)
            ->where('character_auctions.finished_at', '>=', $since)
            ->get(['players.vocation', 'character_auctions.current_bid']);

        return collect(Bazaar::VOCATIONS)
            ->map(function ($v) use ($rows) {
                $sold = $rows->whereIn('vocation', $v[1]);

                return ['label' => $v[0], 'sold' => $sold->count(), 'average' => $sold->count() ? (int) round($sold->avg('current_bid')) : 0];
            })
            ->filter(fn ($r) => $r['sold'] > 0)->sortByDesc('sold')->values()->all();
    }

    /**
     * Contas que venderam para a mesma conta 2+ vezes nos últimos 90 dias: pode ser normal (amigos, guild),
     * mas também é o jeito mais comum de passar coins de uma conta para outra.
     *
     * @return Collection<int, object{seller_account_id: int, bidder_account_id: int, total: int, volume: int, seller_name: ?string, bidder_name: ?string}>
     */
    private function frequentPairs(): Collection
    {
        return DB::connection('canary')->table('character_auctions')
            ->leftJoin('accounts as seller', 'seller.id', '=', 'character_auctions.seller_account_id')
            ->leftJoin('accounts as bidder', 'bidder.id', '=', 'character_auctions.bidder_account_id')
            ->where('character_auctions.status', 3)->where('character_auctions.bidder_account_id', '>', 0)
            ->where('character_auctions.finished_at', '>=', now()->subDays(90)->timestamp)
            ->groupBy('character_auctions.seller_account_id', 'character_auctions.bidder_account_id', 'seller.name', 'bidder.name')
            ->havingRaw('count(*) >= 2')
            ->orderByRaw('count(*) desc')
            ->limit(5)
            ->get(['character_auctions.seller_account_id', 'character_auctions.bidder_account_id', 'seller.name as seller_name', 'bidder.name as bidder_name',
                DB::raw('count(*) as total'), DB::raw('sum(character_auctions.current_bid) as volume')]);
    }
}
