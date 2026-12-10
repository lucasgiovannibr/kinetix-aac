<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function staff(StaffRole $role = StaffRole::Support): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    public function test_only_roles_with_ticket_permission_get_in(): void
    {
        $ticket = Ticket::factory()->create();
        $nonStaff = $this->account('player');

        $this->actingAs($nonStaff)->get('/admin/tickets')->assertForbidden();
        $this->actingAs($this->staff(StaffRole::Support))->get("/admin/tickets/{$ticket->id}")->assertOk();
    }

    public function test_queue_defaults_to_waiting_tickets_oldest_first_and_searches(): void
    {
        $player = $this->account('Bobzinho');
        Ticket::factory()->create(['account_id' => $player->id, 'subject' => 'Espera curta', 'last_reply_at' => now()->subHour()]);
        Ticket::factory()->create(['subject' => 'Espera longa', 'last_reply_at' => now()->subDays(2)]);
        Ticket::factory()->create(['subject' => 'Ja Respondido', 'status' => 'answered']);
        $this->actingAs($this->staff());

        $this->get('/admin/tickets')->assertOk()
            ->assertSeeInOrder(['Espera longa', 'Espera curta'])->assertDontSee('Ja Respondido')->assertSee('Bobzinho');
        $this->get('/admin/tickets?status=')->assertSee('Ja Respondido');
        $this->get('/admin/tickets?status=&search=bobz')->assertSee('Espera curta')->assertDontSee('Espera longa');
        $this->get('/admin/tickets?status=&search=%23'.Ticket::where('subject', 'Ja Respondido')->value('id'))
            ->assertSee('Ja Respondido')->assertDontSee('Espera curta');
    }

    public function test_reply_is_signed_as_team_for_the_player_and_audited(): void
    {
        $player = $this->account('player');
        $ticket = Ticket::factory()->create(['account_id' => $player->id, 'last_reply_at' => now()->subDay()]);
        $staff = $this->staff();

        $this->actingAs($staff)->post("/admin/tickets/{$ticket->id}/reply", ['body' => 'Já resolvemos, confira no jogo.', 'then' => 'answered'])
            ->assertRedirect(route('admin.tickets.show', $ticket))->assertSessionHas('status', 'Resposta enviada.');

        $ticket->refresh();
        $this->assertSame('answered', $ticket->status);
        $this->assertTrue($ticket->last_reply_at->isToday());
        $this->assertDatabaseHas('ticket_messages', ['ticket_id' => $ticket->id, 'from_staff' => true, 'author' => 'staffer']);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'ticket.reply', 'account_id' => $staff->id, 'target_id' => $ticket->id]);

        $this->get("/admin/tickets/{$ticket->id}")->assertSee('(staffer)');
        $this->actingAs($player)->get("/account/tickets/{$ticket->id}")
            ->assertSee('Já resolvemos, confira no jogo.')->assertDontSee('(staffer)');
    }

    public function test_reply_can_close_and_requires_a_body(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs($this->staff());

        $this->post("/admin/tickets/{$ticket->id}/reply", ['body' => '', 'then' => 'answered'])->assertSessionHasErrors('body');
        $this->post("/admin/tickets/{$ticket->id}/reply", ['body' => 'Resolvido.', 'then' => 'closed'])->assertSessionHasNoErrors();

        $this->assertSame('closed', $ticket->fresh()->status);
    }

    public function test_closed_ticket_must_be_reopened_before_replying(): void
    {
        $ticket = Ticket::factory()->create(['status' => 'closed']);
        $this->actingAs($this->staff());

        $this->get("/admin/tickets/{$ticket->id}")->assertOk()
            ->assertSee('Para responder, reabra o ticket')->assertDontSee('Enviar resposta');
        $this->post("/admin/tickets/{$ticket->id}/reply", ['body' => 'Oi de novo.', 'then' => 'answered'])
            ->assertSessionHas('status', 'Este ticket está fechado. Reabra o ticket para responder.');

        $this->assertSame('closed', $ticket->fresh()->status);
        $this->assertDatabaseMissing('ticket_messages', ['ticket_id' => $ticket->id, 'body' => 'Oi de novo.']);
    }

    public function test_late_filter_lists_tickets_waiting_more_than_a_day(): void
    {
        Ticket::factory()->create(['subject' => 'Espera de dois dias', 'last_reply_at' => now()->subDays(2)]);
        Ticket::factory()->create(['subject' => 'Espera de uma hora', 'last_reply_at' => now()->subHour()]);
        Ticket::factory()->create(['subject' => 'Respondido antigo', 'status' => 'answered', 'last_reply_at' => now()->subDays(3)]);
        $this->actingAs($this->staff());

        $this->get('/admin/tickets?late=1')->assertOk()
            ->assertSee('Espera de dois dias')->assertDontSee('Espera de uma hora')->assertDontSee('Respondido antigo');
    }

    public function test_close_and_reopen_are_audited_once(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs($this->staff());

        $this->post("/admin/tickets/{$ticket->id}/status", ['status' => 'closed']);
        $this->post("/admin/tickets/{$ticket->id}/status", ['status' => 'closed']);
        $this->assertSame('closed', $ticket->fresh()->status);

        $this->post("/admin/tickets/{$ticket->id}/status", ['status' => 'open']);
        $this->assertSame('open', $ticket->fresh()->status);

        $this->assertSame(['ticket.close', 'ticket.reopen'], StaffAuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_staff_can_open_attachments_of_any_ticket_but_only_from_that_ticket(): void
    {
        Storage::fake('local');
        $ticket = Ticket::factory()->create();
        $other = Ticket::factory()->create();
        $path = UploadedFile::fake()->image('prova.png', 20, 20)->store("tickets/{$ticket->id}", 'local');
        $file = TicketAttachment::create(['ticket_message_id' => $ticket->messages()->value('id'), 'path' => $path, 'original_name' => 'prova.png', 'mime' => 'image/png', 'size' => 100]);
        $this->actingAs($this->staff());

        $this->get("/admin/tickets/{$ticket->id}/attachments/{$file->id}")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get("/admin/tickets/{$other->id}/attachments/{$file->id}")->assertNotFound();
    }
}
