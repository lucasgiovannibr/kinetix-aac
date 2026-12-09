<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\GuildApplication;
use App\Support\Guilds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
