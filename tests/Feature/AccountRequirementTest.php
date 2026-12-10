<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountRequirementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function character(Account $account, string $name): int
    {
        return DB::connection('canary')->table('players')->insertGetId(['name' => $name, 'account_id' => $account->id, 'level' => 50, 'conditions' => '']);
    }

    private function staff(StaffRole $role = StaffRole::GameMaster): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function requirement(Account $account, array $attributes = []): AccountRequirement
    {
        return AccountRequirement::create(array_merge([
            'account_id' => $account->id, 'type' => 'acknowledge_warning', 'message' => 'Respeite os outros jogadores no chat.',
            'due_at' => now()->addDays(3),
        ], $attributes));
    }

    public function test_game_master_asks_player_to_rename_a_character(): void
    {
        $target = $this->account('target');
        $playerId = $this->character($target, 'Xx Matador Xx');

        $this->actingAs($this->staff())->post(route('admin.players.requirements.store', $target->id), [
            'type' => 'rename_character', 'player_id' => $playerId, 'due_days' => 3, 'source_ticket_id' => 12,
            'message' => 'O nome do seu personagem não segue as regras. Escolha outro.',
        ])->assertRedirect(route('admin.players.show', ['account' => $target->id, 'tab' => 'requirements']));

        $requirement = AccountRequirement::sole();
        $this->assertSame('pending', $requirement->status);
        $this->assertSame('Xx Matador Xx', $requirement->player_name);
        $this->assertSame(12, $requirement->source_ticket_id);
        $this->assertSame(now()->addDays(3)->format('Y-m-d H:i'), $requirement->due_at->format('Y-m-d H:i'));
        $this->assertSame('O nome do seu personagem não segue as regras. Escolha outro.', StaffAuditLog::where('action', 'requirement.create')->sole()->reason);
    }

    public function test_rename_requires_a_character_of_the_same_account(): void
    {
        $target = $this->account('target');
        $otherCharacter = $this->character($this->account('other'), 'Outra Pessoa');
        $this->actingAs($this->staff());
        $payload = ['type' => 'rename_character', 'due_days' => 3, 'message' => 'Escolha outro nome, por favor.'];

        $this->post(route('admin.players.requirements.store', $target->id), $payload)
            ->assertSessionHasErrors(['player_id' => 'Escolha o personagem que precisa trocar de nome.']);
        $this->post(route('admin.players.requirements.store', $target->id), $payload + ['player_id' => $otherCharacter])
            ->assertSessionHasErrors(['player_id' => 'O valor escolhido em personagem é inválido.']);
        $this->assertSame(0, AccountRequirement::count());
    }

    public function test_staff_without_ban_permission_cannot_create_requirements(): void
    {
        $target = $this->account('target');

        $this->actingAs($this->staff(StaffRole::Support))->post(route('admin.players.requirements.store', $target->id), [
            'type' => 'acknowledge_warning', 'due_days' => 3, 'message' => 'Respeite os outros jogadores no chat.',
        ])->assertForbidden();
        $this->assertSame(0, AccountRequirement::count());
    }

    public function test_player_renames_the_character_and_resolves_the_requirement(): void
    {
        $target = $this->account('target');
        $playerId = $this->character($target, 'Xx Matador Xx');
        $requirement = $this->requirement($target, ['type' => 'rename_character', 'player_id' => $playerId, 'player_name' => 'Xx Matador Xx']);

        $this->actingAs($target)->post(route('account.requirements.rename.update', $requirement), ['name' => 'Sir Gentil'])
            ->assertRedirect(route('account.requirements'));

        $this->assertSame('Sir Gentil', DB::connection('canary')->table('players')->where('id', $playerId)->value('name'));
        $this->assertSame('done', $requirement->fresh()->status);
        $this->assertSame('Nome trocado: Xx Matador Xx → Sir Gentil', $requirement->fresh()->resolution);
    }

    public function test_rename_refuses_invalid_names_and_online_characters(): void
    {
        $target = $this->account('target');
        $playerId = $this->character($target, 'Xx Matador Xx');
        $requirement = $this->requirement($target, ['type' => 'rename_character', 'player_id' => $playerId, 'player_name' => 'Xx Matador Xx']);
        $this->actingAs($target);

        $this->post(route('account.requirements.rename.update', $requirement), ['name' => 'sir gentil'])
            ->assertSessionHasErrors(['name' => 'Cada palavra do nome deve começar com letra maiúscula.']);

        DB::connection('canary')->table('players_online')->insert(['player_id' => $playerId]);
        $this->post(route('account.requirements.rename.update', $requirement), ['name' => 'Sir Gentil'])
            ->assertSessionHasErrors(['name' => 'Saia do jogo com este personagem antes de trocar o nome.']);

        $this->assertSame('Xx Matador Xx', DB::connection('canary')->table('players')->where('id', $playerId)->value('name'));
        $this->assertTrue($requirement->fresh()->isPending());
    }

    public function test_another_account_cannot_resolve_the_requirement(): void
    {
        $requirement = $this->requirement($this->account('target'));

        $this->actingAs($this->account('intruder'))->post(route('account.requirements.acknowledge', $requirement))->assertNotFound();
        $this->assertTrue($requirement->fresh()->isPending());
    }

    public function test_player_acknowledges_a_warning(): void
    {
        $target = $this->account('target');
        $requirement = $this->requirement($target);

        $this->actingAs($target)->get(route('account'))->assertOk()->assertSee('Você tem 1 pendência na conta');
        $this->post(route('account.requirements.acknowledge', $requirement))->assertRedirect(route('account.requirements'));

        $this->assertSame('done', $requirement->fresh()->status);
        $this->get(route('account'))->assertDontSee('pendência na conta');
    }

    public function test_enabling_two_factor_resolves_the_requirement(): void
    {
        $target = $this->account('target');
        $requirement = $this->requirement($target, ['type' => 'enable_two_factor']);

        TwoFactor::enable($target->id, 'email');

        $this->assertSame('done', $requirement->fresh()->status);
    }

    public function test_overdue_rename_namelocks_the_character_until_the_player_renames(): void
    {
        $target = $this->account('target');
        $playerId = $this->character($target, 'Xx Matador Xx');
        $requirement = $this->requirement($target, ['type' => 'rename_character', 'player_id' => $playerId, 'player_name' => 'Xx Matador Xx', 'due_at' => now()->subHour()]);
        $namelocks = fn () => DB::connection('canary')->table('player_namelocks')->where('player_id', $playerId)->count();

        $this->artisan('ot:expire-requirements')->assertSuccessful();
        $this->artisan('ot:expire-requirements')->assertSuccessful();

        $this->assertSame(1, $namelocks());
        $this->assertNotNull($requirement->fresh()->expired_at);

        $this->actingAs($target)->post(route('account.requirements.rename.update', $requirement), ['name' => 'Sir Gentil']);
        $this->assertSame(0, $namelocks());
        $this->assertSame('done', $requirement->fresh()->status);
    }

    public function test_cancelling_an_overdue_rename_lifts_its_namelock(): void
    {
        $target = $this->account('target');
        $playerId = $this->character($target, 'Xx Matador Xx');
        $requirement = $this->requirement($target, ['type' => 'rename_character', 'player_id' => $playerId, 'player_name' => 'Xx Matador Xx', 'due_at' => now()->subHour()]);
        $this->artisan('ot:expire-requirements');

        $this->actingAs($this->staff())->post(route('admin.requirements.cancel', $requirement))->assertSessionHas('status', 'Pendência cancelada.');

        $this->assertSame('cancelled', $requirement->fresh()->status);
        $this->assertSame(0, DB::connection('canary')->table('player_namelocks')->count());
        $this->assertSame(1, StaffAuditLog::where('action', 'requirement.cancel')->count());
    }

    public function test_report_ticket_offers_rename_request_for_the_reported_character(): void
    {
        $reported = $this->account('reported');
        $playerId = $this->character($reported, 'Xx Matador Xx');
        $ticket = Ticket::factory()->create(['account_id' => $this->account('reporter')->id, 'category' => 'report', 'reported_name' => 'Xx Matador Xx']);

        $this->actingAs($this->staff())->get(route('admin.tickets.show', $ticket))->assertOk()
            ->assertSee(route('admin.players.show', ['account' => $reported->id, 'tab' => 'requirements', 'type' => 'rename_character', 'player' => $playerId, 'ticket' => $ticket->id]));
    }

    public function test_panel_lists_overdue_requirements(): void
    {
        $target = $this->account('target');
        $this->requirement($target, ['due_at' => now()->subDay()]);

        $this->actingAs($this->staff())->get(route('admin.requirements', ['filter' => 'overdue']))->assertOk()->assertSee('target')->assertSee('Vencida');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Pendências na conta com o prazo vencido');
        $this->get(route('admin.players.show', ['account' => $target->id, 'tab' => 'requirements']))->assertOk()->assertSee('Nova pendência');
    }
}
