<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ModalComponentTest extends TestCase
{
    public function test_site_layout_includes_the_confirmation_dialog(): void
    {
        $this->get('/vip')->assertOk()
            ->assertSee('id="rt-dialog"', false)
            ->assertSee('data-dialog-confirm', false);
    }

    public function test_modal_renders_title_tone_footer_and_static_mode(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-modal id="exemplo" title="Regras" tone="danger" size="sm" :dismissible="false">
                Conteúdo
                <x-slot:footer><x-button type="button" data-modal-close>Entendi</x-button></x-slot:footer>
            </x-modal>
            BLADE);

        $this->assertStringContainsString('<dialog id="exemplo" aria-labelledby="exemplo-title"', $html);
        $this->assertStringContainsString('rt-modal rt-modal-sm', $html);
        $this->assertStringContainsString('rt-modal-tone-danger', $html);
        $this->assertStringContainsString('data-modal-static', $html);
        $this->assertStringContainsString('rt-modal-foot', $html);
        $this->assertStringNotContainsString('aria-label="Fechar"', $html);
    }
}
