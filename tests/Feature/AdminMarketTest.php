<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\GameCode;
use App\Models\StaffMember;
use App\Models\TwitchPartnerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Códigos de resgate, Char Bazaar e parceiros da Twitch no painel. */
class AdminMarketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function staff(StaffRole $role = StaffRole::Admin): Account
    {
        $account = $this->account('staff'.strtolower($role->name));
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function auction(Account $seller, string $name, int $status, array $extra = []): int
    {
        $db = DB::connection('canary');
        $player = $db->table('players')->insertGetId(['name' => $name, 'account_id' => $seller->id, 'level' => 200, 'vocation' => 5, 'sex' => 1, 'deletion' => 0, 'conditions' => '']);

        return (int) $db->table('character_auctions')->insertGetId($extra + [
            'player_id' => $player, 'seller_account_id' => $seller->id, 'status' => $status, 'start_bid' => 100, 'current_bid' => 0,
            'fee' => 50, 'commission_percent' => 12, 'created_at' => time(), 'start_at' => time() - 3600, 'end_at' => time() + 7200,
        ]);
    }

    public function test_codes_page_is_only_for_code_managers(): void
    {
        $this->actingAs($this->staff(StaffRole::CommunityManager))->get('/admin/codes')->assertForbidden();
    }

    public function test_staff_creates_codes_and_sees_them_once(): void
    {
        $this->actingAs($this->staff());

        $this->post('/admin/codes', ['vip_days' => 7, 'coins' => 0, 'count' => 3, 'max_uses' => 2, 'note' => 'Sorteio', 'format' => 'random'])
            ->assertRedirect(route('admin.codes'))->assertSessionHas('status', '3 códigos criados.');

        $codes = GameCode::all();
        $this->assertCount(3, $codes);
        $this->assertTrue($codes->every(fn ($c) => $c->vip_days === 7 && $c->max_uses === 2 && $c->note === 'Sorteio'));
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'code.create', 'reason' => 'Sorteio']);

        $this->get('/admin/codes')->assertOk()->assertSee('Anote os códigos criados')->assertSee($codes->first()->code);
    }

    public function test_prefix_batch_can_be_filtered_and_exported(): void
    {
        $staff = $this->staff();
        GameCode::create(['code' => 'SOLO-AAAA-BBBB', 'coins' => 10, 'max_uses' => 1]);

        $this->actingAs($staff)->post('/admin/codes', ['vip_days' => 0, 'coins' => 50, 'count' => 2, 'max_uses' => 1, 'format' => 'prefix', 'prefix' => 'natal'])
            ->assertSessionHasNoErrors();

        $batch = GameCode::where('code', 'like', 'NATAL-%')->get();
        $this->assertCount(2, $batch);
        $this->assertMatchesRegularExpression('/^NATAL-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $batch[0]->code);
        $this->assertSame([$staff->id], $batch->pluck('created_by')->unique()->values()->all());

        $this->get('/admin/codes?batch='.$batch[0]->batch)->assertOk()->assertSee($batch[1]->code)->assertDontSee('SOLO-AAAA-BBBB');
        $csv = $this->get('/admin/codes/export?batch='.$batch[0]->batch)->assertOk()->streamedContent();
        $this->assertStringContainsString($batch[0]->code.';"50 ', $csv);
        $this->assertStringNotContainsString('SOLO-AAAA-BBBB', $csv);
    }

    public function test_custom_code_is_unique_single_and_redeemable_with_any_spelling(): void
    {
        $this->actingAs($this->staff());

        $this->post('/admin/codes', ['vip_days' => 3, 'coins' => 0, 'count' => 2, 'max_uses' => 50, 'format' => 'custom', 'custom_code' => 'BemVindo2026'])
            ->assertSessionHasErrors('count');
        $this->post('/admin/codes', ['vip_days' => 3, 'coins' => 0, 'count' => 1, 'max_uses' => 50, 'format' => 'custom', 'custom_code' => 'BemVindo2026'])
            ->assertSessionHasNoErrors();
        $this->assertSame('BEMVINDO2026', GameCode::first()->code);
        $this->post('/admin/codes', ['vip_days' => 1, 'coins' => 0, 'count' => 1, 'max_uses' => 1, 'format' => 'custom', 'custom_code' => 'bemvindo-2026'])
            ->assertSessionHasErrors(['custom_code' => 'Já existe um código igual a este.']);

        $player = $this->account('player');
        $this->actingAs($player)->post('/account/game-code', ['code' => 'bemvindo-2026'])->assertSessionHasNoErrors();
        $this->assertSame(1, GameCode::first()->uses);
    }

    public function test_editing_a_code_can_reactivate_it_but_not_go_below_its_uses(): void
    {
        $code = GameCode::create(['code' => 'AAAA-BBBB-CCCC', 'coins' => 100, 'max_uses' => 5, 'uses' => 3, 'expires_at' => now()->subDay()]);
        $this->actingAs($this->staff());

        $this->post("/admin/codes/{$code->id}", ['max_uses' => 2, 'expires_at' => '', 'note' => ''])->assertSessionHasErrors('max_uses');
        $this->post("/admin/codes/{$code->id}", ['max_uses' => 10, 'expires_at' => now()->addMonth()->format('Y-m-d'), 'note' => 'Evento'])
            ->assertSessionHas('status', 'Código atualizado.');

        $code->refresh();
        $this->assertSame(['active', 10, 'Evento'], [$code->status(), $code->max_uses, $code->note]);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'code.update', 'target_id' => $code->id]);
        $this->get("/admin/codes/{$code->id}")->assertOk()->assertSee('Resgates')->assertSee('Salvar');
    }

    public function test_code_needs_a_reward(): void
    {
        $this->actingAs($this->staff())
            ->post('/admin/codes', ['vip_days' => 0, 'coins' => 0, 'count' => 1, 'max_uses' => 1, 'format' => 'random'])
            ->assertSessionHasErrors('coins');

        $this->assertSame(0, GameCode::count());
    }

    public function test_disabling_a_code_expires_it(): void
    {
        $code = GameCode::create(['code' => 'AAAA-BBBB-CCCC', 'coins' => 100, 'max_uses' => 5]);
        $this->actingAs($this->staff());

        $this->post("/admin/codes/{$code->id}/disable")->assertSessionHas('status');

        $this->assertSame('expired', $code->fresh()->status());
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'code.disable', 'target_label' => 'AAAA-BBBB-CCCC']);
        $this->get('/admin/codes?status=active')->assertOk()->assertDontSee('AAAA-BBBB-CCCC');
        $this->get('/admin/codes?status=expired')->assertOk()->assertSee('AAAA-BBBB-CCCC');
    }

    public function test_bazaar_lists_auctions_by_status_and_shows_bids(): void
    {
        $seller = $this->account('seller');
        $bidder = $this->account('bidder');
        $active = $this->auction($seller, 'Running Sorc', 1, ['current_bid' => 900, 'bidder_account_id' => $bidder->id]);
        $this->auction($seller, 'Sold Knight', 3);
        DB::connection('canary')->table('character_auction_bids')->insert(['auction_id' => $active, 'account_id' => $bidder->id, 'bid_limit' => 1200, 'reserved' => 900, 'created_at' => time()]);

        $this->actingAs($this->staff(StaffRole::CommunityManager));

        $this->get('/admin/bazaar')->assertOk()->assertSee('Running Sorc')->assertDontSee('Sold Knight');
        $this->get('/admin/bazaar?status=finished')->assertOk()->assertSee('Sold Knight')->assertDontSee('Running Sorc');
        $this->get("/admin/bazaar/{$active}")->assertOk()->assertSee('seller')->assertSee('bidder')->assertSee('1.200')->assertSee('Maior lance');
        $this->get('/admin/bazaar/999999')->assertNotFound();
    }

    public function test_bazaar_shows_month_sales_frequent_pairs_and_filters_by_vocation(): void
    {
        $seller = $this->account('seller');
        $buyer = $this->account('buyer');
        foreach (['Sold One', 'Sold Two'] as $name) {
            $this->auction($seller, $name, 3, ['current_bid' => 1000, 'bidder_account_id' => $buyer->id, 'finished_at' => time() - 60]);
        }
        $last = $this->auction($seller, 'Sold Three', 3, ['current_bid' => 1000, 'bidder_account_id' => $buyer->id, 'finished_at' => time() - 30]);
        $this->auction($seller, 'Running Knight', 1, ['end_at' => time() + 1800]);
        DB::connection('canary')->table('players')->where('name', 'Running Knight')->update(['vocation' => 8]);
        $this->auction($seller, 'Running Sorc', 1, ['end_at' => time() + 5 * 86400]);

        $this->actingAs($this->staff());

        $this->get('/admin/bazaar')->assertOk()
            ->assertSee('Vendas do mês por vocação')->assertSee('Contas que negociam muito entre si')->assertSeeInOrder(['seller', 'buyer', '3']);
        $this->get('/admin/bazaar?vocation=4')->assertSee('Running Knight')->assertDontSee('Running Sorc');
        $this->get('/admin/bazaar?ending=1')->assertSee('Running Knight')->assertDontSee('Running Sorc');
        $this->get("/admin/bazaar/{$last}")->assertOk()->assertSee('já vendeu 3 personagens para buyer')->assertSee('880 coins');

        $csv = $this->get('/admin/bazaar/export?status=finished')->assertOk()->streamedContent();
        $this->assertStringContainsString('"Sold Three";200;"Master Sorcerer";seller;buyer;1000;0;', $csv);
        $this->assertStringNotContainsString('Running Knight', $csv);
    }

    public function test_bazaar_warns_about_auctions_stuck_in_processing(): void
    {
        $this->auction($this->account('seller'), 'Stuck Druid', 2, ['end_at' => time() - 3 * 86400]);

        $this->actingAs($this->staff())->get('/admin/bazaar')->assertOk()->assertSee('em Processando há mais de um dia');
    }

    public function test_staff_approves_or_rejects_twitch_partners(): void
    {
        $streamer = $this->account('streamer');
        $app = TwitchPartnerApplication::create(['account_id' => $streamer->id, 'channel' => 'canal_legal']);
        $this->actingAs($this->staff(StaffRole::CommunityManager));

        $this->get('/admin/partners')->assertOk()->assertSee('canal_legal');
        $this->post("/admin/partners/{$app->id}", ['decision' => 'approved', 'note' => 'Bem-vindo!'])->assertSessionHas('status', 'Canal canal_legal aprovado.');

        $this->assertSame('approved', $app->fresh()->status);
        $this->assertSame('Bem-vindo!', $app->fresh()->note);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'partner.approve', 'target_label' => 'canal_legal']);
        $this->get('/admin/partners')->assertOk()->assertSee('Nenhuma inscrição esperando avaliação.');
    }

    public function test_rejecting_a_partner_requires_a_reason_and_records_who_decided(): void
    {
        $streamer = $this->account('streamer');
        $app = TwitchPartnerApplication::create(['account_id' => $streamer->id, 'channel' => 'canal_legal']);
        $staff = $this->staff();
        $this->actingAs($staff);

        $this->post("/admin/partners/{$app->id}", ['decision' => 'rejected'])->assertSessionHasErrors('note');
        $this->assertSame('pending', $app->fresh()->status);

        $this->post("/admin/partners/{$app->id}", ['decision' => 'approved'])->assertSessionHas('status', 'Canal canal_legal aprovado.');
        $this->assertSame($staff->id, $app->fresh()->decided_by);
        $this->assertNotNull($app->fresh()->decided_at);
        $this->get('/admin/partners?status=approved')->assertOk()->assertSee('por '.$staff->name)->assertSee('Encerrar');

        $this->post("/admin/partners/{$app->id}", ['decision' => 'rejected', 'note' => 'Sem webcam.'])
            ->assertSessionHas('status', 'Parceria do canal canal_legal encerrada.');
        $this->assertSame('rejected', $app->fresh()->status);
        $this->get('/admin/partners?status=rejected&search=streamer')->assertOk()->assertSee('canal_legal')->assertSee('Sem webcam.');
        $this->get('/admin/partners?status=rejected&search=outro')->assertOk()->assertDontSee('canal_legal');
    }

    public function test_gamemaster_cannot_reach_partners_or_bazaar(): void
    {
        $this->actingAs($this->staff(StaffRole::GameMaster));

        $this->get('/admin/partners')->assertForbidden();
        $this->get('/admin/bazaar')->assertForbidden();
    }
}
