<?php

namespace Tests\Feature;

use Tests\TestCase;

class ToastComponentTest extends TestCase
{
    public function test_layout_renders_toast_area_without_flash(): void
    {
        $this->get('/vip')->assertOk()
            ->assertSee('data-toasts', false)
            ->assertDontSee('data-toast-flash', false);
    }

    public function test_flashed_string_becomes_success_toast(): void
    {
        $this->withSession(['toast' => 'Lance registrado.'])->get('/vip')->assertOk()
            ->assertSee('data-toast-flash="{&quot;message&quot;:&quot;Lance registrado.&quot;,&quot;type&quot;:&quot;success&quot;}"', false);
    }

    public function test_flashed_array_keeps_its_type(): void
    {
        $this->withSession(['toast' => ['message' => 'Saldo insuficiente.', 'type' => 'error']])->get('/vip')->assertOk()
            ->assertSee('&quot;type&quot;:&quot;error&quot;', false);
    }
}
