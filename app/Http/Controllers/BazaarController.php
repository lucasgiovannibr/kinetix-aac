<?php

namespace App\Http\Controllers;

use App\Models\BazaarWatch;
use App\Support\Bazaar;
use Illuminate\Http\Request;

class BazaarController extends Controller
{
    public function index(Request $request)
    {
        $f = Bazaar::filters($request);
        $page = Bazaar::filter(Bazaar::query()->where('character_auctions.status', 1), $f)->paginate(25)->withQueryString();

        return $this->render('current', 'Leilões Atuais', 'Navegue pelos personagens à venda no Char Bazaar. Os lances são dados dentro do jogo, pelo Char Bazaar do client.', $page, $f, $request);
    }

    public function history(Request $request)
    {
        $f = Bazaar::filters($request, 'desc');
        $statuses = $f['status'] ? Bazaar::HISTORY_FILTERS[$f['status']][1] : [2, 3, 4, 5];
        $page = Bazaar::filter(Bazaar::query()->whereIn('character_auctions.status', $statuses)
            ->where('character_auctions.end_at', '>=', time() - 30 * 86400), $f)->paginate(25)->withQueryString();

        return $this->render('history', 'Histórico de Leilões', 'Abaixo você encontra todos os personagens leiloados nos últimos 30 dias.', $page, $f, $request);
    }

    public function mine(Request $request)
    {
        $f = Bazaar::filters($request, 'desc');
        $page = Bazaar::filter(Bazaar::query()->where('character_auctions.seller_account_id', $request->user()->id), $f)->paginate(25)->withQueryString();

        return $this->render('mine', 'Meus Leilões', 'Personagens desta conta colocados à venda no Char Bazaar. Para leiloar um personagem, use o Char Bazaar dentro do jogo.', $page, $f, $request);
    }

    public function bids(Request $request)
    {
        $f = Bazaar::filters($request, 'desc');
        $account = $request->user()->id;
        $q = Bazaar::query()
            ->whereIn('character_auctions.id', fn ($q) => $q->from('character_auction_bids')->where('account_id', $account)->select('auction_id'))
            ->selectSub(fn ($q) => $q->from('character_auction_bids')->whereColumn('auction_id', 'character_auctions.id')->where('account_id', $account)->selectRaw('max(bid_limit)'), 'my_limit');
        $page = Bazaar::filter($q, $f)->paginate(25)->withQueryString();

        return $this->render('bids', 'Meus Lances', 'Leilões em que esta conta deu lances no jogo.', $page, $f, $request);
    }

    public function watched(Request $request)
    {
        $f = Bazaar::filters($request);
        $ids = BazaarWatch::where('account_id', $request->user()->id)->pluck('auction_id');
        $page = Bazaar::filter(Bazaar::query()->whereIn('character_auctions.id', $ids), $f)->paginate(25)->withQueryString();

        return $this->render('watched', 'Leilões Favoritos', 'Leilões que você marcou com a estrela.', $page, $f, $request);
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
