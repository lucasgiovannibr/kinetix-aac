<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Support\BazaarBidding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BazaarBidTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name, int $transferable = 0): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        DB::connection('canary')->table('accounts')->where('id', $account->id)->update(['coins_transferable' => $transferable]);

        return $account;
    }

    private function auction(Account $seller, array $extra = [], string $name = 'Sorc For Sale'): int
    {
        $db = DB::connection('canary');
        $player = $db->table('players')->insertGetId(['name' => $name, 'account_id' => $seller->id, 'level' => 200, 'vocation' => 5, 'sex' => 1, 'deletion' => 0, 'conditions' => '']);

        return (int) $db->table('character_auctions')->insertGetId($extra + [
            'player_id' => $player, 'seller_account_id' => $seller->id, 'status' => 1, 'start_bid' => 100, 'current_bid' => 0,
            'fee' => 50, 'commission_percent' => 12, 'created_at' => time(), 'start_at' => time() - 3600, 'end_at' => time() + 7200,
        ]);
    }

    private function coins(Account $account): array
    {
        $row = DB::connection('canary')->table('accounts')->where('id', $account->id)->first(['coins_transferable', 'coins_reserved']);

        return [(int) $row->coins_transferable, (int) $row->coins_reserved];
    }

    private function state(int $auction): array
    {
        $row = DB::connection('canary')->table('character_auctions')->where('id', $auction)->first();

        return [(int) $row->bidder_account_id, (int) $row->current_bid, (int) $row->bid_limit];
    }

    public function test_proxy_bidding_rules(): void
    {
        $state = ['leader' => 0, 'current_bid' => 0, 'bid_limit' => 0, 'start_bid' => 700];

        $x = BazaarBidding::resolve($state, 1, 900);
        $this->assertSame([1, 700, 900, 0], [$x['leader'], $x['current_bid'], $x['bid_limit'], $x['outbid']]);

        $y = BazaarBidding::resolve($x + ['start_bid' => 700], 2, 800);
        $this->assertSame([1, 801, 900, 2], [$y['leader'], $y['current_bid'], $y['bid_limit'], $y['outbid']]);

        $y2 = BazaarBidding::resolve($y + ['start_bid' => 700], 2, 1000);
        $this->assertSame([2, 901, 1000, 1], [$y2['leader'], $y2['current_bid'], $y2['bid_limit'], $y2['outbid']]);

        $tie = BazaarBidding::resolve($y2 + ['start_bid' => 700], 3, 1000);
        $this->assertSame([2, 1000], [$tie['leader'], $tie['current_bid']]);

        $this->assertSame(700, BazaarBidding::minimumBid(700, 0));
        $this->assertSame(902, BazaarBidding::minimumBid(700, 901));
        $this->assertSame(51, BazaarBidding::reserveFor(100));
        $this->assertSame(100, BazaarBidding::reserveFor(1000));
        $this->assertSame(101, BazaarBidding::reserveFor(1001));
    }

    public function test_bid_reserves_coins_and_outbid_gets_reserve_back(): void
    {
        $seller = $this->account('seller');
        $x = $this->account('xbuyer', 500);
        $y = $this->account('ybuyer', 500);
        $auction = $this->auction($seller);

        $this->actingAs($x)->get("/bazaar/{$auction}/bid?amount=900")->assertOk()->assertSee('Revise seu lance')->assertSee('Confirmar e enviar lance')->assertSee('900');
        $this->actingAs($x)->post("/bazaar/{$auction}/bid", ['amount' => 900])->assertRedirect('/bazaar/bids')->assertSessionHas('status');
        $this->assertSame([$x->id, 100, 900], $this->state($auction));
        $this->assertSame([410, 90], $this->coins($x));

        // Y perde na hora: nada fica reservado e o preço sobe.
        $this->actingAs($y)->post("/bazaar/{$auction}/bid", ['amount' => 800]);
        $this->assertSame([$x->id, 801, 900], $this->state($auction));
        $this->assertSame([500, 0], $this->coins($y));

        // Y cobre: X recebe a reserva de volta.
        $this->actingAs($y)->post("/bazaar/{$auction}/bid", ['amount' => 1000]);
        $this->assertSame([$y->id, 901, 1000], $this->state($auction));
        $this->assertSame([500, 0], $this->coins($x));
        $this->assertSame([400, 100], $this->coins($y));

        // Y sobe o próprio limite: reserva só a diferença.
        $this->actingAs($y)->post("/bazaar/{$auction}/bid", ['amount' => 2000]);
        $this->assertSame([$y->id, 901, 2000], $this->state($auction));
        $this->assertSame([300, 200], $this->coins($y));

        $this->assertSame(4, DB::connection('canary')->table('character_auction_bids')->where('auction_id', $auction)->count());
        $this->assertTrue(DB::connection('canary')->table('coins_transactions')->where('account_id', $x->id)->where('description', 'like', '%reserve returned%')->exists());
        $this->actingAs($y)->get('/bazaar/bids')->assertSee('Sorc For Sale')->assertSee('(vencendo)');
    }

    public function test_bid_is_refused_when_not_allowed(): void
    {
        $seller = $this->account('seller', 5000);
        $buyer = $this->account('buyer', 60);
        $auction = $this->auction($seller, ['current_bid' => 300, 'bid_limit' => 400, 'bidder_account_id' => $seller->id + 100]);

        $this->actingAs($seller)->post("/bazaar/{$auction}/bid", ['amount' => 500])->assertSessionHasErrors(['amount' => 'Você não pode dar lances no seu próprio leilão.']);
        $this->actingAs($buyer)->post("/bazaar/{$auction}/bid", ['amount' => 300])->assertSessionHasErrors('amount');
        // 10% de 1000 = 100 de reserva, a conta só tem 60.
        $this->actingAs($buyer)->post("/bazaar/{$auction}/bid", ['amount' => 1000])->assertSessionHasErrors('amount');
        $this->assertSame([60, 0], $this->coins($buyer));

        // Pela tela de confirmação, o lance sem saldo volta para a página do leilão com o aviso.
        $this->actingAs($buyer)->get("/bazaar/{$auction}/bid?amount=1000")
            ->assertRedirect("/bazaar/{$auction}")->assertSessionHasErrors(['amount' => 'Coins transferíveis insuficientes para dar este lance.']);
        $this->actingAs($buyer)->followingRedirects()->get("/bazaar/{$auction}/bid?amount=1000")->assertSee('Coins transferíveis insuficientes para dar este lance.');

        $ended = $this->auction($seller, ['end_at' => time() - 60], 'Late Knight');
        $this->actingAs($buyer)->post("/bazaar/{$ended}/bid", ['amount' => 100])->assertSessionHasErrors(['amount' => 'Este leilão não está recebendo lances.']);
        $this->get('/bazaar')->assertDontSee("/bazaar/{$ended}/bid");
        $this->get('/bazaar/history')->assertSee('Processando');

        auth()->logout();
        $this->post("/bazaar/{$auction}/bid", ['amount' => 500])->assertRedirect('/login');
        $this->assertSame(0, DB::connection('canary')->table('character_auction_bids')->count());
    }
}
