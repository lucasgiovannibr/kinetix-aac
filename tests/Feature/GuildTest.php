<?php

namespace Tests\Feature;

use App\Models\AccountDeletion;
use App\Models\Canary\Account;
use App\Models\CharacterDeletion;
use App\Models\GuildApplication;
use App\Models\GuildEvent;
use App\Models\GuildMemberJoin;
use App\Models\GuildProfile;
use App\Support\GuildLogo;
use App\Support\Guilds;
use App\Support\GuildWars;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuildTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    private function player(Account $a, string $name, int $level = 50): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $a->id, 'level' => $level, 'vocation' => 8, 'deletion' => 0, 'conditions' => '',
        ]);
    }

    /** Coloca o personagem no rank de nível informado da guilda. */
    private function join(int $guildId, int $playerId, int $rankLevel): void
    {
        DB::connection('canary')->table('guild_membership')->insert([
            'player_id' => $playerId, 'guild_id' => $guildId, 'nick' => '',
            'rank_id' => DB::connection('canary')->table('guild_ranks')->where('guild_id', $guildId)->where('level', $rankLevel)->value('id'),
        ]);
    }

    public function test_guild_permissions_follow_rank_level(): void
    {
        $leader = $this->account('leader');
        $guild = DB::connection('canary')->table('guilds')->find(Guilds::create('Good Guild', $this->player($leader, 'Sir Leader')));
        $vice = $this->account('vice');
        $this->join($guild->id, $this->player($vice, 'Vice Guy'), 2);
        $member = $this->account('member');
        $this->join($guild->id, $this->player($member, 'Member Guy'), 1);
        $outsider = $this->account('outsider');

        foreach (['guild.applications', 'guild.invite', 'guild.profile', 'guild.members'] as $ability) {
            $this->assertTrue(Gate::forUser($leader)->allows($ability, $guild), $ability);
            $this->assertTrue(Gate::forUser($vice)->allows($ability, $guild), $ability);
            $this->assertFalse(Gate::forUser($member)->allows($ability, $guild), $ability);
            $this->assertFalse(Gate::forUser($outsider)->allows($ability, $guild), $ability);
        }
        foreach (['guild.ranks', 'guild.wars', 'guild.leadership'] as $ability) {
            $this->assertTrue(Gate::forUser($leader)->allows($ability, $guild), $ability);
            $this->assertFalse(Gate::forUser($vice)->allows($ability, $guild), $ability);
        }
        $this->assertFalse(Gate::allows('guild.invite', $guild));

        // Líder mexe em vice e membro, não em líder; vice só em membro.
        $this->assertTrue(Gate::forUser($leader)->allows('guild.member', [$guild, 2]));
        $this->assertFalse(Gate::forUser($leader)->allows('guild.member', [$guild, 3]));
        $this->assertTrue(Gate::forUser($vice)->allows('guild.member', [$guild, 1]));
        $this->assertFalse(Gate::forUser($vice)->allows('guild.member', [$guild, 2]));
        $this->assertFalse(Gate::forUser($member)->allows('guild.member', [$guild, 1]));
    }

    public function test_guild_leader_cannot_be_deleted(): void
    {
        $acc = $this->account('leader');
        $leader = $this->player($acc, 'Sir Leader');
        Guilds::create('Good Guild', $leader);
        $this->actingAs($acc);

        $this->delete("/account/characters/{$leader}", ['password' => 'segredo123'])->assertSessionHasErrors('password');
        $this->assertFalse(CharacterDeletion::where('player_id', $leader)->exists());

        $this->post('/account/terminate', ['password' => 'segredo123', 'confirm' => '1'])->assertSessionHasErrors('password');
        $this->assertFalse(AccountDeletion::where('account_id', $acc->id)->exists());

        // Exclusão agendada antes de virar líder não é concluída enquanto ele lidera.
        CharacterDeletion::create(['player_id' => $leader, 'account_id' => $acc->id, 'delete_at' => now()->subMinute()]);
        AccountDeletion::create(['account_id' => $acc->id, 'delete_at' => now()->subMinute(), 'ip' => '127.0.0.1']);
        $this->assertSame(0, CharacterDeletion::processDue());
        $this->assertSame(0, AccountDeletion::processDue());
        $this->assertSame(0, (int) DB::connection('canary')->table('players')->where('id', $leader)->value('deletion'));
    }

    public function test_character_scheduled_for_deletion_cannot_found_guild(): void
    {
        $acc = $this->account('leader');
        $leader = $this->player($acc, 'Sir Leader');
        CharacterDeletion::create(['player_id' => $leader, 'account_id' => $acc->id, 'delete_at' => now()->addDays(30)]);

        $this->actingAs($acc)->post('/guilds', ['name' => 'Good Guild', 'leader' => $leader, 'password' => 'segredo123'])->assertSessionHasErrors('leader');
        $this->assertNull(Guilds::findByName('Good Guild'));
    }

    public function test_invite_flow(): void
    {
        $leaderAcc = $this->account('leader');
        $guildId = Guilds::create('Good Guild', $this->player($leaderAcc, 'Sir Leader'));
        $member = $this->account('member');
        $this->join($guildId, $this->player($member, 'Member Guy'), 1);
        $acc = $this->account('joiner');
        $joiner = $this->player($acc, 'New Guy');
        $other = $this->player($acc, 'Other Guy');
        GuildApplication::create(['guild_id' => 999, 'player_id' => $joiner, 'account_id' => $acc->id, 'status' => 'pending']);

        // Membro comum não convida.
        $this->actingAs($member)->post('/guilds/Good Guild/invites', ['character_name' => 'New Guy'])->assertForbidden();

        $this->actingAs($leaderAcc)->post('/guilds/Good Guild/invites', ['character_name' => 'nobody'])->assertSessionHasErrors('character_name');
        $this->post('/guilds/Good Guild/invites', ['character_name' => 'member guy'])->assertSessionHasErrors('character_name');
        $this->post('/guilds/Good Guild/invites', ['character_name' => 'new guy'])->assertSessionHasNoErrors();
        $this->post('/guilds/Good Guild/invites', ['character_name' => 'New Guy'])->assertSessionHasErrors('character_name');
        $this->post('/guilds/Good Guild/invites', ['character_name' => 'Other Guy'])->assertSessionHasNoErrors();
        $this->get('/guilds/Good Guild')->assertOk()->assertSee('Convidados (2)')->assertSee('New Guy');

        // Líder cancela um convite; só o dono do personagem aceita.
        $this->delete("/guilds/Good Guild/invites/{$other}")->assertSessionHasNoErrors();
        $this->post("/guilds/Good Guild/invites/{$joiner}/accept")->assertNotFound();

        $this->actingAs($acc)->get('/account')->assertOk()->assertSee('Convites de Guilda')->assertSee('Good Guild');
        DB::connection('canary')->table('players_online')->insert(['player_id' => $joiner]);
        $this->post("/guilds/Good Guild/invites/{$joiner}/accept")->assertSessionHasErrors('guild');
        DB::connection('canary')->table('players_online')->delete();

        $this->post("/guilds/Good Guild/invites/{$joiner}/accept")->assertRedirect('/guilds/Good%20Guild');
        $this->assertSame($guildId, (int) DB::connection('canary')->table('guild_membership')->where('player_id', $joiner)->value('guild_id'));
        $this->assertFalse(DB::connection('canary')->table('guild_invites')->where('player_id', $joiner)->exists());
        $this->assertSame('withdrawn', GuildApplication::where('player_id', $joiner)->value('status'));
    }

    public function test_decline_invite_and_leave_guild(): void
    {
        $leaderAcc = $this->account('leader');
        $leader = $this->player($leaderAcc, 'Sir Leader');
        $guildId = Guilds::create('Good Guild', $leader);
        $acc = $this->account('joiner');
        $joiner = $this->player($acc, 'New Guy');
        DB::connection('canary')->table('guild_invites')->insert(['player_id' => $joiner, 'guild_id' => $guildId, 'date' => time()]);

        $this->actingAs($acc)->post("/guilds/Good Guild/invites/{$joiner}/decline")->assertSessionHasNoErrors();
        $this->assertFalse(DB::connection('canary')->table('guild_invites')->where('player_id', $joiner)->exists());

        // Membro sai; o líder não pode sair.
        $this->join($guildId, $joiner, 1);
        $this->get('/guilds/Good Guild')->assertSee('Sair da Guilda');
        $this->post('/guilds/Good Guild/leave', ['player' => $leader])->assertNotFound();
        $this->post('/guilds/Good Guild/leave', ['player' => $joiner])->assertRedirect('/guilds/Good%20Guild');
        $this->assertFalse(DB::connection('canary')->table('guild_membership')->where('player_id', $joiner)->exists());

        $this->actingAs($leaderAcc)->post('/guilds/Good Guild/leave', ['player' => $leader])->assertSessionHasErrors('guild');
        $this->assertTrue(DB::connection('canary')->table('guild_membership')->where('player_id', $leader)->exists());
    }

    private function rankId(int $guildId, int $level): int
    {
        return (int) DB::connection('canary')->table('guild_ranks')->where('guild_id', $guildId)->where('level', $level)->orderBy('id')->value('id');
    }

    private function membership(int $playerId): ?object
    {
        return DB::connection('canary')->table('guild_membership')->where('player_id', $playerId)->first();
    }

    public function test_manage_members(): void
    {
        $leaderAcc = $this->account('leader');
        $leader = $this->player($leaderAcc, 'Sir Leader');
        $guildId = Guilds::create('Good Guild', $leader);
        $viceAcc = $this->account('vice');
        $vice = $this->player($viceAcc, 'Vice Guy');
        $this->join($guildId, $vice, 2);
        $memberAcc = $this->account('member');
        $member = $this->player($memberAcc, 'Member Guy');
        $this->join($guildId, $member, 1);
        $base = '/guilds/Good Guild/members/';

        // Membro comum: não abre o painel nem mexe nos outros, mas muda o próprio título.
        $this->actingAs($memberAcc)->get('/guilds/Good Guild/manage')->assertForbidden();
        $this->put($base.$vice, ['nick' => 'x'])->assertForbidden();
        $this->put($base.$member, ['nick' => 'Healer'])->assertSessionHasNoErrors();
        $this->assertSame('Healer', $this->membership($member)->nick);
        $this->put($base.$member, ['nick' => 'Ação!'])->assertSessionHasErrors('nick', null, 'member');
        $this->put($base.$member, ['nick' => 'Healer', 'rank' => $this->rankId($guildId, 2)])->assertForbidden();

        // Vice: mexe só em membro e só entre ranks de membro.
        $this->actingAs($viceAcc)->get('/guilds/Good Guild/manage')->assertOk()->assertSee('Member Guy')->assertDontSee('Novo rank');
        $this->put($base.$member, ['rank' => $this->rankId($guildId, 2)])->assertForbidden();
        $this->put($base.$leader, ['nick' => 'x'])->assertForbidden();
        $this->delete($base.$leader)->assertForbidden();

        // Líder: promove, não mexe no próprio rank, expulsa.
        $this->actingAs($leaderAcc)->get('/guilds/Good Guild/manage')->assertOk()->assertSee('Novo rank');
        $this->put($base.$member, ['rank' => $this->rankId($guildId, 2), 'nick' => 'Braço Direito'])->assertSessionHasErrors('nick', null, 'member');
        $this->put($base.$member, ['rank' => $this->rankId($guildId, 2), 'nick' => 'Right Hand'])->assertSessionHasNoErrors();
        $this->assertSame($this->rankId($guildId, 2), (int) $this->membership($member)->rank_id);
        $this->put($base.$member, ['rank' => $this->rankId($guildId, 3)])->assertForbidden();
        $this->put($base.$leader, ['nick' => 'Boss', 'rank' => $this->rankId($guildId, 3)])->assertSessionHasNoErrors();
        $this->assertSame('Boss', $this->membership($leader)->nick);
        $this->put($base.$leader, ['rank' => $this->rankId($guildId, 2)])->assertForbidden();

        $this->delete($base.$vice)->assertSessionHasNoErrors();
        $this->assertNull($this->membership($vice));
    }

    public function test_manage_ranks(): void
    {
        $leaderAcc = $this->account('leader');
        $guildId = Guilds::create('Good Guild', $this->player($leaderAcc, 'Sir Leader'));
        $viceAcc = $this->account('vice');
        $this->join($guildId, $this->player($viceAcc, 'Vice Guy'), 2);
        $ranks = fn () => DB::connection('canary')->table('guild_ranks')->where('guild_id', $guildId)->pluck('name', 'id');

        $this->actingAs($viceAcc)->post('/guilds/Good Guild/ranks', ['rank_name' => 'Recruta', 'rank_level' => 1])->assertForbidden();

        $this->actingAs($leaderAcc);
        $names = $ranks()->all();
        $names[$this->rankId($guildId, 3)] = 'Grao Mestre';
        $this->put('/guilds/Good Guild/ranks', ['names' => $names])->assertSessionHasNoErrors();
        $this->assertContains('Grao Mestre', $ranks()->all());
        $names[$this->rankId($guildId, 1)] = 'grao mestre';
        $this->put('/guilds/Good Guild/ranks', ['names' => $names])->assertSessionHasErrors(null, null, 'ranks');

        $this->post('/guilds/Good Guild/ranks', ['rank_name' => 'Recruta', 'rank_level' => 3])->assertSessionHasErrors('rank_level');
        $this->post('/guilds/Good Guild/ranks', ['rank_name' => 'grao MESTRE', 'rank_level' => 1])->assertSessionHasErrors('rank_name');
        $this->post('/guilds/Good Guild/ranks', ['rank_name' => 'Recruta', 'rank_level' => 1])->assertSessionHasNoErrors();
        $extra = (int) $ranks()->search('Recruta');
        $this->assertGreaterThan(0, $extra);

        // Originais não saem; extra com membro também não; extra vazio sai.
        $this->delete('/guilds/Good Guild/ranks/'.$this->rankId($guildId, 1))->assertSessionHasErrors(null, null, 'ranks');
        DB::connection('canary')->table('guild_membership')->where('rank_id', $this->rankId($guildId, 2))->update(['rank_id' => $extra]);
        $this->delete("/guilds/Good Guild/ranks/{$extra}")->assertSessionHasErrors(null, null, 'ranks');
        DB::connection('canary')->table('guild_membership')->where('rank_id', $extra)->update(['rank_id' => $this->rankId($guildId, 1)]);
        $this->delete("/guilds/Good Guild/ranks/{$extra}")->assertSessionHasNoErrors();
        $this->assertCount(3, $ranks());
    }

    public function test_guild_profile_and_logo(): void
    {
        Storage::fake(GuildLogo::DISK);
        $leaderAcc = $this->account('leader');
        $guildId = Guilds::create('Good Guild', $this->player($leaderAcc, 'Sir Leader'));
        $viceAcc = $this->account('vice');
        $this->join($guildId, $this->player($viceAcc, 'Vice Guy'), 2);
        $memberAcc = $this->account('member');
        $this->join($guildId, $this->player($memberAcc, 'Member Guy'), 1);

        $this->actingAs($memberAcc)->put('/guilds/Good Guild/profile', ['motd' => 'Oi'])->assertForbidden();
        $this->post('/guilds/Good Guild/logo', ['logo' => UploadedFile::fake()->image('logo.png', 80, 40)])->assertForbidden();

        // Vice edita o perfil.
        $this->actingAs($viceAcc)->put('/guilds/Good Guild/profile', ['motd' => str_repeat('a', 256)])->assertSessionHasErrors('motd');
        $this->put('/guilds/Good Guild/profile', ['motd' => ' Juntos ', 'description' => "Linha um\r\n\r\n\r\n\r\nLinha dois"])->assertSessionHasNoErrors();
        $this->assertSame('Juntos', DB::connection('canary')->table('guilds')->where('id', $guildId)->value('motd'));
        $this->assertSame("Linha um\n\nLinha dois", GuildProfile::where('guild_id', $guildId)->value('description'));

        // Logo: grande demais é recusado; o válido vira PNG 64x64 servido pela rota.
        $this->post('/guilds/Good Guild/logo', ['logo' => UploadedFile::fake()->create('logo.png', GuildLogo::MAX_KB + 50, 'image/png')])->assertSessionHasErrors('logo');
        $this->post('/guilds/Good Guild/logo', ['logo' => UploadedFile::fake()->image('logo.png', 200, 100)])->assertSessionHasNoErrors();
        Storage::disk(GuildLogo::DISK)->assertExists(GuildLogo::path($guildId));
        $this->assertSame([64, 64], array_slice(getimagesizefromstring(Storage::disk(GuildLogo::DISK)->get(GuildLogo::path($guildId))), 0, 2));
        $this->get('/guilds/Good Guild/logo')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->get('/guilds/Good Guild')->assertOk()->assertSee('Linha dois')->assertSee('"Juntos"', false)->assertSee('/guilds/Good%20Guild/logo?v=', false);
        $this->get('/guilds')->assertOk()->assertSee('Linha um')->assertSee('/guilds/Good%20Guild/logo?v=', false);

        $this->delete('/guilds/Good Guild/logo')->assertSessionHasNoErrors();
        Storage::disk(GuildLogo::DISK)->assertMissing(GuildLogo::path($guildId));
        $this->get('/guilds/Good Guild/logo')->assertNotFound();
    }

    public function test_member_join_date_is_shown(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));
        $leaderAcc = $this->account('leader');
        $guildId = Guilds::create('Good Guild', $leader = $this->player($leaderAcc, 'Sir Leader'));
        $acc = $this->account('joiner');
        $joiner = $this->player($acc, 'New Guy');
        $this->travelTo(now()->setDate(2026, 12, 5));
        Guilds::join($guildId, $joiner);
        // Membro antigo, de antes deste registro, fica sem data.
        $this->join($guildId, $this->player($acc, 'Old Guy'), 1);

        $this->assertSame($guildId, GuildMemberJoin::where('player_id', $leader)->value('guild_id'));
        $this->get('/guilds/Good Guild')->assertOk()->assertSee('Entrou em')->assertSee('01/12/2026')->assertSee('05/12/2026')->assertSee('Ocultar offline');
    }

    public function test_applications_open_close_and_one_pending_per_character(): void
    {
        $leaderAcc = $this->account('leader');
        $guildA = Guilds::create('Guild A', $this->player($leaderAcc, 'Leader A'));
        Guilds::create('Guild B', $this->player($this->account('leaderb'), 'Leader B'));
        $memberAcc = $this->account('member');
        $this->join($guildA, $this->player($memberAcc, 'Member Guy'), 1);
        $acc = $this->account('joiner');
        $joiner = $this->player($acc, 'New Guy');

        // Só a liderança fecha; fechada, ninguém novo se candidata.
        $this->actingAs($memberAcc)->post('/guilds/Guild A/applications/toggle')->assertForbidden();
        $this->actingAs($leaderAcc)->post('/guilds/Guild A/applications/toggle')->assertSessionHasNoErrors();
        $this->assertFalse(Guilds::acceptsApplications($guildA));
        $this->actingAs($acc)->get('/guilds/Guild A/applications')->assertOk()->assertSee('Candidaturas fechadas')->assertDontSee('Enviar Candidatura');
        $this->post('/guilds/Guild A/applications', ['player' => $joiner])->assertSessionHasErrors('player');
        $this->actingAs($leaderAcc)->post('/guilds/Guild A/applications/toggle');
        $this->assertTrue(Guilds::acceptsApplications($guildA));

        // Uma candidatura pendente por personagem, em qualquer guilda.
        $this->actingAs($acc)->post('/guilds/Guild A/applications', ['player' => $joiner])->assertSessionHasNoErrors();
        $this->post('/guilds/Guild B/applications', ['player' => $joiner])->assertSessionHasErrors('player');
        $this->get('/guilds/Guild B/applications')->assertOk()->assertSee('não ter outra candidatura pendente');
        $app = GuildApplication::where('player_id', $joiner)->firstOrFail();
        $this->post("/guilds/Guild A/applications/{$app->id}/withdraw")->assertSessionHasNoErrors();
        $this->post('/guilds/Guild B/applications', ['player' => $joiner])->assertSessionHasNoErrors();

        // Personagem agendado para exclusão não se candidata.
        $doomed = $this->player($acc, 'Doomed Guy');
        CharacterDeletion::create(['player_id' => $doomed, 'account_id' => $acc->id, 'delete_at' => now()->addDays(30)]);
        $this->post('/guilds/Guild A/applications', ['player' => $doomed])->assertSessionHasErrors('player');
    }

    public function test_guild_war_declare_answer_and_surrender(): void
    {
        $accA = $this->account('leadera');
        $guildA = Guilds::create('Guild A', $this->player($accA, 'Leader A'));
        $viceAcc = $this->account('vicea');
        $this->join($guildA, $this->player($viceAcc, 'Vice A'), 2);
        $accB = $this->account('leaderb');
        $guildB = Guilds::create('Guild B', $this->player($accB, 'Leader B'));
        $wars = fn () => DB::connection('canary')->table('guild_wars');

        // Só o líder declara; limites validados; não contra si mesma.
        $this->actingAs($viceAcc)->post('/guilds/Guild A/wars', ['enemy' => 'Guild B', 'frags' => 100, 'days' => 30])->assertForbidden();
        $this->actingAs($accA)->post('/guilds/Guild A/wars', ['enemy' => 'Guild B', 'frags' => 0, 'days' => 30])->assertSessionHasErrors('frags');
        $this->post('/guilds/Guild A/wars', ['enemy' => 'Guild A', 'frags' => 100, 'days' => 30])->assertSessionHasErrors('enemy');
        $this->post('/guilds/Guild A/wars', ['enemy' => 'Guild B', 'frags' => 100, 'days' => 30])->assertSessionHasNoErrors();
        $this->post('/guilds/Guild A/wars', ['enemy' => 'Guild B', 'frags' => 100, 'days' => 30])->assertSessionHasErrors('enemy');
        $war = $wars()->first();
        $this->assertSame(GuildWars::INVITE, (int) $war->status);

        // Quem declarou não aceita o próprio convite; o outro líder vê e aceita.
        $this->post("/guilds/Guild A/wars/{$war->id}/accept")->assertNotFound();
        $this->actingAs($accB)->get('/guilds/Guild B/wars')->assertOk()->assertSee('Convites recebidos')->assertSee('Guild A');
        $this->post("/guilds/Guild B/wars/{$war->id}/accept")->assertSessionHasNoErrors();
        $war = $wars()->first();
        $this->assertSame(GuildWars::ACTIVE, (int) $war->status);
        $this->assertSame(30 * 86400, $war->ended - $war->started);

        // Rendição pede a senha; o outro lado vence mesmo perdendo no placar.
        DB::connection('canary')->table('guildwar_kills')->insert(['killer' => 'Leader B', 'target' => 'Leader A', 'killerguild' => $guildB, 'targetguild' => $guildA, 'warid' => $war->id, 'time' => time()]);
        $this->post("/guilds/Guild B/wars/{$war->id}/surrender", ['password' => 'errada'])->assertSessionHasErrors('surrender');
        $this->post("/guilds/Guild B/wars/{$war->id}/surrender", ['password' => 'segredo123'])->assertSessionHasNoErrors();
        $this->assertSame(GuildWars::ENDED, (int) $wars()->first()->status);
        $this->assertSame('Guild A', GuildWars::find($war->id)->winner);
        $this->get("/guild-wars/{$war->id}")->assertOk()->assertSee('por rendição de Guild B');

        // Convite expirado (72 h) não pode ser aceito; recusar e cancelar.
        $old = $wars()->insertGetId(['guild1' => $guildA, 'guild2' => $guildB, 'name1' => 'Guild A', 'name2' => 'Guild B', 'status' => 0, 'started' => now()->subHours(73)->timestamp, 'ended' => 0, 'frags_limit' => 50, 'payment' => 0, 'duration_days' => 7]);
        $this->post("/guilds/Guild B/wars/{$old}/accept")->assertSessionHasErrors('war');
        $this->post("/guilds/Guild B/wars/{$old}/decline")->assertSessionHasNoErrors();
        $this->assertSame(GuildWars::DECLINED, (int) $wars()->where('id', $old)->value('status'));
        $this->actingAs($accA)->post('/guilds/Guild A/wars', ['enemy' => 'Guild B', 'frags' => 10, 'days' => 7])->assertSessionHasNoErrors();
        $new = $wars()->where('status', 0)->value('id');
        $this->post("/guilds/Guild A/wars/{$new}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(GuildWars::CANCELLED, (int) $wars()->where('id', $new)->value('status'));
    }

    public function test_transfer_leadership_and_dissolve(): void
    {
        $leaderAcc = $this->account('leader');
        $leader = $this->player($leaderAcc, 'Old Leader');
        $guild = Guilds::create('Guild A', $leader);
        $viceAcc = $this->account('vice');
        $vice = $this->player($viceAcc, 'Vice Guy');
        $this->join($guild, $vice, 2);
        $member = $this->player($this->account('member'), 'Member Guy');
        $this->join($guild, $member, 1);
        $canary = DB::connection('canary');

        // Só o líder; só para vice; senha obrigatória.
        $this->actingAs($viceAcc)->post('/guilds/Guild A/leader', ['player' => $vice, 'password' => 'segredo123'])->assertForbidden();
        $this->actingAs($leaderAcc)->get('/guilds/Guild A/manage')->assertOk()->assertSee('Passar Liderança')->assertSee('Dissolver Guilda');
        $this->post('/guilds/Guild A/leader', ['player' => $member, 'password' => 'segredo123'])->assertSessionHasErrors('leadership', null, 'leadership');
        $this->post('/guilds/Guild A/leader', ['player' => $vice, 'password' => 'errada'])->assertSessionHasErrors('leadership', null, 'leadership');
        $this->post('/guilds/Guild A/leader', ['player' => $vice, 'password' => 'segredo123'])->assertRedirect('/guilds/Guild%20A');
        $this->assertSame($vice, (int) $canary->table('guilds')->where('id', $guild)->value('ownerid'));
        $this->assertSame(Guilds::rankIdForLevel($guild, 3), (int) $this->membership($vice)->rank_id);
        $this->assertSame(Guilds::rankIdForLevel($guild, 2), (int) $this->membership($leader)->rank_id);
        $this->get('/guilds/Guild A/manage')->assertOk()->assertDontSee('Passar Liderança');

        // Dissolver: bloqueado com guerra pendente; depois apaga a guilda e os dados do site.
        $other = Guilds::create('Guild B', $this->player($this->account('other'), 'Other Leader'));
        $war = $canary->table('guild_wars')->insertGetId(['guild1' => $other, 'guild2' => $guild, 'name1' => 'Guild B', 'name2' => 'Guild A', 'status' => 0, 'started' => time(), 'ended' => 0, 'frags_limit' => 10, 'payment' => 0, 'duration_days' => 7]);
        $this->actingAs($viceAcc)->delete('/guilds/Guild A', ['password' => 'segredo123'])->assertSessionHasErrors('leadership', null, 'leadership');
        $canary->table('guild_wars')->where('id', $war)->update(['status' => 3]);
        GuildProfile::create(['guild_id' => $guild, 'description' => 'x']);
        $this->delete('/guilds/Guild A', ['password' => 'segredo123'])->assertRedirect('/guilds');
        $this->assertNull(Guilds::findByName('Guild A'));
        $this->assertSame(0, $canary->table('guild_membership')->where('guild_id', $guild)->count());
        $this->assertSame(0, $canary->table('guild_ranks')->where('guild_id', $guild)->count());
        $this->assertSame(0, GuildProfile::where('guild_id', $guild)->count());
        $this->assertSame(0, GuildMemberJoin::where('guild_id', $guild)->count());
        $this->assertSame(0, GuildEvent::where('guild_id', $guild)->count());
    }

    public function test_event_log_records_site_actions_for_members_only(): void
    {
        $leaderAcc = $this->account('leader');
        $this->player($leaderAcc, 'Sir Leader');
        $this->actingAs($leaderAcc)->post('/guilds', ['name' => 'Guild A', 'leader' => Guilds::freeCharacters($leaderAcc->id)->first()->id, 'password' => 'segredo123']);
        $guild = Guilds::findByName('Guild A')->id;
        $joinerAcc = $this->account('joiner');
        $joiner = $this->player($joinerAcc, 'New Guy');
        $other = Guilds::create('Guild B', $this->player($this->account('other'), 'Other Leader'));

        $this->post('/guilds/Guild A/invites', ['character_name' => 'New Guy'])->assertSessionHasNoErrors();
        $this->actingAs($joinerAcc)->post("/guilds/Guild A/invites/{$joiner}/accept")->assertSessionHasNoErrors();
        $this->actingAs($leaderAcc)->post('/guilds/Guild A/wars', ['enemy' => 'Guild B', 'frags' => 100, 'days' => 30])->assertSessionHasNoErrors();
        $this->delete("/guilds/Guild A/members/{$joiner}")->assertSessionHasNoErrors();

        $this->assertSame(['created', 'invited', 'joined', 'war_declared', 'kicked'], GuildEvent::where('guild_id', $guild)->orderBy('id')->pluck('type')->all());
        $this->assertSame('war_declared_by', GuildEvent::where('guild_id', $other)->value('type'));

        $this->get('/guilds/Guild A')->assertSee('Registro');
        $this->get('/guilds/Guild A/events')->assertOk()
            ->assertSee('Sir Leader fundou a guilda.')
            ->assertSee('Sir Leader convidou New Guy.')
            ->assertSee('Sir Leader declarou guerra contra Guild B (100 frags, 30 dias).')
            ->assertSee('Sir Leader expulsou New Guy.');

        // Quem saiu (ou nunca foi membro) não vê; visitante vai para o login.
        $this->actingAs($joinerAcc)->get('/guilds/Guild A/events')->assertForbidden();
        $this->get('/guilds/Guild A')->assertDontSee(route('guilds.events', 'Guild A'));
        auth()->logout();
        $this->get('/guilds/Guild A/events')->assertRedirect('/login');
    }

    public function test_create_guild_and_view_it(): void
    {
        $this->get('/guilds/create')->assertRedirect('/login');

        $acc = $this->account('leader');
        $leader = $this->player($acc, 'Sir Leader');
        $this->actingAs($acc);

        $this->get('/guilds/create')->assertOk()->assertSee('Sir Leader');
        $this->post('/guilds', ['name' => '1 Bad', 'leader' => $leader, 'password' => 'segredo123'])->assertSessionHasErrors('name');
        $this->post('/guilds', ['name' => 'Good Guild', 'leader' => $leader, 'password' => 'errada'])->assertSessionHasErrors('password');

        $this->post('/guilds', ['name' => 'Good  Guild', 'leader' => $leader, 'password' => 'segredo123'])->assertRedirect('/guilds/Good%20Guild');
        $guild = Guilds::findByName('good guild');
        $this->assertNotNull($guild);
        $this->assertSame(3, DB::connection('canary')->table('guild_ranks')->where('guild_id', $guild->id)->count());

        $this->get('/guilds/Good Guild')->assertOk()->assertSee('The Leader')->assertSee('Sir Leader')->assertSee('Membros da Guilda (1)');
        $this->get('/guilds?name=good')->assertOk()->assertSee('Good Guild');

        // Líder já está numa guilda: não pode fundar outra.
        $this->post('/guilds', ['name' => 'Other Guild', 'leader' => $leader, 'password' => 'segredo123'])->assertSessionHasErrors('leader');
        $this->get('/guilds/Nope')->assertNotFound();
    }

    public function test_application_flow(): void
    {
        $leaderAcc = $this->account('leader');
        $guildId = Guilds::create('Good Guild', $this->player($leaderAcc, 'Sir Leader'));

        $acc = $this->account('joiner');
        $joiner = $this->player($acc, 'New Guy');
        $this->actingAs($acc)->post('/guilds/Good Guild/applications', ['player' => $joiner, 'message' => 'Quero entrar'])->assertSessionHasNoErrors();
        $this->post('/guilds/Good Guild/applications', ['player' => $joiner])->assertSessionHasErrors('player');
        $app = GuildApplication::firstOrFail();

        // Quem não é liderança não decide.
        $this->post("/guilds/Good Guild/applications/{$app->id}", ['decision' => 'accept'])->assertForbidden();

        $this->actingAs($leaderAcc)->get('/guilds/Good Guild/applications')->assertOk()->assertSee('New Guy')->assertSee('Quero entrar');
        DB::connection('canary')->table('players_online')->insert(['player_id' => $joiner]);
        $this->post("/guilds/Good Guild/applications/{$app->id}", ['decision' => 'accept'])->assertSessionHasErrors('application');
        DB::connection('canary')->table('players_online')->delete();

        $this->post("/guilds/Good Guild/applications/{$app->id}", ['decision' => 'accept'])->assertSessionHasNoErrors();
        $this->assertSame('accepted', $app->fresh()->status);
        $this->assertSame($guildId, (int) DB::connection('canary')->table('guild_membership')->where('player_id', $joiner)->value('guild_id'));
        $this->get('/guilds/Good Guild')->assertSee('Member')->assertSee('New Guy');
    }

    public function test_deaths_page_filters(): void
    {
        $acc = $this->account('a');
        $p = $this->player($acc, 'Victim', 100);
        DB::connection('canary')->table('player_deaths')->insert([
            ['player_id' => $p, 'time' => time() - 10, 'level' => 100, 'killed_by' => 'a dragon', 'is_player' => 0, 'mostdamage_by' => 'a dragon lord', 'mostdamage_is_player' => 0, 'participants' => ''],
            ['player_id' => $p, 'time' => time(), 'level' => 99, 'killed_by' => 'Bad Guy', 'is_player' => 1, 'mostdamage_by' => 'Bad Guy', 'mostdamage_is_player' => 1, 'participants' => ''],
        ]);

        $this->get('/deaths')->assertOk()->assertSeeInOrder(['Bad Guy', 'a dragon'])->assertSee('(maior dano por a dragon lord)', false);
        $this->get('/deaths?type=pve')->assertSee('a dragon')->assertDontSee('Bad Guy');
        $this->get('/deaths?type=pvp')->assertSee('Bad Guy')->assertDontSee('a dragon lord');
        $this->get('/deaths?level=100')->assertSee('a dragon')->assertDontSee('Bad Guy');
    }

    public function test_guild_wars_pages(): void
    {
        $a = $this->account('a');
        $g1 = Guilds::create('Red Team', $p1 = $this->player($a, 'Red One'));
        $g2 = Guilds::create('Blue Team', $p2 = $this->player($a, 'Blue One'));
        $db = DB::connection('canary');
        $active = $db->table('guild_wars')->insertGetId(['guild1' => $g1, 'guild2' => $g2, 'name1' => 'Red Team', 'name2' => 'Blue Team', 'status' => 1, 'started' => time() - 3600, 'ended' => time() + 86400, 'frags_limit' => 10]);
        $ended = $db->table('guild_wars')->insertGetId(['guild1' => $g1, 'guild2' => $g2, 'name1' => 'Red Team', 'name2' => 'Blue Team', 'status' => 4, 'started' => time() - 86400 * 10, 'ended' => time() - 86400, 'frags_limit' => 2, 'duration_days' => 7]);
        foreach ([[$active, 'Red One', 'Blue One', $g1, $g2], [$ended, 'Blue One', 'Red One', $g2, $g1], [$ended, 'Blue One', 'Red One', $g2, $g1]] as [$war, $k, $t, $kg, $tg]) {
            $db->table('guildwar_kills')->insert(['warid' => $war, 'killer' => $k, 'target' => $t, 'killerguild' => $kg, 'targetguild' => $tg, 'time' => time()]);
        }

        $this->get('/guild-wars')->assertOk()
            ->assertSee('Guerras Ativas')->assertSee('10 kills para vencer')
            ->assertSee('Blue Team</strong> venceu!', false)->assertSee('Detalhes')
            ->assertSee('1 vitórias');
        $this->get("/guild-wars/{$ended}")->assertOk()->assertSee('Detalhes da Guerra')->assertSee('Registro de Mortes (2)')
            ->assertSeeInOrder(['Blue One', 'matou', 'Red One']);
        $this->get('/guild-wars/999')->assertNotFound();
    }
}
