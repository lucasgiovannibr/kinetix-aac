<?php

namespace Tests\Feature;

use App\Support\DisplayDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class InteractionComponentsTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_alert_shows_field_error_only_when_it_exists(): void
    {
        $errors = (new ViewErrorBag)
            ->put('default', new MessageBag(['shop' => ['Loja fechada.']]))
            ->put('member', new MessageBag(['rank' => ['Sem permissão.']]));
        view()->share('errors', $errors);

        $this->assertStringContainsString('Loja fechada.', Blade::render('<x-alert error="shop" />'));
        $this->assertStringContainsString('rt-alert-error', Blade::render('<x-alert error="shop" />'));
        $this->assertStringContainsString('Sem permissão.', Blade::render('<x-alert bag="member" />'));
        $this->assertSame('', trim(Blade::render('<x-alert error="password" />')));
    }

    public function test_progress_clamps_value_to_percent(): void
    {
        $html = Blade::render('<x-progress :value="15" :max="10" label="Usos" />');

        $this->assertStringContainsString('aria-valuenow="100"', $html);
        $this->assertStringContainsString('width: 100%', $html);
        $this->assertStringContainsString('width: 25%', Blade::render('<x-progress :value="1" :max="4" />'));
        $this->assertStringContainsString('width: 0%', Blade::render('<x-progress :value="3" :max="0" />'));
    }

    public function test_remaining_time_is_short_and_says_when_it_ended(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');

        $this->assertSame('2d 3h', DisplayDate::remaining(now()->addDays(2)->addHours(3)));
        $this->assertSame('1h 56m', DisplayDate::remaining(now()->addMinutes(116)));
        $this->assertSame('4m 5s', DisplayDate::remaining(now()->addSeconds(245)));
        $this->assertSame('Expirado', DisplayDate::remaining(now()->subMinute(), 'Expirado'));
        $this->assertStringContainsString('data-countdown-until=', Blade::render('<x-countdown :until="now()->addHour()" />'));
    }

    public function test_tabs_mark_current_item(): void
    {
        $html = Blade::render('<x-tabs label="Categoria" current="b" :items="$items" />', ['items' => [
            'a' => ['label' => 'Primeira', 'href' => '/a'],
            'b' => ['label' => 'Segunda', 'href' => '/b', 'count' => 1200],
        ]]);

        $this->assertMatchesRegularExpression('#href="/b"[^>]*aria-current="page"#', $html);
        $this->assertDoesNotMatchRegularExpression('#href="/a"[^>]*aria-current#', $html);
        $this->assertStringContainsString('1.200', $html);
    }

    public function test_dropdown_item_with_action_renders_form_with_method(): void
    {
        $html = Blade::render('<x-dropdown label="Ações"><x-dropdown.item action="/x" method="DELETE" danger>Excluir</x-dropdown.item><x-dropdown.item href="/y">Editar</x-dropdown.item></x-dropdown>');

        $this->assertStringContainsString('action="/x"', $html);
        $this->assertStringContainsString('name="_method" value="DELETE"', $html);
        $this->assertStringContainsString('rt-dropdown-item-danger', $html);
        $this->assertStringContainsString('href="/y"', $html);
        $this->assertStringContainsString('aria-haspopup="menu"', $html);
    }
}
