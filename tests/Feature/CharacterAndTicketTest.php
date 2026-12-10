<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\CharacterDeletion;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CharacterAndTicketTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name = 'tester'): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    private function player(Account $account, string $name = 'Sir Test'): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId(
            ['name' => $name, 'account_id' => $account->id, 'level' => 8, 'vocation' => 4, 'deletion' => 0, 'conditions' => '']
        );
    }

    public function test_create_character_validates_name_and_inserts(): void
    {
        $account = $this->account();
        $this->actingAs($account)->get('/account/characters/create')->assertOk()->assertSee('Criar Novo Personagem')->assertSee('Jogadores Online:')->assertSee('Cancelar');

        $this->post('/account/characters', ['name' => 'minusculo', 'sex' => 'male'])->assertSessionHasErrors('name');
        $this->post('/account/characters', ['name' => 'Nome Com Quatro Palavras', 'sex' => 'male'])->assertSessionHasErrors('name');

        $this->post('/account/characters', ['name' => 'Lady  Valor', 'sex' => 'female'])->assertRedirect('/account');
        $row = DB::connection('canary')->table('players')->where('name', 'Lady Valor')->first();
        $this->assertNotNull($row);
        $this->assertSame($account->id, (int) $row->account_id);
        $this->assertSame(0, (int) $row->sex);

        $this->post('/account/characters', ['name' => 'lady valor', 'sex' => 'male']);
        $this->post('/account/characters', ['name' => 'Lady Valor', 'sex' => 'male'])->assertSessionHasErrors('name');
    }

    public function test_edit_character_saves_comment_and_flags_only_for_owner(): void
    {
        $account = $this->account();
        $id = $this->player($account);
        $other = $this->player($this->account('outro'), 'Alheio');

        $this->actingAs($account)->get("/account/characters/{$other}/edit")->assertNotFound();
        $this->get("/account/characters/{$id}/edit")->assertOk()->assertSee('Sir Test');

        $this->put("/account/characters/{$id}", ['comment' => 'Olá mundo', 'hidden' => '1'])->assertRedirect();
        $this->assertSame('Olá mundo', DB::connection('canary')->table('players')->where('id', $id)->value('comment'));
        $this->assertDatabaseHas('character_options', ['player_id' => $id, 'hidden' => true]);
    }

    public function test_account_always_has_a_main_character(): void
    {
        $account = $this->account();
        $zed = $this->player($account, 'Zed');
        $abel = $this->player($account, 'Abel');

        // Sem nenhum escolhido, o primeiro da lista vira o principal.
        $this->actingAs($account)->get('/account')->assertOk();
        $this->assertDatabaseHas('character_options', ['player_id' => $abel, 'main' => true]);

        $this->post("/account/characters/{$zed}/main")->assertRedirect();
        $this->assertDatabaseHas('character_options', ['player_id' => $zed, 'main' => true]);
        $this->assertDatabaseHas('character_options', ['player_id' => $abel, 'main' => false]);
    }

    public function test_delete_character_is_scheduled_and_can_be_cancelled(): void
    {
        config(['ot.account_creation.deletion_days' => 7]);
        $account = $this->account();
        $id = $this->player($account);
        $deletion = fn () => (int) DB::connection('canary')->table('players')->where('id', $id)->value('deletion');

        $this->actingAs($account)->get("/account/characters/{$id}/delete")->assertOk()->assertSee('agendar <strong>Sir Test</strong>', false);
        $this->delete("/account/characters/{$id}", ['password' => 'errada'])->assertSessionHasErrors('password');

        $this->delete("/account/characters/{$id}", ['password' => 'segredo123'])->assertRedirect('/account');
        $this->assertSame(0, $deletion()); // continua jogável durante a espera
        $this->get('/account')->assertSee('(exclusão em');
        $this->get("/account/characters/{$id}/delete")->assertSee('Cancelar exclusão');

        $this->post("/account/characters/{$id}/delete/cancel")->assertRedirect('/account');
        $this->assertSame(0, CharacterDeletion::count());

        // Agenda de novo e deixa o prazo vencer: o comando exclui.
        $this->delete("/account/characters/{$id}", ['password' => 'segredo123']);
        CharacterDeletion::query()->update(['delete_at' => now()->subMinute()]);
        DB::connection('canary')->table('players_online')->insert(['player_id' => $id]);
        $this->artisan('ot:delete-characters')->assertSuccessful();
        $this->assertSame(0, $deletion()); // online: espera sair do jogo
        DB::connection('canary')->table('players_online')->delete();
        $this->artisan('ot:delete-characters')->assertSuccessful();
        $this->assertGreaterThan(0, $deletion());
        $this->assertSame(0, CharacterDeletion::count());
    }

    public function test_tickets_open_reply_close_and_are_private(): void
    {
        $this->get('/support')->assertRedirect('/login');

        $account = $this->account();
        $this->actingAs($account)->get('/support')->assertOk()->assertSee('Nenhum ticket')->assertSee('Criar Seu Primeiro Ticket');
        $this->get('/account/tickets/create')->assertOk();

        $this->post('/account/tickets', ['category' => 'bug', 'subject' => 'oi', 'body' => 'curto'])->assertSessionHasErrors(['subject', 'body']);

        $this->get('/account/tickets/create')->assertSee('Contestação de Punição')->assertDontSee('Autorização para Stream')->assertSee('0/3 arquivos');
        $this->post('/account/tickets', ['category' => 'bug', 'subject' => 'Erro', 'body' => 'Mensagem longa', 'character_name' => 'Alheio'])->assertSessionHasErrors('character_name');

        Storage::fake('local');
        $this->player($this->account('suspeito'), 'Fulano');
        $this->post('/account/tickets', [
            'category' => 'report', 'reported_name' => 'Fulano', 'violation' => 'afk', 'occurred_at' => now()->subHour()->format('Y-m-d\TH:i'), 'subject' => 'Jogador usando bot',
            'body' => 'Vi o jogador Fulano caçando sozinho por 10 horas seguidas.',
            'attachments' => [UploadedFile::fake()->image('prova.png', 40, 40)],
        ])->assertRedirect();
        $ticket = Ticket::firstOrFail();
        $this->assertSame('open', $ticket->status);
        $file = TicketAttachment::firstOrFail();
        Storage::disk('local')->assertExists($file->path);
        $this->get("/account/tickets/{$ticket->id}")->assertSee("/account/tickets/{$ticket->id}/attachments/{$file->id}", false);
        $this->get("/account/tickets/{$ticket->id}/attachments/{$file->id}")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->post('/account/tickets', [
            'category' => 'bug', 'subject' => 'Arquivo', 'body' => 'Mensagem longa',
            'attachments' => [UploadedFile::fake()->create('x.php', 10, 'text/plain')],
        ])->assertSessionHasErrors('attachments.0');

        $this->get('/support')->assertSee('Jogador usando bot');
        $this->get('/support?category=payment')->assertDontSee('Jogador usando bot');
        $this->get('/account/tickets')->assertRedirect('/support');
        $this->get('/account')->assertSee('Jogador usando bot');

        $this->post("/account/tickets/{$ticket->id}/reply", ['body' => 'Mais detalhes aqui.'])->assertRedirect();
        $this->assertSame(2, $ticket->messages()->count());

        $this->post("/account/tickets/{$ticket->id}/close")->assertRedirect();
        $this->assertSame('closed', $ticket->fresh()->status);
        $this->post("/account/tickets/{$ticket->id}/reply", ['body' => 'Depois de fechado'])->assertForbidden();

        $this->actingAs($this->account('intruso'))->get("/account/tickets/{$ticket->id}")->assertNotFound();
        $this->get("/account/tickets/{$ticket->id}/attachments/{$file->id}")->assertNotFound();
    }
}
