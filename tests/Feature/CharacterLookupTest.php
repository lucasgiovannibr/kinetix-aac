<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\CharacterOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CharacterLookupTest extends TestCase
{
    use RefreshDatabase;

    private function player(int $account, string $name, int $level, array $extra = []): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId($extra + [
            'name' => $name, 'account_id' => $account, 'level' => $level, 'vocation' => 8, 'sex' => 0,
            'deletion' => 0, 'conditions' => '', 'town_id' => 1,
        ]);
    }

    public function test_search_page_and_not_found(): void
    {
        $this->get('/characters')->assertOk()->assertSee('Buscar Personagem');
        $this->get('/characters?name=Ninguem')->assertOk()->assertSee('não existe');
    }

    public function test_character_view_shows_details_and_account_characters(): void
    {
        $account = Account::create(['name' => 'acc', 'email' => 'a@example.com', 'password' => sha1('x'), 'creation' => 1681930800]);
        DB::connection('canary')->table('accounts')->where('id', $account->id)->update(['premdays' => 30]);
        DB::connection('canary')->table('towns')->insert(['id' => 1, 'name' => 'Thais']);

        $main = $this->player($account->id, 'Nitiin', 3288, ['comment' => 'Live todos os dias', 'lastlogin' => time()]);
        $alt = $this->player($account->id, 'Paradox Hard', 8, ['vocation' => 1]);
        $hidden = $this->player($account->id, 'Segredo', 50);
        $this->player($account->id, 'Apagado', 50, ['deletion' => 1]);
        CharacterOption::create(['player_id' => $hidden, 'account_id' => $account->id, 'hidden' => true, 'main' => false]);

        DB::connection('canary')->table('houses')->insert(['owner' => $main, 'name' => 'Pirate Shipwreck 2', 'town_id' => 1]);
        DB::connection('canary')->table('player_deaths')->insert([
            'player_id' => $main, 'time' => time(), 'level' => 3200, 'killed_by' => 'a dragon', 'is_player' => 0,
            'mostdamage_by' => 'a dragon', 'participants' => '',
        ]);
        DB::connection('canary')->table('players_online')->insert(['player_id' => $alt]);

        $this->get('/characters?name=nitiin')->assertOk()
            ->assertSee('Informações do Personagem')
            ->assertSee('Elite Knight')->assertSee('3288')->assertSee('Female')
            ->assertSee('Thais')->assertSee('Pirate Shipwreck 2')
            ->assertSee('Live todos os dias')->assertSee('Conta VIP')
            ->assertSee('Morreu no nível 3200 para')
            ->assertSee('Paradox Hard')->assertSee('vendo')
            ->assertDontSee('Segredo')->assertDontSee('Apagado');

        // O personagem oculto ainda aparece quando é ele o buscado.
        $this->get('/characters?name=Segredo')->assertOk()->assertSee('Nitiin');
    }
}
