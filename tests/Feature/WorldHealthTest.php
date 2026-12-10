<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffMember;
use App\Models\WorldSnapshot;
use App\Support\WorldHealth;
use App\Support\Worlds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorldHealthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            // Porta fechada: o teste de conexão falha na hora, sem depender de servidor de jogo.
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria', 'game_host' => '127.0.0.1', 'game_port' => 1]],
        ]);
        $this->travelTo(now()->setTime(12, 2));
    }

    private function snapshot(int $minutesAgo, bool $up, int $online = 0): void
    {
        WorldSnapshot::create(['world_id' => 1, 'up' => $up, 'online' => $online, 'taken_at' => now()->subMinutes($minutesAgo)->startOfMinute()]);
    }

    private function staff(): Account
    {
        $account = Account::create(['name' => 'staffer', 'email' => 'staffer@example.com', 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $account->id, 'role' => StaffRole::Support]);

        return $account;
    }

    public function test_snapshot_command_records_each_world_and_prunes_old_ones(): void
    {
        $this->snapshot(60 * 24 * (WorldHealth::KEEP_DAYS + 1), true, 5);
        DB::connection('canary')->table('players_online')->insert(['player_id' => 1]);

        $this->artisan('ot:snapshot-worlds')->assertSuccessful();

        $snapshot = WorldSnapshot::sole();
        $this->assertFalse($snapshot->up);
        $this->assertSame(0, $snapshot->online);
        $this->assertTrue($snapshot->taken_at->eq(now()->startOfMinute()));
    }

    public function test_summary_finds_peak_average_uptime_and_outages(): void
    {
        $this->snapshot(30, true, 100);
        $this->snapshot(25, false);
        $this->snapshot(20, false);
        $this->snapshot(15, true, 40);
        $this->snapshot(10, true, 60);

        $world = Worlds::default();
        $summary = WorldHealth::summary($world);

        $this->assertSame(100, $summary['peak']->online);
        $this->assertSame(40, $summary['average']);
        $this->assertEquals(60.0, $summary['uptime']);
        $this->assertNull($summary['downSince']);

        $outage = WorldHealth::outages($world)->sole();
        $this->assertSame('11:37', $outage['start']->format('H:i'));
        $this->assertSame('11:47', $outage['end']->format('H:i'));
        $this->assertSame(10, $outage['minutes']);
        $this->assertSame(100, collect(WorldHealth::hourly($world))->firstWhere('label', now()->format('d/m').' 11h')['value']);
    }

    public function test_world_counts_as_down_only_after_two_failed_snapshots_in_a_row(): void
    {
        $this->snapshot(10, true, 50);
        $this->snapshot(5, false);
        $this->assertCount(0, WorldHealth::down());

        $this->snapshot(0, false);
        $this->assertSame('11:57', WorldHealth::down()->sole()['since']->format('H:i'));

        $this->actingAs($this->staff())->get(route('admin.dashboard'))->assertOk()->assertSee('Auroria fora do ar desde');
    }

    public function test_stale_snapshots_do_not_claim_the_world_is_down(): void
    {
        $this->snapshot(40, false);
        $this->snapshot(35, false);

        $this->assertNull(WorldHealth::downSince(Worlds::default()));
        $this->actingAs($this->staff())->get(route('admin.worlds'))->assertOk()->assertSee('Retratos parados');
    }

    public function test_health_page_shows_charts_and_outages(): void
    {
        $this->snapshot(20, false);
        $this->snapshot(15, true, 42);

        $this->actingAs($this->staff())->get(route('admin.worlds'))->assertOk()
            ->assertSee('Online por hora (24 h)')->assertSee('Pico da semana')
            ->assertSeeInOrder(['Quedas (30 dias)', '11:42', '11:47', '5 min']);
    }
}
