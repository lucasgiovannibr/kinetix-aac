<?php

namespace Tests\Feature;

use App\Support\DisplayDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DisplayComponentsTest extends TestCase
{
    public function test_display_date_accepts_carbon_game_timestamp_and_text_in_site_timezone(): void
    {
        $utc = Carbon::create(2026, 12, 10, 15, 30, 0, 'UTC');

        $this->assertSame('10/12/2026 12:30', DisplayDate::format(DisplayDate::parse($utc)));
        $this->assertSame('10/12/2026 12:30', DisplayDate::format(DisplayDate::parse($utc->timestamp)));
        $this->assertSame('10/12/2026', DisplayDate::format(DisplayDate::parse('2026-12-10 12:30:00'), 'date'));
        $this->assertSame('10 de dez. de 2026, 12:30', DisplayDate::format(DisplayDate::parse($utc), 'long-time'));
    }

    public function test_display_date_treats_empty_game_values_as_no_date(): void
    {
        $this->assertNull(DisplayDate::parse(null));
        $this->assertNull(DisplayDate::parse(0));
        $this->assertNull(DisplayDate::parse(''));
    }

    public function test_date_component_renders_time_tag_with_hint_and_fallback(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');

        $html = Blade::render('<x-date :value="$d" format="relative" />|<x-date :value="null" empty="—" />', ['d' => now()->subHours(3)]);

        $this->assertStringContainsString('<time datetime="2026-12-10T09:00:00-03:00" data-tooltip="10 de dez. de 2026, 09:00"', $html);
        $this->assertStringContainsString('>há 3 horas</time>', $html);
        $this->assertStringEndsWith('|—', $html);
    }

    public function test_character_link_and_empty_state(): void
    {
        $html = Blade::render('<x-character.link name="Bubble" external /><x-empty icon="ticket" compact>Nada aqui.<x-slot:action><a href="#">Criar</a></x-slot:action></x-empty>');

        $this->assertStringContainsString('<a href="'.route('characters', ['name' => 'Bubble']).'" target="_blank" rel="noopener" class="rt-link">Bubble</a>', $html);
        $this->assertStringContainsString('rt-empty rt-empty-compact', $html);
        $this->assertStringContainsString('<p>Nada aqui.</p>', $html);
        $this->assertMatchesRegularExpression('#<div class="rt-empty-action">\s*<a href="\#">Criar</a>\s*</div>#', $html);
    }
}
