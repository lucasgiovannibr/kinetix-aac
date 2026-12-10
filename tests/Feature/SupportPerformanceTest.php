<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
        $this->travelTo(now()->setTime(12, 0));
    }

    private function staff(string $name, StaffRole $role): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function ticket(string $priority, int $hoursAgo, array $extra = []): Ticket
    {
        return Ticket::create($extra + [
            'account_id' => 99, 'category' => 'account', 'subject' => "Ticket {$priority}", 'status' => 'answered',
            'priority' => $priority, 'created_at' => now()->subHours($hoursAgo), 'last_reply_at' => now()->subHours($hoursAgo),
        ]);
    }

    private function reply(Ticket $ticket, string $author, int $minutesAfter, bool $internal = false): void
    {
        $ticket->messages()->create(['from_staff' => true, 'internal' => $internal, 'author' => $author, 'body' => 'Olá',
            'created_at' => $ticket->created_at->copy()->addMinutes($minutesAfter)]);
    }

    private function log(Account $staff, string $action, Ticket $ticket): void
    {
        StaffAuditLog::create(['account_id' => $staff->id, 'action' => $action, 'target_type' => 'ticket', 'target_id' => $ticket->id,
            'created_at' => now()->subDay()]);
    }

    public function test_measures_first_response_deadlines_ratings_and_each_person(): void
    {
        $ana = $this->staff('ana', StaffRole::Support);
        $bob = $this->staff('bob', StaffRole::GameMaster);
        $this->staff('chefe', StaffRole::CommunityManager);

        $fast = $this->ticket('high', 48, ['rating' => 5, 'rated_at' => now()->subDay()]);
        $this->reply($fast, 'Sistema', 1);
        $this->reply($fast, 'bob', 5, internal: true);
        $this->reply($fast, 'ana', 60);

        $slow = $this->ticket('normal', 72, ['rating' => 1, 'rating_comment' => 'Demorou demais', 'rated_at' => now()->subHours(2)]);
        $this->reply($slow, 'bob', 30 * 60);

        $this->ticket('normal', 5, ['status' => 'open']);
        $this->ticket('normal', 40 * 24);
        $this->ticket('normal', 10, ['merged_into_id' => $fast->id]);

        $this->log($ana, 'ticket.reply', $fast);
        $this->log($bob, 'ticket.reply', $slow);
        $this->log($bob, 'ticket.close', $slow);

        $response = $this->actingAs(Account::where('name', 'chefe')->sole())->get(route('admin.support.performance'))->assertOk()
            ->assertSee('Demorou demais');
        $stats = $response->viewData('stats');

        $this->assertSame([3, 2, 930, 50, 3.0, 2], [$stats['opened'], $stats['answered'], $stats['firstResponse'], $stats['onTime'], $stats['rating'], $stats['ratings']]);
        $people = collect($stats['people'])->keyBy('name');
        $this->assertSame([1, 1, 0, 1, 60, 5.0], [$people['ana']['replies'], $people['ana']['tickets'], $people['ana']['closed'], $people['ana']['first'], $people['ana']['firstResponse'], $people['ana']['rating']]);
        $this->assertSame([1, 1, 1800, 1.0], [$people['bob']['closed'], $people['bob']['first'], $people['bob']['firstResponse'], $people['bob']['rating']]);
        $this->assertSame(0, $people['chefe']['replies']);
        $this->assertSame('bob', $stats['lowRatings'][0]['by']);

        $this->assertSame(4, $this->get(route('admin.support.performance', ['days' => 90]))->viewData('stats')['opened']);
    }

    public function test_only_who_sees_the_audit_log_opens_the_page(): void
    {
        $this->actingAs($this->staff('ana', StaffRole::Support))->get(route('admin.support.performance'))->assertForbidden();
    }
}
