<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\Changelog;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminChangelogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function staff(StaffRole $role = StaffRole::CommunityManager): Account
    {
        $account = Account::create(['name' => 'staffer', 'email' => 'staffer@example.com', 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    /** @return array<string, string> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'server', 'version' => '14.7', 'entries' => "  Primeira alteração.  \n\n\nSegunda alteração.\n",
            'status' => 'published', 'published_at' => '',
        ], $overrides);
    }

    public function test_role_without_news_permission_is_forbidden(): void
    {
        $release = Changelog::factory()->create();
        $this->actingAs($this->staff(StaffRole::GameMaster));

        $this->get(route('admin.changelog'))->assertForbidden();
        $this->post(route('admin.changelog.store'), $this->payload())->assertForbidden();
        $this->delete(route('admin.changelog.destroy', $release))->assertForbidden();
        $this->assertDatabaseHas('changelogs', ['id' => $release->id]);
    }

    public function test_list_filters_by_type(): void
    {
        Changelog::factory()->client()->create(['version' => 'v4.070']);
        Changelog::factory()->draft()->create(['version' => 'v14.8']);
        $this->actingAs($this->staff());

        $this->get(route('admin.changelog'))->assertOk()->assertSee('v4.070')->assertSee('v14.8')->assertSee('Rascunho');
        $this->get(route('admin.changelog', ['type' => 'client']))->assertOk()->assertSee('v4.070')->assertDontSee('v14.8');
    }

    public function test_create_normalizes_version_and_changes_publishes_now_and_audits(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $this->actingAs($this->staff());

        $this->post(route('admin.changelog.store'), $this->payload())->assertRedirect()->assertSessionHasNoErrors();

        $release = Changelog::sole();
        $this->assertSame('v14.7', $release->version);
        $this->assertSame(['Primeira alteração.', 'Segunda alteração.'], $release->items());
        $this->assertSame("Primeira alteração.\nSegunda alteração.", $release->entries);
        $this->assertTrue($release->published_at->equalTo(now()));
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'changelog.create', 'target_id' => $release->id]);
    }

    public function test_draft_has_no_date_and_does_not_show_on_site(): void
    {
        $this->actingAs($this->staff());

        $this->post(route('admin.changelog.store'), $this->payload(['status' => 'draft', 'published_at' => '2026-12-01T10:00']))->assertSessionHasNoErrors();

        $this->assertNull(Changelog::sole()->published_at);
        $this->get(route('changelog'))->assertOk()->assertDontSee('v14.7');
    }

    public function test_version_must_be_unique_per_type(): void
    {
        Changelog::factory()->create(['type' => 'server', 'version' => 'v14.7']);
        $this->actingAs($this->staff());

        $this->post(route('admin.changelog.store'), $this->payload())->assertSessionHasErrors(['version' => 'Já existe essa versão nesta categoria.']);
        $this->post(route('admin.changelog.store'), $this->payload(['type' => 'client']))->assertSessionHasNoErrors();
        $this->assertSame(2, Changelog::count());
    }

    public function test_update_and_delete(): void
    {
        $release = Changelog::factory()->create(['version' => 'v14.7']);
        $this->actingAs($this->staff());

        $this->put(route('admin.changelog.update', $release), $this->payload(['entries' => 'Texto novo.']))->assertSessionHasNoErrors();
        $this->assertSame('Texto novo.', $release->fresh()->entries);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'changelog.update', 'target_id' => $release->id]);

        $this->delete(route('admin.changelog.destroy', $release))->assertRedirect(route('admin.changelog'));
        $this->assertDatabaseMissing('changelogs', ['id' => $release->id]);
        $this->assertSame(1, StaffAuditLog::where('action', 'changelog.delete')->count());
    }
}
