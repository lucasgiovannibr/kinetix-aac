<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketReplyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
        $staff = $this->account('atendente');
        StaffMember::create(['account_id' => $staff->id, 'role' => StaffRole::Support]);
        $this->actingAs($staff);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    public function test_staff_creates_edits_and_deletes_replies_with_audit(): void
    {
        $this->post(route('admin.ticket-replies.store'), ['title' => 'Pedir tracert', 'category' => 'lag', 'body' => 'Olá, {jogador}! Envie um tracert.'])
            ->assertRedirect(route('admin.ticket-replies'));
        $reply = TicketReply::where('title', 'Pedir tracert')->sole();

        $this->put(route('admin.ticket-replies.update', $reply), ['title' => 'Pedir tracert', 'category' => '', 'body' => 'Olá! Texto novo.'])->assertSessionHasNoErrors();
        $this->assertNull($reply->fresh()->category);
        $this->assertSame('Olá, {jogador}! Envie um tracert.', StaffAuditLog::where('action', 'reply.update')->sole()->data['previous_text']);
        $this->get(route('admin.ticket-replies', ['edit' => $reply->id]))->assertOk()->assertSee('Olá! Texto novo.');

        $this->delete(route('admin.ticket-replies.destroy', $reply))->assertRedirect();
        $this->assertModelMissing($reply);
        $this->assertSame('Olá! Texto novo.', StaffAuditLog::where('action', 'reply.delete')->sole()->data['text']);
    }

    public function test_unknown_placeholder_and_repeated_name_are_refused(): void
    {
        $this->post(route('admin.ticket-replies.store'), ['title' => 'Saudação', 'body' => 'Olá, {nome}!'])->assertSessionHasErrors(['title', 'body']);
    }

    public function test_player_cannot_open_or_change_the_replies(): void
    {
        $this->actingAs($this->account('jogador'));

        $this->get(route('admin.ticket-replies'))->assertForbidden();
        $this->delete(route('admin.ticket-replies.destroy', TicketReply::first()))->assertForbidden();
    }

    public function test_ticket_puts_its_category_first_then_the_most_used_and_fills_the_data(): void
    {
        TicketReply::query()->delete();
        foreach (range(1, 6) as $i) {
            TicketReply::create(['title' => "Geral {$i}", 'body' => 'Texto geral', 'uses' => $i]);
        }
        TicketReply::create(['title' => 'Do lag', 'body' => '{jogador} / {personagem} / {ticket} / {assunto}', 'category' => 'lag']);
        TicketReply::create(['title' => 'Da doação', 'body' => 'Texto da doação', 'category' => 'payment', 'uses' => 99]);
        $ticket = Ticket::factory()->create(['account_id' => $this->account('Bobzinho')->id, 'category' => 'lag', 'character_name' => 'Sir Bob', 'subject' => 'Travando']);

        $groups = TicketReply::forTicket($ticket);

        $this->assertSame(['Do lag', 'Geral 6', 'Geral 5', 'Geral 4', 'Geral 3', 'Geral 2'], $groups['shortcuts']->pluck('title')->all());
        $this->assertSame(['Da doação', 'Geral 1'], $groups['others']->pluck('title')->all());
        $this->get(route('admin.tickets.show', $ticket))->assertOk()->assertSee("Bobzinho / Sir Bob / #{$ticket->id} / Travando")->assertSee('Da doação');
    }

    public function test_sent_answer_counts_the_use_but_an_internal_note_does_not(): void
    {
        $reply = TicketReply::firstOrFail();
        $ticket = Ticket::factory()->create();

        $this->post(route('admin.tickets.reply', $ticket), ['body' => 'Só para a equipe', 'then' => 'note', 'reply_id' => $reply->id]);
        $this->assertSame(0, $reply->fresh()->uses);

        $this->post(route('admin.tickets.reply', $ticket), ['body' => 'Olá!', 'then' => 'answered', 'reply_id' => $reply->id])->assertSessionHasNoErrors();
        $this->assertSame(1, $reply->fresh()->uses);
        $this->assertNotNull($reply->fresh()->last_used_at);
    }
}
