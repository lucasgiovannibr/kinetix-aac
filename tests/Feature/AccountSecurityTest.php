<?php

namespace Tests\Feature;

use App\Models\AccountConnection;
use App\Models\Canary\Account;
use App\Models\TempPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name = 'tester'): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    public function test_security_pages_require_login_and_render(): void
    {
        foreach (['password', 'email', 'sessions', 'temp-password', 'connections'] as $page) {
            $this->get("/account/{$page}")->assertRedirect('/login');
        }
        $this->actingAs($this->account());
        foreach (['password', 'email', 'sessions', 'temp-password', 'connections'] as $page) {
            $this->get("/account/{$page}")->assertOk();
        }
        $this->get('/account/connections')->assertSee('Conta Google')->assertSee('Não Conectado');
    }

    public function test_change_email_requires_password_and_unique_address(): void
    {
        $this->account('outro');
        $account = $this->account();
        $this->actingAs($account);

        $this->post('/account/email', ['email' => 'novo@example.com', 'email_confirmation' => 'novo@example.com', 'password' => 'errada'])
            ->assertSessionHasErrors('password');
        $this->post('/account/email', ['email' => 'outro@example.com', 'email_confirmation' => 'outro@example.com', 'password' => 'segredo123'])
            ->assertSessionHasErrors('email');
        $this->post('/account/email', ['email' => 'novo@example.com', 'email_confirmation' => 'novo@example.com', 'password' => 'segredo123'])
            ->assertRedirect('/account/manage');

        $this->assertSame('novo@example.com', $account->fresh()->email);
    }

    public function test_password_change_ends_client_sessions(): void
    {
        $account = $this->account();
        DB::connection('canary')->table('account_sessions')->insert(['id' => 'abc', 'account_id' => $account->id, 'expires' => time() + 3600]);

        $this->actingAs($account)->post('/account/password', [
            'current_password' => 'segredo123', 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(sha1('novasenha1'), $account->fresh()->password);
        $this->assertSame(0, DB::connection('canary')->table('account_sessions')->where('account_id', $account->id)->count());
    }

    public function test_temp_password_works_in_client_login_until_revoked(): void
    {
        config(['ot.client.auth_type' => 'session']);
        $account = $this->account();

        $this->actingAs($account)->post('/account/temp-password', ['hours' => 24])->assertRedirect('/account/temp-password');
        $plain = session('temp_plain');
        $this->assertNotEmpty($plain);

        $this->postJson('/login.php', ['type' => 'login', 'email' => 'tester@example.com', 'password' => $plain])
            ->assertOk()->assertJsonStructure(['session' => ['sessionkey']]);
        $this->assertNotNull(TempPassword::find($account->id)->last_used_at);

        $this->delete('/account/temp-password')->assertRedirect();
        $this->postJson('/login.php', ['type' => 'login', 'email' => 'tester@example.com', 'password' => $plain])
            ->assertJsonPath('errorCode', 3);
    }

    public function test_unlink_connection(): void
    {
        $account = $this->account();
        AccountConnection::create(['account_id' => $account->id, 'provider' => 'discord', 'provider_id' => '123', 'provider_name' => 'tester#1']);

        $this->actingAs($account)->get('/account/connections')->assertSee('Conectado como tester#1')->assertSee('Desvincular');
        $this->delete('/account/connections/discord')->assertRedirect();
        $this->assertDatabaseMissing('account_connections', ['account_id' => $account->id]);

        // Sem credenciais configuradas, o OAuth não fica exposto.
        $this->get('/connections/discord')->assertNotFound();
    }
}
