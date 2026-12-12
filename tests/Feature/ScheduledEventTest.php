<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ScheduledEvent;
use App\Models\SiteNotice;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\WorldSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScheduledEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null, 'ot.client.events_json' => null, 'ot.events.recurring' => [],
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria'], ['id' => 2, 'slug' => 'belaria', 'name' => 'Belaria']],
        ]);
        $this->travelTo(Carbon::parse('2026-12-10 12:00'));
    }

    private function staff(StaffRole $role): Account
    {
        $account = Account::create(['name' => $role->value, 'email' => "{$role->value}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    /** @param  array<string, mixed>  $extra */
    private function event(array $extra = []): ScheduledEvent
    {
        return ScheduledEvent::create($extra + [
            'title' => 'Atualização do mapa', 'type' => 'maintenance', 'starts_at' => '2026-12-12 06:00', 'ends_at' => '2026-12-12 07:00', 'notice_hours' => 24,
        ]);
    }

    public function test_staff_schedules_edits_ends_and_deletes(): void
    {
        $this->actingAs($this->staff(StaffRole::CommunityManager));
        $form = ['title' => 'XP em dobro', 'type' => 'bonus', 'world_id' => '2', 'starts_at' => '2026-12-10T13:00', 'ends_at' => '2026-12-11T13:00', 'notice_hours' => ''];

        $this->post(route('admin.schedule.store'), $form)->assertSessionHasNoErrors()->assertRedirect(route('admin.schedule'));
        $event = ScheduledEvent::sole();
        $this->assertSame([2, null], [$event->world_id, $event->notice_hours]);

        $this->post(route('admin.schedule.end', $event))->assertForbidden();
        $this->put(route('admin.schedule.update', $event), ['starts_at' => '2026-12-10T11:00', 'world_id' => ''] + $form)->assertSessionHasNoErrors();
        $this->get(route('admin.schedule', ['edit' => $event->id]))->assertOk()->assertSee('value="2026-12-10T11:00"', false);
        $this->post(route('admin.schedule.end', $event))->assertRedirect();
        $this->assertSame('ended', $event->fresh()->state());
        $this->get(route('admin.schedule', ['copy' => $event->id]))->assertOk()->assertSee('value="XP em dobro"', false)->assertDontSee('value="2026-12-10T11:00"', false);

        $this->delete(route('admin.schedule.destroy', $event));
        $this->assertModelMissing($event);
        $this->assertSame(4, StaffAuditLog::where('action', 'like', 'schedule.%')->count());
    }

    public function test_refuses_bad_dates_and_staff_without_permission(): void
    {
        $this->actingAs($this->staff(StaffRole::CommunityManager));
        $form = ['title' => 'Evento', 'type' => 'bonus', 'starts_at' => '2026-12-12T06:00', 'ends_at' => '2026-12-12T05:00'];
        $this->post(route('admin.schedule.store'), $form)->assertSessionHasErrors('ends_at');
        $this->post(route('admin.schedule.store'), ['starts_at' => '2026-12-01T06:00', 'ends_at' => '2026-12-02T06:00', 'world_id' => 9] + $form)->assertSessionHasErrors(['ends_at', 'world_id']);

        $this->actingAs($this->staff(StaffRole::Support))->get(route('admin.schedule'))->assertForbidden();
        $this->assertSame(0, ScheduledEvent::count());
    }

    public function test_calendar_lists_the_event_with_its_time_and_not_on_the_day_after_midnight(): void
    {
        $this->event(['title' => 'Invasão', 'type' => 'boss', 'world_id' => 2, 'starts_at' => '2026-12-12 20:00', 'ends_at' => '2026-12-14 00:00']);

        $html = $this->get(route('events', ['month' => '2026-12']))->assertOk()->assertSee('Próximos eventos')->assertSee('20:00 Invasão (Belaria)')->getContent();
        $this->assertSame(2, preg_match_all('/ev-item ev-boss/', $html));

        $this->travelTo(Carbon::parse('2026-12-20'));
        $this->get(route('events'))->assertDontSee('Próximos eventos')->assertSee('Invasão');
    }

    public function test_maintenance_notice_follows_the_schedule(): void
    {
        $event = $this->event();
        $this->assertSame([], ScheduledEvent::notices());

        $this->travelTo(Carbon::parse('2026-12-11 06:00'));
        $this->get('/news')->assertSee('Manutenção marcada para 12/12 às 06:00: Atualização do mapa. Volta prevista: 07:00.');
        $before = ScheduledEvent::notices()[0]['key'];
        $this->withUnencryptedCookie(SiteNotice::DISMISS_COOKIE, $before)->get('/news')->assertDontSee('Manutenção marcada');

        $this->travelTo(Carbon::parse('2026-12-12 06:30'));
        $this->withUnencryptedCookie(SiteNotice::DISMISS_COOKIE, $before)->get('/news')->assertSee('Manutenção em andamento: Atualização do mapa. Volta prevista: 07:00.');
        $this->assertFalse(ScheduledEvent::notices()[0]['dismissible']);

        $event->update(['ends_at' => now()]);
        $this->assertSame([], ScheduledEvent::notices());
    }

    public function test_world_down_during_maintenance_only_alerts_after_the_planned_end(): void
    {
        config(['ot.alerts.discord_webhook' => 'https://discord.test/webhook']);
        Http::fake(['discord.test/*' => Http::response('', 204)]);
        $this->event(['world_id' => 1]);
        $down = function (string $time) {
            $this->travelTo(Carbon::parse("2026-12-12 {$time}"));
            foreach ([1, 2] as $world) {
                foreach ([5, 0] as $ago) {
                    WorldSnapshot::create(['world_id' => $world, 'up' => false, 'online' => 0, 'taken_at' => now()->subMinutes($ago)]);
                }
            }
            $this->artisan('ot:discord-alerts')->assertSuccessful();
        };

        $down('06:30');
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['embeds'][0]['title'] === 'Belaria está fora do ar');

        $down('07:05');
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => $r['embeds'][0]['title'] === 'Auroria está fora do ar');
    }

    public function test_game_client_receives_the_schedule(): void
    {
        $event = $this->event(['description' => 'Mapa novo']);

        $this->postJson('/api/login', ['type' => 'eventschedule'])->assertOk()
            ->assertJsonPath('eventlist.0.name', 'Atualização do mapa')
            ->assertJsonPath('eventlist.0.startdate', $event->starts_at->timestamp)
            ->assertJsonPath('eventlist.0.description', '12/12 06:00 - 12/12 07:00. Mapa novo');
    }
}
