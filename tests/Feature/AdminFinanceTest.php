<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null, 'ot.shop.coin_column' => 'coins_transferable']);
    }

    /** @param  array<string, int>  $balances  colunas de saldo (coins, coins_transferable) */
    private function account(string $name, array $balances = []): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        if ($balances) {
            DB::connection('canary')->table('accounts')->where('id', $account->id)->update($balances);
        }

        return $account;
    }

    private function staff(StaffRole $role = StaffRole::Admin): Account
    {
        $account = $this->account('staff'.strtolower($role->name));
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function order(Account $account, array $extra = []): ShopOrder
    {
        return ShopOrder::create(array_merge([
            'account_id' => $account->id, 'product_type' => 'coins', 'product_id' => 'coins-250', 'product_name' => '250 Coins',
            'coins' => 250, 'vip_days' => 0, 'amount' => 1000, 'currency' => 'brl', 'status' => 'paid', 'paid_at' => now(),
        ], $extra));
    }

    public function test_payment_pages_need_the_payments_permission(): void
    {
        $this->actingAs($this->staff(StaffRole::Support))->get('/admin/payments')->assertForbidden();
        $this->get('/admin/coins')->assertForbidden();
    }

    public function test_payments_list_filters_orders_waiting_for_credit(): void
    {
        $buyer = $this->account('buyer');
        $this->order($buyer, ['product_name' => 'Pedido creditado', 'coins_credited_at' => now()]);
        $this->order($buyer, ['product_name' => 'Pedido sem crédito']);
        $this->order($buyer, ['product_name' => 'Pedido pendente', 'status' => 'pending', 'paid_at' => null]);

        $this->actingAs($this->staff(StaffRole::CommunityManager));

        $this->get('/admin/payments')->assertOk()
            ->assertSee('Pedido creditado')->assertSee('Pedido pendente')
            ->assertSee('1 pedido pago ainda não foi creditado');
        $this->get('/admin/payments?status=uncredited')->assertOk()
            ->assertSee('Pedido sem crédito')->assertDontSee('Pedido creditado')->assertDontSee('Pedido pendente');
        $this->get('/admin/payments?search=buyer')->assertOk()->assertSee('Pedido pendente');
    }

    public function test_revenue_is_summed_per_currency(): void
    {
        $buyer = $this->account('buyer');
        $this->order($buyer, ['amount' => 1000, 'coins_credited_at' => now()]);
        $this->order($buyer, ['amount' => 2500, 'currency' => 'usd', 'coins_credited_at' => now()]);

        $this->actingAs($this->staff())->get('/admin/payments')->assertOk()
            ->assertSee('R$ 10,00 + 25,00 USD');
    }

    public function test_period_filter_and_csv_export_follow_the_list_filters(): void
    {
        $buyer = $this->account('buyer');
        $this->order($buyer, ['product_name' => 'Compra antiga', 'created_at' => now()->subDays(40), 'coins_credited_at' => now()]);
        $this->order($buyer, ['product_name' => 'Compra recente', 'amount' => 1990, 'coins_credited_at' => now()]);
        $staff = $this->staff();
        $from = now()->subDays(7)->format('Y-m-d');

        $this->actingAs($staff)->get("/admin/payments?from={$from}")->assertOk()
            ->assertSee('Compra recente')->assertDontSee('Compra antiga')->assertSee('Receita por dia')->assertSee('O que vendeu no mês');

        $csv = $this->get("/admin/payments/export?from={$from}")->assertOk()->streamedContent();
        $this->assertStringContainsString('buyer;"Compra recente";Coins;19,90;BRL;Pago;250;0;Sim', $csv);
        $this->assertStringNotContainsString('Compra antiga', $csv);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'order.export', 'account_id' => $staff->id]);
    }

    public function test_order_page_shows_progress_and_the_account_other_orders(): void
    {
        $buyer = $this->account('buyer');
        $first = $this->order($buyer, ['product_name' => 'Primeira compra', 'coins_credited_at' => now()]);
        $order = $this->order($buyer, ['product_name' => 'VIP 30 dias', 'coins' => 0, 'vip_days' => 30, 'amount' => 2500]);

        $this->actingAs($this->staff())->get("/admin/payments/{$order->id}")->assertOk()
            ->assertSeeInOrder(['Pedido criado', 'Pagamento confirmado', '30 dias de VIP creditados', 'Pendente'])
            ->assertSee("#{$first->id}")->assertSee('Primeira compra')->assertSee('R$ 35,00');
    }

    public function test_coin_page_summarises_sources_and_filters_large_and_other_movements(): void
    {
        $player = $this->account('player', ['coins_transferable' => 300, 'coins' => 50]);
        $tx = fn (int $type, int $amount, string $description, string $when = 'now') => DB::connection('canary')->table('coins_transactions')->insert([
            'account_id' => $player->id, 'type' => $type, 'coin_type' => 3, 'amount' => $amount, 'description' => $description, 'timestamp' => now()->modify($when),
        ]);
        $tx(1, 250, 'Loja do site: pedido #1');
        $tx(1, 9000, 'Ajuste da equipe: evento');
        $tx(2, 40, 'Comprou no Store do jogo');
        $tx(1, 70, 'Loja do site: pedido antigo', '-60 days');
        $this->actingAs($this->staff());

        $this->get('/admin/coins')->assertOk()
            ->assertSee('Em circulação')->assertSee('350')->assertSee('De onde vieram neste mês')->assertSee('Outros (jogo, servidor)');
        $this->get('/admin/coins?large=1')->assertSee('Ajuste da equipe: evento')->assertDontSee('Loja do site: pedido #1');
        $this->get('/admin/coins?source=other')->assertSee('Comprou no Store do jogo')->assertDontSee('Ajuste da equipe: evento');
        $this->get('/admin/coins?from='.now()->subDays(7)->format('Y-m-d'))->assertSee('Loja do site: pedido #1')->assertDontSee('pedido antigo');

        $csv = $this->get('/admin/coins/export?source=shop')->assertOk()->streamedContent();
        $this->assertStringContainsString('player;"Loja do site: pedido #1";Transferíveis;250;', $csv);
        $this->assertStringNotContainsString('Ajuste da equipe', $csv);
    }

    public function test_adjust_form_lookup_shows_the_account_balance_to_coin_managers_only(): void
    {
        $this->account('player', ['coins_transferable' => 1200, 'coins' => 30]);

        $this->actingAs($this->staff())->getJson('/admin/coins/lookup?account=player')
            ->assertExactJson(['found' => true, 'name' => 'player', 'coins_transferable' => 1200, 'coins' => 30]);
        $this->getJson('/admin/coins/lookup?account=ninguem')->assertExactJson(['found' => false]);

        $this->actingAs($this->staff(StaffRole::CommunityManager))->getJson('/admin/coins/lookup?account=player')->assertForbidden();
    }

    public function test_staff_can_credit_a_paid_order_again(): void
    {
        $buyer = $this->account('buyer', ['coins_transferable' => 10]);
        $order = $this->order($buyer);

        $this->actingAs($this->staff())->post("/admin/payments/{$order->id}/credit")->assertSessionHas('status', 'Pedido creditado.');

        $this->assertSame(260, (int) $buyer->fresh()->coins_transferable);
        $this->assertNotNull($order->fresh()->coins_credited_at);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'order.credit', 'target_id' => $order->id]);
    }

    public function test_only_coin_managers_can_credit_or_adjust(): void
    {
        $order = $this->order($this->account('buyer'));
        $this->actingAs($this->staff(StaffRole::CommunityManager));

        $this->post("/admin/payments/{$order->id}/credit")->assertForbidden();
        $this->post('/admin/coins/adjust', ['account' => 'buyer', 'operation' => 'add', 'amount' => 5, 'column' => 'coins', 'reason' => 'Teste'])->assertForbidden();
    }

    public function test_adjusting_coins_updates_balance_ledger_and_audit(): void
    {
        $player = $this->account('player', ['coins_transferable' => 100]);
        $this->actingAs($this->staff());

        $this->post('/admin/coins/adjust', ['account' => 'player', 'operation' => 'add', 'amount' => 50, 'column' => 'coins_transferable', 'reason' => 'Bug no evento'])
            ->assertSessionHas('status', '50 coins dadas para player.');
        $this->post('/admin/coins/adjust', ['account' => (string) $player->id, 'operation' => 'remove', 'amount' => 30, 'column' => 'coins_transferable', 'reason' => 'Devolução'])
            ->assertSessionHasNoErrors();

        $this->assertSame(120, (int) $player->fresh()->coins_transferable);
        $this->assertDatabaseHas('coins_transactions', ['account_id' => $player->id, 'type' => 1, 'coin_type' => 3, 'amount' => 50, 'description' => 'Ajuste da equipe: Bug no evento'], 'canary');
        $this->assertDatabaseHas('coins_transactions', ['account_id' => $player->id, 'type' => 2, 'coin_type' => 3, 'amount' => 30], 'canary');
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'coins.adjust', 'target_id' => $player->id, 'reason' => 'Bug no evento']);

        $this->get('/admin/coins')->assertOk()->assertSee('Ajuste da equipe: Bug no evento')->assertSee('+50');
    }

    public function test_coins_cannot_go_below_zero_or_reach_unknown_accounts(): void
    {
        $player = $this->account('player', ['coins' => 10]);
        $this->actingAs($this->staff());

        $this->post('/admin/coins/adjust', ['account' => 'player', 'operation' => 'remove', 'amount' => 11, 'column' => 'coins', 'reason' => 'Teste'])
            ->assertSessionHasErrors('amount');
        $this->post('/admin/coins/adjust', ['account' => 'ninguem', 'operation' => 'add', 'amount' => 1, 'column' => 'coins', 'reason' => 'Teste'])
            ->assertSessionHasErrors('account');

        $this->assertSame(10, (int) $player->fresh()->coins);
        $this->assertSame(0, DB::connection('canary')->table('coins_transactions')->count());
    }

    public function test_dashboard_lists_what_needs_attention(): void
    {
        $this->order($this->account('buyer'));

        $this->actingAs($this->staff())->get('/admin')->assertOk()
            ->assertSee('Precisa de atenção')
            ->assertSeeInOrder(['Pedidos pagos sem crédito', '1'])
            ->assertSee('Receita do mês');

        $this->actingAs($this->staff(StaffRole::Support))->get('/admin')->assertOk()
            ->assertDontSee('Receita do mês')->assertDontSee('Pedidos pagos sem crédito');
    }
}
