<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemSearchTest extends TestCase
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
    private function staff(?array $worlds = null): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => StaffRole::Support, 'worlds' => $worlds]);

        return $account;
    }

    private function player(Account $account, string $name, int $deletion = 0): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $account->id, 'level' => 150, 'vocation' => 4, 'sex' => 1, 'deletion' => $deletion, 'conditions' => '',
        ]);
    }

    private function item(string $table, int $player, int $sid, int $itemtype, int $count): void
    {
        DB::connection('canary')->table($table)->insert(['player_id' => $player, 'pid' => 0, 'sid' => $sid, 'itemtype' => $itemtype, 'count' => $count, 'attributes' => '']);
    }

    private function catalog(): void
    {
        $root = sys_get_temp_dir().'/items-'.uniqid();
        mkdir("{$root}/data/items", 0777, true);
        file_put_contents("{$root}/config.lua", '');
        file_put_contents("{$root}/data/items/items.xml", '<items>'
            .'<item id="3366" name="magic plate armor"/><item id="3079" name="boots of haste"/>'
            .'<item fromid="3031" toid="3032" name="gold coin"/><item id="3043" name="crystal coin"/></items>');
        config(['ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria', 'canary_config' => "{$root}/config.lua"]]]);
    }

    public function test_lists_who_has_the_item_in_each_place(): void
    {
        $this->catalog();
        $owner = $this->account('owner');
        $knight = $this->player($owner, 'Rich Knight');
        $druid = $this->player($this->account('other'), 'Poor Druid');
        $deleted = $this->player($owner, 'Gone Char', time());

        $this->item('player_items', $knight, 101, 3031, 50);
        $this->item('player_items', $knight, 102, 3032, 0);
        $this->item('player_depotitems', $knight, 1, 3031, 100);
        $this->item('player_inboxitems', $knight, 1, 3031, 7);
        DB::connection('canary')->table('player_stash')->insert(['player_id' => $knight, 'item_id' => 3031, 'item_count' => 1000]);
        $this->item('player_depotitems', $druid, 1, 3031, 3);
        $this->item('player_items', $druid, 101, 3366, 1);
        $this->item('player_items', $deleted, 101, 3031, 999);

        $response = $this->actingAs($this->staff())->get(route('admin.items', ['q' => 'Gold Coin']))->assertOk();

        $response->assertSeeInOrder(['gold coin', 'Rich Knight', '51', '100', '7', '1.000', '1.158', 'Poor Druid', '3']);
        $response->assertSee('Item #3031, #3032')->assertDontSee('Gone Char');
        $this->assertSame(2, $response->viewData('result')['characters']);
        $this->assertSame(1161, $response->viewData('result')['units']);
    }

    public function test_partial_names_suggest_items_and_numbers_work_without_the_catalog(): void
    {
        $this->catalog();
        $this->actingAs($this->staff());

        $this->get(route('admin.items', ['q' => 'coin']))->assertOk()
            ->assertSee('Qual destes itens?')->assertSeeInOrder(['gold coin', 'crystal coin']);
        $this->get(route('admin.items', ['q' => 'haste']))->assertOk()
            ->assertSee('boots of haste')->assertSee('Nenhum personagem tem este item.');
        $this->get(route('admin.items', ['q' => 'dragon']))->assertOk()
            ->assertSeeText('Nenhum item com "dragon" no nome.');

        config(['ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']]]);
        $this->get(route('admin.items', ['q' => '3366']))->assertOk()
            ->assertSee('items.xml do servidor')->assertSee('Item #3366');
    }

    public function test_requires_permission_to_view_players_of_the_world(): void
    {
        $this->actingAs($this->staff(['outro-mundo']))->get(route('admin.items'))->assertForbidden();
    }
}
