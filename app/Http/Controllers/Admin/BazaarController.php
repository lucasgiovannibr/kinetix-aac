<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Bazaar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Char Bazaar pelo painel: só consulta. Cancelar ou devolver um leilão mexe com o estado do servidor
 * (coins reservadas, personagem preso), então fica para quando o servidor tiver um comando para isso.
 */
class BazaarController extends Controller
{
    /** Filtros rápidos => status do Canary. */
    private const FILTERS = ['active' => ['Em andamento', [1]], 'waiting' => ['Aguardando início', [0]], 'processing' => ['Processando', [2]], 'finished' => ['Finalizados', [3]], 'cancelled' => ['Cancelados', [4, 5]]];

    public function index(Request $request): View
    {
        $filter = array_key_exists($f = (string) $request->query('status'), self::FILTERS) ? $f : 'active';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);
        $db = DB::connection('canary');

        $auctions = Bazaar::query()
            ->leftJoin('accounts as seller', 'seller.id', '=', 'character_auctions.seller_account_id')
            ->leftJoin('accounts as bidder', 'bidder.id', '=', 'character_auctions.bidder_account_id')
            ->addSelect('seller.name as seller_name', 'bidder.name as bidder_name')
            ->selectSub(fn ($q) => $q->from('character_auction_bids')->selectRaw('count(*)')->whereColumn('auction_id', 'character_auctions.id'), 'bids')
            ->whereIn('character_auctions.status', self::FILTERS[$filter][1])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('players.name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('seller.name', $search)
                ->orWhere('bidder.name', $search)))
            ->orderBy('character_auctions.end_at', in_array($filter, ['active', 'waiting', 'processing'], true) ? 'asc' : 'desc')
            ->paginate(30)
            ->withQueryString();

        $counts = $db->table('character_auctions')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $finishedMonth = $db->table('character_auctions')->where('status', 3)->where('finished_at', '>=', now()->startOfMonth()->timestamp);

        return view('admin.bazaar.index', [
            'auctions' => $auctions, 'filter' => $filter, 'search' => $search,
            'filters' => collect(self::FILTERS)->map(fn ($f) => ['label' => $f[0], 'count' => collect($f[1])->sum(fn ($s) => $counts[$s] ?? 0)])->all(),
            'stats' => [
                'sold_month' => (clone $finishedMonth)->count(),
                'volume_month' => (int) (clone $finishedMonth)->sum('current_bid'),
                'fees_month' => (int) (clone $finishedMonth)->sum('fee'),
                'reserved' => (int) $db->table('accounts')->sum('coins_reserved'),
            ],
            'stuck' => $db->table('character_auctions')->where('status', 2)->where('end_at', '<', now()->subDay()->timestamp)->count(),
        ]);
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
        ]);
    }
}
