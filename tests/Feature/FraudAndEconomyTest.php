<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountFreeze;
use App\Models\Canary\Account;
use App\Models\FraudAlert;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FraudAndEconomyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null, 'ot.shop.currency' => 'brl',
            'services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => 'whsec_test',
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
    }

    private function account(string $name, array $extra = []): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => now()->subYear()->timestamp]);
        $account->forceFill($extra)->save();

        return $account;
    }

    private function character(Account $account, string $name, int $ip = 0, int $balance = 0): int
    {
        return DB::connection('canary')->table('players')->insertGetId(['name' => $name, 'account_id' => $account->id, 'level' => 50, 'conditions' => '', 'lastip' => $ip, 'balance' => $balance]);
    }

    private function staff(StaffRole $role = StaffRole::Admin): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function order(Account $account, array $extra = []): ShopOrder
    {
        return ShopOrder::create(array_merge([
            'account_id' => $account->id, 'product_type' => 'coins', 'product_id' => 'coins-750', 'product_name' => '750 Coins',
            'coins' => 750, 'amount' => 2900, 'currency' => 'brl', 'status' => 'paid', 'paid_at' => now()->subHour(), 'coins_credited_at' => now()->subHour(),
        ], $extra));
    }

    private function ledger(Account $account, int $amount, string $description, int $type = 1): void
    {
        DB::connection('canary')->table('coins_transactions')->insert([
            'account_id' => $account->id, 'type' => $type, 'coin_type' => 3, 'amount' => $amount, 'description' => $description, 'timestamp' => now(),
        ]);
    }

    private function transfer(Account $from, Account $to, string $fromName, string $toName, int $coins, int $time): void
    {
        DB::connection('canary')->table('store_history')->insert([
            ['account_id' => $to->id, 'description' => "{$fromName} transferred you this amount.", 'coin_type' => 1, 'coin_amount' => $coins, 'time' => $time],
            ['account_id' => $from->id, 'description' => "You transferred this amount to {$toName}", 'coin_type' => 1, 'coin_amount' => -$coins, 'time' => $time],
        ]);
    }

    private function rules(): array
    {
        return FraudAlert::orderBy('rule')->pluck('rule')->all();
    }

    public function test_economy_page_shows_coin_emission_store_spending_gold_and_market(): void
    {
        $buyer = $this->account('buyer');
        $this->order($buyer);
        $this->ledger($buyer, 250, 'Ajuste da equipe: evento');
        $playerId = $this->character($buyer, 'Rico Demais', balance: 987654);
        DB::connection('canary')->table('store_history')->insert(['account_id' => $buyer->id, 'description' => 'Magnificent Bed', 'coin_type' => 1, 'coin_amount' => -180, 'time' => now()->timestamp]);
        DB::connection('canary')->table('market_history')->insert([
            'player_id' => $playerId, 'sale' => 1, 'itemtype' => 3043, 'amount' => 2, 'price' => 5000, 'expires_at' => 0, 'inserted' => now()->subDay()->timestamp, 'state' => 255,
        ]);

        $this->actingAs($this->staff())->get(route('admin.economy'))->assertOk()
            ->assertSee('1.000')->assertSee('75%')
            ->assertSee('Magnificent Bed')
            ->assertSee('Rico Demais')->assertSee('987.654')
            ->assertSee('Item #3043')->assertSee('10.000');
    }

    public function test_economy_and_fraud_pages_require_payment_permission(): void
    {
        $this->actingAs($this->staff(StaffRole::GameMaster));

        $this->get(route('admin.economy'))->assertForbidden();
        $this->get(route('admin.fraud'))->assertForbidden();
    }

    public function test_detects_paid_orders_without_credit_double_credits_and_orphan_credits(): void
    {
        $buyer = $this->account('buyer');
        $this->order($buyer);
        $double = $this->order($buyer);
        $this->ledger($buyer, 750, "Loja do site: pedido #{$double->id}");
        $this->ledger($buyer, 750, "Loja do site: pedido #{$double->id}");
        $this->ledger($buyer, 5000, 'Loja do site: pedido #999');

        $this->artisan('ot:detect-fraud')->assertSuccessful();

        $this->assertSame(['credit_duplicate', 'credit_missing', 'credit_orphan'], $this->rules());
    }

    public function test_detects_new_account_receiving_coins_and_many_senders(): void
    {
        $fresh = $this->account('fresh', ['creation' => now()->subDays(2)->timestamp]);
        foreach (['Um', 'Dois', 'Tres'] as $i => $name) {
            $this->transfer($this->account("sender{$i}"), $fresh, "Sender {$name}", 'Fresh Char', 100, now()->subDay()->timestamp);
        }

        $this->artisan('ot:detect-fraud')->assertSuccessful();

        $this->assertSame(['new_account_transfer', 'transfer_funnel'], $this->rules());
        $this->assertSame('Sender Um, Sender Dois, Sender Tres', FraudAlert::where('rule', 'transfer_funnel')->sole()->details['De']);
    }

    public function test_detects_purchase_followed_by_transfer_but_not_small_transfers(): void
    {
        $buyer = $this->account('buyer');
        $order = $this->order($buyer, ['paid_at' => now()->subDays(2)]);
        $this->ledger($buyer, 750, "Loja do site: pedido #{$order->id}");
        $this->transfer($buyer, $this->account('receiver'), 'Buyer Char', 'Receiver Char', 100, now()->subDays(2)->addHour()->timestamp);

        $this->artisan('ot:detect-fraud');
        $this->assertSame([], $this->rules());

        $this->transfer($buyer, $this->account('other'), 'Buyer Char', 'Other Char', 500, now()->subDays(2)->addHours(3)->timestamp);
        $this->artisan('ot:detect-fraud');
        $this->assertSame(['buy_then_transfer'], $this->rules());
    }

    public function test_detects_staff_giving_coins_to_account_on_the_same_ip(): void
    {
        $staff = $this->staff();
        $this->character($staff, 'Gm Char', 1234567);
        $friend = $this->account('friend');
        $this->character($friend, 'Friend Char', 1234567);

        StaffAuditLog::record('coins.adjust', ['type' => 'account', 'id' => $friend->id, 'label' => 'friend'], 'Presente', ['amount' => 1500], actor: $staff);
        $this->artisan('ot:detect-fraud');
        $this->artisan('ot:detect-fraud');

        $this->assertSame(['staff_large_adjust', 'staff_related_adjust'], $this->rules());
    }

    public function test_detects_bazaar_bid_from_the_sellers_ip(): void
    {
        $seller = $this->account('seller');
        $playerId = $this->character($seller, 'Leiloado', 7654321);
        $bidder = $this->account('bidder');
        $this->character($bidder, 'Laranja', 7654321);
        $db = DB::connection('canary');
        $auction = $db->table('character_auctions')->insertGetId([
            'player_id' => $playerId, 'seller_account_id' => $seller->id, 'status' => 1, 'start_bid' => 100, 'fee' => 50,
            'commission_percent' => 12, 'created_at' => time(), 'start_at' => time(), 'end_at' => now()->addDay()->timestamp,
        ]);
        $db->table('character_auction_bids')->insert(['auction_id' => $auction, 'account_id' => $bidder->id, 'bid_limit' => 500, 'reserved' => 500, 'created_at' => time()]);

        $this->artisan('ot:detect-fraud');

        $alert = FraudAlert::sole();
        $this->assertSame('bazaar_shared_ip', $alert->rule);
        $this->assertSame($bidder->id, $alert->account_id);
    }

    public function test_staff_closes_an_alert_with_a_note(): void
    {
        $alert = FraudAlert::raise('credit_missing', 'order:1', $this->account('buyer')->id, 'danger', 'Pedido #1 sem crédito');
        $this->actingAs($this->staff());

        $this->post(route('admin.fraud.close', $alert), ['status' => 'dismissed'])
            ->assertSessionHasErrors(['note' => 'O campo observação é obrigatório.']);

        $this->post(route('admin.fraud.close', $alert), ['status' => 'dismissed', 'note' => 'Crédito feito à mão pelo suporte'])
            ->assertSessionHas('status', 'Alerta marcado como falso positivo.');
        $this->assertSame('dismissed', $alert->fresh()->status);
        $this->assertSame('Crédito feito à mão pelo suporte', StaffAuditLog::where('action', 'fraud.dismissed')->sole()->reason);
        $this->get(route('admin.fraud', ['status' => 'dismissed']))->assertOk()->assertSee('Pedido #1 sem crédito');
    }

    public function test_stripe_dispute_flags_order_raises_alert_and_freezes_economy(): void
    {
        $buyer = $this->account('buyer');
        $order = $this->order($buyer, ['stripe_payment_intent_id' => 'pi_123']);
        $payload = json_encode(['type' => 'charge.dispute.created', 'data' => ['object' => [
            'id' => 'dp_1', 'payment_intent' => 'pi_123', 'charge' => 'ch_1', 'amount' => 2900, 'currency' => 'brl', 'reason' => 'fraudulent',
        ]]]);
        $t = time();
        $signature = hash_hmac('sha256', "{$t}.{$payload}", 'whsec_test');

        $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$signature}", 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();

        $this->assertNotNull($order->fresh()->disputed_at);
        $this->assertSame('dispute', FraudAlert::sole()->rule);
        $freeze = AccountFreeze::sole();
        $this->assertSame($buyer->id, $freeze->account_id);
        $this->assertSame('economy', $freeze->level);
        $this->assertNull($freeze->frozen_by);
    }
}
