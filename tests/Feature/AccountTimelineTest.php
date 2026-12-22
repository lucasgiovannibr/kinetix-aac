<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Support\CoinLedger;
use App\Support\Punishments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AccountTimelineTest extends TestCase
{
    use RefreshDatabase;

    private Account $target;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            'ot.client.login_confirmation_days' => 0, // contas de um ano que nunca jogaram; coberto em ClientLoginTest
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
        $this->target = $this->account('target');
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => now()->subYear()->timestamp]);
    }

    private function staff(StaffRole $role): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function history(Account $staff, array $query = []): TestResponse
    {
        return $this->actingAs($staff)->get(route('admin.players.show', ['account' => $this->target->id, 'tab' => 'history'] + $query))->assertOk();
    }

    /** @return list<string> */
    private function titles(TestResponse $page): array
    {
        return collect($page->viewData('history')['items']->items())->pluck('title')->all();
    }

    public function test_player_access_and_security_changes_are_recorded_with_ip(): void
    {
        $this->post(route('login.store'), ['login' => 'target', 'password' => 'errada']);
        $this->post(route('login.store'), ['login' => 'target', 'password' => 'errada']);
        $this->post(route('login.store'), ['login' => 'target', 'password' => 'segredo123'])->assertRedirect();
        $this->post(route('account.email.update'), ['email' => 'novo@example.com', 'email_confirmation' => 'novo@example.com', 'password' => 'segredo123'])->assertSessionHasNoErrors();
        $this->postJson('/api/login', ['type' => 'login', 'email' => 'novo@example.com', 'password' => 'segredo123'])->assertOk();

        $events = AccountEvent::where('account_id', $this->target->id)->orderBy('id')->get();
        $this->assertSame(['login_failed', 'login', 'email_change', 'game_login'], $events->pluck('type')->all());
        $this->assertSame('target@example.com → novo@example.com', $events[2]->detail);
        $this->assertSame(['127.0.0.1'], $events->pluck('ip')->unique()->all());
    }

    public function test_history_merges_every_source_once_from_newest_to_oldest(): void
    {
        $admin = $this->staff(StaffRole::Admin);
        DB::connection('canary')->table('players')->insert(['name' => 'Heroi', 'account_id' => $this->target->id, 'conditions' => '', 'lastlogin' => now()->subDays(6)->timestamp]);
        AccountEvent::create(['account_id' => $this->target->id, 'type' => 'login', 'ip' => '203.0.113.7'])->forceFill(['created_at' => now()->subDays(5)])->save();
        ShopOrder::create(['account_id' => $this->target->id, 'product_type' => 'coins', 'product_id' => 'coins-250', 'product_name' => '250 Coins', 'coins' => 250,
            'amount' => 2000, 'currency' => 'brl', 'status' => 'paid', 'paid_at' => now()->subDays(4)]);
        Ticket::create(['account_id' => $this->target->id, 'category' => 'account', 'subject' => 'Nao consigo entrar', 'status' => 'open'])->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->actingAs($admin);
        // O banimento grava o horário com time(), que não acompanha travelTo(): só o ajuste fica no passado.
        $this->travelTo(now()->subHour(), fn () => CoinLedger::adjust($this->target, 50, 'coins', 'Compensacao'));
        $this->assertNull(Punishments::banAccount($this->target, 'Uso de bot', 7, $admin));

        $page = $this->history($admin);

        $this->assertSame(['Conta banida', 'Coins ajustadas', 'Abriu um ticket: Nao consigo entrar', 'Compra: 250 Coins', 'Entrou no site', 'Última entrada no jogo com Heroi', 'Conta criada'], $this->titles($page));
        $page->assertSee('R$ 20,00 · Pago')->assertSee('203.0.113.7')->assertSee('Duração: 7 dias');

        $this->assertSame(['Coins ajustadas', 'Compra: 250 Coins'], $this->titles($this->history($admin, ['kind' => 'money'])));
        $this->assertSame(['Compra: 250 Coins', 'Entrou no site'], $this->titles($this->history($admin, [
            'from' => now()->subDays(5)->format('Y-m-d'), 'to' => now()->subDays(4)->format('Y-m-d'),
        ])));
        $this->assertCount(7, $this->titles($this->history($admin, ['from' => 'ontem', 'kind' => 'nada'])));
    }

    public function test_pages_do_not_skip_or_repeat_records_of_different_sources(): void
    {
        $admin = $this->staff(StaffRole::Admin);
        foreach (range(1, 40) as $i) {
            AccountEvent::create(['account_id' => $this->target->id, 'type' => 'login', 'ip' => "10.0.0.{$i}"])->forceFill(['created_at' => now()->subHours($i * 2)])->save();
            DB::connection('canary')->table('coins_transactions')->insert(['account_id' => $this->target->id, 'type' => 1, 'coin_type' => 1, 'amount' => $i,
                'description' => "Premio {$i}", 'timestamp' => now()->subHours($i * 2 + 1)]);
        }

        $items = collect([1, 2, 3])->flatMap(fn (int $page) => $this->history($admin, ['page' => $page])->viewData('history')['items']->items());

        $this->assertCount(81, $items);
        $this->assertCount(81, $items->unique(fn (object $i) => $i->title.$i->ip.$i->detail));
        $dates = $items->map(fn (object $i) => $i->date->getTimestamp())->all();
        $this->assertSame(collect($dates)->sortDesc()->values()->all(), $dates);
    }

    public function test_support_gets_no_payment_link_and_finds_the_account_by_a_recorded_ip(): void
    {
        $support = $this->staff(StaffRole::Support);
        $order = ShopOrder::create(['account_id' => $this->target->id, 'product_type' => 'vip', 'product_id' => 'vip-30', 'product_name' => 'VIP 30 dias',
            'amount' => 1500, 'currency' => 'brl', 'status' => 'pending']);
        AccountEvent::create(['account_id' => $this->target->id, 'type' => 'login', 'ip' => '203.0.113.7']);

        $this->history($support)->assertSee('VIP 30 dias')->assertDontSee(route('admin.payments.show', $order));
        $this->get(route('admin.players', ['q' => '203.0.113.7']))->assertOk()->assertSee('target');

        $this->actingAs($this->target)->get(route('admin.players.show', ['account' => $this->target->id, 'tab' => 'history']))->assertForbidden();
    }

    public function test_old_accesses_are_deleted_and_other_events_only_lose_the_ip(): void
    {
        config(['ot.account_events.days' => 180]);
        foreach (['login' => 181, 'password_change' => 181, 'game_login' => 179] as $type => $days) {
            AccountEvent::create(['account_id' => $this->target->id, 'type' => $type, 'ip' => '203.0.113.7'])->forceFill(['created_at' => now()->subDays($days)])->save();
        }

        $this->artisan('ot:prune-account-events')->assertSuccessful();

        $this->assertSame(['password_change' => null, 'game_login' => '203.0.113.7'], AccountEvent::orderBy('id')->pluck('ip', 'type')->all());
        $this->assertSame(0, StaffAuditLog::count());
    }
}
