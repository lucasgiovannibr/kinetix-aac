<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Models\FraudAlert;
use App\Models\StaffMember;
use App\Support\DiscordAlerts;
use App\Support\LoginDetector;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SuspiciousLoginTest extends TestCase
{
    use RefreshDatabase;

    private const HOME = '203.0.113.7';

    private const ABROAD = '198.51.100.9';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
            'ot.fraud.new_network_hours' => 24, 'ot.fraud.stuffing_accounts' => 3, 'ot.fraud.attack_ips' => 3, 'ot.fraud.shared_ip_accounts' => 4,
        ]);
    }

    private function account(string $name, ?StaffRole $role = null): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => now()->subYear()->timestamp]);
        if ($role) {
            StaffMember::create(['account_id' => $account->id, 'role' => $role]);
        }

        return $account;
    }

    private function event(Account $account, string $type, string $ip, Carbon $at, ?string $country = null): void
    {
        (new AccountEvent)->forceFill(['account_id' => $account->id, 'type' => $type, 'ip' => $ip, 'country' => $country, 'created_at' => $at])->save();
    }

    /** @return list<string> regra:gravidade dos alertas criados */
    private function detect(): array
    {
        LoginDetector::run();

        return FraudAlert::orderBy('id')->get()->map(fn (FraudAlert $a) => "{$a->rule}:{$a->severity}")->all();
    }

    public function test_account_changes_right_after_a_login_from_a_new_network_raise_one_alert_each(): void
    {
        $victim = $this->account('victim');
        $this->event($victim, 'login', self::HOME, now()->subDays(20));
        $this->event($victim, 'login', self::ABROAD, now()->subHours(3));
        $this->event($victim, 'email_change', self::ABROAD, now()->subHours(2));
        $this->event($victim, 'password_change', self::ABROAD, now()->subHours(2));
        DB::connection('canary')->table('store_history')->insert([
            'account_id' => $victim->id, 'description' => 'You transferred this amount to Ladrao', 'coin_type' => 1, 'coin_amount' => -500, 'time' => now()->subHour()->timestamp,
        ]);

        $this->assertSame(['account_takeover:danger', 'account_takeover:warning', 'account_takeover:danger'], $this->detect());
        $this->assertSame('Ladrao', FraudAlert::latest('id')->first()->details['Para']);
        $this->assertCount(3, $this->detect());
    }

    public function test_changing_ip_inside_a_known_network_or_without_history_is_not_suspicious(): void
    {
        $regular = $this->account('regular');
        $this->event($regular, 'login', self::HOME, now()->subDays(20));
        $this->event($regular, 'password_change', '203.0.200.1', now()->subHour());

        $newcomer = $this->account('newcomer');
        $this->event($newcomer, 'login', self::ABROAD, now()->subHours(2));
        $this->event($newcomer, 'email_change', self::ABROAD, now()->subHour());

        $moved = $this->account('moved');
        $this->event($moved, 'login', self::HOME, now()->subDays(20));
        $this->event($moved, 'login', '192.0.2.5', now()->subDays(5));
        $this->event($moved, 'password_change', '192.0.2.5', now()->subHour());

        $this->assertSame([], $this->detect());
    }

    public function test_one_ip_failing_on_many_accounts_flags_the_ip_and_the_account_it_entered(): void
    {
        $regular = $this->account('cafe');
        $this->event($regular, 'login', self::ABROAD, now()->subDays(2));
        foreach (['a', 'b', 'c'] as $name) {
            $this->event($this->account("alvo{$name}"), 'login_failed', self::ABROAD, now()->subHours(5));
        }
        $this->event($regular, 'login', self::ABROAD, now()->subHours(4));
        $this->event($broken = $this->account('invadida'), 'login', self::ABROAD, now()->subHours(4));

        $this->assertSame(['login_stuffing:warning', 'login_stuffing:danger'], $this->detect());
        $this->assertSame($broken->id, FraudAlert::where('severity', 'danger')->sole()->account_id);
    }

    public function test_attacked_account_shared_ip_new_country_and_staff_on_a_new_network(): void
    {
        $target = $this->account('alvo');
        foreach (['192.0.2.1', '192.0.2.2', '192.0.2.3'] as $ip) {
            $this->event($target, 'login_failed', $ip, now()->subHour());
        }
        $this->assertSame(['login_attack:warning'], $this->detect());

        FraudAlert::query()->delete();
        $staff = $this->account('gm', StaffRole::GameMaster);
        $this->event($staff, 'login', self::HOME, now()->subDays(9));
        $this->event($staff, 'login', '10.1.0.1', now()->subHour());
        $traveler = $this->account('viajante');
        $this->event($traveler, 'login', '10.2.0.1', now()->subDays(9), 'BR');
        $this->event($traveler, 'login', '10.2.0.1', now()->subHour(), 'PT');
        foreach (['x', 'y', 'z', 'w'] as $name) {
            $this->event($this->account("multi{$name}"), 'game_login', '10.3.0.1', now()->subHour());
        }

        $this->assertSame(['login_attack:warning', 'staff_new_network:warning', 'new_country:warning', 'shared_login_ip:info'], $this->detect());
    }

    public function test_wrong_two_factor_code_from_a_new_network_means_the_password_leaked(): void
    {
        config(['ot.account_events.country_header' => 'CF-IPCountry']);
        $account = $this->account('protegida');
        $this->event($account, 'login', self::HOME, now()->subDays(20));
        TwoFactor::enable($account->id, 'email');

        $this->withHeader('CF-IPCountry', 'pt')->withServerVariables(['REMOTE_ADDR' => self::ABROAD])
            ->postJson('/api/login', ['type' => 'login', 'email' => 'protegida@example.com', 'password' => 'segredo123', 'token' => '000000'])->assertJsonPath('errorCode', 6);

        $event = AccountEvent::where('type', 'code_failed')->sole();
        $this->assertSame([self::ABROAD, 'PT'], [$event->ip, $event->country]);
        $this->assertSame(['password_known:warning'], $this->detect());
    }

    public function test_support_sees_login_alerts_on_the_account_and_discord_gets_the_serious_ones(): void
    {
        $victim = $this->account('victim');
        FraudAlert::raise('account_takeover', 'event:1', $victim->id, 'danger', 'Trocou o e-mail a partir de uma rede nova', ['IP' => self::ABROAD]);
        FraudAlert::raise('transfer_funnel', 'x', $victim->id, 'warning', 'Muitas transferencias');

        $this->actingAs($this->account('suporte', StaffRole::Support))->get(route('admin.players.show', $victim->id))->assertOk()
            ->assertSee('Trocou o e-mail a partir de uma rede nova')->assertDontSee('Muitas transferencias')->assertDontSee(route('admin.fraud'));
        $this->actingAs($this->account('chefe', StaffRole::Admin))->get(route('admin.fraud'))->assertOk()
            ->assertSee(route('admin.players', ['q' => self::ABROAD]));

        config(['ot.alerts.discord_webhook' => 'https://discord.test/webhook']);
        Http::fake(['discord.test/*' => Http::response('', 204)]);
        DiscordAlerts::check();
        Http::assertSent(fn ($request) => str_contains($request['embeds'][0]['description'], 'Trocou o e-mail a partir de uma rede nova'));
    }
}
