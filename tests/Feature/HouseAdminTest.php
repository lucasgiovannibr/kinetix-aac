<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HouseAdminTest extends TestCase
{
    use RefreshDatabase;

    private string $configPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configPath = tempnam(sys_get_temp_dir(), 'canary');
        $this->writeConfig('true');
        config([
            'ot.admin.require_two_factor' => false,
            'ot.worlds.list' => [['slug' => 'main', 'name' => 'Lobera', 'canary_config' => $this->configPath]],
        ]);
        DB::connection('canary')->table('towns')->insert(['id' => 8, 'name' => 'Thais', 'posx' => 100, 'posy' => 100, 'posz' => 7]);
    }

    protected function tearDown(): void
    {
        @unlink($this->configPath);
        parent::tearDown();
    }

    private function writeConfig(string $transferOnRestart): void
    {
        file_put_contents($this->configPath, "worldType = \"pvp\"\nhouseLoseAfterInactivity = 30\nhouseRentPeriod = \"monthly\"\ntogglehouseTransferOnRestart = {$transferOnRestart}\n");
    }

    private function account(string $name, ?StaffRole $role = null): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        if ($role) {
            StaffMember::create(['account_id' => $account->id, 'role' => $role]);
        }

        return $account;
    }

    private function player(Account $account, string $name, int $lastLogin): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $account->id, 'level' => 150, 'vocation' => 4, 'deletion' => 0, 'conditions' => '', 'lastlogin' => $lastLogin,
        ]);
    }

    /** @param  array<string, mixed>  $extra */
    private function house(int $id, string $name, int $owner = 0, array $extra = []): void
    {
        DB::connection('canary')->table('houses')->insert($extra + [
            'id' => $id, 'name' => $name, 'owner' => $owner, 'new_owner' => -1, 'paid' => $owner ? time() + 86400 * 20 : 0, 'warnings' => 0,
            'rent' => 50000, 'town_id' => 8, 'size' => 40, 'beds' => 1, 'state' => $owner ? 2 : 0,
        ]);
    }

    public function test_list_shows_owners_filters_and_inactive_owners(): void
    {
        $owner = $this->player($this->account('owner'), 'Sir Owner', time() - 86400);
        $sleepy = $this->player($this->account('sleepy'), 'Sleepy Owner', time() - 86400 * 27);
        $this->house(1, 'Harbour Place 1', $owner, ['warnings' => 2]);
        $this->house(2, 'Old Lighthouse', $sleepy);
        $this->house(3, 'Empty Flat', 0, ['bidder' => $owner, 'bidder_name' => 'Sir Owner', 'highest_bid' => 90000, 'bid_end_date' => time() + 3600]);

        $this->actingAs($this->account('gm', StaffRole::GameMaster));

        $this->get(route('admin.houses'))->assertOk()->assertSee('Harbour Place 1')->assertSee('Sir Owner')->assertSee('Thais')->assertSee('2 aviso(s) de atraso');
        $this->get(route('admin.houses', ['filter' => 'warnings']))->assertSee('Harbour Place 1')->assertDontSee('Old Lighthouse');
        $this->get(route('admin.houses', ['filter' => 'auction']))->assertSee('Empty Flat')->assertSee('Lance de Sir Owner')->assertDontSee('Harbour Place 1');
        $this->get(route('admin.houses', ['filter' => 'inactive']))->assertSee('Old Lighthouse')->assertSee('Perde em 3 dia(s)')->assertDontSee('Harbour Place 1');
        $this->get(route('admin.houses', ['search' => 'sleepy']))->assertSee('Old Lighthouse')->assertDontSee('Empty Flat');
    }

    public function test_game_master_marks_eviction_and_transfer_for_the_next_restart(): void
    {
        $owner = $this->player($this->account('owner'), 'Sir Owner', time());
        $buyer = $this->player($this->account('buyer'), 'New Owner', time());
        $busy = $this->player($this->account('busy'), 'Busy Owner', time());
        $this->house(1, 'Harbour Place 1', $owner);
        $this->house(2, 'Other House', $busy);
        $this->actingAs($this->account('gm', StaffRole::GameMaster));

        $this->post(route('admin.houses.transfer', 1), ['character' => 'busy owner', 'reason' => 'Compra combinada'])
            ->assertSessionHasErrors(['character' => 'Busy Owner já tem (ou vai receber) a casa Other House.']);
        $this->post(route('admin.houses.transfer', 1), ['character' => 'new owner', 'reason' => 'Compra combinada no ticket 12'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame($buyer, (int) DB::connection('canary')->table('houses')->where('id', 1)->value('new_owner'));
        $this->assertSame($owner, (int) DB::connection('canary')->table('houses')->where('id', 1)->value('owner'));
        $this->get(route('admin.houses.show', 1))->assertOk()->assertSee('Transferência marcada')->assertSee('A casa passa para New Owner')
            ->assertSee('Compra combinada no ticket 12');

        $this->post(route('admin.houses.evict', 1), ['reason' => 'Trapando jogadores'])->assertSessionHasErrors('house');
        $this->post(route('admin.houses.cancel', 1))->assertSessionHas('status');
        $this->post(route('admin.houses.evict', 1), ['reason' => 'Trapando jogadores'])->assertSessionHas('status');
        $this->assertSame(0, (int) DB::connection('canary')->table('houses')->where('id', 1)->value('new_owner'));

        $this->assertSame(['house.transfer', 'house.cancel', 'house.evict'], StaffAuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_support_only_views_the_house(): void
    {
        $this->house(1, 'Harbour Place 1', $this->player($this->account('owner'), 'Sir Owner', time()));

        $this->actingAs($this->account('support', StaffRole::Support));
        $this->get(route('admin.houses.show', 1))->assertOk()->assertSee('Sir Owner')->assertDontSee('Marcar despejo');
        $this->post(route('admin.houses.evict', 1), ['reason' => 'Trapando jogadores'])->assertForbidden();
    }

    public function test_changes_are_off_without_transfer_on_restart(): void
    {
        $this->house(1, 'Harbour Place 1', $this->player($this->account('owner'), 'Sir Owner', time()));
        $this->writeConfig('false');

        $this->actingAs($this->account('gm', StaffRole::GameMaster));
        $this->get(route('admin.houses'))->assertSee('Mudar casas pelo painel está desligado');
        $this->post(route('admin.houses.evict', 1), ['reason' => 'Trapando jogadores'])->assertForbidden();
        $this->assertSame(-1, (int) DB::connection('canary')->table('houses')->where('id', 1)->value('new_owner'));
    }
}
