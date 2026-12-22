<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\News;
use App\Support\TwoFactor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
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

    /** Tabela da migração 67 do Canary (o site não cria tabelas; nos testes ela é montada aqui). */
    private function createTrustedDevicesTable(): void
    {
        Schema::connection('canary')->create('account_trusted_devices', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('account_id');
            $t->char('token_hash', 64)->unique();
            $t->unsignedBigInteger('created_at');
            $t->unsignedBigInteger('expires_at');
            $t->unsignedBigInteger('last_used_at')->default(0);
        });
    }

    private function putEmailCode(string $purpose, string $code): void
    {
        $id = Account::where('email', 'tester@example.com')->value('id');
        Cache::put("2fa:{$purpose}:{$id}", ['hash' => hash('sha256', $code), 'tries' => 0], now()->addMinutes(10));
    }

    public function test_official_15_40_request_keys_are_accepted_and_new_response_fields_are_sent(): void
    {
        $response = $this->login([
            'stayloggedin' => false, 'clienttype' => 'Client', 'clientversion' => '15.40',
            'operatingsystem' => 'Windows', 'assetversion' => '1540', 'emailcode' => '', 'deviceverificationcode' => '',
            'trusteddevicetoken' => '',
        ])->assertOk();

        $response->assertJsonPath('session.loginemail', 'tester@example.com')
            ->assertJsonPath('session.charactertradepayments', [])
            ->assertJsonPath('session.isreturner', false)
            ->assertJsonPath('session.returnernotification', false)
            ->assertJsonPath('playdata.worlds.0.restrictedstore', false)
            ->assertJsonMissingPath('playdata.worlds.0.istournamentworld')
            ->assertJsonPath('playdata.characters.0.tutorial', false)
            ->assertJsonMissingPath('session.trusteddevicetoken');
        $this->assertDatabaseHas('account_events', ['type' => 'game_login', 'detail' => 'Client: Client 15.40 (Windows)']);
    }

    public function test_stayloggedin_extends_the_session_key(): void
    {
        config(['ot.client.session_ttl' => 100, 'ot.client.session_ttl_stay_logged' => 100000]);

        $this->login(['stayloggedin' => false]);
        $short = DB::connection('canary')->table('account_sessions')->max('expires');
        $this->login(['stayloggedin' => true]);
        $long = DB::connection('canary')->table('account_sessions')->max('expires');

        $this->assertLessThanOrEqual(time() + 100, $short);
        $this->assertGreaterThan(time() + 50000, $long);
    }

    public function test_email_two_factor_answers_with_pending_code_and_resend(): void
    {
        Mail::fake();
        TwoFactor::enable(Account::where('email', 'tester@example.com')->value('id'), 'email');

        $this->login()->assertJsonPath('errorCode', 6)
            ->assertJsonPath('haspendingcode', true)
            ->assertJsonPath('showresendbutton', true);

        // Resend inside the 60 s window: not sent again.
        $this->login(['emailcoderequest' => true])->assertJsonPath('errorCode', 6)
            ->assertJsonPath('emailcoderequestsuccessful', false);

        $this->login(['emailcode' => '000000'])->assertJsonPath('errorCode', 6);
    }

    public function test_correct_email_code_issues_a_trusted_device_token_that_skips_two_factor(): void
    {
        Mail::fake();
        $this->createTrustedDevicesTable();
        TwoFactor::enable(Account::where('email', 'tester@example.com')->value('id'), 'email');
        $this->putEmailCode('login', '123456');

        $token = $this->login(['emailcode' => '123456'])->assertOk()
            ->assertJsonPath('playdata.characters.0.name', 'Sir Test')
            ->json('session.trusteddevicetoken');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame(hash('sha256', $token), DB::connection('canary')->table('account_trusted_devices')->value('token_hash'));

        $this->login(['trusteddevicetoken' => $token])->assertOk()
            ->assertJsonPath('playdata.characters.0.name', 'Sir Test')
            ->assertJsonMissingPath('session.trusteddevicetoken');
        $this->login(['trusteddevicetoken' => str_repeat('a', 64)])->assertJsonPath('errorCode', 6);
    }

    public function test_device_verification_when_enabled_and_network_is_new(): void
    {
        Mail::fake();
        config(['ot.client.device_verification' => true, 'ot.client.login_confirmation_days' => 0]);
        $id = Account::where('email', 'tester@example.com')->value('id');
        DB::table('account_events')->insert([
            'account_id' => $id, 'type' => 'game_login', 'ip' => '10.20.30.40',
            'created_at' => now()->subDays(3),
        ]);

        // Só a rede nova não basta: o texto oficial fala também em atividade suspeita.
        $this->login()->assertJsonPath('playdata.characters.0.name', 'Sir Test');
        DB::table('account_events')->where('ip', '127.0.0.1')->delete();
        foreach (range(1, 3) as $minute) {
            DB::table('account_events')->insert([
                'account_id' => $id, 'type' => 'login_failed', 'ip' => '9.9.9.9', 'created_at' => now()->subMinutes($minute),
            ]);
        }
        $this->login()->assertJsonPath('errorCode', 6)->assertJsonPath('deviceverification', true);

        $this->putEmailCode('device', '654321');
        $this->login(['deviceverificationcode' => '654321'])->assertOk()
            ->assertJsonPath('playdata.characters.0.name', 'Sir Test');
    }

    public function test_account_inactive_for_a_year_confirms_the_login_by_email(): void
    {
        Mail::fake();
        $id = Account::where('email', 'tester@example.com')->value('id');
        $this->login()->assertJsonPath('playdata.characters.0.name', 'Sir Test'); // conta nova: não pede
        DB::table('account_events')->delete();
        Account::where('id', $id)->update(['creation' => time() - 900 * 86400]);
        DB::connection('canary')->table('players')->where('name', 'Sir Test')->update(['lastlogin' => time() - 364 * 86400]);
        $this->login()->assertJsonPath('playdata.characters.0.name', 'Sir Test');

        DB::table('account_events')->delete();
        DB::connection('canary')->table('players')->where('name', 'Sir Test')->update(['lastlogin' => time() - 366 * 86400]);
        $token = $this->login()->assertOk()->assertJsonPath('errorCode', 6)
            ->assertJsonPath('primaryemail', 'te*****@example.com')
            ->assertJsonPath('haspendingcode', false)
            ->assertJsonMissingPath('session')
            ->json('loginconfirmationtoken');
        $this->login(['password' => 'errada'])->assertJsonPath('errorCode', 3)->assertJsonMissingPath('primaryemail');

        $ask = ['loginconfirmationtoken' => $token, 'loginconfirmationcoderequest' => true];
        $this->login($ask + ['loginconfirmationmethod' => 'sms'])->assertJsonPath('loginconfirmationcoderequestsuccessful', false);
        $this->login($ask + ['loginconfirmationmethod' => 'emailPrimary'])->assertJsonPath('haspendingcode', true)
            ->assertJsonPath('loginconfirmationcoderequestsuccessful', true);
        $this->login($ask + ['loginconfirmationmethod' => 'emailPrimary'])->assertJsonPath('loginconfirmationcoderequestsuccessful', false);

        $this->putEmailCode('confirm', '123456');
        $this->login(['loginconfirmationtoken' => $token, 'loginconfirmationcode' => '000000'])
            ->assertJsonPath('errorMessage', 'The login code you entered is incorrect. Please try again.');
        $this->login(['loginconfirmationtoken' => 'outro', 'loginconfirmationcode' => '123456'])
            ->assertJsonPath('errorMessage', 'This login code is no longer valid. Please request a new one.');
        $this->login(['loginconfirmationtoken' => $token, 'loginconfirmationcode' => '123456'])
            ->assertJsonPath('playdata.characters.0.name', 'Sir Test')->assertJsonMissingPath('session.trusteddevicetoken');
        $this->login()->assertJsonPath('playdata.characters.0.name', 'Sir Test'); // já confirmou
    }

    public function test_login_confirmation_limits_codes_per_day_and_skips_two_factor_accounts(): void
    {
        Mail::fake();
        $id = Account::where('email', 'tester@example.com')->value('id');
        Account::where('id', $id)->update(['creation' => time() - 900 * 86400]);
        $ask = ['loginconfirmationcoderequest' => true, 'loginconfirmationmethod' => 'emailPrimary'];
        foreach (range(1, 5) as $i) {
            $this->login($ask)->assertJsonPath('loginconfirmationcoderequestsuccessful', true);
            Cache::forget("2fa:confirm:{$id}:sent");
        }
        $this->login($ask)->assertJsonPath('loginconfirmationcoderequestsuccessful', false)
            ->assertJsonPath('errorMessage', 'You have requested too many login codes. Please wait at least 24 hours before trying again.');

        TwoFactor::enable($id, 'email');
        $this->login()->assertJsonPath('showresendbutton', true)->assertJsonMissingPath('primaryemail');
    }

    public function test_won_auction_waiting_for_payment_is_listed_in_the_session(): void
    {
        $id = Account::where('email', 'tester@example.com')->value('id');
        $seller = Account::create(['name' => 'seller', 'email' => 'seller@example.com', 'password' => sha1('x'), 'creation' => time()]);
        $player = DB::connection('canary')->table('players')->insertGetId([
            'name' => 'Sold Knight', 'account_id' => $seller->id, 'level' => 200, 'conditions' => '',
        ]);
        $due = time() + 86400;
        DB::connection('canary')->table('character_auctions')->insert([
            'player_id' => $player, 'seller_account_id' => $seller->id, 'status' => 2, 'start_bid' => 100,
            'current_bid' => 2500, 'bid_limit' => 3000, 'bidder_account_id' => $id, 'fee' => 50,
            'commission_percent' => 12, 'created_at' => time(), 'start_at' => time(), 'end_at' => time(),
            'payment_due_at' => $due,
        ]);

        $this->login()->assertJsonPath('session.charactertradepayments.0.name', 'Sold Knight')
            ->assertJsonPath('session.charactertradepayments.0.dueamount', 2500)
            ->assertJsonPath('session.charactertradepayments.0.duetimestamp', $due);
    }

    public function test_returner_only_with_configured_inactivity(): void
    {
        DB::connection('canary')->table('players')->where('name', 'Sir Test')->update(['lastlogin' => time() - 100 * 86400]);

        // padrão: 180 dias
        $this->login()->assertJsonPath('session.isreturner', false);

        config(['ot.client.returner_inactive_days' => 90]);
        $this->login()->assertJsonPath('session.isreturner', true)->assertJsonPath('session.returnernotification', true);
    }
}
