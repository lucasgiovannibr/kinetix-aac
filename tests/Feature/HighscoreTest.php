<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HighscoreTest extends TestCase
{
    use RefreshDatabase;

    private function players(): void
    {
        $account = Account::create(['name' => 'tester', 'email' => 't@example.com', 'password' => sha1('x'), 'creation' => time()]);
        $row = fn (string $name, int $voc, int $lvl, array $extra = []) => $extra + [
            'name' => $name, 'account_id' => $account->id, 'vocation' => $voc, 'level' => $lvl,
            'experience' => $lvl * 1000, 'deletion' => 0, 'conditions' => '', 'group_id' => 1,
        ];
        $rows = [
            $row('Alpha Knight', 8, 300, ['skill_sword' => 110]),
            $row('Beta Druid', 6, 500, ['maglevel' => 120]),
            $row('Gamma Paladin', 7, 400),
            $row('Deleted One', 8, 999, ['deletion' => 1]),
            $row('Game Master', 0, 999, ['group_id' => 4]),
            $row('Rook Sample', 0, 998),
        ];
        foreach ($rows as $r) {
            DB::connection('canary')->table('players')->insert($r);
        }
    }

    public function test_experience_ranking_orders_and_hides_staff(): void
    {
        $this->players();

        $html = $this->get('/highscores')->assertOk()
            ->assertSee('Total: 3 personagens')
            ->assertSeeInOrder(['Beta Druid', 'Gamma Paladin', 'Alpha Knight'])
            ->assertSee('500.000')
            ->assertDontSee('Deleted One')->assertDontSee('Game Master')->assertDontSee('Rook Sample')
            ->getContent();
        $this->assertStringContainsString('rank-gold', $html);
    }

    public function test_category_and_vocation_filters(): void
    {
        $this->players();

        $this->get('/highscores?category=sword')->assertSeeInOrder(['Alpha Knight', 'Beta Druid']);
        $this->get('/highscores?category=magic&vocation=3')->assertSee('Beta Druid')->assertDontSee('Alpha Knight');
        $this->get('/highscores?vocation=5')->assertSee('Total: 1 personagens')->assertSee('Alpha Knight');
        // Categoria inválida volta para Experiência.
        $this->get('/highscores?category=nada')->assertOk()->assertSeeInOrder(['Beta Druid', 'Gamma Paladin']);
    }

    public function test_world_type_filter_and_pagination(): void
    {
        config(['ot.account_creation.world_pvp_type' => 'Open PvP']);
        $this->players();

        $this->get('/highscores?type[]=open')->assertSee('Total: 3 personagens');
        $this->get('/highscores?type[]=retro')->assertSee('Nenhum personagem encontrado');
        $this->get('/highscores?page=9')->assertOk()->assertSee('Nenhum personagem encontrado');
    }
}
