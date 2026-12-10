<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPlayerLookupTest extends TestCase
{
    use RefreshDatabase;

    /** 10.0.0.5 como o Canary grava em players.lastip. */
    private const IP = 83886090;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null, 'ot.worlds.list' => [
            ['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria'],
        ]]);
    }

    private function account(string $name, array $extra = []): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => strtotime('2026-01-15 10:00')]);
        $account->forceFill($extra)->save();

        return $account;
    }

    private function character(Account $account, string $name, array $extra = []): int
    {
        return DB::connection('canary')->table('players')->insertGetId(array_merge(
            ['name' => $name, 'account_id' => $account->id, 'level' => 100, 'vocation' => 8, 'conditions' => ''],
            $extra,
        ));
    }

    /** @param  list<string>|null  $worlds */
    private function staff(StaffRole $role = StaffRole::GameMaster, ?array $worlds = null): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role, 'worlds' => $worlds]);

        return $account;
    }

    public function test_search_finds_accounts_by_character_name_email_and_number(): void
    {
        $target = $this->account('targetacc');
        $this->character($target, 'Sir Findme');
        $other = $this->account('someoneelse');
        $this->actingAs($this->staff());

        $this->get('/admin/players?q=Findme')->assertOk()->assertSee('targetacc')->assertSee('Sir Findme')->assertDontSee('someoneelse');
        $this->get('/admin/players?q=someoneelse@example')->assertOk()->assertSee('someoneelse')->assertDontSee('targetacc');
        $this->get("/admin/players?q={$other->id}")->assertOk()->assertSee('someoneelse');
        $this->get('/admin/players?q=ninguem')->assertOk()->assertSee('Nenhuma conta encontrada.');
    }

    public function test_search_treats_wildcards_as_text(): void
    {
        $this->account('plainname');
        $this->actingAs($this->staff());

        $this->get('/admin/players?q=%25')->assertOk()->assertSee('Nenhuma conta encontrada.');
    }

    public function test_list_filters_by_online_banned_and_new_and_searches_by_ip(): void
    {
        $online = $this->account('onlineacc');
        DB::connection('canary')->table('players_online')->insert(['player_id' => $this->character($online, 'Mr Online', ['lastip' => self::IP])]);
        $banned = $this->account('bannedacc');
        DB::connection('canary')->table('account_bans')->insert(['account_id' => $banned->id, 'reason' => 'Bot', 'banned_at' => time(), 'expires_at' => 0, 'banned_by' => 0]);
        $fresh = $this->account('freshacc', ['creation' => time() - 3600]);
        $this->character($fresh, 'Big Level', ['level' => 900]);
        $this->actingAs($this->staff());

        $this->get('/admin/players')->assertOk()->assertSee('Contas criadas por dia')->assertSee('Online agora');
        $this->get('/admin/players?filter=online')->assertOk()->assertSee('onlineacc')->assertDontSee('bannedacc')->assertDontSee('freshacc');
        $this->get('/admin/players?filter=banned')->assertOk()->assertSee('bannedacc')->assertDontSee('onlineacc');
        $this->get('/admin/players?filter=new')->assertOk()->assertSee('freshacc')->assertDontSee('bannedacc');
        $this->get('/admin/players?q=10.0.0.5')->assertOk()->assertSee('onlineacc')->assertSee('entrou por último no jogo pelo IP')->assertDontSee('freshacc');
        $this->get('/admin/players?sort=level')->assertOk()->assertSeeInOrder(['freshacc', 'onlineacc']);
    }

    public function test_account_page_tabs_show_characters_bans_ips_orders_and_tickets(): void
    {
        $target = $this->account('targetacc', ['premdays' => 12, 'coins' => 50, 'coins_transferable' => 300]);
        $this->character($target, 'Sir Main', ['level' => 250, 'lastip' => self::IP, 'balance' => 15000]);
        $alt = $this->account('altacc');
        $this->character($alt, 'Alt Char', ['lastip' => self::IP]);
        $gm = $this->character($this->account('gmacc'), 'GM Joe', ['group_id' => 4]);

        DB::connection('canary')->table('account_bans')->insert([
            'account_id' => $target->id, 'reason' => 'Uso de bot', 'banned_at' => time() - 3600, 'expires_at' => time() + 86400, 'banned_by' => $gm,
        ]);
        DB::connection('canary')->table('account_ban_history')->insert([
            'account_id' => $target->id, 'reason' => 'Ofensa no chat', 'banned_at' => strtotime('2026-03-01'), 'expired_at' => strtotime('2026-03-08'), 'banned_by' => $gm,
        ]);
        DB::table('shop_orders')->insert([
            'account_id' => $target->id, 'product_type' => 'coins', 'product_id' => 'coins-250', 'product_name' => '250 Coins',
            'coins' => 250, 'amount' => 1000, 'currency' => 'brl', 'status' => 'paid', 'created_at' => now(), 'updated_at' => now(),
        ]);
        Ticket::create(['account_id' => $target->id, 'category' => 'account', 'subject' => 'Não consigo entrar', 'status' => 'open']);

        $this->actingAs($this->staff());
        $page = fn (string $tab = '') => $this->get("/admin/players/{$target->id}".($tab ? "?tab={$tab}" : ''))->assertOk();

        $page()->assertSee('Conta banida')->assertSee('Uso de bot')->assertSee('GM Joe')->assertSee('targetacc@example.com')->assertSee('R$ 10,00 pagos');
        $page('characters')->assertSee('Sir Main')->assertSee('Elite Knight')->assertSee('10.0.0.5')->assertSee('15.000');
        $page('security')->assertSee('Ofensa no chat')->assertSee('altacc')->assertSee('Alt Char');
        $page('payments')->assertSee('250 Coins')->assertSee('R$ 10,00')->assertSee('Pago');
        $page('tickets')->assertSee('Não consigo entrar');
    }

    public function test_opening_an_account_is_audited_once_per_ten_minutes(): void
    {
        $target = $this->account('targetacc');
        $staff = $this->staff();
        $this->actingAs($staff);

        $this->get("/admin/players/{$target->id}")->assertOk();
        $this->get("/admin/players/{$target->id}")->assertOk();

        $this->assertDatabaseCount('staff_audit_logs', 1);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'account.view', 'account_id' => $staff->id, 'target_id' => $target->id, 'target_label' => 'targetacc']);
    }

    public function test_unknown_account_is_not_found(): void
    {
        $this->actingAs($this->staff())->get('/admin/players/999999')->assertNotFound();
    }

    public function test_role_or_world_without_players_permission_is_forbidden(): void
    {
        $target = $this->account('targetacc');

        $this->actingAs($this->staff(StaffRole::GameMaster, ['outro-mundo']))->get("/admin/players/{$target->id}")->assertForbidden();
        $this->get('/admin/players')->assertForbidden();
    }

    public function test_staff_restricted_to_the_main_world_can_look_up(): void
    {
        $this->actingAs($this->staff(StaffRole::Support, ['auroria']))->get('/admin/players')->assertOk();
    }
}
