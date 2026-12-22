<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BazaarCancelTest extends TestCase
{
    use RefreshDatabase;

    private function seller(string $name = 'seller'): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        DB::connection('canary')->table('accounts')->where('id', $account->id)->update(['coins_transferable' => 10, 'coins_reserved' => 50]);

        return $account;
    }

    private function auction(Account $seller, array $extra = []): int
    {
        $db = DB::connection('canary');
        $player = $db->table('players')->insertGetId(['name' => 'Sorc For Sale', 'account_id' => $seller->id, 'level' => 200, 'vocation' => 5, 'sex' => 1, 'deletion' => 0, 'conditions' => '']);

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

    private function auctionStatus(int $auction): int
    {
        return (int) DB::connection('canary')->table('character_auctions')->where('id', $auction)->value('status');
    }

    public function test_before_the_start_the_fee_comes_back(): void
    {
        $seller = $this->seller();
        $auction = $this->auction($seller, ['status' => 0, 'start_at' => time() + 3600]);

        $this->actingAs($seller)->get("/bazaar/{$auction}")->assertOk()->assertSee('Cancelar Leilão')->assertSee('a taxa é devolvida');
        $this->actingAs($seller)->get('/bazaar/my-auctions')->assertOk()->assertSee("/bazaar/{$auction}/cancel", false);
        $this->actingAs($seller)->get('/bazaar')->assertOk()->assertDontSee("/bazaar/{$auction}/cancel", false);
        $this->actingAs($seller)->post("/bazaar/{$auction}/cancel")->assertRedirect('/bazaar/my-auctions')->assertSessionHas('status');

        $this->assertSame(4, $this->auctionStatus($auction));
        $this->assertSame([60, 0], $this->coins($seller));
        $this->assertDatabaseHas('store_history', ['account_id' => $seller->id, 'coin_amount' => 50, 'description' => 'Character Auction fee returned (Sorc For Sale)'], 'canary');

        // Repetir não devolve a taxa de novo.
        $this->actingAs($seller)->post("/bazaar/{$auction}/cancel")->assertSessionHasErrors('amount');
        $this->assertSame([60, 0], $this->coins($seller));
    }

    public function test_running_without_bids_cancels_and_keeps_the_fee(): void
    {
        $seller = $this->seller();
        $auction = $this->auction($seller);

        $this->actingAs($seller)->get("/bazaar/{$auction}")->assertOk()->assertSee('a taxa não é devolvida');
        $this->actingAs($seller)->post("/bazaar/{$auction}/cancel")->assertRedirect('/bazaar/my-auctions');

        $this->assertSame(4, $this->auctionStatus($auction));
        $this->assertSame([10, 0], $this->coins($seller));
        $this->assertDatabaseMissing('store_history', ['account_id' => $seller->id], 'canary');
    }

    public function test_with_a_bid_or_closed_it_is_refused(): void
    {
        $seller = $this->seller();
        $bidder = $this->seller('bidder');
        foreach ([['current_bid' => 100, 'bid_limit' => 200, 'bidder_account_id' => $bidder->id], ['status' => 2], ['status' => 3], ['status' => 4]] as $extra) {
            $auction = $this->auction($seller, $extra);
            $this->actingAs($seller)->get("/bazaar/{$auction}")->assertOk()->assertDontSee('Cancelar Leilão');
            $this->actingAs($seller)->post("/bazaar/{$auction}/cancel")->assertRedirect("/bazaar/{$auction}")->assertSessionHasErrors('amount');
            $this->assertSame($extra['status'] ?? 1, $this->auctionStatus($auction));
            DB::connection('canary')->table('players')->where('name', 'Sorc For Sale')->update(['name' => "Sold {$auction}"]);
        }
        $this->assertSame([10, 50], $this->coins($seller));
    }

    public function test_only_the_seller_may_cancel(): void
    {
        $auction = $this->auction($this->seller());

        $this->post("/bazaar/{$auction}/cancel")->assertRedirect('/login');
        $other = $this->seller('other');
        $this->actingAs($other)->get("/bazaar/{$auction}")->assertOk()->assertDontSee('Cancelar Leilão');
        $this->actingAs($other)->post("/bazaar/{$auction}/cancel")->assertNotFound();
        $this->assertSame(1, $this->auctionStatus($auction));
    }
}
