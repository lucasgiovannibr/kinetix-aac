<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class TicketLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function account(string $name = 'tester'): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function player(Account $account, string $name): void
    {
        DB::connection('canary')->table('players')->insert(['name' => $name, 'account_id' => $account->id, 'level' => 8, 'vocation' => 4, 'deletion' => 0, 'conditions' => '']);
    }

    /** @return array<int, Email> */
    private function sentMails(): array
    {
        return array_map(fn ($sent) => $sent->getOriginalMessage(), iterator_to_array(app('mailer')->getSymfonyTransport()->messages()));
    }

    public function test_player_reply_accepts_images(): void
    {
        Storage::fake('local');
        $account = $this->account();
        $ticket = Ticket::factory()->create(['account_id' => $account->id, 'status' => 'answered']);

        $this->actingAs($account)->post("/account/tickets/{$ticket->id}/reply", [
            'body' => 'Segue a captura de tela.',
            'attachments' => [UploadedFile::fake()->image('tela.png', 40, 40)],
        ])->assertRedirect();

        $file = TicketAttachment::sole();
        $this->assertSame($ticket->messages()->reorder('id', 'desc')->first()->id, $file->ticket_message_id);
        Storage::disk('local')->assertExists($file->path);
        $this->assertSame('open', $ticket->fresh()->status);

        $this->post("/account/tickets/{$ticket->id}/reply", [
            'body' => 'Arquivo errado.',
            'attachments' => [UploadedFile::fake()->create('x.php', 10, 'text/plain')],
        ])->assertSessionHasErrors('attachments.0');
    }

    public function test_report_names_an_existing_character_of_another_account(): void
    {
        $reporter = $this->account('denunciante');
        $this->player($reporter, 'Meu Char');
        $this->player($this->account('outro'), 'Bot Suspeito');
        $base = ['category' => 'report', 'character_name' => 'Meu Char', 'violation' => 'bot', 'occurred_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'subject' => 'Bot na hunt', 'body' => 'Caçando sozinho há horas.'];

        $this->actingAs($reporter)->post('/account/tickets', $base)->assertSessionHasErrors('reported_name');
        $this->post('/account/tickets', $base + ['reported_name' => 'Nao Existe'])->assertSessionHasErrors('reported_name');
        $this->post('/account/tickets', $base + ['reported_name' => 'Meu Char'])->assertSessionHasErrors('reported_name');

        $this->post('/account/tickets', $base + ['reported_name' => 'Bot Suspeito'])->assertRedirect();
        $this->assertSame('Bot Suspeito', Ticket::sole()->reported_name);

        // Fora da categoria Denúncia o campo é ignorado.
        $this->post('/account/tickets', ['category' => 'bug', 'character_name' => 'Meu Char', 'subject' => 'Erro', 'body' => 'Mensagem longa', 'reported_name' => 'Bot Suspeito'])->assertRedirect();
        $this->assertNull(Ticket::latest('id')->first()->reported_name);
    }

    public function test_appeal_is_a_ticket_category(): void
    {
        $account = $this->account();

        $this->actingAs($account)->get('/account/tickets/create')->assertSee('Contestação de Punição');
        $this->post('/account/tickets', ['category' => 'appeal', 'subject' => 'Ban injusto', 'body' => 'Não usei bot, peço revisão.'])->assertRedirect();
        $this->assertSame('appeal', Ticket::sole()->category);
    }

    public function test_open_tickets_are_limited_per_account(): void
    {
        config(['ot.tickets.max_open' => 2]);
        $account = $this->account();
        Ticket::factory()->create(['account_id' => $account->id, 'status' => 'open']);
        Ticket::factory()->create(['account_id' => $account->id, 'status' => 'answered']);
        Ticket::factory()->create(['account_id' => $account->id, 'status' => 'closed']);
        $new = ['category' => 'bug', 'subject' => 'Mais um', 'body' => 'Mensagem longa'];

        $this->actingAs($account)->get('/account/tickets/create')->assertSee('Você já tem 2 tickets em andamento');
        $this->post('/account/tickets', $new)->assertSessionHasErrors('category');
        $this->assertSame(3, Ticket::count());

        Ticket::where('status', 'open')->update(['status' => 'closed']);
        $this->post('/account/tickets', $new)->assertRedirect();
        $this->assertSame(4, Ticket::count());
    }

    public function test_player_list_sorts_by_last_reply_and_by_queue_status(): void
    {
        $account = $this->account();
        Ticket::factory()->create(['account_id' => $account->id, 'subject' => 'Fechado antigo', 'status' => 'closed', 'last_reply_at' => now()->subDays(3)]);
        Ticket::factory()->create(['account_id' => $account->id, 'subject' => 'Respondido recente', 'status' => 'answered', 'last_reply_at' => now()]);
        Ticket::factory()->create(['account_id' => $account->id, 'subject' => 'Aguardando meio', 'status' => 'open', 'last_reply_at' => now()->subDay()]);

        $this->actingAs($account)->get('/support')->assertSeeInOrder(['Respondido recente', 'Aguardando meio', 'Fechado antigo']);
        $this->get('/support?sort=status&dir=asc')->assertSeeInOrder(['Aguardando meio', 'Respondido recente', 'Fechado antigo']);
    }

    public function test_staff_reply_emails_the_player_and_note_does_not(): void
    {
        $player = $this->account('jogador');
        $staff = $this->account('staffer');
        StaffMember::create(['account_id' => $staff->id, 'role' => StaffRole::Support]);
        $ticket = Ticket::factory()->create(['account_id' => $player->id]);

        $this->actingAs($staff)->post("/admin/tickets/{$ticket->id}/reply", ['body' => 'Só para a equipe.', 'then' => 'note']);
        $this->assertCount(0, $this->sentMails());

        $this->post("/admin/tickets/{$ticket->id}/reply", ['body' => 'Já resolvemos.', 'then' => 'answered']);
        $mails = $this->sentMails();
        $this->assertCount(1, $mails);
        $this->assertSame('jogador@example.com', $mails[0]->getTo()[0]->getAddress());
        $this->assertStringContainsString("#{$ticket->id}", $mails[0]->getSubject());
        $this->assertStringContainsString(route('account.tickets.show', $ticket), $mails[0]->getTextBody());
    }

    public function test_reopened_ticket_waits_from_now(): void
    {
        $staff = $this->account('staffer');
        StaffMember::create(['account_id' => $staff->id, 'role' => StaffRole::Support]);
        $ticket = Ticket::factory()->create(['status' => 'closed', 'last_reply_at' => now()->subDays(10)]);

        $this->actingAs($staff)->post("/admin/tickets/{$ticket->id}/status", ['status' => 'open']);

        $this->assertSame(0, Ticket::late()->count());
    }

    public function test_idle_answered_tickets_close_automatically(): void
    {
        config(['ot.tickets.auto_close_days' => 7]);
        $account = $this->account();
        $idle = Ticket::factory()->create(['account_id' => $account->id, 'status' => 'answered', 'last_reply_at' => now()->subDays(8)]);
        $recent = Ticket::factory()->create(['account_id' => $account->id, 'status' => 'answered', 'last_reply_at' => now()->subDays(2)]);
        $waiting = Ticket::factory()->create(['account_id' => $account->id, 'status' => 'open', 'last_reply_at' => now()->subDays(30)]);

        $this->actingAs($account)->get("/account/tickets/{$recent->id}")->assertSee('depois disso o ticket fecha sozinho');

        $this->artisan('ot:close-idle-tickets')->assertSuccessful();

        $this->assertSame('closed', $idle->fresh()->status);
        $this->assertStringContainsString('fechado automaticamente', $idle->messages()->reorder('id', 'desc')->first()->body);
        $this->assertSame('answered', $recent->fresh()->status);
        $this->assertSame('open', $waiting->fresh()->status);
        $this->assertCount(1, $this->sentMails());

        config(['ot.tickets.auto_close_days' => 0]);
        $recent->update(['last_reply_at' => now()->subYear()]);
        $this->artisan('ot:close-idle-tickets')->assertSuccessful();
        $this->assertSame('answered', $recent->fresh()->status);
    }

    private function staff(string $name = 'staffer', StaffRole $role = StaffRole::Support): Account
    {
        $account = $this->account($name);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    public function test_report_requires_violation_and_a_past_date_and_staff_sees_them(): void
    {
        $reporter = $this->account('denunciante');
        $this->player($this->account('outro'), 'Bot Suspeito');
        $base = ['category' => 'report', 'reported_name' => 'Bot Suspeito', 'subject' => 'Bot na hunt', 'body' => 'Caçando sozinho há horas.'];

        $this->actingAs($reporter)->post('/account/tickets', $base)->assertSessionHasErrors(['violation', 'occurred_at']);
        $this->post('/account/tickets', $base + ['violation' => 'bot', 'occurred_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('occurred_at');
        $this->post('/account/tickets', $base + ['violation' => 'bot', 'occurred_at' => '2026-12-09T22:15', 'location' => 'ignorado'])->assertRedirect();

        $ticket = Ticket::sole();
        $this->assertSame(['violation' => 'bot', 'occurred_at' => '2026-12-09 22:15'], $ticket->details);
        $this->get("/account/tickets/{$ticket->id}")->assertSee('Bot, macro ou programa não autorizado')->assertSee('09/12/2026 22:15');

        $this->actingAs($this->staff())->get("/admin/tickets/{$ticket->id}")->assertOk()
            ->assertSee('Detalhes do ticket')->assertSee('Bot, macro ou programa não autorizado')->assertSee('Bot Suspeito');
    }

    public function test_map_error_requires_location_and_bug_keeps_it_optional(): void
    {
        $this->actingAs($this->account());

        $this->post('/account/tickets', ['category' => 'map', 'subject' => 'Parede', 'body' => 'Dá para atravessar.'])->assertSessionHasErrors('location');
        $this->post('/account/tickets', ['category' => 'map', 'subject' => 'Parede', 'body' => 'Dá para atravessar.', 'location' => '32369, 32241, 7'])->assertRedirect();
        $this->post('/account/tickets', ['category' => 'bug', 'subject' => 'Crash', 'body' => 'O cliente fecha.', 'steps' => "1. Abri o market\n2. Fechou"])->assertRedirect();

        $this->assertSame(['location' => '32369, 32241, 7'], Ticket::where('category', 'map')->sole()->details);
        $this->assertSame(['steps' => "1. Abri o market\n2. Fechou"], Ticket::where('category', 'bug')->sole()->details);
    }

    public function test_payment_ticket_links_an_order_of_the_same_account(): void
    {
        $account = $this->account();
        $order = ShopOrder::create(['account_id' => $account->id, 'product_type' => 'coins', 'product_id' => 'coins-250', 'product_name' => '250 Coins', 'coins' => 250, 'amount' => 1000, 'currency' => 'brl', 'status' => 'paid']);
        $foreign = ShopOrder::create(['account_id' => $account->id + 1000, 'product_type' => 'coins', 'product_id' => 'coins-250', 'product_name' => '250 Coins', 'coins' => 250, 'amount' => 1000, 'currency' => 'brl']);
        $base = ['category' => 'payment', 'subject' => 'Coins não chegaram', 'body' => 'Paguei e não recebi.'];

        $this->actingAs($account)->get('/account/tickets/create')->assertSee("#{$order->id} · 250 Coins");
        $this->post('/account/tickets', $base + ['shop_order_id' => $foreign->id])->assertSessionHasErrors('shop_order_id');
        $this->post('/account/tickets', $base + ['shop_order_id' => $order->id])->assertRedirect();

        $ticket = Ticket::sole();
        $this->assertSame($order->id, $ticket->shop_order_id);
        $this->actingAs($this->staff('admin', StaffRole::Admin))->get("/admin/tickets/{$ticket->id}")
            ->assertSee(route('admin.payments.show', $order))->assertSee('R$ 10,00')->assertSee('Falta creditar');
    }

    public function test_appeal_shows_the_account_punishments(): void
    {
        $account = $this->account();
        DB::connection('canary')->table('account_bans')->insert(['account_id' => $account->id, 'reason' => 'Uso de bot', 'banned_at' => time(), 'expires_at' => 0, 'banned_by' => 0]);

        $this->actingAs($account)->get('/account/tickets/create?category=appeal')->assertSee('Punição em vigor')->assertSee('Uso de bot');
        $this->post('/account/tickets', ['category' => 'appeal', 'subject' => 'Ban injusto', 'body' => 'Não usei bot, peço revisão.'])->assertRedirect();

        $this->actingAs($this->staff('gm', StaffRole::GameMaster))->get('/admin/tickets/'.Ticket::sole()->id)->assertSee('Punições da conta')->assertSee('Uso de bot');
    }

    public function test_staff_changes_the_category_with_audit(): void
    {
        $ticket = Ticket::factory()->create(['category' => 'bug']);

        $this->actingAs($this->staff())->post("/admin/tickets/{$ticket->id}/category", ['category' => 'nope'])->assertSessionHasErrors('category');
        $this->post("/admin/tickets/{$ticket->id}/category", ['category' => 'lag'])->assertRedirect();

        $this->assertSame('lag', $ticket->fresh()->category);
        $log = StaffAuditLog::where('action', 'ticket.category')->sole();
        $this->assertSame(['from' => 'Bug Report', 'to' => 'Lag'], $log->data);
    }

    public function test_staff_passes_a_ticket_only_to_members_who_answer_tickets(): void
    {
        $me = $this->staff();
        $colleague = $this->staff('colega', StaffRole::GameMaster);
        $outsider = $this->account('jogador');
        $ticket = Ticket::factory()->create();

        $this->actingAs($me)->get("/admin/tickets/{$ticket->id}")->assertSee('Passar para...')->assertSee('colega');
        $this->post("/admin/tickets/{$ticket->id}/assign", ['to' => (string) $outsider->id])->assertSessionHasErrors('to');
        $this->post("/admin/tickets/{$ticket->id}/assign", ['to' => (string) $colleague->id])->assertSessionHas('status', 'Ticket passado para colega.');

        $this->assertSame($colleague->id, $ticket->fresh()->assigned_to);
        $this->assertSame(['to' => 'colega'], StaffAuditLog::where('action', 'ticket.assign')->sole()->data);
    }

    public function test_priority_comes_from_the_category_and_sets_the_deadline(): void
    {
        $account = $this->account();
        $this->actingAs($account)->post('/account/tickets', ['category' => 'payment', 'subject' => 'Coins', 'body' => 'Não recebi as coins.'])->assertRedirect();
        $payment = Ticket::sole();
        $this->assertSame('high', $payment->priority);

        $payment->update(['last_reply_at' => now()->subHours(13)]);
        $normal = Ticket::factory()->create(['priority' => 'normal', 'last_reply_at' => now()->subHours(13)]);
        $low = Ticket::factory()->create(['priority' => 'low', 'last_reply_at' => now()->subDays(2)]);

        $this->assertSame([$payment->id], Ticket::where('status', 'open')->late()->pluck('id')->all());
        $this->assertSame([$payment->id, $normal->id, $low->id], Ticket::queueOrder()->pluck('id')->all());

        $this->actingAs($this->staff('admin', StaffRole::Admin))->get('/admin/tickets')->assertSeeInOrder(['Coins', $normal->subject, $low->subject])->assertSee('Fora do prazo');
    }

    public function test_staff_changes_priority_and_category_brings_its_default(): void
    {
        $staff = $this->staff();
        $ticket = Ticket::factory()->create(['category' => 'bug', 'priority' => 'normal']);

        $this->actingAs($staff)->post("/admin/tickets/{$ticket->id}/category", ['category' => 'account']);
        $this->assertSame('high', $ticket->fresh()->priority);

        $this->post("/admin/tickets/{$ticket->id}/priority", ['priority' => 'urgent'])->assertSessionHas('status', 'Prioridade: Urgente.');
        $this->assertSame(['from' => 'Alta', 'to' => 'Urgente'], StaffAuditLog::where('action', 'ticket.priority')->sole()->data);

        // Prioridade mudada à mão não volta ao padrão quando a categoria muda.
        $this->post("/admin/tickets/{$ticket->id}/category", ['category' => 'suggestion']);
        $this->assertSame('urgent', $ticket->fresh()->priority);
    }

    public function test_payment_and_appeal_tickets_need_the_extra_permission(): void
    {
        $support = $this->staff('suporte');
        $admin = $this->staff('admin', StaffRole::Admin);
        $payment = Ticket::factory()->create(['category' => 'payment', 'subject' => 'Pagamento sumiu']);
        $appeal = Ticket::factory()->create(['category' => 'appeal', 'subject' => 'Contesto meu ban']);
        $bug = Ticket::factory()->create(['category' => 'bug', 'subject' => 'Bug no depot']);

        $this->actingAs($support)->get('/admin/tickets')->assertSee('Bug no depot')->assertDontSee('Pagamento sumiu')->assertDontSee('Contesto meu ban');
        $this->get("/admin/tickets/{$payment->id}")->assertForbidden();
        $this->post("/admin/tickets/{$appeal->id}/reply", ['body' => 'Oi', 'then' => 'answered'])->assertForbidden();
        $this->get("/admin/tickets/{$bug->id}")->assertOk();

        $this->actingAs($admin)->get("/admin/tickets/{$payment->id}")->assertOk()->assertDontSee('Passar para...');
        $this->post("/admin/tickets/{$payment->id}/assign", ['to' => (string) $support->id])->assertSessionHasErrors('to');

        // Quem muda para uma categoria que não atende volta para a fila.
        $this->actingAs($support)->post("/admin/tickets/{$bug->id}/category", ['category' => 'payment'])->assertRedirect('/admin/tickets');
    }

    public function test_player_rates_a_closed_ticket_once(): void
    {
        $account = $this->account();
        $ticket = Ticket::factory()->create(['account_id' => $account->id, 'status' => 'closed']);

        $this->actingAs($account)->get("/account/tickets/{$ticket->id}")->assertDontSee('Como foi o atendimento?');
        $this->post("/account/tickets/{$ticket->id}/rate", ['rating' => 5])->assertForbidden();

        $ticket->messages()->create(['from_staff' => true, 'author' => 'god', 'body' => 'Resolvido.']);
        $this->get("/account/tickets/{$ticket->id}")->assertSee('Como foi o atendimento?');
        $this->post("/account/tickets/{$ticket->id}/rate", ['rating' => 6])->assertSessionHasErrors('rating');
        $this->post("/account/tickets/{$ticket->id}/rate", ['rating' => 4, 'rating_comment' => 'Rápido!'])->assertRedirect();

        $ticket->refresh();
        $this->assertSame(4, $ticket->rating);
        $this->assertSame('Rápido!', $ticket->rating_comment);
        $this->post("/account/tickets/{$ticket->id}/rate", ['rating' => 1])->assertForbidden();
        $this->get("/account/tickets/{$ticket->id}")->assertSee('Sua avaliação do atendimento');

        $this->actingAs($this->staff())->get('/admin/tickets')->assertSee('4,0 / 5');
        $this->get("/admin/tickets/{$ticket->id}")->assertSee('Avaliação do jogador')->assertSee('Rápido!');
    }

    public function test_guest_opens_a_recovery_request_and_follows_it_by_the_secret_link(): void
    {
        Storage::fake('local');
        $owner = $this->account('perdida');
        $owner->update(['creation' => now()->subMonths(6)->timestamp]);
        $this->player($owner, 'Heroi Antigo');
        $request = ['account' => 'perdida', 'characters' => 'Heroi Antigo', 'contact_email' => 'novo@example.com', 'body' => 'Perdi o acesso ao e-mail antigo da conta.'];

        $this->post('/support/recover', $request)->assertSessionHasErrors('created');
        $response = $this->post('/support/recover', $request + ['created' => now()->subMonths(6)->format('Y-m')]);

        $ticket = Ticket::sole();
        $response->assertRedirect($ticket->playerUrl());
        $this->assertTrue($ticket->isGuest());
        $this->assertSame([$owner->id, 'account', 'high'], [$ticket->account_id, $ticket->category, $ticket->priority]);
        $mails = $this->sentMails();
        $this->assertSame(['novo@example.com', 'perdida@example.com'], array_map(fn ($m) => $m->getTo()[0]->getAddress(), $mails));
        $this->assertStringContainsString($ticket->playerUrl(), $mails[0]->getTextBody());
        $this->assertStringNotContainsString('novo@example.com', $mails[1]->getTextBody());

        // O link secreto abre e responde; token errado parece não existir.
        $this->get($ticket->playerUrl())->assertOk()->assertSee('Guarde o link desta página');
        $this->get("/support/ticket/{$ticket->id}/".Str::random(48))->assertNotFound();
        $this->post(route('support.guest.reply', ['ticket' => $ticket->id, 'token' => $ticket->access_token]), ['body' => 'Mais detalhes.'])->assertRedirect();
        $this->assertSame('Visitante', $ticket->messages()->reorder('id', 'desc')->first()->author);

        // O dono logado não vê o pedido na lista dele.
        $this->actingAs($owner)->get('/support')->assertDontSee('Recuperação de conta');
        $this->get("/account/tickets/{$ticket->id}")->assertNotFound();

        // A equipe vê as provas conferidas e a resposta vai para o contato do pedido.
        $staff = $this->staff();
        $this->actingAs($staff)->get("/admin/tickets/{$ticket->id}")->assertSee('Provas de propriedade')->assertSee('3 de 5 conferem')->assertSee('novo@example.com');
        $this->post("/admin/tickets/{$ticket->id}/reply", ['body' => 'Conferido.', 'then' => 'closed']);
        $last = $this->sentMails()[2];
        $this->assertSame('novo@example.com', $last->getTo()[0]->getAddress());
        $this->assertStringContainsString($ticket->playerUrl(), $last->getTextBody());
    }

    public function test_recovery_request_for_unknown_account_looks_the_same(): void
    {
        $this->post('/support/recover', ['account' => 'naoexiste', 'characters' => 'Ninguem', 'order_id' => 5, 'contact_email' => 'x@example.com', 'body' => 'Perdi o acesso ao e-mail antigo da conta.'])
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame(0, Ticket::sole()->account_id);
        $this->assertCount(1, $this->sentMails());
    }
}
