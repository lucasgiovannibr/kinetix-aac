<?php

namespace App\Http\Controllers;

use App\Models\BazaarWatch;
use App\Support\Bazaar;
use App\Support\BazaarBidding;
use App\Support\BazaarCancellation;
use App\Support\BazaarCharacterDetails;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BazaarController extends Controller
{
    public function index(Request $request)
    {
        $f = Bazaar::filters($request);
        $page = Bazaar::filter(Bazaar::query()->where('character_auctions.status', 1)->where('character_auctions.end_at', '>', time()), $f)->paginate(25)->withQueryString();

        return $this->render('current', 'Leilões Atuais', 'Navegue pelos personagens à venda no Char Bazaar. Você pode dar lances em qualquer personagem se estiver logado.', $page, $f, $request);
    }

    public function history(Request $request)
    {
        $f = Bazaar::filters($request, 'desc');
        $f['status'] = $f['status'] === 'active' ? null : $f['status'];
        $statuses = $f['status'] ? Bazaar::HISTORY_FILTERS[$f['status']][1] : [2, 3, 4, 5];
        // Encerrado e ainda não processado pelo servidor (o ciclo roda no server save) conta como "Processando".
        $ended = in_array(2, $statuses, true);
        $page = Bazaar::filter(Bazaar::query()
            ->where(fn ($q) => $q->whereIn('character_auctions.status', $statuses)
                ->when($ended, fn ($q) => $q->orWhere(fn ($q) => $q->where('character_auctions.status', 1)->where('character_auctions.end_at', '<=', time()))))
            ->where('character_auctions.end_at', '>=', time() - 30 * 86400), $f)->paginate(25)->withQueryString();

        return $this->render('history', 'Histórico de Leilões', 'Abaixo você encontra todos os personagens leiloados nos últimos 30 dias.', $page, $f, $request);
    }

    public function mine(Request $request)
    {
        $f = Bazaar::filters($request, 'desc');
        // Leilões por começar, em andamento e os encerrados nos últimos 30 dias.
        $page = Bazaar::filter(Bazaar::query()->where('character_auctions.seller_account_id', $request->user()->id)
            ->where('character_auctions.end_at', '>=', time() - 30 * 86400), $f)->paginate(25)->withQueryString();

        return $this->render('mine', 'Meus Leilões', 'Aqui você pode acompanhar seus leilões de personagens que:', $page, $f, $request);
    }

    public function bids(Request $request)
    {
        $f = Bazaar::filters($request, 'desc');
        $account = $request->user()->id;
        $q = Bazaar::query()
            ->whereIn('character_auctions.id', fn ($q) => $q->from('character_auction_bids')->where('account_id', $account)->select('auction_id'))
            ->selectSub(fn ($q) => $q->from('character_auction_bids')->whereColumn('auction_id', 'character_auctions.id')->where('account_id', $account)->selectRaw('max(bid_limit)'), 'my_limit');
        $page = Bazaar::filter($q, $f)->paginate(25)->withQueryString();

        return $this->render('bids', 'Meus Lances', 'Veja todos os leilões em que você deu lances.', $page, $f, $request);
    }

    public function watched(Request $request)
    {
        $f = Bazaar::filters($request);
        $ids = BazaarWatch::where('account_id', $request->user()->id)->pluck('auction_id');
        $q = Bazaar::query()->whereIn('character_auctions.id', $ids)
            ->when($f['status'] === 'active', fn ($q) => $q->where('character_auctions.status', 1)->where('character_auctions.end_at', '>', time()))
            ->when($f['status'] && $f['status'] !== 'active', fn ($q) => $q->whereIn('character_auctions.status', Bazaar::WATCHED_FILTERS[$f['status']][1]));
        $page = Bazaar::filter($q, $f)->paginate(25)->withQueryString();

        return $this->render('watched', 'Leilões Observados', 'Leilões que você está observando. Clique na estrela para remover um leilão da sua lista.', $page, $f, $request);
    }

    /** Detalhes do leilão: resumo no topo e os dados do personagem em abas. */
    public function show(Request $request, int $auction)
    {
        $a = Bazaar::query()->where('character_auctions.id', $auction)->first();
        abort_unless($a, 404);
        $account = $request->user()?->id;
        $a = Bazaar::decorate(new LengthAwarePaginator([$a], 1, 1), $account)->first();
        $tab = array_key_exists($t = (string) $request->query('tab'), BazaarCharacterDetails::TABS) ? $t : 'general';

        $player = DB::connection('canary')->table('players')->where('id', $a->player_id)->first();
        // O personagem não loga durante o leilão: os dados só mudam se o leilão acabar.
        $details = Cache::remember("bazaar.details.v17.{$a->id}.{$a->status}", now()->addMinutes(10), fn () => BazaarCharacterDetails::build($player));

        // Ordenação por coluna (?sort=&dir=) nas Bênçãos, Charms, Títulos, Proficiência e Bosstiary.
        $sortColumns = ['blessings' => ['amount', 'name'], 'charms' => ['cost', 'category', 'name', 'tier'], 'titles' => ['name'], 'proficiency' => ['name', 'level', 'experience', 'mastered', 'perks'], 'bosstiary' => ['stage', 'kills', 'name']][$tab] ?? [];
        $sort = in_array($request->query('sort'), $sortColumns, true) ? $request->query('sort') : null;
        $sortDir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        if ($sort) {
            usort($details[$tab], fn ($x, $y) => $sortDir === 'asc' ? $x[$sort] <=> $y[$sort] : $y[$sort] <=> $x[$sort]);
        }

        // Conquistas, Bestiário e Bosstiary: busca por nome e 15 por página, como no RubinOT.
        $list = null;
        if (in_array($tab, ['achievements', 'bestiary', 'bosstiary'], true)) {
            $search = trim((string) $request->query('q'));
            $rows = array_values(array_filter($tab === 'bestiary' ? $details['bestiary']['monsters'] : $details[$tab], fn ($x) => $search === '' || stripos($x['name'], $search) !== false));
            $page = max(1, (int) $request->query('page', 1));
            $list = (new LengthAwarePaginator(array_slice($rows, ($page - 1) * 15, 15), count($rows), 15, $page, ['path' => $request->url()]))
                ->withQueryString();
        }

        // Itens: duas grades (personagem e store inbox), cada uma com sua busca e suas páginas.
        $itemGrids = [];
        if ($tab === 'items') {
            foreach (['items' => ['q', 'page', 60], 'store_inbox' => ['inbox_q', 'inbox_page', 30]] as $key => [$query, $pageName, $perPage]) {
                $search = trim((string) $request->query($query));
                $rows = array_values(array_filter($details[$key], fn ($x) => $search === '' || stripos($x['name'], $search) !== false));
                $page = max(1, (int) $request->query($pageName, 1));
                $itemGrids[$key] = (new LengthAwarePaginator(array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page, ['path' => $request->url(), 'pageName' => $pageName]))
                    ->withQueryString();
            }
        }

        // Mastery: só a busca por nome.
        if ($tab === 'mastery' && ($search = trim((string) $request->query('q'))) !== '') {
            $details['mastery'] = array_values(array_filter($details['mastery'], fn ($name) => stripos($name, $search) !== false));
        }

        $myLimit = $account ? (int) DB::connection('canary')->table('character_auction_bids')
            ->where('auction_id', $a->id)->where('account_id', $account)->max('bid_limit') : 0;

        return view('bazaar.show', [
            'a' => $a, 'tab' => $tab, 'details' => $details, 'player' => $player,
            'list' => $list, 'itemGrids' => $itemGrids,
            'showAll' => $request->boolean('all'),
            'sort' => $sort, 'sortDir' => $sortDir,
            'myLimit' => $myLimit, 'isOwner' => $account !== null && (int) $a->seller_account_id === $account,
            'canCancel' => $account !== null && (int) $a->seller_account_id === $account && BazaarCancellation::allowed($a),
            'cancelRefunds' => BazaarCancellation::refundsFee($a),
            'isNew' => (int) $a->start_at > time() - 86400,
        ]);
    }

    /** Confirmar Lance: mostra o que vai acontecer antes de gravar. */
    public function confirmBid(Request $request, int $auction)
    {
        $a = Bazaar::query()->where('character_auctions.id', $auction)->first();
        abort_unless($a, 404);
        $account = $request->user();
        $db = DB::connection('canary');
        $isLeader = (int) $a->bidder_account_id === $account->id && (int) $a->current_bid > 0;
        $minimum = $isLeader ? (int) $a->bid_limit + 1 : BazaarBidding::minimumBid((int) $a->start_bid, (int) $a->current_bid);
        $amount = max(0, min((int) $request->query('amount', 0), (int) config('ot.bazaar.max_bid')));
        $already = (int) $db->table('character_auction_bids')->where('auction_id', $a->id)->where('account_id', $account->id)->sum('reserved');
        $balance = (int) $db->table('accounts')->where('id', $account->id)->value('coins_transferable');

        $amount = $amount ?: $minimum;
        $isOwner = (int) $a->seller_account_id === $account->id;
        $open = (int) $a->status === 1 && (int) $a->start_at <= time() && (int) $a->end_at > time();
        $reserve = max(0, BazaarBidding::reserveFor($amount) - $already);

        // Lance que não pode ser feito volta para a página do leilão com o aviso.
        $error = match (true) {
            $isOwner => 'Você não pode dar lances no seu próprio leilão.',
            ! $open => 'Este leilão não está recebendo lances.',
            $amount < $minimum => 'Seu lance foi muito baixo. O mínimo é '.number_format($minimum, 0, ',', '.').' coins.',
            $reserve > $balance => 'Coins transferíveis insuficientes para dar este lance.',
            default => null,
        };
        if ($error) {
            return redirect()->route('bazaar.show', $a->id)->withErrors(['amount' => $error]);
        }

        return view('bazaar.bid', [
            'auction' => Bazaar::decorate(new LengthAwarePaginator([$a], 1, 1), $account->id)->first(),
            'amount' => $amount,
            'reserve' => $reserve,
        ]);
    }

    public function placeBid(Request $request, int $auction)
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:'.config('ot.bazaar.max_bid')]]);
        try {
            $result = BazaarBidding::place($auction, $request->user()->id, (int) $data['amount']);
        } catch (ValidationException $e) {
            return redirect()->route('bazaar.show', $auction)->withErrors($e->errors());
        }
        $price = number_format($result['current_bid'], 0, ',', '.');

        return redirect()->route('bazaar.bids')->with('status', $result['leading']
            ? "Lance registrado! Você está vencendo o leilão de {$result['name']}. Lance atual: {$price} coins."
            : "Lance registrado, mas outro jogador tem um limite maior no leilão de {$result['name']}. Lance atual: {$price} coins.");
    }

    /** Cancela um leilão da própria conta (antes de começar, ou em andamento sem lances). */
    public function cancel(Request $request, int $auction)
    {
        try {
            $result = BazaarCancellation::cancel($auction, $request->user()->id);
        } catch (ValidationException $e) {
            return redirect()->route('bazaar.show', $auction)->withErrors($e->errors());
        }

        return redirect()->route('bazaar.mine')->with('status', "Leilão de {$result['name']} cancelado. ".($result['refunded'] > 0
            ? "A taxa de {$result['refunded']} coins foi devolvida."
            : 'A taxa não é devolvida depois que o leilão começa.'));
    }

    public function toggleWatch(Request $request, int $auction)
    {
        abort_unless(Bazaar::query()->where('character_auctions.id', $auction)->exists(), 404);
        $account = $request->user()->id;
        $watch = BazaarWatch::where('account_id', $account)->where('auction_id', $auction)->first();
        $watch ? $watch->delete() : BazaarWatch::create(['account_id' => $account, 'auction_id' => $auction]);

        return back()->with('status', $watch ? 'Leilão removido dos favoritos.' : 'Leilão adicionado aos favoritos.');
    }

    private function render(string $tab, string $title, string $intro, $page, array $f, Request $request)
    {
        return view('bazaar.index', [
            'tab' => $tab, 'title' => $title, 'intro' => $intro, 'f' => $f,
            'auctions' => Bazaar::decorate($page, $request->user()?->id),
        ]);
    }
}
