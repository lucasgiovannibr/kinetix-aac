<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Support\AccountLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PunishmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.auth_type' => 'session', 'ot.client.canary_config' => null,
            'ot.client.events_json' => null,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    private function character(Account $account, string $name, string $ip = '0.0.0.0'): int
    {
        return DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $account->id, 'level' => 50, 'conditions' => '',
            'lastip' => $ip === '0.0.0.0' ? 0 : AccountLookup::ipValue($ip),
        ]);
    }

    private function staff(StaffRole $role = StaffRole::GameMaster): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);
        $this->character($account, 'Gm Staffer');

        return $account;
    }

    private function gameLogin(string $ip = '127.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/login', ['type' => 'login', 'email' => 'target@example.com', 'password' => 'segredo123']);
    }

    public function test_ban_blocks_game_login_and_unban_moves_it_to_history(): void
    {
        $target = $this->account('target');
        $this->character($target, 'Bot Char', '200.1.2.3');
        DB::connection('canary')->table('account_sessions')->insert(['id' => 'abc', 'account_id' => $target->id, 'expires' => time() + 3600]);
        $this->actingAs($staff = $this->staff());

        $this->post(route('admin.players.ban', $target), ['reason' => 'bot', 'details' => 'cavebot em Roshamuul', 'days' => 7])
            ->assertSessionHas('status', 'Conta banida.');

        $ban = DB::connection('canary')->table('account_bans')->where('account_id', $target->id)->sole();
        $this->assertSame('Uso de bot ou programa não autorizado: cavebot em Roshamuul', $ban->reason);
        $this->assertEqualsWithDelta(time() + 7 * 86400, (int) $ban->expires_at, 5);
        $this->assertSame(DB::connection('canary')->table('players')->where('account_id', $staff->id)->value('id'), (int) $ban->banned_by);
        $this->assertSame(0, DB::connection('canary')->table('account_sessions')->where('account_id', $target->id)->count());
        $this->assertSame(0, DB::connection('canary')->table('ip_bans')->count());
        $this->gameLogin()->assertOk()->assertJsonPath('session.status', 'suspended');

        $this->post(route('admin.players.unban', $target), ['unban_reason' => 'Era um engano'])
            ->assertSessionHas('status', 'Banimento retirado. A conta já pode entrar no jogo.');
        $this->assertSame(0, DB::connection('canary')->table('account_bans')->count());
        $this->assertSame('Uso de bot ou programa não autorizado: cavebot em Roshamuul',
            DB::connection('canary')->table('account_ban_history')->where('account_id', $target->id)->sole()->reason);
        $this->assertSame(['players.ban', 'players.unban'], StaffAuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_ban_with_ip_bans_the_characters_ips_and_blocks_login_from_them(): void
    {
        $target = $this->account('target');
        $this->character($target, 'Bot Char', '200.1.2.3');
        $this->actingAs($this->staff());

        $this->post(route('admin.players.ban', $target), ['reason' => 'multiclient', 'days' => 0, 'with_ip' => 1]);

        $ipBan = DB::connection('canary')->table('ip_bans')->sole();
        $this->assertSame('200.1.2.3', AccountLookup::ip((int) $ipBan->ip));
        $this->assertSame(0, (int) $ipBan->expires_at);

        DB::connection('canary')->table('account_bans')->delete();
        $this->gameLogin('200.1.2.3')->assertJsonPath('errorCode', 3)
            ->assertJsonPath('errorMessage', 'Seu IP está banido: Uso proibido de várias contas.');
    }

    public function test_ban_validation_and_refusals(): void
    {
        $target = $this->account('target');
        $this->character($target, 'Bot Char');
        $this->actingAs($staff = $this->staff());

        $this->post(route('admin.players.ban', $target), ['reason' => 'other', 'days' => 5])
            ->assertSessionHasErrors(['details', 'days']);
        $this->post(route('admin.players.ban', $staff), ['reason' => 'bot', 'days' => 7])
            ->assertSessionHas('status', 'Contas da equipe não podem ser banidas pelo painel. Retire o cargo antes.');

        $this->post(route('admin.players.ban', $target), ['reason' => 'bot', 'days' => 7]);
        $this->post(route('admin.players.ban', $target), ['reason' => 'bot', 'days' => 30])
            ->assertSessionHas('status', 'Esta conta já está banida. Retire o banimento atual antes de aplicar outro.');
        $this->assertSame(1, DB::connection('canary')->table('account_bans')->count());
    }

    public function test_support_cannot_ban(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff(StaffRole::Support));

        $this->post(route('admin.players.ban', $target), ['reason' => 'bot', 'days' => 7])->assertForbidden();
        $this->get(route('admin.bans'))->assertForbidden();
    }

    public function test_namelock_and_its_removal(): void
    {
        $target = $this->account('target');
        $playerId = $this->character($target, 'Xx Killer xX');
        $other = $this->character($this->account('other'), 'Outro Char');
        $this->actingAs($this->staff());

        $this->post(route('admin.players.namelock', $target), ['player_id' => $other, 'namelock_reason' => 'Nome ofensivo'])
            ->assertSessionHasErrors('player_id');
        $this->post(route('admin.players.namelock', $target), ['player_id' => $playerId, 'namelock_reason' => 'Nome ofensivo'])
            ->assertSessionHas('status', 'Nome de Xx Killer xX bloqueado. Ele só entra no jogo depois de trocar de nome.');
        $this->assertSame('Nome ofensivo', DB::connection('canary')->table('player_namelocks')->where('player_id', $playerId)->value('reason'));

        $this->get(route('admin.bans', ['tab' => 'namelocks']))->assertOk()->assertSee('Xx Killer xX');

        $this->post(route('admin.namelocks.remove', $playerId), ['unban_reason' => 'Trocou de nome'])
            ->assertSessionHas('status', 'Bloqueio de nome de Xx Killer xX retirado.');
        $this->assertSame(0, DB::connection('canary')->table('player_namelocks')->count());
    }

    public function test_ip_ban_from_the_bans_page_and_lists(): void
    {
        $target = $this->account('target');
        $this->actingAs($this->staff());

        $this->post(route('admin.bans.ip'), ['ip' => '10.0.0', 'reason' => 'spam', 'days' => 7])->assertSessionHasErrors('ip');
        $this->post(route('admin.bans.ip'), ['ip' => '10.0.0.9', 'reason' => 'spam', 'days' => 7])
            ->assertRedirect(route('admin.bans', ['tab' => 'ips']));
        $this->get(route('admin.bans', ['tab' => 'ips']))->assertOk()->assertSee('10.0.0.9')->assertSee('Spam ou propaganda');

        $this->post(route('admin.players.ban', $target), ['reason' => 'rmt', 'days' => 0]);
        $this->get(route('admin.bans'))->assertOk()->assertSee('target')->assertSee('Permanente');

        $value = AccountLookup::ipValue('10.0.0.9');
        $this->post(route('admin.bans.ip.remove', $value), ['unban_reason' => 'Liberado'])->assertSessionHas('status', 'Banimento do IP retirado.');
        $this->assertSame(0, DB::connection('canary')->table('ip_bans')->count());
    }

    public function test_security_tab_suggests_a_longer_ban_for_repeat_offenders_and_report_prefills_reason(): void
    {
        $target = $this->account('target');
        $this->character($target, 'Bot Char');
        $staffPlayer = $this->staff();
        $bannerId = DB::connection('canary')->table('players')->where('account_id', $staffPlayer->id)->value('id');
        DB::connection('canary')->table('account_ban_history')->insert([
            'account_id' => $target->id, 'reason' => 'Bot', 'banned_at' => time() - 90 * 86400, 'expired_at' => time() - 80 * 86400, 'banned_by' => $bannerId,
        ]);
        $ticket = Ticket::create([
            'account_id' => $this->account('reporter')->id, 'category' => 'report', 'subject' => 'Bot denunciado no jogo: Bot Char',
            'status' => 'open', 'priority' => 'normal', 'reported_name' => 'Bot Char', 'details' => ['violation' => 'bot'], 'last_reply_at' => now(),
        ]);
        $this->actingAs($staffPlayer);

        $this->get(route('admin.tickets.show', $ticket))->assertOk()
            ->assertSee(route('admin.players.show', ['account' => $target->id, 'tab' => 'security', 'ticket' => $ticket->id, 'reason' => 'bot']).'#banir');

        $this->get(route('admin.players.show', ['account' => $target->id, 'tab' => 'security', 'ticket' => $ticket->id, 'reason' => 'bot']))->assertOk()
            ->assertSee('1 banimento(s) anterior(es)')
            ->assertSee('<option value="7" selected', false)
            ->assertSee('<option value="bot" selected', false)
            ->assertSee("Denúncia no ticket #{$ticket->id}");
    }
}
