<?php

namespace Tests\Feature;

use Tests\TestCase;

class InfoPagesTest extends TestCase
{
    public function test_server_info_reads_config_and_stages(): void
    {
        config(['ot.client.canary_config' => base_path('tests/fixtures/canary/config.lua'), 'ot.account_creation.world_pvp_type' => null]);

        $this->get('/serverinfo')->assertOk()
            ->assertSee('06:00')->assertSee('Open PvP')
            ->assertSee('Do Level')->assertSee('1.5x')->assertSee('∞')->assertSee('15x')
            ->assertSee('Mensal')->assertSee('30 dias')
            ->assertSee('24 horas')->assertSee('45 dias')
            ->assertSee('em zona de proteção')
            ->assertDontSee('não está configurado');
    }

    public function test_server_info_without_config_still_renders(): void
    {
        config(['ot.client.canary_config' => null]);
        $this->get('/serverinfo')->assertOk()->assertSee('não está configurado');
    }

    public function test_vip_guide_and_download_pages(): void
    {
        $this->get('/vip')->assertOk()->assertSee('Benefícios VIP')->assertSee('✓', false);
        $this->get('/guide')->assertOk()->assertSee('Passo 1: Baixar o Client')->assertSee('/download')->assertSee('Monk')->assertSee('Passo 4: Explorar o Mundo')->assertSee('Thais')->assertSee('/legal/rules')->assertSee('/worlds');

        config(['ot.download.client_url' => null]);
        $this->get('/download')->assertOk()->assertSee('Indisponível')->assertSee('Requisitos do Sistema');

        config(['ot.download.client_url' => 'https://example.com/client.zip']);
        $this->get('/download')->assertSee('https://example.com/client.zip')->assertSee('Baixar para Windows');
    }
}
