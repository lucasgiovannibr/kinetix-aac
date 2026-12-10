<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountFreeze;
use App\Models\AccountNote;
use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountNoteTest extends TestCase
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

    private function staff(string $name = 'staffer', StaffRole $role = StaffRole::Support): Account
    {
        $account = $this->account($name);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    public function test_staff_writes_pins_and_deletes_own_notes(): void
    {
        $target = $this->account('target');
        $this->actingAs($author = $this->staff());

        $this->post(route('admin.players.notes.store', $target), ['body' => 'x'])->assertSessionHasErrors('body');
        $this->post(route('admin.players.notes.store', $target), ['body' => 'Avisado sobre linguagem no ticket #12.', 'pinned' => 1])
            ->assertSessionHas('status', 'Nota salva. O jogador não vê.');

        $note = AccountNote::sole();
        $this->assertTrue($note->pinned);
        $this->assertSame($author->id, $note->created_by);

        $this->get(route('admin.players.show', ['account' => $target->id, 'tab' => 'characters']))->assertOk()
            ->assertSee('Notas fixadas da equipe')->assertSee('Avisado sobre linguagem no ticket #12.');

        $this->post(route('admin.notes.pin', $note))->assertSessionHas('status', 'Nota desafixada.');
        $this->assertFalse($note->fresh()->pinned);

        $this->delete(route('admin.notes.destroy', $note))->assertSessionHas('status', 'Nota apagada.');
        $this->assertSame(0, AccountNote::count());
        $this->assertSame(['note.create', 'note.delete'], StaffAuditLog::where('action', 'like', 'note.%')->orderBy('id')->pluck('action')->all());
    }

    public function test_only_the_author_or_staff_managers_delete_a_note(): void
    {
        $target = $this->account('target');
        $note = AccountNote::create(['account_id' => $target->id, 'body' => 'Nota do colega', 'created_by' => $this->staff('author')->id]);

        $this->actingAs($this->staff('other'))->delete(route('admin.notes.destroy', $note))->assertForbidden();
        $this->actingAs($this->staff('boss', StaffRole::Admin))->delete(route('admin.notes.destroy', $note))->assertRedirect();
        $this->assertSame(0, AccountNote::count());
    }

    public function test_player_never_sees_notes(): void
    {
        $target = $this->account('target');
        AccountNote::create(['account_id' => $target->id, 'body' => 'Segredo da equipe', 'pinned' => true]);

        $this->actingAs($target)->get(route('account'))->assertOk()->assertDontSee('Segredo da equipe');
        $this->post(route('admin.players.notes.store', $target), ['body' => 'Tentando escrever'])->assertForbidden();
    }

    public function test_overview_shows_the_disciplinary_history(): void
    {
        $target = $this->account('target');
        $staff = $this->staff('staffer', StaffRole::GameMaster);
        $gm = DB::connection('canary')->table('players')->insertGetId(['name' => 'Gm Char', 'account_id' => $staff->id, 'level' => 1, 'conditions' => '']);
        AccountRequirement::create([
            'account_id' => $target->id, 'type' => 'acknowledge_warning', 'message' => 'Não xingue no chat de troca.', 'due_at' => now()->addDays(3),
            'status' => 'done', 'created_by' => $staff->id, 'created_at' => now()->subDay(),
        ]);
        DB::connection('canary')->table('account_ban_history')->insert([
            'account_id' => $target->id, 'reason' => 'Uso de bot', 'banned_at' => now()->subMonth()->timestamp, 'expired_at' => now()->subWeeks(3)->timestamp, 'banned_by' => $gm,
        ]);
        AccountFreeze::create(['account_id' => $target->id, 'level' => 'economy', 'reason' => 'Chargeback', 'player_message' => 'x', 'review_at' => today()]);

        $this->actingAs($staff)->get(route('admin.players.show', $target))->assertOk()
            ->assertSeeInOrder(['Histórico disciplinar', 'Conta congelada (Só economia)', 'Advertência · lida pelo jogador', 'Não xingue no chat de troca.', 'Banimento · até', 'Uso de bot']);
    }

    public function test_ticket_shows_pinned_notes_and_counts_of_the_account(): void
    {
        $target = $this->account('target');
        AccountNote::create(['account_id' => $target->id, 'body' => 'Já tentou golpe de recuperação antes.', 'pinned' => true]);
        AccountNote::create(['account_id' => $target->id, 'body' => 'Nota comum, não fixada.']);
        $ticket = Ticket::create([
            'account_id' => $target->id, 'category' => 'account', 'subject' => 'Perdi a conta', 'status' => 'open', 'priority' => 'high', 'last_reply_at' => now(),
        ]);

        $this->actingAs($this->staff())->get(route('admin.tickets.show', $ticket))->assertOk()
            ->assertSee('Contexto da conta')->assertSee('Já tentou golpe de recuperação antes.')
            ->assertDontSee('Nota comum, não fixada.')->assertSee('2 nota(s) da equipe');
    }
}
