<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminPollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
        Carbon::setTestNow('2026-12-10 12:00:00');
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
            'title' => 'Taxa do market', 'description' => '', 'options' => "Manter 2%\n\n  Subir para 5%  \nTirar a taxa",
            'starts_at' => '', 'ends_at' => '2026-12-17T12:00', 'min_level' => '50',
        ], $overrides);
    }

    private function vote(Poll $poll, int $optionIndex, int $accountId): void
    {
        PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $poll->options[$optionIndex]->id, 'account_id' => $accountId]);
    }

    public function test_role_without_poll_permission_is_forbidden(): void
    {
        $poll = Poll::factory()->withOptions()->create();
        $this->actingAs($this->staff(StaffRole::GameMaster));

        $this->get('/admin/polls')->assertForbidden();
        $this->post('/admin/polls', $this->payload())->assertForbidden();
        $this->post("/admin/polls/{$poll->id}/close")->assertForbidden();
        $this->delete("/admin/polls/{$poll->id}")->assertForbidden();
        $this->assertModelExists($poll);
    }

    public function test_list_filters_by_status(): void
    {
        Poll::factory()->create(['title' => 'Enquete Aberta']);
        Poll::factory()->closed()->create(['title' => 'Enquete Velha']);
        Poll::factory()->scheduled()->create(['title' => 'Enquete Futura']);
        $this->actingAs($this->staff());

        $this->get('/admin/polls')->assertOk()->assertSee('Enquete Aberta')->assertSee('Enquete Velha')->assertSee('Enquete Futura');
        $this->get('/admin/polls?status=open')->assertOk()->assertSee('Enquete Aberta')->assertDontSee('Enquete Velha')->assertDontSee('Enquete Futura');
        $this->get('/admin/polls?status=scheduled')->assertOk()->assertSee('Enquete Futura')->assertDontSee('Enquete Aberta');
    }

    public function test_create_starts_now_with_one_option_per_line_and_audits(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->post('/admin/polls', $this->payload())
            ->assertRedirect()->assertSessionHas('status', 'Enquete criada.');

        $poll = Poll::sole();
        $this->assertSame(['Manter 2%', 'Subir para 5%', 'Tirar a taxa'], $poll->options->pluck('text')->all());
        $this->assertTrue($poll->starts_at->equalTo(now()));
        $this->assertSame(50, $poll->min_level);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'poll.create', 'account_id' => $staff->id, 'target_id' => $poll->id]);
        $this->get('/polls')->assertSee('Taxa do market');
    }

    public function test_validation_of_options_and_dates(): void
    {
        $this->actingAs($this->staff());

        $this->post('/admin/polls', $this->payload(['options' => "Só uma\n\n"]))
            ->assertSessionHasErrors(['options' => 'Escreva pelo menos 2 opções, uma por linha.']);
        $this->post('/admin/polls', $this->payload(['options' => "Sim\nsim"]))
            ->assertSessionHasErrors(['options' => 'Há opções repetidas.']);
        $this->post('/admin/polls', $this->payload(['options' => implode("\n", range(1, 11))]))
            ->assertSessionHasErrors(['options' => 'Use no máximo 10 opções.']);
        $this->post('/admin/polls', $this->payload(['starts_at' => '2026-12-20T10:00', 'ends_at' => '2026-12-19T10:00']))
            ->assertSessionHasErrors(['ends_at' => 'O fim precisa ser depois do início.']);
        $this->assertDatabaseCount('polls', 0);
    }

    public function test_results_page_shows_votes_per_option(): void
    {
        $poll = Poll::factory()->withOptions(['Sim', 'Não'])->create();
        $this->vote($poll, 0, 101);
        $this->vote($poll, 0, 102);
        $this->vote($poll, 1, 103);
        $this->actingAs($this->staff());

        $this->get("/admin/polls/{$poll->id}")->assertOk()
            ->assertSee('2 (66,7%)')->assertSee('1 (33,3%)');
    }

    public function test_options_are_replaced_before_votes_and_locked_after(): void
    {
        $poll = Poll::factory()->withOptions(['A', 'B'])->create(['title' => 'Antes']);
        $this->actingAs($this->staff());

        $this->put("/admin/polls/{$poll->id}", $this->payload(['title' => 'Depois', 'options' => "A\nB\nC"]))->assertSessionHasNoErrors();
        $this->assertSame(['A', 'B', 'C'], $poll->fresh()->options->pluck('text')->all());
        $changed = StaffAuditLog::where('action', 'poll.update')->sole()->data['changed'];
        $this->assertContains('title', $changed);
        $this->assertContains('options', $changed);

        $this->vote($poll->fresh(), 0, 101);
        $this->get("/admin/polls/{$poll->id}/edit")->assertOk()->assertSee('as opções não podem mais mudar');
        $this->put("/admin/polls/{$poll->id}", $this->payload(['options' => 'X']))
            ->assertSessionHasErrors(['options' => 'A enquete já tem votos: as opções não podem mais mudar.']);

        $withoutOptions = $this->payload(['title' => 'Título corrigido']);
        unset($withoutOptions['options']);
        $this->put("/admin/polls/{$poll->id}", $withoutOptions)->assertSessionHasNoErrors();
        $this->assertSame('Título corrigido', $poll->fresh()->title);
        $this->assertSame(1, PollVote::where('poll_id', $poll->id)->count());
    }

    public function test_close_ends_an_open_poll_only(): void
    {
        $open = Poll::factory()->withOptions()->create();
        $scheduled = Poll::factory()->withOptions()->scheduled()->create();
        $this->actingAs($this->staff());

        $this->post("/admin/polls/{$open->id}/close")->assertRedirect(route('admin.polls.show', $open));
        $this->assertTrue($open->fresh()->ends_at->equalTo(now()));
        $this->assertSame('closed', $open->fresh()->status());
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'poll.close', 'target_id' => $open->id]);

        $this->post("/admin/polls/{$scheduled->id}/close");
        $this->assertSame('scheduled', $scheduled->fresh()->status());
    }

    public function test_delete_removes_poll_with_votes_and_audits_the_result(): void
    {
        $poll = Poll::factory()->withOptions(['Sim', 'Não'])->create(['title' => 'Vai Sumir']);
        $this->vote($poll, 1, 101);
        $this->actingAs($this->staff());

        $this->delete("/admin/polls/{$poll->id}")->assertRedirect(route('admin.polls'));

        $this->assertModelMissing($poll);
        $this->assertDatabaseCount('poll_votes', 0);
        $log = StaffAuditLog::where('action', 'poll.delete')->sole();
        $this->assertSame('Vai Sumir', $log->target_label);
        $this->assertSame(1, $log->data['votes']);
    }
}
