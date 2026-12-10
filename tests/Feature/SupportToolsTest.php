<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\Canary\ServerReport;
use App\Models\KnownIssue;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\TutorApplication;
use App\Support\ServerReports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pacote 4 do suporte: problemas conhecidos, mesclar tickets, tickets vindos do jogo e candidatura a tutor. */
class SupportToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function account(string $name = 'tester', int $daysOld = 0): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => now()->subDays($daysOld)->timestamp]);
    }

    private function player(Account $account, string $name, int $level = 8): int
    {
        return DB::connection('canary')->table('players')->insertGetId(['name' => $name, 'account_id' => $account->id, 'level' => $level, 'vocation' => 4, 'deletion' => 0, 'conditions' => '']);
    }

    private function staff(string $name = 'staffer', StaffRole $role = StaffRole::Support): Account
    {
        $account = $this->account($name);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    public function test_known_issue_shows_in_support_and_resolving_answers_linked_tickets(): void
    {
        $staff = $this->staff();
        $player = $this->account();
        $ticket = Ticket::factory()->create(['account_id' => $player->id, 'category' => 'payment']);

        $this->actingAs($staff)->post('/admin/known-issues', ['title' => 'PIX atrasado', 'body' => 'Pagamentos via PIX estão demorando.', 'category' => 'payment'])->assertRedirect();
        $issue = KnownIssue::sole();

        $this->actingAs($player)->get('/support')->assertSee('Problema conhecido: PIX atrasado');
        $this->get('/account/tickets/create')->assertSee('PIX atrasado')->assertSee('data-show-for="payment"', false);

        // Suporte não atende Doações: liga pela conta de admin.
        $admin = $this->staff('admin', StaffRole::Admin);
        $this->actingAs($admin)->post("/admin/tickets/{$ticket->id}/issue", ['known_issue_id' => $issue->id])->assertSessionHas('status');
        $this->assertSame($issue->id, $ticket->fresh()->known_issue_id);

        $this->post("/admin/known-issues/{$issue->id}/resolve", ['message' => 'As coins já foram entregues.'])->assertSessionHas('status', 'Problema resolvido. 1 ticket(s) respondido(s).');
        $ticket->refresh();
        $this->assertSame('answered', $ticket->status);
        $this->assertStringContainsString('As coins já foram entregues.', $ticket->messages()->reorder('id', 'desc')->first()->body);
        $this->assertCount(1, app('mailer')->getSymfonyTransport()->messages());
        $this->assertEqualsCanonicalizing(['issue.create', 'ticket.issue', 'issue.resolve'], StaffAuditLog::pluck('action')->all());

        $this->actingAs($player)->get('/support')->assertSee('Resolvido: PIX atrasado');
        $this->travel(KnownIssue::SHOW_RESOLVED_DAYS + 1)->days();
        $this->get('/support')->assertDontSee('PIX atrasado');
    }

    public function test_merge_moves_the_conversation_and_closes_the_duplicate(): void
    {
        $staff = $this->staff();
        $player = $this->account();
        $first = Ticket::factory()->create(['account_id' => $player->id, 'status' => 'answered', 'subject' => 'Item sumiu']);
        $first->messages()->create(['from_staff' => false, 'author' => 'tester', 'body' => 'Meu item sumiu.']);
        $duplicate = Ticket::factory()->create(['account_id' => $player->id, 'status' => 'open', 'subject' => 'Item sumiu de novo']);
        $duplicate->messages()->create(['from_staff' => false, 'author' => 'tester', 'body' => 'Ninguém respondeu ainda.']);
        $other = Ticket::factory()->create(['account_id' => $this->account('outro')->id]);

        $this->actingAs($staff)->post("/admin/tickets/{$duplicate->id}/merge", ['into' => $other->id])->assertSessionHasErrors('into');
        $this->post("/admin/tickets/{$duplicate->id}/merge", ['into' => $first->id])->assertRedirect("/admin/tickets/{$first->id}");

        $first->refresh();
        $duplicate->refresh();
        $this->assertSame(['closed', $first->id], [$duplicate->status, $duplicate->merged_into_id]);
        $this->assertSame('open', $first->status);
        $bodies = $first->messages()->where('internal', false)->pluck('body');
        $this->assertContains('Meu item sumiu.', $bodies);
        $this->assertContains('Ninguém respondeu ainda.', $bodies);
        $this->assertSame(1, $duplicate->messages()->count());
        $this->assertSame(['into' => $first->id], StaffAuditLog::where('action', 'ticket.merge')->sole()->data);

        $this->actingAs($player)->get("/account/tickets/{$duplicate->id}")->assertSee('foi juntado ao')->assertSee("ticket #{$first->id}");
    }

    public function test_reports_made_in_game_become_tickets(): void
    {
        $player = $this->account();
        $reporterId = $this->player($player, 'Denunciante');
        ServerReport::create(['kind' => 'player', 'player_id' => $reporterId, 'player_name' => 'Denunciante', 'target_name' => 'Xingador',
            'report_type' => ServerReport::TYPE_STATEMENT, 'reason' => 5, 'comment' => 'Me ofendeu no chat.', 'statement' => 'seu noob', 'created_at' => now()->timestamp]);
        ServerReport::create(['kind' => 'bug', 'player_id' => $reporterId, 'player_name' => 'Denunciante', 'bug_category' => ServerReport::BUG_MAP,
            'comment' => 'Parede invisível', 'position' => '100, 200, 7', 'player_position' => '101, 200, 7', 'created_at' => now()->timestamp]);
        ServerReport::create(['kind' => 'bug', 'player_id' => 999, 'player_name' => 'Apagado', 'bug_category' => 2, 'comment' => 'x', 'created_at' => now()->timestamp]);

        $this->artisan('ot:import-server-reports')->expectsOutput('2 ticket(s) criado(s).')->assertSuccessful();
        $this->artisan('ot:import-server-reports')->expectsOutput('0 ticket(s) criado(s).');

        [$report, $map] = Ticket::orderBy('id')->get()->all();
        $this->assertSame(['report', 'Xingador', 'statement', 'game'], [$report->category, $report->reported_name, $report->details['violation'], $report->source]);
        $this->assertStringContainsString('Fala denunciada: "seu noob"', $report->messages->first()->body);
        $this->assertSame(['map', '100, 200, 7', $player->id], [$map->category, $map->details['location'], $map->account_id]);
        $this->assertSame([$report->id, $map->id, 0], ServerReport::orderBy('id')->pluck('ticket_id')->all());

        $this->assertSame(['Fala no chat', 'Fala ofensiva'], [$report->details['game_report'], $report->details['game_reason']]);
        $this->assertSame(['Erro no mapa', '101, 200, 7'], [$map->details['bug_type'], $map->details['player_position']]);
        $this->assertStringStartsWith('Erro no mapa (100, 200, 7): Parede invisível', $map->subject);

        $this->actingAs($player)->get('/support')->assertSee('Fala denunciada no jogo: Xingador');
        $this->actingAs($this->staff())->get("/admin/tickets/{$report->id}")->assertSee('Aberto pelo jogo')->assertSee('Motivo escolhido no jogo');
    }

    public function test_every_kind_of_in_game_report_keeps_its_details(): void
    {
        $reporterId = $this->player($this->account(), 'Denunciante');
        $report = fn (array $data) => ServerReport::create($data + ['player_id' => $reporterId, 'player_name' => 'Denunciante', 'comment' => 'Veja isso', 'created_at' => now()->timestamp]);
        $report(['kind' => 'player', 'target_name' => 'Nome Feio', 'report_type' => ServerReport::TYPE_NAME, 'reason' => 0]);
        $report(['kind' => 'player', 'target_name' => 'Escritor', 'report_type' => ServerReport::TYPE_TEXT, 'reason' => 7, 'statement' => 'Compre gold em site.com', 'translation' => '']);
        $report(['kind' => 'player', 'target_name' => 'Gringo', 'report_type' => ServerReport::TYPE_STATEMENT, 'reason' => 5, 'statement' => '', 'translation' => 'Ele me xingou']);
        $report(['kind' => 'player', 'target_name' => 'Ajudante', 'report_type' => ServerReport::TYPE_HIRELING, 'reason' => 3]);
        $report(['kind' => 'player', 'target_name' => 'Robo', 'report_type' => ServerReport::TYPE_BOT, 'reason' => 13]);
        $report(['kind' => 'bug', 'bug_category' => ServerReport::BUG_TYPO, 'player_position' => '1, 2, 7', 'position' => '']);

        ServerReports::import();
        [$name, $text, $statement, $hireling, $bot, $typo] = Ticket::orderBy('id')->get()->all();

        $this->assertSame(['name', 'Nome impróprio'], [$name->details['violation'], $name->details['game_reason']]);
        $this->assertStringContainsString("Texto denunciado (carta, livro ou placa):\nCompre gold em site.com", $text->messages->first()->body);
        $this->assertSame('Texto escrito (carta, livro ou placa)', $text->details['game_report']);
        $this->assertStringContainsString('O servidor não encontrou mais a fala denunciada.', $statement->messages->first()->body);
        $this->assertStringContainsString('Tradução do jogador: Ele me xingou', $statement->messages->first()->body);
        $this->assertSame(['Hireling denunciado no jogo: Ajudante', 'name'], [$hireling->subject, $hireling->details['violation']]);
        $this->assertSame('bot', $bot->details['violation']);
        $this->assertSame(['bug', 'Erro de texto (digitação)'], [$typo->category, $typo->details['bug_type']]);
        $this->assertArrayNotHasKey('location', $typo->details);
    }

    public function test_tutor_application_has_its_own_screen(): void
    {
        $young = $this->account('novato');
        $this->player($young, 'Baixinho', 20);
        $this->actingAs($young)->get('/account/tutor')->assertOk()->assertSee('Você ainda não tem um personagem com level');

        $veteran = $this->account('veterano', 60);
        $this->player($veteran, 'Mestre', 120);
        $form = ['character_name' => 'Mestre', 'hours_per_week' => 10, 'languages' => 'Português',
            'experience' => str_repeat('Jogo há anos. ', 4), 'motivation' => str_repeat('Gosto de ajudar. ', 3)];

        $this->actingAs($veteran)->post('/account/tutor', ['character_name' => 'Baixinho'] + $form)->assertSessionHasErrors('character_name');
        $this->post('/account/tutor', $form)->assertRedirect('/account/tutor');
        $this->post('/account/tutor', $form)->assertSessionHasErrors('character_name');
        $this->get('/account/tutor')->assertSee('Em análise');

        $application = TutorApplication::sole();
        $this->actingAs($this->staff())->get('/admin/tutors')->assertForbidden();
        $this->actingAs($this->staff('cm', StaffRole::CommunityManager))->get('/admin/tutors')->assertOk()->assertSee('Mestre');
        $this->post("/admin/tutors/{$application->id}", ['decision' => 'rejected'])->assertSessionHasErrors('note');
        $this->post("/admin/tutors/{$application->id}", ['decision' => 'rejected', 'note' => 'Falta experiência.']);

        $this->actingAs($veteran)->get('/account/tutor')->assertSee('Falta experiência.')->assertSee('Enviar candidatura');
        $this->post('/account/tutor', ['character_name' => 'Mestre'] + $form)->assertRedirect();
        $this->assertSame('pending', $application->fresh()->status);

        // Tutor e Stream não são mais categorias de ticket.
        $this->post('/account/tickets', ['category' => 'tutor', 'subject' => 'Quero ser', 'body' => 'Quero ser tutor do servidor.'])->assertSessionHasErrors('category');
    }
}
