<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ClientCrashReport;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Relatório de erro enviado pelo client: envio, painel e limpeza. */
class CrashReportTest extends TestCase
{
    use RefreshDatabase;

    private const MINIMAL = "app name: OTClient\napp version: 4.0\nexception: Access violation (0xC0000005)\noperating system: Windows 11";

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function body(array $data = []): array
    {
        return $data + ['Type' => 'crashReport', 'FullReport' => true, 'MinimalInformation' => self::MINIMAL,
            'Comment' => 'Abri o mapa da Cyclopédia', 'Character' => 'Sir Test', 'Report' => "backtrace:\n 0: otclient.exe(draw)"];
    }

    public function test_full_report_is_saved_as_the_client_sends_it(): void
    {
        // O OTClient rotula o JSON como formulário.
        $response = $this->call('POST', '/api/crashreport', server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], content: json_encode($this->body()));

        $response->assertOk()->assertExactJson(['Success' => true]);
        $this->assertSame((string) strlen($response->getContent()), $response->headers->get('Content-Length'));
        $report = ClientCrashReport::sole();
        $this->assertTrue($report->full);
        $this->assertSame('Access violation (0xC0000005)', $report->exception);
        $this->assertSame('4.0', $report->app_version);
        $this->assertSame('Windows 11', $report->operating_system);
        $this->assertSame('Abri o mapa da Cyclopédia', $report->comment);
        $this->assertSame('Sir Test', $report->character_name);
    }

    public function test_cancelled_report_keeps_only_the_minimum_even_when_more_is_sent(): void
    {
        $this->postJson('/api/crashreport', $this->body(['FullReport' => false]))->assertOk();

        $report = ClientCrashReport::sole();
        $this->assertSame([null, null, null], [$report->comment, $report->character_name, $report->report]);
        $this->assertSame(self::MINIMAL, $report->minimal);
    }

    public function test_invalid_reports_are_refused_and_the_route_has_a_limit(): void
    {
        $this->freezeTime();
        $this->postJson('/api/crashreport', [])->assertStatus(422);
        $this->postJson('/api/crashreport', $this->body(['Report' => str_repeat('a', 200001)]))->assertStatus(422);
        $this->assertSame(0, ClientCrashReport::count());
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('/api/crashreport', $this->body())->assertOk();
        }
        $this->postJson('/api/crashreport', $this->body())->assertTooManyRequests();
    }

    public function test_staff_reads_and_deletes_reports(): void
    {
        $this->postJson('/api/crashreport', $this->body(['Comment' => '<script>x</script>']))->assertOk();
        $report = ClientCrashReport::sole();

        $this->get('/admin/crash-reports')->assertRedirect();
        $player = $this->account('player');
        $this->assertFalse($this->actingAs($player)->get('/admin/crash-reports')->isOk());

        $staff = $this->account('staffer');
        StaffMember::create(['account_id' => $staff->id, 'role' => StaffRole::Support]);
        $this->actingAs($staff)->get('/admin/crash-reports')->assertOk()->assertSee('Erros do client')->assertSee('Access violation');
        $this->get("/admin/crash-reports/{$report->id}")->assertOk()->assertSee('otclient.exe(draw)')->assertSee('Sir Test')->assertDontSee('<script>x</script>', false);
        $this->delete("/admin/crash-reports/{$report->id}")->assertRedirect('/admin/crash-reports');
        $this->assertSame(0, ClientCrashReport::count());
        $this->get('/admin/crash-reports')->assertSee('Nenhum relatório de erro.');
    }

    public function test_old_reports_are_pruned(): void
    {
        ClientCrashReport::create(['minimal' => 'old'])->forceFill(['created_at' => now()->subDays(100)])->save();
        ClientCrashReport::create(['minimal' => 'new']);

        config(['ot.crash_reports.days' => 0]);
        $this->artisan('ot:prune-crash-reports')->assertSuccessful();
        $this->assertSame(2, ClientCrashReport::count());
        config(['ot.crash_reports.days' => 90]);
        $this->artisan('ot:prune-crash-reports')->assertSuccessful();
        $this->assertSame('new', ClientCrashReport::sole()->minimal);
    }
}
