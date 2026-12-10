<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\CoinApproval;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\DiscordAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CoinApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null, 'ot.admin.coins_approval_threshold' => 1000]);
    }

    private function account(string $name, int $coins = 0): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        DB::connection('canary')->table('accounts')->where('id', $account->id)->update(['coins_transferable' => $coins]);

        return $account;
    }

    private function staff(string $name, StaffRole $role = StaffRole::Admin): Account
    {
        $account = $this->account($name);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    /** @param  array<string, mixed>  $extra */
    private function adjust(string $operation, int $amount, array $extra = []): TestResponse
    {
        return $this->post(route('admin.coins.adjust'), $extra + [
            'account' => 'player', 'operation' => $operation, 'amount' => $amount, 'column' => 'coins_transferable', 'reason' => 'Compensação do evento',
        ]);
    }

    private function balance(Account $account): int
    {
        return (int) $account->fresh()->coins_transferable;
    }

    public function test_large_adjustment_waits_for_a_second_person(): void
    {
        $player = $this->account('player', 100);
        $ana = $this->staff('ana');
        $bob = $this->staff('bob');

        $this->actingAs($ana);
        $this->adjust('add', 999)->assertSessionHas('status', '999 coins dadas para player.');
        $this->adjust('add', 5000)->assertSessionHas('status', fn (string $s) => str_contains($s, 'Pedido de 5.000 coins para player enviado'));
        $this->assertSame(1099, $this->balance($player));

        $approval = CoinApproval::sole();
        $this->assertSame([5000, 'pending', $ana->id], [$approval->amount, $approval->status, $approval->requested_by]);
        $this->post(route('admin.coins.approvals.approve', $approval))->assertForbidden();
        $this->get(route('admin.coins.approvals'))->assertOk()->assertSee('Você pediu. Outra pessoa da equipe precisa aprovar.');

        $this->actingAs($bob)->get(route('admin.dashboard'))->assertSee('Ajustes de coins esperando aprovação');
        $this->post(route('admin.coins.approvals.approve', $approval))->assertSessionHas('status', '5.000 coins dadas para player. Pedido aprovado.');
        $this->post(route('admin.coins.approvals.approve', $approval))->assertSessionHasErrors('approval');

        $this->assertSame(6099, $this->balance($player));
        $this->assertSame(['approved', $bob->id], [$approval->fresh()->status, $approval->fresh()->decided_by]);
        $log = StaffAuditLog::where('action', 'coins.adjust')->latest('id')->first();
        $this->assertSame([$bob->id, 5000, 'ana'], [$log->account_id, $log->data['amount'], $log->data['requested_by']]);
        $this->assertSame(1, StaffAuditLog::where('action', 'coins.approve')->count());
    }

    public function test_reject_and_cancel_change_nothing(): void
    {
        $player = $this->account('player', 100);
        $ana = $this->staff('ana');
        $bob = $this->staff('bob');

        $this->actingAs($ana);
        $this->adjust('add', 2000);
        $this->adjust('add', 3000);
        [$first, $second] = CoinApproval::orderBy('id')->get()->all();

        $this->actingAs($bob)->post(route('admin.coins.approvals.cancel', $second))->assertForbidden();
        $this->post(route('admin.coins.approvals.reject', $first), ['note' => 'Sem ticket que justifique'])->assertSessionHas('status');
        $this->actingAs($ana)->post(route('admin.coins.approvals.cancel', $second))->assertSessionHas('status', 'Pedido cancelado. Nada mudou na conta.');

        $this->assertSame(100, $this->balance($player));
        $this->assertSame(['rejected', 'Sem ticket que justifique'], [$first->fresh()->status, $first->fresh()->decision_note]);
        $this->assertSame('cancelled', $second->fresh()->status);
        $this->assertSame(['coins.reject', 'coins.cancel'], StaffAuditLog::whereIn('action', ['coins.reject', 'coins.cancel'])->orderBy('id')->pluck('action')->all());
        $page = $this->get(route('admin.coins.approvals'))->assertOk()->assertSee('Recusado')->assertSee('Recusa: Sem ticket que justifique');
        $this->assertSame(1, substr_count($page->getContent(), 'aria-current="page"'), 'Só "Aprovações de coins" fica marcado no menu, não "Coins".');
    }

    public function test_removal_without_balance_stays_pending(): void
    {
        $player = $this->account('player', 1500);
        $this->actingAs($this->staff('ana'));
        $this->adjust('remove', 1200);
        $this->actingAs($this->staff('bob'));
        DB::connection('canary')->table('accounts')->where('id', $player->id)->update(['coins_transferable' => 100]);

        $this->post(route('admin.coins.approvals.approve', CoinApproval::sole()))->assertSessionHasErrors('amount');

        $this->assertSame(100, $this->balance($player));
        $this->assertSame('pending', CoinApproval::sole()->status);
    }

    public function test_only_coin_managers_decide_and_a_lonely_requester_is_warned(): void
    {
        $this->account('player');
        $this->actingAs($this->staff('ana'));
        $this->adjust('add', 1000);

        $this->get(route('admin.coins.approvals'))->assertSee('Ninguém além de você tem permissão para dar coins');
        $this->actingAs($this->staff('cm', StaffRole::CommunityManager))
            ->post(route('admin.coins.approvals.approve', CoinApproval::sole()))->assertForbidden();
    }

    public function test_threshold_zero_turns_approval_off(): void
    {
        config(['ot.admin.coins_approval_threshold' => 0]);
        $player = $this->account('player');
        $this->actingAs($this->staff('ana'));

        $this->adjust('add', 50000)->assertSessionHas('status', '50.000 coins dadas para player.');

        $this->assertSame(50000, $this->balance($player));
        $this->assertSame(0, CoinApproval::count());
    }

    public function test_discord_is_told_once_about_a_new_request(): void
    {
        config(['ot.alerts.discord_webhook' => 'https://discord.com/api/webhooks/1/test', 'ot.worlds.list' => []]);
        Http::fake();
        $this->account('player');
        $this->actingAs($this->staff('ana'));
        $this->adjust('add', 1000);

        DiscordAlerts::check();
        DiscordAlerts::check();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_contains($r['embeds'][0]['title'], 'Ajustes de coins esperando aprovação')
            && str_contains($r['embeds'][0]['description'], 'Dar 1.000 coins · player · pedido por ana'));
    }
}
