<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null, 'ot.shop.currency' => 'brl']);
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(15, 0));
    }

    private function account(string $name, int $daysAgo = 100, ?StaffRole $role = null): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => now()->subDays($daysAgo)->timestamp]);
        if ($role) {
            StaffMember::create(['account_id' => $account->id, 'role' => $role]);
        }

        return $account;
    }

    private function order(Account $account, int $cents, int $daysAgo, array $extra = []): void
    {
        ShopOrder::create($extra + [
            'account_id' => $account->id, 'product_type' => 'coins', 'product_id' => 'coins-250', 'product_name' => '250 Coins',
            'coins' => 250, 'amount' => $cents, 'currency' => 'brl', 'status' => 'paid', 'paid_at' => now()->subDays($daysAgo),
        ]);
    }

    public function test_report_sums_the_period_and_compares_with_the_previous_one(): void
    {
        $veteran = $this->account('veteran');
        $newbie = $this->account('newbie', daysAgo: 3);
        $this->account('lurker', daysAgo: 2);
        $this->order($veteran, 2000, daysAgo: 40);
        $this->order($veteran, 5000, 2, ['product_type' => 'vip', 'product_id' => 'vip-30', 'product_name' => 'VIP 30 dias', 'coins' => 0]);
        $this->order($newbie, 1000, daysAgo: 1);
        $this->order($newbie, 9900, 1, ['status' => 'pending']);
        $this->order($newbie, 3000, 1, ['currency' => 'usd']);
        $this->order($veteran, 1500, 1, ['disputed_at' => now()]);

        $this->actingAs($this->account('manager', role: StaffRole::CommunityManager));
        $page = $this->get(route('admin.business', ['days' => 30]))->assertOk();

        $report = $page->viewData('totals');
        $this->assertSame(7500, $report['revenue']['value']);
        $this->assertSame(2000, $report['revenue']['previous']);
        $this->assertSame(275, $report['revenue']['change']);
        $this->assertSame(3, $report['orders']['value']);
        $this->assertSame(2, $report['payers']['value']);
        $this->assertSame(2, $report['newAccounts']['value']);
        $this->assertSame(['total' => 2, 'new' => 1, 'returning' => 1, 'newRevenue' => 1000, 'returningRevenue' => 6500], $page->viewData('payers'));
        $this->assertSame(['created' => 2, 'paying' => 1, 'rate' => 50], $page->viewData('conversion'));
        $this->assertSame('VIP 30 dias', $page->viewData('products')->first()->name);
        $this->assertSame('veteran', $page->viewData('topBuyers')->first()->name);

        $page->assertSee('R$ 75,00')->assertSee('+275% vs. anterior')->assertSee('Vendas em USD (fora do total)');
    }

    public function test_export_writes_one_row_per_day_and_is_audited(): void
    {
        $this->order($this->account('buyer'), 1250, daysAgo: 0);
        $this->actingAs($this->account('manager', role: StaffRole::CommunityManager));

        $csv = $this->get(route('admin.business.export', ['days' => 7]))->assertOk()->streamedContent();
        $lines = array_values(array_filter(explode("\n", trim($csv))));

        $this->assertCount(8, $lines);
        $this->assertStringContainsString('"Receita (BRL)";"Pedidos pagos"', $lines[0]);
        $this->assertStringEndsWith(';12,50;1;1;0', trim($lines[7]));
        $this->assertSame(7, StaffAuditLog::where('action', 'business.export')->sole()->data['days']);
    }

    public function test_staff_without_payments_permission_cannot_see_reports(): void
    {
        $this->actingAs($this->account('support', role: StaffRole::Support));

        $this->get(route('admin.business'))->assertForbidden();
        $this->get(route('admin.business.export'))->assertForbidden();
    }
}
