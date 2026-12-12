<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_shows_json_and_recurring_events(): void
    {
        config([
            'ot.client.events_json' => base_path('tests/fixtures/events.json'),
            'ot.events.recurring' => [['name' => 'Castle', 'type' => 'pvp', 'weekdays' => [3]]],
        ]);

        $html = $this->get('/events?month=2026-12')->assertOk()
            ->assertSee('dezembro 2026')
            ->assertSee('*Christmas')          // dia de início
            ->assertSee('ev-seasonal')
            ->assertSee('Double XP')
            ->assertSee('Castle')
            ->assertSee('PvP/Castle')
            ->assertSee('/events?month=2027-01', false)
            ->getContent();

        // Castle às quartas: 6 quartas na grade de 6 semanas.
        $this->assertSame(6, substr_count($html, '>Castle</span>'));
    }

    public function test_invalid_month_falls_back_to_current(): void
    {
        $this->get('/events?month=2026-13')->assertOk()->assertSee(now()->locale('pt_BR')->translatedFormat('F Y'));
    }
}
