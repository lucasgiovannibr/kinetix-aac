<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null, 'ot.worlds.list' => [
            ['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria', 'pvp_type' => 'Open PvP'],
            ['id' => 2, 'slug' => 'belaria', 'name' => 'Belaria', 'pvp_type' => 'Optional PvP'],
        ]]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function member(string $name, StaffRole $role, ?array $worlds = null): StaffMember
    {
        return StaffMember::create(['account_id' => $this->account($name)->id, 'role' => $role, 'worlds' => $worlds]);
    }

    private function admin(): Account
    {
        return Account::find($this->member('chefe', StaffRole::Admin)->account_id);
    }

    public function test_only_admins_manage_the_team(): void
    {
        $cm = $this->member('cm', StaffRole::CommunityManager);
        $this->actingAs(Account::find($cm->account_id));

        $this->get('/admin/staff')->assertForbidden();
        $this->post('/admin/staff', ['account' => 'cm', 'role' => 'admin', 'all_worlds' => '1'])->assertForbidden();
        $this->assertSame(StaffRole::CommunityManager, $cm->fresh()->role);
    }

    public function test_list_shows_members_and_what_each_role_can_do(): void
    {
        $this->member('gm', StaffRole::GameMaster, ['belaria']);
        $this->actingAs($this->admin());

        $this->get('/admin/staff')->assertOk()
            ->assertSeeInOrder(['chefe', 'Administrador', 'gm', 'Gamemaster', 'belaria'])
            ->assertSee('Banir e desbanir');
    }

    public function test_add_by_name_or_email_with_world_limit_and_audit(): void
    {
        $admin = $this->admin();
        $player = $this->account('novato');
        $this->actingAs($admin);

        $this->post('/admin/staff', ['account' => 'novato@example.com', 'role' => 'gamemaster', 'all_worlds' => '0', 'worlds' => ['auroria'], 'reason' => 'Novo GM'])
            ->assertRedirect(route('admin.staff'))->assertSessionHasNoErrors();

        $member = StaffMember::where('account_id', $player->id)->sole();
        $this->assertSame(StaffRole::GameMaster, $member->role);
        $this->assertSame(['auroria'], $member->worlds);
        $this->assertSame($admin->id, $member->added_by);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'staff.grant', 'target_id' => $player->id, 'reason' => 'Novo GM']);
        $this->actingAs($player)->get('/admin')->assertOk();
    }

    public function test_add_rejects_unknown_accounts_existing_members_and_missing_worlds(): void
    {
        $this->member('gm', StaffRole::GameMaster);
        $this->account('semmundo');
        $this->actingAs($this->admin());

        $this->post('/admin/staff', ['account' => 'ninguem', 'role' => 'support', 'all_worlds' => '1'])
            ->assertSessionHasErrors(['account' => 'Conta não encontrada. Use o número, o nome ou o e-mail exatos da conta.']);
        $this->post('/admin/staff', ['account' => 'gm', 'role' => 'support', 'all_worlds' => '1'])
            ->assertSessionHasErrors(['account' => 'A conta gm já faz parte da equipe. Edite o cargo dela na lista.']);
        $this->post('/admin/staff', ['account' => 'semmundo', 'role' => 'support', 'all_worlds' => '0'])
            ->assertSessionHasErrors(['worlds' => 'Marque pelo menos um mundo, ou deixe "Todos os mundos" marcado.']);
        $this->post('/admin/staff', ['account' => 'semmundo', 'role' => 'support', 'all_worlds' => '0', 'worlds' => ['narnia']])
            ->assertSessionHasErrors('worlds.0');
        $this->assertSame(2, StaffMember::count());
    }

    public function test_update_changes_role_and_records_before_and_after(): void
    {
        $gm = $this->member('gm', StaffRole::GameMaster, ['auroria']);
        $this->actingAs($this->admin());

        $this->put("/admin/staff/{$gm->id}", ['role' => 'community_manager', 'all_worlds' => '1'])->assertRedirect(route('admin.staff'));

        $gm->refresh();
        $this->assertSame(StaffRole::CommunityManager, $gm->role);
        $this->assertNull($gm->worlds);
        $this->assertSame(
            ['from' => ['role' => 'gamemaster', 'worlds' => ['auroria']], 'to' => ['role' => 'community_manager', 'worlds' => null]],
            StaffAuditLog::where('action', 'staff.update')->sole()->data,
        );
    }

    public function test_remove_takes_panel_access_away_and_audits(): void
    {
        $gm = $this->member('gm', StaffRole::GameMaster);
        $this->actingAs($this->admin());

        $this->delete("/admin/staff/{$gm->id}", ['reason' => 'Saiu do projeto'])->assertRedirect(route('admin.staff'));

        $this->assertModelMissing($gm);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'staff.revoke', 'target_id' => $gm->account_id, 'reason' => 'Saiu do projeto']);
        $this->actingAs(Account::find($gm->account_id))->get('/admin')->assertForbidden();
    }

    public function test_nobody_changes_or_removes_themselves(): void
    {
        $admin = $this->admin();
        $self = $admin->staffMember;
        $this->actingAs($admin);

        $this->get("/admin/staff/{$self->id}/edit")->assertRedirect(route('admin.staff'));
        $this->put("/admin/staff/{$self->id}", ['role' => 'support', 'all_worlds' => '1'])->assertForbidden();
        $this->delete("/admin/staff/{$self->id}")->assertForbidden();

        $this->assertSame(StaffRole::Admin, $self->fresh()->role);
    }
}
