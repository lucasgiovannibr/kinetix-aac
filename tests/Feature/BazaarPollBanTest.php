<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\Poll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BazaarPollBanTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function player(Account $a, string $name, int $level = 100, int $voc = 5): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId(['name' => $name, 'account_id' => $a->id, 'level' => $level, 'vocation' => $voc, 'sex' => 1, 'deletion' => 0, 'conditions' => '']);
    }

    private function auction(int $player, int $seller, int $status, array $extra = []): int
    {
        return (int) DB::connection('canary')->table('character_auctions')->insertGetId($extra + [
            'player_id' => $player, 'seller_account_id' => $seller, 'status' => $status, 'start_bid' => 100, 'current_bid' => 0,
            'fee' => 50, 'commission_percent' => 12, 'created_at' => time(), 'start_at' => time() - 3600, 'end_at' => time() + 7200,
        ]);
    }

    public function test_bans_page_lists_active_bans_with_main_character(): void
    {
        $a = $this->account('bad');
        $this->player($a, 'Small Alt', 10);
        $this->player($a, 'Big Main', 300);
        $gm = $this->player($this->account('gm'), 'Gm', 1);
        $db = DB::connection('canary');
        $db->table('account_bans')->insert(['account_id' => $a->id, 'reason' => 'Regra 3A', 'banned_at' => time() - 60, 'expires_at' => 0, 'banned_by' => $gm]);

        $this->get('/bans')->assertOk()->assertSee('Big Main')->assertDontSee('Small Alt')->assertSee('Regra 3A')->assertSee('Permanente');
    }

    public function test_poll_vote_once_and_results(): void
    {
        $this->artisan('ot:poll', ['title' => 'Taxa do market', 'options' => ['Sim', 'Não'], '--days' => 3, '--level' => 50])->assertSuccessful();
        $poll = Poll::firstOrFail();
        [$yes] = $poll->options->pluck('id');

        $this->get('/polls')->assertOk()->assertSee('Taxa do market')->assertSee('Votar');
        $this->get("/polls/{$poll->id}")->assertOk()->assertSee('Entre na sua conta');

        $low = $this->account('low');
        $this->player($low, 'Lowbie', 10);
        $this->actingAs($low)->post("/polls/{$poll->id}", ['option' => $yes])->assertSessionHasErrors('option');

        $voter = $this->account('voter');
        $this->player($voter, 'Voter Guy', 80);
        $this->actingAs($voter)->post("/polls/{$poll->id}", ['option' => $yes])->assertSessionHasNoErrors();
        $this->post("/polls/{$poll->id}", ['option' => $yes])->assertSessionHasErrors('option');
        $this->get("/polls/{$poll->id}")->assertSee('(seu voto)')->assertSee('1 (100,0%)');

        $poll->update(['starts_at' => now()->subDays(5), 'ends_at' => now()->subDay()]);
        $this->post("/polls/{$poll->id}", ['option' => $yes])->assertForbidden();
        $this->get('/polls')->assertSee('Não há enquetes ativas');
    }

    public function test_bazaar_lists_filters_and_personal_tabs(): void
    {
        $seller = $this->account('seller');
        $buyer = $this->account('buyer');
        $sorc = $this->auction($this->player($seller, 'Sorc For Sale', 200, 5), $seller->id, 1, ['current_bid' => 500, 'bidder_account_id' => $buyer->id]);
        $this->auction($this->player($seller, 'Knight For Sale', 50, 8), $seller->id, 1);
        $this->auction($this->player($seller, 'Sold Guy', 90, 2), $seller->id, 3, ['current_bid' => 777, 'end_at' => time() - 86400]);
        DB::connection('canary')->table('character_auction_highlights')->insert(['auction_id' => $sorc, 'kind' => 2, 'position' => 0, 'text' => '117 Magic Level']);
        DB::connection('canary')->table('character_auction_bids')->insert(['auction_id' => $sorc, 'account_id' => $buyer->id, 'bid_limit' => 600, 'reserved' => 600, 'created_at' => time()]);

        $this->get('/bazaar')->assertOk()->assertSee('Sorc For Sale')->assertSee('Knight For Sale')->assertDontSee('Sold Guy')
            ->assertSee('117 Magic Level')->assertSee('Lance Atual:')->assertSee('Lance Mínimo:');
        $this->get('/bazaar?vocation=1')->assertSee('Sorc For Sale')->assertDontSee('Knight For Sale');
        $this->get('/bazaar?level_min=100')->assertDontSee('Knight For Sale');
        $this->get('/bazaar/history')->assertOk()->assertSee('Sold Guy')->assertSee('Lance Vencedor:')->assertSee('777');
        $this->get('/bazaar/my-auctions')->assertRedirect('/login');

        $this->actingAs($seller)->get('/bazaar/my-auctions')->assertSee('Sold Guy')->assertSee('Knight For Sale');
        $this->actingAs($buyer)->get('/bazaar/bids')->assertSee('Sorc For Sale')->assertSee('(vencendo)')->assertDontSee('Knight For Sale');
        $this->post("/bazaar/{$sorc}/watch")->assertRedirect();
        $this->get('/bazaar/watched')->assertSee('Sorc For Sale')->assertDontSee('Knight For Sale');
        $this->post("/bazaar/{$sorc}/watch");
        $this->get('/bazaar/watched')->assertDontSee('Sorc For Sale');
    }
}
