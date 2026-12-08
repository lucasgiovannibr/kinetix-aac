<?php

namespace Tests\Feature;

use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_current_hints_in_the_official_format(): void
    {
        News::create(['type' => 'hint', 'title' => 'Store Mount', 'summary' => "<b>20%</b> & mais\nsegunda linha",
            'image' => 'favicon.ico', 'published_at' => now()->subDays(2), 'expires_at' => now()->addDay()]);
        News::create(['type' => 'hint', 'title' => 'Random Hint', 'summary' => 'Sem imagem', 'published_at' => now()->subDay()]);
        News::create(['type' => 'hint', 'title' => 'Vencida', 'published_at' => now()->subDays(3), 'expires_at' => now()->subDay()]);
        News::create(['type' => 'hint', 'title' => 'Agendada', 'published_at' => now()->addDay()]);
        News::create(['type' => 'article', 'title' => 'Artigo', 'published_at' => now()->subDay()]);

        $response = $this->get('/hints.json')->assertOk()->assertJsonCount(2);
        $response->assertHeader('Content-Length', (string) strlen($response->getContent()));

        $response->assertJsonPath('0.title', 'Random Hint')
            ->assertJsonPath('0.richText', '<table><tbody><tr><td><p>Sem imagem</p></td></tr></tbody></table>')
            ->assertJsonMissingPath('0.displayUntil')
            ->assertJsonPath('1.title', 'Store Mount');

        $this->assertStringContainsString('<img src="'.url('favicon.ico').'"', $response->json('1.richText'));
        $this->assertStringContainsString("<p>20% &amp; mais<br>\nsegunda linha</p>", $response->json('1.richText'));
        $this->assertIsInt($response->json('1.displayUntil'));
    }

    public function test_import_command_loads_every_hint_once(): void
    {
        $items = json_decode((string) file_get_contents(database_path('data/hints.json')), true);

        $this->artisan('hints:import')->assertSuccessful();
        $this->artisan('hints:import')->assertSuccessful();

        $this->assertSame(count($items), News::where('type', 'hint')->count());
        foreach ($items as $item) {
            $this->assertFileExists(public_path($item['image']));
        }

        $first = $this->get('/hints.json')->assertOk()->assertJsonCount(count($items))->json('0.richText');
        $this->assertMatchesRegularExpression('/<img src="[^"]+" width="\d+" height="\d+">/', $first);
    }

    public function test_empty_list(): void
    {
        $this->get('/hints.json')->assertOk()->assertExactJson([]);
    }
}
