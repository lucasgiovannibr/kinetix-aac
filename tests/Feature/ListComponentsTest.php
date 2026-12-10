<?php

namespace Tests\Feature;

use App\Support\Bazaar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ListComponentsTest extends TestCase
{
    public function test_search_bar_keeps_filters_and_offers_clear_link(): void
    {
        $html = Blade::render('<x-search-bar action="/lista" value="abc" :keep="[\'status\' => \'open\', \'late\' => false, \'owner\' => null]" />');

        $this->assertStringContainsString('<input type="hidden" name="status" value="open">', $html);
        $this->assertStringNotContainsString('name="late"', $html);
        $this->assertStringContainsString('href="/lista?status=open"', $html);
        $this->assertStringNotContainsString('Limpar', Blade::render('<x-search-bar action="/lista" />'));
    }

    public function test_sort_header_toggles_direction_and_keeps_query(): void
    {
        $this->app->instance('request', Request::create('/lista', 'GET', ['letter' => 'A', 'page' => 3]));

        $current = Blade::render('<x-table.sort column="level" sort="level" direction="desc">Nível</x-table.sort>');
        $other = Blade::render('<x-table.sort column="name" sort="level" direction="desc">Nome</x-table.sort>');

        $this->assertStringContainsString('aria-sort="descending"', $current);
        $this->assertStringContainsString('dir=asc', $current);
        $this->assertStringContainsString('letter=A', $current);
        $this->assertStringNotContainsString('page=', $current);
        $this->assertStringNotContainsString('aria-sort', $other);
        $this->assertStringContainsString('sort=name', $other);
    }

    public function test_filter_chips_remove_only_their_params(): void
    {
        $this->app->instance('request', Request::create('/bazaar', 'GET', ['vocation' => 2, 'level_min' => 100, 'page' => 2]));

        $html = Blade::render('<x-filter-chips :filters="$filters" />', ['filters' => [
            ['label' => 'Vocação: Druid', 'params' => ['vocation']],
            ['label' => 'Nível: a partir de 100', 'params' => ['level_min', 'level_max']],
        ]]);

        $this->assertStringContainsString('bazaar?level_min=100', $html);
        $this->assertStringContainsString('bazaar?vocation=2', $html);
        $this->assertStringContainsString('Limpar filtros', $html);
        $this->assertSame('', trim(Blade::render('<x-filter-chips :filters="[]" />')));
    }

    public function test_bazaar_lists_active_filters_with_readable_labels(): void
    {
        $f = Bazaar::filters(Request::create('/bazaar', 'GET', ['vocation' => 2, 'level_min' => 100, 'level_max' => 2000, 'skill' => 'sword', 'skill_min' => 80, 'search' => 'Bob']));
        $labels = array_column(Bazaar::activeFilters($f), 'label');

        $this->assertContains('Vocação: Druid', $labels);
        $this->assertContains('Nível: 100 a 2.000', $labels);
        $this->assertContains('Sword Fighting: a partir de 80', $labels);
        $this->assertContains('Nome: "Bob"', $labels);
        $this->assertSame([], Bazaar::activeFilters(Bazaar::filters(Request::create('/bazaar'))));
    }
}
