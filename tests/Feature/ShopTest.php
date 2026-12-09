<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\ShopSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => 'whsec_test', 'ot.shop.currency' => 'brl', 'ot.shop.coin_column' => 'coins_transferable']);
    }

    private function account(): Account
    {
        return Account::create(['name' => 'buyer', 'email' => 'buyer@example.com', 'password' => sha1('x'), 'creation' => time()]);
    }

    private function webhook(array $event, ?string $secret = 'whsec_test')
    {
        $payload = json_encode($event);
        $t = time();
        $sig = hash_hmac('sha256', "{$t}.{$payload}", $secret);

        return $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$sig}", 'CONTENT_TYPE' => 'application/json'], $payload);
    }

    private function checkout(Account $acc, string $product): ShopOrder
    {
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_'.$product, 'url' => 'https://checkout.stripe.com/c/pay/cs_test'])]);
        $this->actingAs($acc)->post("/shop/{$product}", ['terms' => '1'])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');

        return ShopOrder::latest('id')->firstOrFail();
    }

    public function test_shop_pages_require_login_and_terms(): void
    {
        $this->get('/shop')->assertRedirect('/login');
        $acc = $this->account();
        $this->actingAs($acc)->get('/shop')->assertOk()->assertSee('R$ 10,00')->assertSee('Escolher');
        $this->get('/shop/coins-250')->assertOk()->assertSee('Ir para o pagamento');
        $this->get('/shop/nope')->assertNotFound();
        $this->post('/shop/coins-250', [])->assertSessionHasErrors('terms');
        $this->assertSame(0, ShopOrder::count());
    }

    public function test_coins_purchase_is_credited_only_by_signed_webhook(): void
    {
        $acc = $this->account();
        $order = $this->checkout($acc, 'coins-1500');
        Http::assertSent(fn (HttpRequest $r) => $r['line_items[0][price_data][unit_amount]'] == 5500 && $r['mode'] === 'payment' && $r->hasHeader('Idempotency-Key'));
        $this->assertSame(1575, $order->coins);
        $this->get("/shop/orders/{$order->id}")->assertSee('Aguardando confirmação');

        $event = ['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_test_coins-1500', 'mode' => 'payment', 'payment_status' => 'paid', 'amount_total' => 5500, 'currency' => 'brl',
            'client_reference_id' => (string) $order->id, 'metadata' => ['order_id' => (string) $order->id],
        ]]];

        $this->webhook($event, 'wrong')->assertStatus(400);
        $this->assertSame('pending', $order->fresh()->status);

        $this->webhook($event)->assertOk();
        $this->webhook($event)->assertOk(); // repetido pelo Stripe: não credita duas vezes
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1575, (int) DB::connection('canary')->table('accounts')->where('id', $acc->id)->value('coins_transferable'));
        $this->assertSame(1, DB::connection('canary')->table('coins_transactions')->count());
        $this->get("/shop/orders/{$order->id}")->assertSee('já foi creditado');
    }

    public function test_wrong_amount_is_not_credited(): void
    {
        $acc = $this->account();
        $order = $this->checkout($acc, 'coins-250');
        $this->webhook(['type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_test_coins-250', 'mode' => 'payment', 'payment_status' => 'paid', 'amount_total' => 1, 'currency' => 'brl', 'metadata' => ['order_id' => (string) $order->id],
        ]]])->assertOk();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_vip_waits_until_account_is_offline(): void
    {
        $acc = $this->account();
        $player = DB::connection('canary')->table('players')->insertGetId(['name' => 'Online Guy', 'account_id' => $acc->id, 'deletion' => 0, 'conditions' => '']);
        DB::connection('canary')->table('players_online')->insert(['player_id' => $player]);

        $order = $this->checkout($acc, 'vip-30');
        $this->webhook(['type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_test_vip-30', 'mode' => 'payment', 'payment_status' => 'paid', 'amount_total' => 1500, 'currency' => 'brl', 'metadata' => ['order_id' => (string) $order->id],
        ]]])->assertOk();
        $this->assertTrue($order->fresh()->awaitingCredit());
        $this->assertSame(0, (int) DB::connection('canary')->table('accounts')->where('id', $acc->id)->value('lastday'));

        DB::connection('canary')->table('players_online')->delete();
        $this->artisan('ot:shop-credit')->assertSuccessful();
        $row = DB::connection('canary')->table('accounts')->where('id', $acc->id)->first();
        $this->assertEqualsWithDelta(time() + 30 * 86400, $row->lastday, 5);
        $this->assertContains((int) $row->premdays, [29, 30]);
        $this->assertFalse($order->fresh()->awaitingCredit());
    }

    public function test_subscription_flow_with_renewal_and_cancel(): void
    {
        $acc = $this->account();
        $order = $this->checkout($acc, 'sub-vip-plus');
        Http::assertSent(fn (HttpRequest $r) => $r['mode'] === 'subscription' && $r['line_items[0][price_data][recurring][interval]'] === 'month');

        $this->webhook(['type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_test_sub-vip-plus', 'mode' => 'subscription', 'subscription' => 'sub_123', 'payment_status' => 'paid',
            'amount_total' => 2190, 'currency' => 'brl', 'metadata' => ['order_id' => (string) $order->id],
        ]]])->assertOk();
        $this->assertSame(250, (int) DB::connection('canary')->table('accounts')->where('id', $acc->id)->value('coins_transferable'));
        $this->get('/shop/subscriptions')->assertSee('Sua assinatura: VIP Mensal + Coins')->assertSee('Cancelar renovação');
        $this->get('/shop/sub-vip-month')->assertRedirect('/shop/subscriptions');

        $renewal = ['type' => 'invoice.paid', 'data' => ['object' => ['id' => 'in_2', 'subscription' => 'sub_123', 'billing_reason' => 'subscription_cycle', 'amount_paid' => 2190, 'currency' => 'brl']]];
        $this->webhook($renewal)->assertOk();
        $this->webhook($renewal)->assertOk();
        $this->assertSame(2, ShopOrder::where('status', 'paid')->count());
        $this->assertSame(500, (int) DB::connection('canary')->table('accounts')->where('id', $acc->id)->value('coins_transferable'));

        Http::fake(['api.stripe.com/v1/subscriptions/sub_123' => Http::response(['id' => 'sub_123', 'cancel_at_period_end' => true])]);
        $this->post('/shop/subscriptions/cancel')->assertSessionHasNoErrors();
        $this->assertTrue(ShopSubscription::firstOrFail()->cancel_at_period_end);

        $this->webhook(['type' => 'customer.subscription.deleted', 'data' => ['object' => ['id' => 'sub_123', 'status' => 'canceled']]])->assertOk();
        $this->get('/shop/subscriptions')->assertSee('Assinar');
    }
}
