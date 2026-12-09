<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\CharacterOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Login do client com dados reais do Canary e do site (etapa S4): oculto, principal, recompensa, banimento, PvP. */
class ClientLoginRealDataTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    private int $knight;

    private int $druid;

    private string $configPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configPath = tempnam(sys_get_temp_dir(), 'canary').'.lua';
        file_put_contents($this->configPath, "-- teste\nworldType = \"no-pvp\"\n");
        config([
            'ot.client.auth_type' => 'session',
            'ot.client.events_json' => null,
            'ot.client.canary_config' => $this->configPath,
            'ot.account_creation.world_pvp_type' => null,
        ]);

        $this->account = Account::create([
            'name' => 'tester', 'email' => 'tester@example.com', 'password' => sha1('segredo123'), 'creation' => time(),
        ]);
        $players = DB::connection('canary')->table('players');
        $this->knight = $players->insertGetId(['name' => 'Alfa', 'account_id' => $this->account->id, 'conditions' => '', 'lastlogin' => 1700000000]);
        $this->druid = $players->insertGetId(['name' => 'Beta', 'account_id' => $this->account->id, 'conditions' => '', 'lastlogin' => 1800000000]);
    }

    protected function tearDown(): void
    {
        @unlink($this->configPath);
        parent::tearDown();
    }

    private function login()
    {
        return $this->postJson('/api/login', ['type' => 'login', 'email' => 'tester@example.com', 'password' => 'segredo123'])->assertOk();
    }

    public function test_defaults_without_extra_data(): void
    {
        $this->login()
            ->assertJsonPath('playdata.characters.0.ishidden', false)
            ->assertJsonPath('playdata.characters.0.ismaincharacter', false)
            ->assertJsonPath('playdata.characters.0.dailyrewardstate', 1)
            ->assertJsonPath('session.status', 'active')
            ->assertJsonPath('session.lastlogintime', 1800000000);
    }

    public function test_pvp_type_comes_from_the_canary_config(): void
    {
        $this->login()->assertJsonPath('playdata.worlds.0.pvptype', 1);
        $this->postJson('/api/accountcreation', ['type' => 'getaccountcreationstatus'])->assertJsonPath('Worlds.0.PvPType', 'Optional PvP');

        file_put_contents($this->configPath, "worldType = \"pvp\"\n");
        $this->login()->assertJsonPath('playdata.worlds.0.pvptype', 3);

        config(['ot.account_creation.world_pvp_type' => 'Hardcore PvP']);
        $this->login()->assertJsonPath('playdata.worlds.0.pvptype', 2);
    }

    public function test_hidden_and_main_from_the_site_table(): void
    {
        CharacterOption::create(['player_id' => $this->knight, 'account_id' => $this->account->id, 'hidden' => true, 'main' => false]);
        CharacterOption::create(['player_id' => $this->druid, 'account_id' => $this->account->id, 'hidden' => false, 'main' => true]);

        $this->login()
            ->assertJsonPath('playdata.characters.0.name', 'Alfa')
            ->assertJsonPath('playdata.characters.0.ishidden', true)
            ->assertJsonPath('playdata.characters.1.ismaincharacter', true);
    }

    public function test_daily_reward_taken_since_the_last_server_save(): void
    {
        DB::connection('canary')->table('global_storage')->insert(['key' => '14110', 'value' => '1765000000']);
        DB::connection('canary')->table('player_storage')->insert([
            ['player_id' => $this->knight, 'key' => 13412, 'value' => 1765000000],
            ['player_id' => $this->druid, 'key' => 13412, 'value' => 1764900000],
        ]);

        $this->login()
            ->assertJsonPath('playdata.characters.0.dailyrewardstate', 0)
            ->assertJsonPath('playdata.characters.1.dailyrewardstate', 1);
    }

    public function test_banned_account_is_suspended(): void
    {
        $ban = ['account_id' => $this->account->id, 'reason' => 'teste', 'banned_at' => time(), 'banned_by' => $this->knight];

        DB::connection('canary')->table('account_bans')->insert($ban + ['expires_at' => 0]);
        $this->login()->assertJsonPath('session.status', 'suspended');

        DB::connection('canary')->table('account_bans')->update(['expires_at' => time() - 10]);
        $this->login()->assertJsonPath('session.status', 'active');
    }

    public function test_account_page_toggles_hidden_and_main(): void
    {
        $this->actingAs($this->account);

        $this->post("/account/characters/{$this->knight}/hidden")->assertRedirect();
        $this->post("/account/characters/{$this->knight}/main")->assertRedirect();
        $this->post("/account/characters/{$this->druid}/main")->assertRedirect();

        $this->assertTrue(CharacterOption::find($this->knight)->hidden);
        $this->assertFalse(CharacterOption::find($this->knight)->main, 'only one main per account');
        $this->assertTrue(CharacterOption::find($this->druid)->main);
        $this->post("/account/characters/{$this->druid}/main")->assertRedirect();
        $this->assertTrue(CharacterOption::find($this->druid)->main, 'o principal não pode ser desmarcado');
        $this->get('/account')->assertOk()->assertSee('(principal)')->assertSee('(oculto)')->assertSee('Ranking de Loyalty')->assertSee('Excluir personagem');
        $this->get("/account/characters/{$this->druid}/edit")->assertOk()->assertDontSee('Personagem Principal')->assertDontSee('Excluir Personagem');

        $other = Account::create(['name' => 'outro', 'email' => 'o@example.com', 'password' => sha1('x'), 'creation' => time()]);
        $this->actingAs($other)->post("/account/characters/{$this->knight}/hidden")->assertNotFound();
    }
}
