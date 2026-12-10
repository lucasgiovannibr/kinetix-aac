<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\DiscordAlert;
use App\Models\FraudAlert;
use App\Models\ShopOrder;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\WorldSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DiscordAlertTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK = 'https://discord.com/api/webhooks/1/test';

    /** Resposta do Discord falso: 204 aceita, 404 = webhook apagado. */
    private int $discordStatus = 204;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria', 'game_host' => '127.0.0.1', 'game_port' => 1]],
            'ot.alerts.discord_webhook' => self::WEBHOOK, 'ot.alerts.discord_role' => '555',
        ]);
        Http::fake([self::WEBHOOK => fn () => Http::response($this->discordStatus === 204 ? null : ['message' => 'Unknown Webhook'], $this->discordStatus)]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function snapshot(int $minutesAgo, bool $up): void
    {
        WorldSnapshot::create(['world_id' => 1, 'up' => $up, 'online' => $up ? 10 : 0, 'taken_at' => now()->subMinutes($minutesAgo)->startOfMinute()]);
    }

    public function test_nothing_is_sent_without_a_webhook(): void
    {
        config(['ot.alerts.discord_webhook' => null]);
        $this->snapshot(5, false);
        $this->snapshot(0, false);

        $this->artisan('ot:discord-alerts')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(0, DiscordAlert::count());
    }

    public function test_world_down_alerts_once_with_role_mention_and_again_when_it_is_back(): void
    {
        $this->snapshot(5, false);
        $this->snapshot(0, false);

        $this->artisan('ot:discord-alerts')->assertSuccessful();
        $this->artisan('ot:discord-alerts')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['content'] === '<@&555>' && $r['allowed_mentions']['roles'] === ['555']
            && $r['embeds'][0]['title'] === 'Auroria está fora do ar');

        $this->travel(5)->minutes();
        $this->snapshot(0, true);
        $this->artisan('ot:discord-alerts')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['embeds'][0]['title'] === 'Auroria voltou ao ar' && $r['content'] === null);
        $this->assertNotNull(DiscordAlert::where('kind', 'world_down')->sole()->resolved_at);
    }

    public function test_new_problems_of_each_kind_go_together_and_are_not_repeated(): void
    {
        $buyer = $this->account('buyer');
        $order = fn (int $minutesAgo) => ShopOrder::create([
            'account_id' => $buyer->id, 'product_type' => 'coins', 'product_id' => 'coins-250', 'product_name' => '250 Coins',
            'coins' => 250, 'amount' => 1000, 'currency' => 'brl', 'status' => 'paid', 'paid_at' => now()->subMinutes($minutesAgo),
        ]);
        $late = $order(30);
        $order(2);
        Ticket::create(['account_id' => $buyer->id, 'category' => 'payment', 'subject' => 'Coins não chegaram', 'status' => 'open', 'priority' => 'urgent', 'last_reply_at' => now()->subHours(5)]);
        Ticket::create(['account_id' => $buyer->id, 'category' => 'bug', 'subject' => 'Bug pequeno', 'status' => 'open', 'priority' => 'normal', 'last_reply_at' => now()->subDays(3)]);
        FraudAlert::raise('credit_missing', 'order:9', $buyer->id, 'danger', 'Chargeback aberto');
        FraudAlert::raise('many_accounts', 'ip:1', $buyer->id, 'info', 'Só para conferir');

        $this->artisan('ot:discord-alerts')->assertSuccessful();

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $r) => $r['embeds'][0]['title'] === 'Pedidos pagos sem crédito (1)' && str_contains($r['embeds'][0]['description'], "Pedido #{$late->id}"));
        Http::assertSent(fn (Request $r) => $r['embeds'][0]['title'] === 'Tickets fora do prazo (1)' && str_contains($r['embeds'][0]['description'], 'Coins não chegaram'));
        Http::assertSent(fn (Request $r) => $r['embeds'][0]['title'] === 'Alertas graves de fraude (1)' && str_contains($r['embeds'][0]['description'], 'Chargeback aberto'));

        $this->artisan('ot:discord-alerts')->assertSuccessful();
        Http::assertSentCount(3);
    }

    public function test_a_refused_message_is_not_marked_as_sent(): void
    {
        $this->discordStatus = 404;
        $this->snapshot(5, false);
        $this->snapshot(0, false);

        $this->artisan('ot:discord-alerts')->assertSuccessful();

        $this->assertSame(0, DiscordAlert::count());
    }

    public function test_admin_sends_a_test_message_and_other_staff_cannot_open_the_page(): void
    {
        $admin = $this->account('admin');
        StaffMember::create(['account_id' => $admin->id, 'role' => StaffRole::Admin]);
        $support = $this->account('support');
        StaffMember::create(['account_id' => $support->id, 'role' => StaffRole::Support]);

        $this->actingAs($support)->get(route('admin.alerts'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.alerts'))->assertOk()->assertSee('Alertas ligados');
        $this->post(route('admin.alerts.test'))->assertSessionHas('status', 'Mensagem de teste enviada. Confira o canal no Discord.');
        Http::assertSent(fn (Request $r) => $r['embeds'][0]['title'] === 'Teste de alertas' && str_contains($r['embeds'][0]['description'], 'admin'));
        $this->get(route('admin.alerts'))->assertSee('Teste enviado por admin');
    }
}
