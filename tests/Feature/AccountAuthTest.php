<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeAccount(string $name = 'tester', string $email = 'tester@example.com', string $password = 'segredo123'): Account
    {
        return Account::create([
            'name' => $name,
            'email' => $email,
            'password' => sha1($password),
            'creation' => time(),
        ]);
    }

    public function test_register_stores_sha1_password_and_logs_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'novaconta',
            'email' => 'nova@example.com',
            'password' => 'senhaforte1',
            'password_confirmation' => 'senhaforte1',
            'terms' => '1',
        ]);

        $response->assertRedirect('/account');
        $this->assertAuthenticated();

        $stored = DB::connection('canary')->table('accounts')->where('name', 'novaconta')->first();
        $this->assertSame(sha1('senhaforte1'), $stored->password);
        $this->assertGreaterThan(0, $stored->creation);
    }

    public function test_register_rejects_duplicates_weak_password_and_bad_name(): void
    {
        $this->makeAccount();

        $this->post('/register', [
            'name' => 'tester',
            'email' => 'tester@example.com',
            'password' => 'curta',
            'password_confirmation' => 'diferente',
        ])->assertSessionHasErrors(['name', 'email', 'password', 'terms']);

        $this->post('/register', [
            'name' => 'nome inválido!',
            'email' => 'outro@example.com',
            'password' => 'senhaforte1',
            'password_confirmation' => 'senhaforte1',
            'terms' => '1',
        ])->assertSessionHasErrors('name');

        $this->assertGuest();
    }

    public function test_login_by_name_or_email(): void
    {
        $this->makeAccount();

        $this->post('/login', ['login' => 'tester', 'password' => 'segredo123'])->assertRedirect('/account');
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['login' => 'tester@example.com', 'password' => 'segredo123'])->assertRedirect('/account');
        $this->assertAuthenticated();
    }

    public function test_login_fails_with_wrong_password_or_unknown_account(): void
    {
        $this->makeAccount();

        $this->post('/login', ['login' => 'tester', 'password' => 'errada'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'ninguem', 'password' => 'segredo123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_account_page_requires_login_and_lists_characters(): void
    {
        $this->get('/account')->assertRedirect('/login');

        $account = $this->makeAccount();
        DB::connection('canary')->table('players')->insert([
            ['name' => 'Sir Test', 'account_id' => $account->id, 'level' => 42, 'vocation' => 4, 'deletion' => 0, 'conditions' => ''],
            ['name' => 'Apagado', 'account_id' => $account->id, 'level' => 5, 'vocation' => 1, 'deletion' => 1, 'conditions' => ''],
        ]);
        DB::connection('canary')->table('players_online')->insert(['player_id' => 1]);

        $this->actingAs($account)->get('/account')
            ->assertOk()
            ->assertSee('Sir Test')
            ->assertSee('Knight')
            ->assertSee('Online')
            ->assertDontSee('Apagado');
    }

    public function test_menu_account_section_shows_account_links_when_logged_in(): void
    {
        $html = $this->actingAs($this->makeAccount())->get('/account')->assertOk()->getContent();
        $section = Str::between($html, 'menu-headerTitle">Conta</h3>', 'menu-headerTitle">');

        $this->assertStringContainsString('Minha Conta', $section);
        $this->assertStringContainsString('Criar Personagem', $section);
        $this->assertStringNotContainsString('Perdeu a Conta?', $section);
    }

    public function test_change_password_requires_current_password(): void
    {
        $account = $this->makeAccount();

        $this->actingAs($account)->post('/account/password', [
            'current_password' => 'errada',
            'password' => 'novasenha99',
            'password_confirmation' => 'novasenha99',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame(sha1('segredo123'), $account->fresh()->password);

        $this->actingAs($account)->post('/account/password', [
            'current_password' => 'segredo123',
            'password' => 'novasenha99',
            'password_confirmation' => 'novasenha99',
        ])->assertSessionHas('status');
        $this->assertSame(sha1('novasenha99'), $account->fresh()->password);
    }

    public function test_password_recovery_flow(): void
    {
        Notification::fake();
        $account = $this->makeAccount();

        $this->post('/recover', ['email' => 'tester@example.com'])->assertSessionHas('status');
        Notification::assertSentTo($account, ResetPassword::class);

        // E-mail inexistente recebe a mesma resposta, sem enviar nada
        $this->post('/recover', ['email' => 'naoexiste@example.com'])->assertSessionHas('status');
        Notification::assertCount(1);

        $token = Password::createToken($account);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'tester@example.com',
            'password' => 'resetada123',
            'password_confirmation' => 'resetada123',
        ])->assertRedirect('/login');

        $this->assertSame(sha1('resetada123'), $account->fresh()->password);
    }

    public function test_reset_with_invalid_token_fails(): void
    {
        $account = $this->makeAccount();

        $this->post('/reset-password', [
            'token' => 'invalido',
            'email' => $account->email,
            'password' => 'resetada123',
            'password_confirmation' => 'resetada123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(sha1('segredo123'), $account->fresh()->password);
    }

    public function test_account_page_shows_vip_status_and_sections(): void
    {
        $account = $this->makeAccount();
        DB::connection('canary')->table('accounts')->where('id', $account->id)
            ->update(['premdays' => 0, 'lastday' => now()->subDays(3)->timestamp]);

        $this->actingAs($account->fresh())->get('/account')
            ->assertOk()
            ->assertSee('/account/twitch', false)
            ->assertSee('Minhas Denúncias')
            ->assertSee('Conta Gratuita')
            ->assertSee('Seu Tempo VIP expirou em')->assertSee('Usar Game Code')->assertSee('Assine para ganhar os benefícios')
            ->assertSee('Meus Personagens')
            ->assertSee('/account/manage');
    }

    public function test_account_page_shows_total_coins_including_transferable(): void
    {
        $account = $this->makeAccount();
        DB::connection('canary')->table('accounts')->where('id', $account->id)
            ->update(['coins' => 1200, 'coins_transferable' => 350]);

        $this->actingAs($account->fresh())->get('/account')
            ->assertOk()
            ->assertSee('Coins: <strong>1.550</strong>', false);
    }

    public function test_manage_page_shows_account_data_and_punishments(): void
    {
        $this->get('/account/manage')->assertRedirect('/login');

        $account = $this->makeAccount();
        DB::connection('canary')->table('players')->insert(['name' => 'Gamemaster', 'account_id' => $account->id, 'level' => 1, 'vocation' => 0, 'deletion' => 0, 'conditions' => '']);
        DB::connection('canary')->table('account_ban_history')->insert([
            'account_id' => $account->id, 'reason' => 'Uso de bot', 'banned_at' => now()->subMonth()->timestamp,
            'expired_at' => now()->subWeeks(3)->timestamp, 'banned_by' => 1,
        ]);

        $this->actingAs($account)->get('/account/manage')
            ->assertOk()
            ->assertSee('Informações Gerais')
            ->assertSee('tester@example.com')
            ->assertSee('Uso de bot')
            ->assertSee('Encerrada')
            ->assertSee('/account/password');
    }

    public function test_manage_page_shows_last_web_login_and_cosmetic_tokens(): void
    {
        $account = $this->makeAccount();
        $db = DB::connection('canary');
        foreach ([3, 4] as $n => $tokens) {
            $id = $db->table('players')->insertGetId(['name' => "Char {$n}", 'account_id' => $account->id, 'conditions' => '']);
            $db->table('kv_store')->insert(['key_name' => "player.{$id}.daily-reward.cosmetic-tokens", 'timestamp' => 0, 'value' => "\x10".chr($tokens)]);
        }

        $this->post('/login', ['login' => 'tester', 'password' => 'segredo123'])->assertRedirect('/account');
        $this->assertDatabaseHas('account_web_logins', ['account_id' => $account->id]);

        $this->get('/account/manage')->assertOk()
            ->assertSee('Último Login (Website)')
            ->assertSee('Cosmetic Tokens')
            ->assertSee('<strong class="text-purple">7</strong>', false);
    }
}
