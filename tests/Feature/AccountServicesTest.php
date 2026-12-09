<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\GameCode;
use App\Models\ShopOrder;
use App\Support\RecoveryKey;
use App\Support\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountServicesTest extends TestCase
{
    use RefreshDatabase;

    private function account(): Account
    {
        return Account::create(['name' => 'cliente', 'email' => 'cliente@example.com', 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    public function test_subscriptions_page_without_and_with_vip(): void
    {
        $acc = $this->account();
        $this->actingAs($acc)->get('/account/subscriptions')->assertOk()
            ->assertSee('Tempo restante da conta')->assertSee('Sem tempo VIP ativo')->assertSee('Você não tem nenhuma assinatura ativa.')->assertSee('Ver planos');

        DB::connection('canary')->table('accounts')->where('id', $acc->id)->update(['lastday' => time() + 10 * 86400]);
        $this->actingAs($acc->fresh())->get('/account/subscriptions')->assertSee('10 dias de VIP');
    }

    public function test_game_code_command_and_redeem(): void
    {
        $acc = $this->account();
        Artisan::call('ot:game-code', ['--days' => 7, '--coins' => 100]);
        $code = trim(Artisan::output());
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code);

        $this->actingAs($acc)->post('/account/game-code', ['code' => 'NAO-EXISTE'])->assertSessionHasErrors('code');
        $this->post('/account/game-code', ['code' => strtolower(str_replace('-', '', $code))])->assertRedirect('/account/game-code');

        $row = DB::connection('canary')->table('accounts')->where('id', $acc->id)->first();
        $this->assertSame(100, (int) $row->coins_transferable);
        $this->assertGreaterThan(time() + 6 * 86400, (int) $row->lastday);
        $this->get('/account/game-code')->assertSee($code)->assertSee('7 dias de VIP + 100');

        // Código de 1 uso não serve para outra conta.
        $other = Account::create(['name' => 'outra', 'email' => 'o@example.com', 'password' => sha1('x'), 'creation' => time()]);
        $this->actingAs($other)->post('/account/game-code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertSame(1, GameCode::first()->uses);
    }

    public function test_recovery_key_purchase_reveal_and_reset(): void
    {
        $acc = $this->account();
        $this->actingAs($acc)->get('/account/recovery-key')->assertOk()->assertSee('Comprar Recovery Key')->assertSee('/shop/recovery-key', false);

        // Simula o pagamento confirmado pelo webhook.
        $order = ShopOrder::create(['account_id' => $acc->id, 'product_type' => 'recovery_key', 'product_id' => 'recovery-key', 'product_name' => 'Recovery Key', 'amount' => 990, 'currency' => 'brl']);
        Shop::markPaid($order);
        Shop::markPaid($order->fresh()); // repetido não troca a chave

        $html = $this->get('/account/recovery-key')->assertSee('Anote a sua Recovery Key agora')->getContent();
        preg_match('/<p class="rk-key"[^>]*>([A-Z0-9-]+)<\/p>/', $html, $m);
        $key = $m[1];
        $this->assertTrue(RecoveryKey::matches($acc->id, $key));
        $this->post('/account/recovery-key/confirm')->assertRedirect('/account/manage');
        $this->get('/account/recovery-key')->assertDontSee($key)->assertSee('Ativa');

        auth()->logout();
        $this->post('/recover/key', ['account' => 'cliente', 'recovery_key' => 'ERRADA', 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1'])->assertSessionHasErrors('recovery_key');
        $this->post('/recover/key', ['account' => 'cliente', 'recovery_key' => strtolower($key), 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1'])->assertRedirect('/login');
        $this->assertTrue($acc->fresh()->checkPassword('novasenha1'));
        $this->post('/recover/key', ['account' => 'cliente', 'recovery_key' => $key, 'password' => 'outrasenha', 'password_confirmation' => 'outrasenha'])->assertSessionHasErrors('recovery_key');
    }
}
