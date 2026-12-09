<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\CharacterOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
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
            ->assertSee('Mortes do Personagem')->assertSee('Morto no level <strong>3200</strong> por', false)
            ->assertSee('Paradox Hard')->assertSee('vendo')
            ->assertDontSee('Segredo')->assertDontSee('Apagado');

        // O personagem oculto ainda aparece quando é ele o buscado.
        $this->get('/characters?name=Segredo')->assertOk()->assertSee('Nitiin');
    }

    public function test_title_and_displayed_achievements_chosen_by_owner(): void
    {
        $root = sys_get_temp_dir().'/chr-'.uniqid();
        mkdir("{$root}/src/game", 0777, true);
        mkdir("{$root}/data/scripts/lib", 0777, true);
        file_put_contents("{$root}/config.lua", '');
        file_put_contents("{$root}/data/scripts/lib/register_achievements.lua", 'ACHIEVEMENTS = {
	[1] = { name = "Castlemania", grade = 2, points = 5, secret = true, description = "Diaries." },
	[2] = { name = "Alumni", grade = 2, points = 3, description = "Edron." },
	[3] = { name = "Culinary Master", grade = 2, points = 4, description = "Cook." },
}
');
        file_put_contents("{$root}/src/game/game.cpp", "\tm_titles = {\n\t\tTitle(32, OTHERS, \"Prince Charming\", \"Princess Charming\", \"Desc.\", 0, false),\n\t};\n");
        config(['ot.client.canary_config' => "{$root}/config.lua"]);

        $account = Account::create(['name' => 'acc', 'email' => 'a@example.com', 'password' => sha1('x'), 'creation' => 1681930800]);
        $id = $this->player($account->id, 'Lady Star', 100);
        $kv = fn (string $key, string $value) => ['key_name' => "player.{$id}.{$key}", 'timestamp' => 0, 'value' => $value];
        DB::connection('canary')->table('kv_store')->insert([
            $kv('titles.current-title', "\x10\x20"),
            $kv('achievements.points', "\x10\x2a"),
            $kv('achievements.unlocked.Alumni', "\x10\x01"),
            $kv('achievements.unlocked.Allow Cookies?', "\x10\x01"),
        ]);

        // Sem escolha, o bloco não aparece; o título sai no feminino (sexo 0).
        $this->get('/characters?name=Lady Star')->assertOk()->assertSee('Princess Charming')
            ->assertSee('Pontos de Conquista:')->assertSee('42')->assertDontSee('Conquistas Exibidas');

        // A tela lista todas as conquistas do servidor; só dá para escolher as que a conta tem (de qualquer personagem).
        $alt = $this->player($account->id, 'Lady Alt', 10);
        DB::connection('canary')->table('kv_store')->insert(['key_name' => "player.{$alt}.achievements.unlocked.Culinary Master", 'timestamp' => 0, 'value' => "\x10\x01"]);
        $this->actingAs($account)->get("/account/characters/{$id}/edit")->assertOk()
            ->assertSee('Exibir Conquistas do Personagem')->assertSee('Grau 2')->assertSee('Alumni')->assertSee('Secret');
        $this->put("/account/characters/{$id}/achievements", ['displayed_achievements' => ['Castlemania']])
            ->assertSessionHasErrors('displayed_achievements.0');
        $this->put("/account/characters/{$id}/achievements", ['displayed_achievements' => array_fill(0, 6, 'Alumni')])
            ->assertSessionHasErrors('displayed_achievements');
        $this->put("/account/characters/{$id}/achievements", ['displayed_achievements' => ['Culinary Master', 'Alumni']])->assertRedirect();

        $this->get('/characters?name=Lady Star')->assertSee('Conquistas Exibidas')->assertSeeInOrder(['Culinary Master', 'Alumni'])
            ->assertDontSee('Allow Cookies?')->assertSee('Personagens nesta Conta');

        // Ocultar conta esconde os dados da conta e os outros personagens.
        $this->put("/account/characters/{$id}", ['comment' => '', 'hide_account' => '1'])->assertRedirect();
        $this->get('/characters?name=Lady Star')->assertDontSee('Informações da Conta')->assertDontSee('Personagens nesta Conta')->assertDontSee('Lady Alt');

        // Comentário: até 50 linhas.
        $this->put("/account/characters/{$id}", ['comment' => str_repeat("a\n", 50).'a'])->assertSessionHasErrors('comment');

        File::deleteDirectory($root);
    }
}
