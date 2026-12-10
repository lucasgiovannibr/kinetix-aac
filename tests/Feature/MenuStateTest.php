<?php

namespace Tests\Feature;

use App\Support\MenuState;
use Tests\TestCase;

class MenuStateTest extends TestCase
{
    public function test_active_link_matches_page_and_subpages(): void
    {
        $this->assertSame('/guilds', MenuState::activeHref('guilds'));
        $this->assertSame('/guilds', MenuState::activeHref('guilds/Minha Guilda'));
        $this->assertSame('/legal', MenuState::activeHref('legal/rules'));
        $this->assertSame('/bazaar/history', MenuState::activeHref('bazaar/history'));
        $this->assertSame('/bazaar', MenuState::activeHref('bazaar'));
        $this->assertSame('/support', MenuState::activeHref('account/tickets/5'));
        $this->assertSame('/news', MenuState::activeHref('news/algum-post'));
        $this->assertSame('/account', MenuState::activeHref('account/manage'));
        $this->assertSame('/account/characters/create', MenuState::activeHref('account/characters/create'));
        $this->assertNull(MenuState::activeHref('worlds'));
    }

    public function test_menu_renders_current_section_open(): void
    {
        $html = $this->get('/legal/rules')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#aria-expanded="true">\s*<h3 class="menu-headerTitle">Suporte</h3>#', $html);
        $this->assertMatchesRegularExpression('#aria-expanded="false">\s*<h3 class="menu-headerTitle">Comunidade</h3>#', $html);
        $this->assertMatchesRegularExpression('#menu-menuLinkActive"\s+aria-current="page"#', $html);
    }

    public function test_account_section_shows_guest_links_to_visitors(): void
    {
        $this->get('/legal/rules')->assertOk()
            ->assertSeeInOrder(['menu-headerTitle">Conta', 'Criar Conta', 'Perdeu a Conta?'], false)
            ->assertDontSee('Criar Personagem');
    }
}
