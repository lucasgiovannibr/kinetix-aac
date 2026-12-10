<?php

namespace Tests\Feature;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Support\TwoFactor;
use App\Support\Worlds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => true, 'ot.client.canary_config' => null, 'ot.worlds.list' => [
            ['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria', 'pvp_type' => 'Open PvP'],
            ['id' => 2, 'slug' => 'belaria', 'name' => 'Belaria', 'pvp_type' => 'Optional PvP'],
        ]]);
        Cache::put('world.1.server_up', true, 60);
        Cache::put('world.2.server_up', false, 60);
    }

    private function account(string $name = 'staffer'): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    /** @param  list<string>|null  $worlds */
    private function staff(StaffRole $role, ?array $worlds = null, bool $twoFactor = true): Account
    {
        $account = $this->account();
        StaffMember::create(['account_id' => $account->id, 'role' => $role, 'worlds' => $worlds]);
        if ($twoFactor) {
            TwoFactor::enable($account->id, 'email');
        }

        return $account;
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_account_outside_the_staff_is_forbidden(): void
    {
        $this->actingAs($this->account())->get('/admin')->assertForbidden();
    }

    public function test_staff_without_two_factor_is_sent_to_enable_it(): void
    {
        $this->actingAs($this->staff(StaffRole::Admin, twoFactor: false))->get('/admin')
            ->assertRedirect(route('account.manage'))
            ->assertSessionHas('status', 'Para entrar no painel da equipe, ative a verificação em duas etapas da sua conta.');
    }

    public function test_two_factor_requirement_can_be_turned_off(): void
    {
        config(['ot.admin.require_two_factor' => false]);

        $this->actingAs($this->staff(StaffRole::Admin, twoFactor: false))->get('/admin')->assertOk();
    }

    public function test_dashboard_shows_role_permissions_and_every_world(): void
    {
        $this->actingAs($this->staff(StaffRole::GameMaster, ['auroria']))->get('/admin')->assertOk()
            ->assertSee('Gamemaster')
            ->assertSee('Banir e desbanir')
            ->assertDontSee('Publicar notícias')
            ->assertSeeInOrder(['Auroria', 'Online', 'Belaria', 'Offline'])
            ->assertSeeInOrder(['Jogadores', 'Contas', 'Banimentos', 'Suporte', 'Tickets'])
            ->assertDontSee('Log de auditoria')
            ->assertDontSee('Enquetes');
    }

    public function test_dashboard_shows_shortcuts_by_role_my_tickets_and_who_is_online(): void
    {
        $gm = $this->staff(StaffRole::GameMaster);
        Ticket::create(['account_id' => $gm->id, 'subject' => 'Ajuda', 'category' => 'other', 'status' => 'open', 'assigned_to' => $gm->id]);
        $player = DB::connection('canary')->table('players')->insertGetId(['name' => 'Online Hero', 'account_id' => $gm->id, 'level' => 321, 'vocation' => 4, 'conditions' => '']);
        DB::connection('canary')->table('players_online')->insert(['player_id' => $player]);

        $this->actingAs($gm)->get('/admin')->assertOk()
            ->assertSee('Responder tickets')->assertDontSee('Nova notícia')->assertDontSee('Ajustar coins')
            ->assertSee('ticket aberto com você')->assertSee('Tickets abertos sem responsável')
            ->assertSee('No jogo agora')->assertSee('Online Hero')->assertSee('Level 321')
            ->assertSee('Contas criadas por dia')->assertDontSee('Receita por dia');

        $gm->staffMember->update(['role' => StaffRole::Admin]);
        $this->actingAs($gm->fresh())->get('/admin')->assertOk()
            ->assertSee('Nova notícia')->assertSee('Ajustar coins')->assertSee('Receita por dia');
    }

    public function test_sidebar_marks_the_current_page(): void
    {
        $html = $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/audit')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<aside.*?</aside>#s', $html, $sidebar));
        $this->assertSame(1, substr_count($sidebar[0], 'aria-current="page"'));
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('admin.audit'), '#').'"[^>]*aria-current="page"#', $html);
    }

    public function test_role_without_audit_permission_cannot_open_the_audit_log(): void
    {
        $this->actingAs($this->staff(StaffRole::Support))->get('/admin/audit')->assertForbidden();
    }

    public function test_sidebar_links_the_panel_only_for_staff(): void
    {
        $this->actingAs($this->account('player'))->get('/news')->assertOk()->assertDontSee('Painel da Equipe');
        $this->actingAs($this->staff(StaffRole::Support))->get('/news')->assertOk()->assertSee('Painel da Equipe');
    }

    /** @return array<string, array{StaffRole, ?list<string>, StaffPermission, ?string, bool}> */
    public static function permissionMatrix(): array
    {
        return [
            'admin has every permission' => [StaffRole::Admin, null, StaffPermission::StaffManage, null, true],
            'gamemaster cannot publish news' => [StaffRole::GameMaster, null, StaffPermission::NewsManage, null, false],
            'support cannot ban' => [StaffRole::Support, null, StaffPermission::PlayersBan, 'auroria', false],
            'unrestricted gamemaster bans anywhere' => [StaffRole::GameMaster, null, StaffPermission::PlayersBan, 'belaria', true],
            'restricted gamemaster bans in own world' => [StaffRole::GameMaster, ['auroria'], StaffPermission::PlayersBan, 'auroria', true],
            'restricted gamemaster cannot ban in other world' => [StaffRole::GameMaster, ['auroria'], StaffPermission::PlayersBan, 'belaria', false],
            'restricted gamemaster needs a world to ban' => [StaffRole::GameMaster, ['auroria'], StaffPermission::PlayersBan, null, false],
            'world restriction ignored for global permission' => [StaffRole::CommunityManager, ['auroria'], StaffPermission::PollsManage, null, true],
        ];
    }

    /** @param  list<string>|null  $worlds */
    #[DataProvider('permissionMatrix')]
    public function test_permission_gates(StaffRole $role, ?array $worlds, StaffPermission $permission, ?string $world, bool $allowed): void
    {
        $account = $this->staff($role, $worlds);
        $arguments = $world !== null ? [Worlds::find($world)] : [];

        $this->assertSame($allowed, Gate::forUser($account)->allows($permission->value, $arguments));
    }

    public function test_audit_log_lists_filters_and_escapes_entries(): void
    {
        $admin = $this->staff(StaffRole::Admin);
        StaffAuditLog::record('staff.grant', ['type' => 'account', 'id' => 9, 'label' => '<script>alert(1)</script>'], 'Novo GM', actor: $admin);
        StaffAuditLog::record('players.ban', ['type' => 'player', 'id' => 5, 'label' => 'Bot Runner'], 'Uso de bot', world: Worlds::find('belaria'), actor: $admin);

        $this->actingAs($admin)->get('/admin/audit')->assertOk()
            ->assertSee('Cargo na equipe dado')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Bot Runner');

        $this->get('/admin/audit?action=players.ban')->assertOk()
            ->assertSee('Bot Runner')->assertSee('belaria')->assertDontSee('Novo GM');
    }

    public function test_audit_log_shows_details_and_filters_by_member_and_date(): void
    {
        $admin = $this->staff(StaffRole::Admin);
        StaffAuditLog::record('staff.update', ['type' => 'account', 'id' => 9, 'label' => 'Promovido'], data: [
            'from' => ['role' => 'support', 'worlds' => null], 'to' => ['role' => 'gamemaster', 'worlds' => null],
        ], actor: $admin);
        StaffAuditLog::record('staff.grant', ['type' => 'account', 'id' => 10, 'label' => 'Pelo terminal'], data: ['via' => 'console']);
        $old = StaffAuditLog::record('staff.grant', ['type' => 'account', 'id' => 11, 'label' => 'Registro antigo'], actor: $admin);
        DB::table('staff_audit_logs')->where('id', $old->id)->update(['created_at' => now()->subDays(10)]);

        $this->actingAs($admin)->get('/admin/audit')->assertOk()
            ->assertSee('Suporte → Gamemaster')->assertSee('Terminal');
        $this->get("/admin/audit?actor={$admin->id}")->assertOk()
            ->assertSee('Promovido')->assertDontSee('Pelo terminal');
        $this->get('/admin/audit?actor=console')->assertOk()
            ->assertSee('Pelo terminal')->assertDontSee('Promovido');
        $this->get('/admin/audit?from='.now()->subDays(2)->format('Y-m-d'))->assertOk()
            ->assertSee('Promovido')->assertDontSee('Registro antigo');
        $this->get('/admin/audit?to='.now()->subDays(5)->format('Y-m-d').'&from=lixo')->assertOk()
            ->assertSee('Registro antigo')->assertDontSee('Promovido');
    }

    public function test_audit_log_filters_by_group_target_and_views_links_targets_and_exports(): void
    {
        $admin = $this->staff(StaffRole::Admin);
        StaffAuditLog::record('account.view', ['type' => 'account', 'id' => 3, 'label' => 'Conta espiada'], actor: $admin);
        StaffAuditLog::record('coins.adjust', ['type' => 'account', 'id' => 3, 'label' => 'Conta espiada'], 'Reembolso', ['amount' => 50], actor: $admin);
        StaffAuditLog::record('ticket.reply', ['type' => 'ticket', 'id' => 8, 'label' => 'Ticket #8'], actor: $admin);
        $this->actingAs($admin);

        $this->get('/admin/audit')->assertOk()
            ->assertSee(route('admin.players.show', ['account' => 3]))->assertSee(route('admin.tickets.show', ['ticket' => 8]))
            ->assertSee('Ações sensíveis em 7 dias');
        $this->get('/admin/audit?group=ticket')->assertOk()->assertSee('Ticket #8')->assertDontSee('Conta espiada');
        $this->get('/admin/audit?target=account:3&views=0')->assertOk()
            ->assertSee('Mostrando só o histórico de')->assertSee('Coins ajustadas')->assertDontSee('Ficha da conta aberta</span>', false)->assertDontSee('Ticket #8');
        $this->get('/admin/audit?search=Reembolso')->assertOk()->assertSee('Conta espiada')->assertDontSee('Ticket #8');

        $csv = $this->get('/admin/audit/export?group=coins')->assertOk()->streamedContent();
        $this->assertStringContainsString('Coins ajustadas', $csv);
        $this->assertStringContainsString('Reembolso', $csv);
        $this->assertStringNotContainsString('Ticket #8', $csv);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'audit.export', 'account_id' => $admin->id]);
    }

    public function test_dashboard_hides_account_sheet_views_from_recent_actions(): void
    {
        $admin = $this->staff(StaffRole::Admin);
        StaffAuditLog::record('account.view', ['type' => 'account', 'id' => 3, 'label' => 'Conta espiada'], actor: $admin);
        StaffAuditLog::record('poll.close', ['type' => 'poll', 'id' => 1, 'label' => 'Enquete fechada'], actor: $admin);

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('Enquete fechada')->assertDontSee('Conta espiada');
    }

    public function test_audit_log_entries_cannot_be_changed_or_deleted(): void
    {
        $log = StaffAuditLog::record('staff.grant');

        $this->assertThrows(fn () => $log->update(['reason' => 'editado']), LogicException::class);
        $this->assertThrows(fn () => $log->delete(), LogicException::class);
        $this->assertDatabaseHas('staff_audit_logs', ['id' => $log->id, 'reason' => null]);
    }

    public function test_console_grants_and_revokes_roles_with_audit_trail(): void
    {
        $account = $this->account('novogm');

        $this->artisan('ot:staff', ['action' => 'grant', 'account' => 'novogm', '--role' => 'gamemaster', '--world' => ['Auroria']])
            ->assertSuccessful();
        $this->assertDatabaseHas('staff_members', ['account_id' => $account->id, 'role' => 'gamemaster']);
        $this->assertSame(['auroria'], StaffMember::where('account_id', $account->id)->value('worlds'));
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'staff.grant', 'target_id' => $account->id, 'account_id' => null]);

        $this->artisan('ot:staff', ['action' => 'revoke', 'account' => 'novogm@example.com'])->assertSuccessful();
        $this->assertDatabaseMissing('staff_members', ['account_id' => $account->id]);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'staff.revoke', 'target_id' => $account->id]);
    }

    public function test_console_refuses_unknown_world_or_role(): void
    {
        $this->account('novogm');

        $this->artisan('ot:staff', ['action' => 'grant', 'account' => 'novogm', '--role' => 'gamemaster', '--world' => ['narnia']])->assertFailed();
        $this->artisan('ot:staff', ['action' => 'grant', 'account' => 'novogm', '--role' => 'rei'])->assertFailed();
        $this->assertDatabaseCount('staff_members', 0);
    }

    public function test_world_page_opens_any_configured_world(): void
    {
        $this->get('/worlds/belaria')->assertOk()->assertSee('Belaria');
        $this->get('/worlds/narnia')->assertNotFound();
    }
}
