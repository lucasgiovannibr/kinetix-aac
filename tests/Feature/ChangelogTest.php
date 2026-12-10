<?php

namespace Tests\Feature;

use App\Models\Changelog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChangelogTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_published_versions_newest_first_and_hides_drafts_and_scheduled(): void
    {
        Changelog::factory()->create(['version' => 'v14.6', 'published_at' => now()->subWeek()]);
        Changelog::factory()->create(['version' => 'v14.7', 'published_at' => now()->subDay()]);
        Changelog::factory()->draft()->create(['version' => 'v15.0']);
        Changelog::factory()->create(['version' => 'v15.1', 'published_at' => now()->addDay()]);

        $this->get(route('changelog'))
            ->assertOk()
            ->assertSeeInOrder(['v14.7', 'v14.6'])
            ->assertSee('Todas — 2 atualizações')
            ->assertDontSee('v15.0')
            ->assertDontSee('v15.1');
    }

    public function test_shows_latest_client_and_server_versions(): void
    {
        Changelog::factory()->client()->create(['version' => 'v4.069', 'published_at' => now()->subWeek()]);
        Changelog::factory()->client()->create(['version' => 'v4.070', 'published_at' => now()->subDay()]);
        Changelog::factory()->create(['version' => 'v14.7']);

        $this->get(route('changelog'))
            ->assertOk()
            ->assertSeeInOrder(['Último cliente', 'v4.070', 'Último servidor', 'v14.7'])
            ->assertSee('Mais recente');
    }

    public function test_filters_by_type(): void
    {
        Changelog::factory()->client()->create(['version' => 'v4.070']);
        Changelog::factory()->create(['version' => 'v14.7', 'entries' => 'Alteração só do servidor']);

        $this->get(route('changelog', ['type' => 'client']))
            ->assertOk()
            ->assertSee('Cliente — 1 atualização')
            ->assertDontSee('Alteração só do servidor');
    }

    public function test_searches_versions_and_changes(): void
    {
        Changelog::factory()->create(['version' => 'v14.7', 'entries' => "Corrigimos a Daily Reward.\nOutra coisa."]);
        Changelog::factory()->create(['version' => 'v14.6', 'entries' => 'Ajustes de mapa em Rookgaard.']);

        $this->get(route('changelog', ['search' => 'daily reward']))
            ->assertOk()
            ->assertSee('Corrigimos a Daily Reward.')
            ->assertDontSee('Ajustes de mapa em Rookgaard.');

        $this->get(route('changelog', ['search' => '100%']))->assertOk()->assertSee('Nenhuma atualização encontrada');
    }

    public function test_long_lists_show_the_rest_behind_a_button(): void
    {
        Changelog::factory()->create(['entries' => implode("\n", array_map(fn ($n) => "Alteração número {$n}", range(1, 8)))]);

        $this->get(route('changelog'))
            ->assertOk()
            ->assertSee('8 alterações')
            ->assertSee('Ver todas as 8 alterações')
            ->assertSee('Alteração número 8');
    }
}
