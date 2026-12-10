<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountDeletion;
use App\Models\Canary\Account;
use App\Models\CharacterDeletion;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\TwoFactor;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SupportActionTest extends TestCase
{
    use RefreshDatabase;

    private Account $target;

    private int $playerId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
        $this->target = $this->account('target');
        $this->playerId = DB::connection('canary')->table('players')->insertGetId([
            'name' => 'Preso Na Parede', 'account_id' => $this->target->id, 'level' => 30, 'conditions' => '', 'town_id' => 2, 'posx' => 1, 'posy' => 1, 'posz' => 1,
        ]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function staff(StaffRole $role = StaffRole::Support): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function url(string $action, bool $character = false): string
    {
        return route("admin.players.support.{$action}", $character ? [$this->target->id, $this->playerId] : $this->target->id);
    }

    public function test_every_action_needs_a_reason_and_is_audited(): void
    {
        DB::connection('canary')->table('account_sessions')->insert(['id' => 'a', 'account_id' => $this->target->id, 'expires' => time() + 60]);
        $this->actingAs($this->staff());

        $this->post($this->url('sessions'))->assertSessionHasErrors('support_reason');
        $this->post($this->url('sessions'), ['support_reason' => 'Pediu no ticket #3'])
            ->assertRedirect(route('admin.players.show', ['account' => $this->target->id, 'tab' => 'support']));

        $this->assertSame(0, DB::connection('canary')->table('account_sessions')->count());
        $log = StaffAuditLog::where('action', 'account.sessions_end')->sole();
        $this->assertSame('Pediu no ticket #3', $log->reason);
        $this->assertSame($this->target->id, $log->target_id);
    }

    public function test_password_reset_link_is_sent_to_the_account_email(): void
    {
        Notification::fake();
        $this->actingAs($this->staff());

        $this->post($this->url('password'), ['support_reason' => 'Esqueceu a senha'])
            ->assertSessionHas('status', 'Link de troca de senha enviado para o e-mail da conta. As sessões abertas foram encerradas.');

        Notification::assertSentTo($this->target, ResetPassword::class);
    }

    public function test_disabling_two_factor_and_changing_email_warn_the_player(): void
    {
        Mail::fake();
        TwoFactor::enable($this->target->id, 'email');
        $this->account('taken');
        $this->actingAs($this->staff());

        $this->post($this->url('two-factor'), ['support_reason' => 'Perdeu o celular, confirmou pela Recovery Key'])
            ->assertSessionHas('status', 'Verificação em duas etapas desligada. O jogador foi avisado por e-mail.');
        $this->assertNull(TwoFactor::method($this->target->id));
        $this->post($this->url('two-factor'), ['support_reason' => 'De novo'])
            ->assertSessionHas('status', 'A verificação em duas etapas já está desligada nesta conta.');

        $this->post($this->url('email'), ['support_reason' => 'Perdeu o e-mail', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors(['email' => 'Este e-mail já está em uso por outra conta.']);
        $this->post($this->url('email'), ['support_reason' => 'Perdeu o e-mail', 'email' => 'novo@example.com']);
        $this->assertSame('novo@example.com', $this->target->fresh()->email);
        $this->assertSame(['from' => 'target@example.com', 'to' => 'novo@example.com'], StaffAuditLog::where('action', 'account.email_change')->sole()->data);
    }

    public function test_character_rename_temple_and_deletion_cancel(): void
    {
        DB::connection('canary')->table('towns')->insert(['id' => 2, 'name' => 'Thais', 'posx' => 32369, 'posy' => 32241, 'posz' => 7]);
        DB::connection('canary')->table('player_namelocks')->insert(['player_id' => $this->playerId, 'reason' => 'x', 'namelocked_at' => time(), 'namelocked_by' => $this->playerId]);
        CharacterDeletion::create(['player_id' => $this->playerId, 'account_id' => $this->target->id, 'delete_at' => now()->addDays(3)]);
        AccountDeletion::create(['account_id' => $this->target->id, 'delete_at' => now()->addDays(10)]);
        $this->actingAs($this->staff());

        $this->get(route('admin.players.show', ['account' => $this->target->id, 'tab' => 'support']))->assertOk()
            ->assertSee('Cancelar exclusão da conta')->assertSee('Exclusão em');

        $this->post($this->url('temple', true), ['support_reason' => 'Preso', 'town_id' => 2])
            ->assertSessionHas('status', 'Preso Na Parede vai aparecer no templo no próximo login.');
        $this->assertSame([32369, 32241, 7], array_values((array) DB::connection('canary')->table('players')->where('id', $this->playerId)->first(['posx', 'posy', 'posz'])));

        $this->post($this->url('rename', true), ['support_reason' => 'Pediu', 'name' => 'x'])->assertSessionHasErrors('name');
        $this->post($this->url('rename', true), ['support_reason' => 'Pediu', 'name' => 'Novo Nome'])
            ->assertSessionHas('status', 'Preso Na Parede agora se chama Novo Nome.');
        $this->assertSame('Novo Nome', DB::connection('canary')->table('players')->where('id', $this->playerId)->value('name'));
        $this->assertSame(0, DB::connection('canary')->table('player_namelocks')->count());

        $this->post($this->url('deletion', true), ['support_reason' => 'Desistiu']);
        $this->post($this->url('account-deletion'), ['support_reason' => 'Desistiu']);
        $this->assertSame(0, CharacterDeletion::count());
        $this->assertSame(0, AccountDeletion::count());
    }

    public function test_online_character_cannot_be_moved_or_renamed(): void
    {
        DB::connection('canary')->table('towns')->insert(['id' => 2, 'name' => 'Thais', 'posx' => 32369, 'posy' => 32241, 'posz' => 7]);
        DB::connection('canary')->table('players_online')->insert(['player_id' => $this->playerId]);
        $this->actingAs($this->staff());

        $this->post($this->url('temple', true), ['support_reason' => 'Preso', 'town_id' => 2])
            ->assertSessionHas('status', 'Preso Na Parede está dentro do jogo. Peça para sair (ou espere sair) e tente de novo.');
        $this->assertSame(1, (int) DB::connection('canary')->table('players')->where('id', $this->playerId)->value('posx'));
    }

    public function test_staff_accounts_other_accounts_characters_and_roles_without_permission_are_refused(): void
    {
        $this->actingAs($this->staff());
        $colleague = $this->account('colleague');
        StaffMember::create(['account_id' => $colleague->id, 'role' => StaffRole::GameMaster]);
        $other = DB::connection('canary')->table('players')->insertGetId(['name' => 'Outro Dono', 'account_id' => $colleague->id, 'level' => 8, 'conditions' => '']);

        $this->post(route('admin.players.support.sessions', $colleague->id), ['support_reason' => 'x x x'])->assertForbidden();
        $this->post(route('admin.players.support.rename', [$this->target->id, $other]), ['support_reason' => 'x x x', 'name' => 'Novo Nome'])->assertNotFound();

        $manager = $this->account('manager');
        StaffMember::create(['account_id' => $manager->id, 'role' => StaffRole::CommunityManager]);
        $this->actingAs($manager)->post($this->url('sessions'), ['support_reason' => 'x x x'])->assertForbidden();
    }
}
