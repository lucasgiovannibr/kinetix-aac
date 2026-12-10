<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    /** @param  list<string>|null  $worlds */
    private function staff(StaffRole $role = StaffRole::Support, ?array $worlds = null): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role, 'worlds' => $worlds]);

        return $account;
    }

    /** @return array<string, list<string>> grupo => rótulos */
    private function search(string $term): array
    {
        $groups = $this->getJson(route('admin.search', ['q' => $term]))->assertOk()->json('groups');

        return collect($groups)->mapWithKeys(fn ($g) => [$g['label'] => array_column($g['items'], 'label')])->all();
    }

    public function test_finds_accounts_characters_tickets_and_orders(): void
    {
        $owner = $this->account('dragonslayer');
        DB::connection('canary')->table('players')->insert([
            ['name' => 'Dragon Knight', 'account_id' => $owner->id, 'level' => 300, 'vocation' => 4, 'sex' => 1, 'deletion' => 0, 'conditions' => ''],
            ['name' => 'Dragon Gone', 'account_id' => $owner->id, 'level' => 10, 'vocation' => 1, 'sex' => 1, 'deletion' => time(), 'conditions' => ''],
        ]);
        $ticket = Ticket::create(['account_id' => $owner->id, 'category' => 'other', 'subject' => 'Perdi meu dragon item', 'status' => 'open']);
        $order = ShopOrder::create(['account_id' => $owner->id, 'product_type' => 'coins', 'product_id' => 'c250', 'product_name' => '250 Coins',
            'coins' => 250, 'amount' => 2500, 'currency' => 'BRL', 'status' => 'paid']);
        $this->actingAs($this->staff(StaffRole::Admin));

        $results = $this->search('dragon');
        $this->assertSame(['dragonslayer'], $results['Contas']);
        $this->assertSame(['Dragon Knight'], $results['Personagens']);
        $this->assertSame(["#{$ticket->id} Perdi meu dragon item"], $results['Tickets']);
        $this->assertContains('Quem tem o item "dragon"', $results['Buscar em']);

        $byNumber = $this->search("#{$order->id}");
        $this->assertSame(["Pedido #{$order->id} · 250 Coins"], $byNumber['Pagamentos']);

        $this->assertSame([], $this->search('d'));
    }

    public function test_only_shows_groups_the_member_can_open(): void
    {
        $this->account('dragonslayer');
        Ticket::create(['account_id' => 1, 'category' => 'other', 'subject' => 'dragon', 'status' => 'open']);

        $this->actingAs($this->staff(StaffRole::Support, ['outro-mundo']));
        $results = $this->search('dragon');

        $this->assertArrayNotHasKey('Contas', $results);
        $this->assertArrayHasKey('Tickets', $results);
        $this->assertArrayNotHasKey('Pagamentos', $this->search('1'));
    }

    public function test_panel_pages_carry_the_search_box_and_players_cannot_use_it(): void
    {
        $this->actingAs($this->staff())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('data-command-url="'.route('admin.search').'"', false)->assertSee('Busca de itens');

        $this->actingAs($this->account('player'))->getJson(route('admin.search', ['q' => 'dragon']))->assertForbidden();
    }
}
