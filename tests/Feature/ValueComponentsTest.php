<?php

namespace Tests\Feature;

use App\Support\DisplayNumber;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ValueComponentsTest extends TestCase
{
    public function test_numbers_use_brazilian_format_and_compact_suffixes(): void
    {
        $this->assertSame('1.234.567', DisplayNumber::format(1234567));
        $this->assertSame('12,3', DisplayNumber::format(12.345, 1));
        $this->assertSame('0', DisplayNumber::format(null));
        $this->assertSame('950', DisplayNumber::compact(950));
        $this->assertSame('12,3 mil', DisplayNumber::compact(12345));
        $this->assertSame('1,2 mi', DisplayNumber::compact(1_299_999));
        $this->assertSame('3 bi', DisplayNumber::compact(3_000_000_000));
    }

    public function test_number_and_gold_components_render_text_and_exact_hint(): void
    {
        $this->assertSame('1.500', trim(Blade::render('<x-number :value="1500" />')));
        $this->assertSame('<span data-tooltip="1.500">1,5 mil</span>', trim(Blade::render('<x-number :value="1500" compact />')));
        $this->assertSame('(<span class="rt-gold">2.500 gold</span>)', Blade::render('(<x-gold :value="2500" />)'));
        $this->assertSame('—', trim(Blade::render('<x-gold :value="null" />')));
    }

    public function test_online_dot_hides_offline_unless_asked(): void
    {
        $this->assertSame('', trim(Blade::render('<x-online-dot :online="false" />')));
        $this->assertStringContainsString('is-online', Blade::render('<x-online-dot online />'));
        $this->assertStringContainsString('Offline', Blade::render('<x-online-dot :online="false" label />'));
        $this->assertStringContainsString('rt-online-danger', Blade::render('<x-online-dot :online="false" label offline-tone="danger" />'));
    }

    public function test_character_summary_resolves_vocation_id_and_skips_missing_parts(): void
    {
        $this->assertStringContainsString('>Sorcerer · Level 1.200 · Global<', Blade::render('<x-character.summary :vocation="1" :level="1200" world="Global" />'));
        $this->assertStringContainsString('>Level 8<', Blade::render('<x-character.summary :level="8" />'));
    }

    public function test_copy_copies_value_even_with_custom_display(): void
    {
        $html = Blade::render('<x-copy value="ABC123"><a href="/x">ver</a></x-copy>');

        $this->assertStringContainsString('data-copy-text="ABC123"', $html);
        $this->assertStringContainsString('<a href="/x">ver</a>', $html);
        $this->assertSame('', trim(Blade::render('<x-copy value="" />')));
    }
}
