<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Support\Shop;
use App\Support\Totp;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TwoFactorAndProfileTest extends TestCase
{
    use RefreshDatabase;

    private function account(): Account
    {
        return Account::create(['name' => 'seguro', 'email' => 'seguro@example.com', 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    private function giveRecoveryKey(Account $acc): string
    {
        $order = ShopOrder::create(['account_id' => $acc->id, 'product_type' => 'recovery_key', 'product_id' => 'recovery-key', 'product_name' => 'Recovery Key', 'amount' => 990, 'currency' => 'brl']);
        Shop::markPaid($order);

        return Crypt::decryptString(DB::table('account_recovery_keys')->where('account_id', $acc->id)->value('reveal'));
    }

    public function test_totp_matches_rfc_vector(): void
    {
        // RFC 6238, SHA-1, T = 59 s: 94287082 (últimos 6 dígitos).
        $this->assertSame('287082', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
        $this->assertSame(1, Totp::verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', 59));
    }

    public function test_app_2fa_needs_recovery_key_then_protects_site_and_client_login(): void
    {
        $acc = $this->account();
        $this->actingAs($acc)->post('/account/2fa/start', ['method' => 'app']);
        $this->get('/account/manage')->assertSee('Comprar Recovery Key');

        $key = $this->giveRecoveryKey($acc);
        $this->get('/account/manage')->assertSee('Digite sua Recovery Key para configurar');
        $this->post('/account/2fa/app/key', ['key' => ['AAAAA', 'BBBBB', 'CCCCC', 'DDDDD']])->assertSessionHasErrors('twofa');
        $this->post('/account/2fa/app/key', ['key' => explode('-', $key)]);
        $secret = session('2fa_secret');
        $this->get('/account/manage')->assertSee('otpauth://totp/', false);
        $this->post('/account/2fa/app/confirm', ['code' => '000000'])->assertSessionHasErrors('twofa');
        $this->post('/account/2fa/app/confirm', ['code' => Totp::code($secret, intdiv(time(), 30) - 1)]);
        $this->assertSame('app', TwoFactor::method($acc->id));
        $this->get('/account/manage')->assertSee('2FA Ativado');

        // Login no site pede o código.
        auth()->logout();
        $this->post('/login', ['login' => 'seguro', 'password' => 'segredo123'])->assertRedirect('/login/2fa');
        $this->assertGuest();
        $this->post('/login/2fa', ['code' => '111111'])->assertSessionHasErrors('code');
        $this->post('/login/2fa', ['code' => Totp::code($secret, intdiv(time(), 30))])->assertRedirect('/account');
        $this->assertAuthenticatedAs($acc);

        // Client: sem token = erro 6; código já usado não vale de novo.
        auth()->logout();
        $this->postJson('/api/login', ['type' => 'login', 'email' => 'seguro', 'password' => 'segredo123'])->assertJson(['errorCode' => 6]);
        $this->postJson('/api/login', ['type' => 'login', 'email' => 'seguro', 'password' => 'segredo123', 'token' => Totp::code($secret, intdiv(time(), 30))])->assertJson(['errorCode' => 6]);
        $this->postJson('/api/login', ['type' => 'login', 'email' => 'seguro', 'password' => 'segredo123', 'token' => Totp::code($secret, intdiv(time(), 30) + 1)])->assertJsonStructure(['session']);

        // Recovery Key remove o 2FA.
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->post('/recover/key', ['account' => 'seguro', 'recovery_key' => $key, 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1'])->assertRedirect('/login');
        $this->assertNull(TwoFactor::method($acc->id));
    }

    public function test_email_2fa_enable_login_and_disable(): void
    {
        Mail::fake();
        $acc = $this->account();
        // O código real vai por e-mail; aqui gravamos um código conhecido no lugar dele.
        $this->actingAs($acc)->post('/account/2fa/start', ['method' => 'email']);
        $this->get('/account/manage')->assertSee('Ativar 2FA por E-mail')->assertSee('Solicitar');
        $this->post('/account/2fa/email/request');
        $this->get('/account/manage')->assertSee('Digite o código de 6 dígitos');
        Cache::put("2fa:enable:{$acc->id}", ['hash' => hash('sha256', '123456'), 'tries' => 0], 600);
        $this->post('/account/2fa/email/confirm', ['code' => '654321'])->assertSessionHasErrors('twofa');
        $this->post('/account/2fa/email/confirm', ['code' => '123456']);
        $this->assertSame('email', TwoFactor::method($acc->id));

        Cache::put("2fa:login:{$acc->id}", ['hash' => hash('sha256', '222222'), 'tries' => 0], 600);
        $this->post('/account/2fa/disable', ['password' => 'errada', 'code' => '222222'])->assertSessionHasErrors('twofa');
        $this->post('/account/2fa/disable', ['password' => 'segredo123', 'code' => '222222']);
        $this->assertNull(TwoFactor::method($acc->id));
    }

    public function test_personal_info_editable_every_30_days(): void
    {
        $acc = $this->account();
        $this->actingAs($acc)->get('/account/manage')->assertSee('Informações Pessoais')->assertSee('Preencha seus dados');
        $this->post('/account/profile', ['full_name' => 'Joao 123', 'country' => 'Brazil'])->assertSessionHasErrors('full_name');
        $this->post('/account/profile', ['full_name' => 'Joao', 'country' => 'Brazil', 'birth_date' => now()->addDay()->toDateString()])->assertSessionHasErrors('birth_date');
        $this->post('/account/profile', ['full_name' => 'joão da silva', 'country' => 'Brazil', 'phone' => '+55 (31) 99999-0000', 'birth_date' => '1995-12-15'])->assertSessionHasNoErrors();
        $this->get('/account/manage')->assertSee('Data de Nascimento')->assertSee('15 de dezembro de 1995');
        $this->get('/account/manage')->assertSee('JOÃO DA SILVA')->assertSee('+5531999990000')->assertSee('Próxima edição disponível em');
        $this->post('/account/profile', ['full_name' => 'Outro Nome', 'country' => 'Brazil'])->assertSessionHasErrors('profile');
    }
}
