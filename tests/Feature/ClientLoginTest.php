<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.client.auth_type' => 'session', 'ot.client.events_json' => null, 'ot.client.canary_config' => null]);

        $account = Account::create([
            'name' => 'tester', 'email' => 'tester@example.com',
            'password' => sha1('segredo123'), 'creation' => time(),
        ]);
        $account->premdays = 10;
        $account->save();

        DB::connection('canary')->table('players')->insert([
            'name' => 'Sir Test', 'account_id' => $account->id, 'level' => 120, 'vocation' => 8, 'sex' => 1,
            'conditions' => '', 'looktype' => 131, 'lookhead' => 78, 'lookbody' => 69, 'looklegs' => 58, 'lookfeet' => 76, 'lookaddons' => 3,
        ]);
        DB::connection('canary')->table('players')->insert([
            'name' => 'Apagado', 'account_id' => $account->id, 'level' => 5, 'deletion' => 1, 'conditions' => '',
        ]);
    }

    private function login(array $overrides = [], string $uri = '/api/login')
    {
        return $this->postJson($uri, array_merge([
            'type' => 'login', 'email' => 'tester@example.com', 'password' => 'segredo123',
            'devicecookie' => 'abc',
        ], $overrides));
    }

    public function test_successful_login_returns_session_characters_and_world(): void
    {
        $response = $this->login()->assertOk();

        $response->assertJsonPath('loginemail', 'tester@example.com')
            ->assertJsonPath('devicecookie', 'abc')
            ->assertJsonCount(1, 'playdata.characters')
            ->assertJsonPath('playdata.characters.0.name', 'Sir Test')
            ->assertJsonPath('playdata.characters.0.ismale', true)
            ->assertJsonPath('playdata.characters.0.level', 120)
            ->assertJsonPath('playdata.characters.0.vocation', 'Elite Knight')
            ->assertJsonPath('playdata.characters.0.outfitid', 131)
            ->assertJsonPath('playdata.characters.0.headcolor', 78)
            ->assertJsonPath('playdata.characters.0.torsocolor', 69)
            ->assertJsonPath('playdata.characters.0.legscolor', 58)
            ->assertJsonPath('playdata.characters.0.detailcolor', 76)
            ->assertJsonPath('playdata.characters.0.addonsflags', 3)
            ->assertJsonPath('playdata.worlds.0.externalportunprotected', 7172)
            ->assertJsonPath('session.ispremium', true)
            ->assertJsonPath('session.status', 'active');
    }

    public function test_session_mode_stores_only_the_sha256_of_the_key(): void
    {
        $key = $this->login()->json('session.sessionkey');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $key);
        $row = DB::connection('canary')->table('account_sessions')->first();
        $this->assertSame(hash('sha256', $key), $row->id);
        $this->assertNotSame($key, $row->id);
        $this->assertGreaterThan(time(), $row->expires);
        $this->assertStringNotContainsString('segredo123', json_encode($this->login()->json()));
    }

    public function test_password_mode_returns_legacy_session_key(): void
    {
        config(['ot.client.auth_type' => 'password']);

        $this->login()->assertJsonPath('session.sessionkey', "tester@example.com\nsegredo123");
        $this->assertSame(0, DB::connection('canary')->table('account_sessions')->count());
    }

    public function test_wrong_credentials_return_error_code_3_with_http_200(): void
    {
        $this->login(['password' => 'errada'])->assertOk()->assertJsonPath('errorCode', 3);
        $this->login(['email' => 'ninguem@example.com'])->assertOk()->assertJsonPath('errorCode', 3);
        $this->login(['email' => ''])->assertOk()->assertJsonPath('errorCode', 3);
        $this->assertSame(0, DB::connection('canary')->table('account_sessions')->count());
    }

    public function test_login_php_path_works_without_csrf_token(): void
    {
        $this->login([], '/login.php')->assertOk()->assertJsonPath('playdata.characters.0.name', 'Sir Test');
    }

    public function test_unsupported_type_is_rejected(): void
    {
        $this->postJson('/api/login', ['type' => 'whatever'])->assertOk()->assertJsonPath('errorCode', 3002);
    }

    public function test_news_lists_published_compendium_entries_with_groups(): void
    {
        $guide = News::factory()->create(['title' => 'Guia', 'compendium' => 'PLAYER GUIDE', 'body' => '<p><img src="/images/a.png"></p>']);
        News::factory()->create(['title' => 'Capítulo 1', 'compendium' => 'PLAYER GUIDE', 'compendium_parent_id' => $guide->id]);
        News::factory()->ticker()->create(['title' => 'Novo boss', 'summary' => 'Chegou.', 'compendium' => 'MAJOR UPDATES']);
        News::factory()->create(['title' => 'Só no site']);
        News::factory()->draft()->create(['title' => 'Rascunho', 'compendium' => 'SUPPORT']);

        $response = $this->postJson('/api/login', ['type' => 'news'])->assertOk();
        $entries = collect($response->json('gamenews'))->keyBy('headline');

        $this->assertSame(['Capítulo 1', 'Guia', 'Novo boss'], $entries->keys()->sort()->values()->all());
        $this->assertSame('GROUP HEADER', $entries['Guia']['type']);
        $this->assertSame($guide->id, $entries['Capítulo 1']['groupheaderid']);
        $this->assertSame('REGULAR', $entries['Novo boss']['type']);
        $this->assertSame('<p>Chegou.</p>', $entries['Novo boss']['message']);
        $this->assertStringContainsString('src="'.url('/images/a.png').'"', $entries['Guia']['message']);
        $this->assertGreaterThan(0, $response->json('lastupdatetimestamp'));
        $this->postJson('/api/login', ['type' => 'newsviewed'])->assertOk()->assertJsonPath('success', true);
    }

    public function test_news_timestamp_advances_when_an_entry_leaves_the_compendium(): void
    {
        $this->travelTo(now()->subHour());
        $news = News::factory()->create(['compendium' => 'USEFUL INFO']);
        News::factory()->create(['compendium' => 'USEFUL INFO']);
        $before = $this->postJson('/api/login', ['type' => 'news'])->json('lastupdatetimestamp');
        $this->travelBack();

        $news->update(['compendium' => null]);

        $after = $this->postJson('/api/login', ['type' => 'news'])->json('lastupdatetimestamp');
        $this->assertGreaterThan($before, $after);
    }

    public function test_cacheinfo_and_boostedcreature(): void
    {
        DB::connection('canary')->table('players_online')->insert([['player_id' => 1], ['player_id' => 2]]);
        DB::connection('canary')->table('boosted_creature')->insert(['boostname' => 'Rat', 'date' => '1', 'raceid' => '21']);
        DB::connection('canary')->table('boosted_boss')->insert(['boostname' => 'Boss', 'date' => '1', 'raceid' => '77']);

        $this->postJson('/api/login', ['type' => 'cacheinfo'])->assertJsonPath('playersonline', 2);
        $this->postJson('/api/login', ['type' => 'boostedcreature'])
            ->assertJsonPath('creatureraceid', 21)
            ->assertJsonPath('bossraceid', 77)
            ->assertJsonPath('boostedcreature', true);
    }

    public function test_eventschedule_converts_canary_events_json(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ev');
        file_put_contents($file, json_encode(['events' => [[
            'name' => 'Forge Time', 'startdate' => '11/12/2024', 'enddate' => '11/17/2024',
            'description' => 'desc', 'colors' => ['colordark' => '#111', 'colorlight' => '#222'],
            'details' => ['displaypriority' => 5, 'isseasonal' => 0, 'specialevent' => 1],
        ]]]));
        config(['ot.client.events_json' => $file]);

        $response = $this->postJson('/api/login', ['type' => 'eventschedule'])->assertOk();
        $event = $response->json('eventlist.0');

        $this->assertSame('Forge Time', $event['name']);
        $this->assertSame('2024-11-12', date('Y-m-d', $event['startdate']));
        $this->assertTrue($event['specialevent']);
        $this->assertFalse($event['isseasonal']);
        $this->assertSame(5, $event['displaypriority']);
        $this->assertIsInt($response->json('lastupdatetimestamp'));
        unlink($file);
    }

    public function test_responses_declare_content_length_for_the_otclient(): void
    {
        foreach (['boostedcreature', 'eventschedule', 'desconhecido'] as $type) {
            $response = $this->postJson('/api/login', ['type' => $type])->assertOk();
            $response->assertHeader('Content-Length', (string) strlen($response->getContent()));
        }
    }

    public function test_reads_json_body_sent_with_a_form_content_type(): void
    {
        $this->call('POST', '/api/login', [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], '{"type":"boostedcreature"}')
            ->assertOk()
            ->assertJsonPath('boostedcreature', true);
    }

    public function test_database_failure_returns_service_error_instead_of_500(): void
    {
        DB::connection('canary')->getSchemaBuilder()->drop('accounts');

        $this->login()->assertOk()->assertJsonPath('errorCode', 2001);
    }

    public function test_login_lists_every_configured_world(): void
    {
        config(['ot.worlds.list' => [
            ['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria', 'game_host' => '10.0.0.1', 'game_port' => 7172, 'pvp_type' => 'Open PvP'],
            ['id' => 2, 'slug' => 'belaria', 'name' => 'Belaria', 'game_host' => '10.0.0.2', 'game_port' => 7173, 'pvp_type' => 'Optional PvP'],
        ]]);

        $this->login()->assertOk()
            ->assertJsonCount(2, 'playdata.worlds')
            ->assertJsonPath('playdata.worlds.1.id', 2)
            ->assertJsonPath('playdata.worlds.1.name', 'Belaria')
            ->assertJsonPath('playdata.worlds.1.externaladdressprotected', '10.0.0.2')
            ->assertJsonPath('playdata.worlds.1.externalportprotected', 7173)
            ->assertJsonPath('playdata.worlds.1.pvptype', 1)
            ->assertJsonPath('playdata.characters.0.worldid', 1);
    }
}
