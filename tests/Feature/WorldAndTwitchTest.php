<?php

namespace Tests\Feature;

use App\Models\AccountConnection;
use App\Models\Canary\Account;
use App\Models\TwitchPartnerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorldAndTwitchTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name = 'streamer'): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => strtotime('2026-01-15')]);
    }

    public function test_worlds_overview_and_world_view(): void
    {
        Cache::put('world.server_up', true, 60);
        config(['ot.client.world_name' => 'Testera', 'ot.client.location' => 'BRA']);
        $acc = $this->account();
        $db = DB::connection('canary');
        foreach ([['Alpha Knight', 300, 8], ['Beta Druid', 120, 6], ['Offline Guy', 50, 1]] as [$name, $level, $voc]) {
            $id = $db->table('players')->insertGetId(['name' => $name, 'account_id' => $acc->id, 'level' => $level, 'vocation' => $voc, 'deletion' => 0, 'conditions' => '']);
            if ($name !== 'Offline Guy') {
                $db->table('players_online')->insert(['player_id' => $id]);
            }
        }
        $db->table('server_config')->updateOrInsert(['config' => 'players_record'], ['value' => '42']);

        $this->get('/worlds')->assertOk()->assertSee('Testera')->assertSee('42 jogadores')->assertSee('América do Sul');
        $this->get('/worlds/testera')->assertOk()
            ->assertSee('Jogadores Online (2)')->assertSeeInOrder(['Alpha Knight', 'Beta Druid'])->assertDontSee('Offline Guy')
            ->assertSee('15 de jan. de 2026');
        $this->get('/worlds/Testera?sort=level')->assertSeeInOrder(['Alpha Knight', 'Beta Druid']);
        $this->get('/worlds/Testera?sort=level&dir=asc')->assertSeeInOrder(['Beta Druid', 'Alpha Knight'])->assertSee('aria-sort="ascending"', false);
        $this->get('/worlds/Testera?letter=B')->assertSee('Beta Druid')->assertDontSee('Alpha Knight');
        $this->get('/worlds/Other')->assertNotFound();
    }

    public function test_twitch_link_and_partner_application(): void
    {
        config(['services.twitch.client_id' => 'cid', 'services.twitch.client_secret' => 'sec', 'ot.twitch.partner_enrollment_open' => true]);
        $acc = $this->account();
        $this->get('/account/twitch')->assertRedirect('/login');
        $this->actingAs($acc)->get('/account/twitch')->assertOk()->assertSee('Sua Twitch ainda não está vinculada');
        $this->post('/account/twitch/apply')->assertSessionHasErrors('twitch');

        // OAuth: volta para a página da Twitch com o canal vinculado.
        $this->get('/connections/twitch?back=twitch')->assertRedirectContains('id.twitch.tv/oauth2/authorize');
        $state = session('oauth_state.twitch');
        Http::fake([
            'id.twitch.tv/oauth2/token' => Http::response(['access_token' => 'tok']),
            'api.twitch.tv/helix/users' => Http::response(['data' => [['id' => '999', 'login' => 'meucanal', 'display_name' => 'MeuCanal']]]),
        ]);
        $this->get("/connections/twitch/callback?state={$state}&code=abc")->assertRedirect('/account/twitch');
        Http::assertSent(fn ($r) => ! str_contains($r->url(), 'helix') || $r->hasHeader('Client-Id', 'cid'));
        $this->assertSame('meucanal', AccountConnection::where('provider', 'twitch')->value('provider_name'));

        $this->post('/account/twitch/apply')->assertSessionHasNoErrors();
        $this->get('/account/twitch')->assertSee('Em análise')->assertSee('meucanal');
        $this->artisan('ot:twitch-partner', ['channel' => 'MeuCanal', '--note' => 'Bem-vindo!'])->assertSuccessful();
        $this->assertSame('approved', TwitchPartnerApplication::first()->status);
        $this->get('/account/twitch')->assertSee('Aprovado')->assertSee('Bem-vindo!');
    }

    public function test_partner_enrollment_closed(): void
    {
        config(['ot.twitch.partner_enrollment_open' => false, 'ot.twitch.partner_closed_reason' => 'Voltamos em breve']);
        $acc = $this->account();
        AccountConnection::create(['account_id' => $acc->id, 'provider' => 'twitch', 'provider_id' => '1', 'provider_name' => 'canal']);
        $this->actingAs($acc)->get('/account/twitch')->assertSee('encerradas no momento')->assertSee('Voltamos em breve');
        $this->post('/account/twitch/apply')->assertForbidden();
    }
}
