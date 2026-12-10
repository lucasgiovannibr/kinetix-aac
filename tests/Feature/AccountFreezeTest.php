<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountFreeze;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountFreezeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.auth_type' => 'session', 'ot.client.canary_config' => null,
            'ot.client.events_json' => null, 'ot.tickets.auto_close_days' => 7,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    private function staff(StaffRole $role = StaffRole::GameMaster): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'level' => 'full', 'reason' => 'Compra com cartão contestado', 'review_days' => 7,
            'player_message' => 'Sua conta está em análise. Responda este ticket se quiser explicar algo.',
        ], $overrides);
    }

    private function clientLogin()
    {
        return $this->postJson('/api/login', ['type' => 'login', 'email' => 'target@example.com', 'password' => 'segredo123']);
    }

    public function test_game_master_freezes_account_opening_ticket_and_dropping_game_sessions(): void
    {
        $target = $this->account('target');
        DB::connection('canary')->table('account_sessions')->insert(['id' => str_repeat('a', 64), 'account_id' => $target->id, 'expires' => time() + 3600]);
        $staff = $this->staff();

        $this->actingAs($staff)->post(route('admin.players.freeze', $target->id), $this->payload())
            ->assertRedirect(route('admin.players.show', $target->id));

        $freeze = AccountFreeze::sole();
        $this->assertSame($target->id, $freeze->account_id);
        $this->assertSame('full', $freeze->level);
        $this->assertSame(today()->addDays(7)->toDateString(), $freeze->review_at->toDateString());
        $this->assertSame($staff->id, $freeze->frozen_by);

        $ticket = Ticket::findOrFail($freeze->ticket_id);
        $this->assertSame($target->id, $ticket->account_id);
        $this->assertSame('answered', $ticket->status);
        $this->assertSame('Sua conta está em análise. Responda este ticket se quiser explicar algo.', $ticket->messages()->sole()->body);

        $this->assertSame(0, DB::connection('canary')->table('account_sessions')->where('account_id', $target->id)->count());
        $this->assertSame('Compra com cartão contestado', StaffAuditLog::where('action', 'account.freeze')->sole()->reason);
    }

    public function test_freeze_requires_level_reason_message_and_review_deadline(): void
    {
        $target = $this->account('target');

        $this->actingAs($this->staff())->post(route('admin.players.freeze', $target->id), [])
            ->assertSessionHasErrors([
                'level' => 'O campo nível é obrigatório.',
                'reason' => 'O campo motivo é obrigatório.',
                'player_message' => 'O campo mensagem para o jogador é obrigatório.',
                'review_days' => 'O campo prazo de revisão é obrigatório.',
            ]);
        $this->assertSame(0, AccountFreeze::count());
    }

    public function test_staff_without_ban_permission_cannot_freeze(): void
    {
        $target = $this->account('target');

        $this->actingAs($this->staff(StaffRole::Support))->post(route('admin.players.freeze', $target->id), $this->payload())
            ->assertForbidden();
        $this->assertSame(0, AccountFreeze::count());
    }

    public function test_already_frozen_account_is_not_frozen_twice(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff());
        $this->post(route('admin.players.freeze', $target->id), $this->payload());

        $this->post(route('admin.players.freeze', $target->id), $this->payload())->assertSessionHas('status', 'Esta conta já está congelada.');
        $this->assertSame(1, AccountFreeze::count());
    }

    public function test_full_freeze_blocks_game_login_and_economy_freeze_does_not(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff())->post(route('admin.players.freeze', $target->id), $this->payload(['level' => 'economy']));

        $this->clientLogin()->assertOk()->assertJsonMissingPath('errorCode');

        AccountFreeze::query()->update(['level' => 'full']);
        $this->clientLogin()->assertOk()->assertJsonPath('errorCode', 3)
            ->assertJsonPath('errorMessage', 'Sua conta está em análise pela equipe e não pode entrar no jogo agora. Veja os detalhes em '.route('account').'.');
    }

    public function test_frozen_account_cannot_change_email_and_sees_the_notice(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff())->post(route('admin.players.freeze', $target->id), $this->payload(['level' => 'economy']));

        $this->actingAs($target)->post(route('account.email.update'), ['email' => 'novo@example.com', 'current_password' => 'segredo123'])
            ->assertRedirect(route('account'))
            ->assertSessionHas('status', 'Sua conta está em análise pela equipe. Esta ação fica bloqueada até a análise terminar.');
        $this->assertSame('target@example.com', $target->fresh()->email);

        $this->get(route('account'))->assertOk()->assertSee('Sua conta está em análise')->assertSee('Ver mensagem da equipe');
    }

    public function test_lifting_releases_login_and_closes_the_ticket(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff())->post(route('admin.players.freeze', $target->id), $this->payload());
        $freeze = AccountFreeze::sole();

        $this->post(route('admin.freezes.lift', $freeze), ['lift_reason' => 'Pagamento confirmado pelo banco'])
            ->assertSessionHas('status', 'Conta liberada. O jogador foi avisado no ticket.');

        $this->assertFalse($freeze->fresh()->isActive());
        $this->assertSame('closed', $freeze->ticket->fresh()->status);
        $this->assertSame('Pagamento confirmado pelo banco', StaffAuditLog::where('action', 'account.unfreeze')->sole()->reason);
        $this->clientLogin()->assertJsonMissingPath('errorCode');
    }

    public function test_lifting_requires_a_reason(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff())->post(route('admin.players.freeze', $target->id), $this->payload());

        $this->post(route('admin.freezes.lift', AccountFreeze::sole()), [])
            ->assertSessionHasErrors(['lift_reason' => 'O campo motivo da liberação é obrigatório.']);
        $this->assertTrue(AccountFreeze::sole()->isActive());
    }

    public function test_freeze_ticket_is_not_auto_closed_while_the_account_is_frozen(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff())->post(route('admin.players.freeze', $target->id), $this->payload());
        Ticket::query()->update(['last_reply_at' => now()->subDays(30)]);

        $this->artisan('ot:close-idle-tickets')->assertSuccessful();

        $this->assertSame('answered', Ticket::sole()->status);
    }

    public function test_panel_lists_frozen_accounts_and_flags_overdue_reviews(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff())->post(route('admin.players.freeze', $target->id), $this->payload(['review_days' => 1]));
        $this->travel(2)->days();

        $this->get(route('admin.freezes', ['filter' => 'due']))->assertOk()->assertSee('target')->assertSee('Compra com cartão contestado');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Contas congeladas com a revisão vencida');
        $this->get(route('admin.players.show', $target->id))->assertOk()->assertSee('Liberar conta');
    }
}
