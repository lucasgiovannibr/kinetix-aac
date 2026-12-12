<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Models\ItemRestore;
use App\Models\ItemSnapshot;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\ItemBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ItemBackupTest extends TestCase
{
    use RefreshDatabase;

    /** Tier e imbuements são bytes que não formam texto válido. */
    private const SPECIAL = "\x28\x05\x23\x00\xFF\xFE";

    private Account $owner;

    private object $character;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
        $this->owner = $this->account('dono');
        $this->character = $this->player($this->owner, 'Aldo');
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function staff(StaffRole $role = StaffRole::Support): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function player(Account $account, string $name): object
    {
        $id = DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $account->id, 'level' => 150, 'vocation' => 4, 'sex' => 1, 'conditions' => '',
        ]);

        return DB::connection('canary')->table('players')->where('id', $id)->first();
    }

    private function item(string $table, int $sid, int $itemtype, int $count = 1, string $attributes = '', int $pid = 0, ?object $player = null): void
    {
        DB::connection('canary')->table($table)->insert(['player_id' => ($player ?? $this->character)->id, 'pid' => $pid, 'sid' => $sid, 'itemtype' => $itemtype, 'count' => $count, 'attributes' => $attributes]);
    }

    private function loseEverything(): void
    {
        foreach (['player_items', 'player_depotitems', 'player_inboxitems', 'player_stash'] as $table) {
            DB::connection('canary')->table($table)->where('player_id', $this->character->id)->delete();
        }
    }

    /** @return Collection<int, object> */
    private function inbox(): Collection
    {
        return DB::connection('canary')->table('player_inboxitems')->where('player_id', $this->character->id)->orderBy('sid')->get();
    }

    /** Cópia com uma armadura especial e 250 moedas; depois o personagem perde tudo. */
    private function lostCopy(): ItemSnapshot
    {
        $this->item('player_items', 101, 3366, 1, self::SPECIAL, 4);
        $this->item('player_depotitems', 101, 3031, 100, "\x0F\x64");
        $this->item('player_depotitems', 102, 3031, 100, "\x0F\x64");
        $this->item('player_depotitems', 103, 3031, 50, "\x0F\x32");
        $copy = ItemBackup::capture($this->character);
        $this->loseEverything();

        return $copy;
    }

    /** @param  array<string, int>  $amounts */
    private function restore(ItemSnapshot $copy, array $amounts, ?object $player = null): TestResponse
    {
        $player ??= $this->character;

        return $this->from('/painel-teste')->post(route('admin.players.items.restore', [$player->account_id, $player->id, $copy->id]), [
            'items' => array_map(fn () => 1, $amounts), 'amounts' => $amounts, 'reason' => 'Ticket #123, conta invadida',
        ]);
    }

    public function test_command_copies_only_what_changed_and_keeps_the_last_copy_forever(): void
    {
        config(['ot.item_backups.days' => 14]);
        $this->item('player_items', 101, 3366, 1, self::SPECIAL, 4);

        $this->artisan('ot:backup-items')->assertSuccessful();
        $this->artisan('ot:backup-items')->assertSuccessful();
        $this->assertSame(1, ItemSnapshot::count());

        $this->travel(1)->days();
        $this->item('player_items', 102, 3079, 1, '', 8);
        DB::connection('canary')->table('players')->update(['lastlogout' => now()->timestamp]);
        $this->artisan('ot:backup-items')->assertSuccessful();
        $this->assertSame(2, ItemSnapshot::count());

        $this->travel(30)->days();
        $this->artisan('ot:backup-items')->assertSuccessful();
        $this->assertSame([2], ItemSnapshot::pluck('items')->all());
        $this->assertSame(self::SPECIAL, ItemSnapshot::first()->rows()[0]['attributes']);
    }

    public function test_comparison_ignores_store_items_and_items_that_only_moved_or_changed(): void
    {
        $this->item('player_items', 101, 23396, 1, '', 11);
        $this->item('player_items', 102, 3599, 1, '', 101);
        $this->item('player_depotitems', 101, 5710, 1, "\x01".str_repeat("\x05", 8));
        $this->item('player_items', 103, 3366, 1, self::SPECIAL, 4);
        $this->item('player_depotitems', 102, 3031, 80, "\x0F\x50");
        $this->item('player_depotitems', 103, 3079);
        $copy = ItemBackup::capture($this->character);

        $this->loseEverything();
        $this->item('player_depotitems', 101, 3366, 1, '');
        DB::connection('canary')->table('player_stash')->insert(['player_id' => $this->character->id, 'item_id' => 3031, 'item_count' => 30]);

        $missing = ItemBackup::missing($copy);

        $this->assertSame([[3079, 1], [3031, 50]], array_map(fn (array $line) => [$line['id'], $line['missing']], $missing));
    }

    public function test_support_gives_back_the_chosen_items_exactly_as_they_were(): void
    {
        $copy = $this->lostCopy();
        $this->item('player_inboxitems', 101, 3079);

        $this->actingAs($this->staff())->get(route('admin.players.items.show', [$this->owner->id, $this->character->id, $copy->id]))
            ->assertOk()->assertSee('Item #3366')->assertSee('Item #3031');
        $this->restore($copy, ['p0' => 1, 's3031' => 150])->assertSessionHasNoErrors()->assertRedirect(route('admin.players.items', [$this->owner->id, $this->character->id]));

        $this->assertSame([
            [3079, 1, ''],
            [3366, 1, self::SPECIAL],
            [3031, 100, "\x0F\x64"],
            [3031, 50, "\x0F\x32"],
        ], $this->inbox()->map(fn (object $row) => [(int) $row->itemtype, (int) $row->count, (string) $row->attributes])->all());
        $this->assertSame(['restore', 1], [ItemSnapshot::latest('id')->first()->reason, ItemSnapshot::latest('id')->first()->items]);
        $log = StaffAuditLog::where('action', 'items.restore')->sole();
        $this->assertSame(['Ticket #123, conta invadida', $this->owner->id, '1x Item #3366, 150x Item #3031'], [$log->reason, (int) $log->target_id, $log->data['items']]);
    }

    public function test_items_already_given_back_cannot_be_given_again(): void
    {
        $copy = $this->lostCopy();
        $this->actingAs($this->staff());
        $this->restore($copy, ['p0' => 1, 's3031' => 200])->assertSessionHasNoErrors();
        // O jogador entrou, pegou os itens e passou para outro personagem.
        $this->loseEverything();
        DB::connection('canary')->table('players')->update(['lastlogin' => now()->timestamp]);

        $this->restore($copy, ['p0' => 1])->assertSessionHasErrors('items');
        $this->restore($copy, ['s3031' => 51])->assertSessionHasErrors('items');
        $this->restore($copy, ['s3031' => 50])->assertSessionHasNoErrors();

        $this->assertSame('delivered', ItemRestore::oldest('id')->first()->status);
        $this->assertCount(1, $this->inbox());
    }

    /** @return array<string, array{string}> */
    public static function blockedStates(): array
    {
        return ['online' => ['online'], 'just logged in' => ['login'], 'deleted' => ['deleted'], 'in auction' => ['auction']];
    }

    #[DataProvider('blockedStates')]
    public function test_nothing_is_given_back_while_the_character_cannot_receive(string $state): void
    {
        $copy = $this->lostCopy();
        $db = DB::connection('canary');
        match ($state) {
            'online' => $db->table('players_online')->insert(['player_id' => $this->character->id]),
            'login' => AccountEvent::create(['account_id' => $this->owner->id, 'type' => 'game_login']),
            'deleted' => $db->table('players')->where('id', $this->character->id)->update(['deletion' => time()]),
            'auction' => $db->table('character_auctions')->insert([
                'player_id' => $this->character->id, 'seller_account_id' => $this->owner->id, 'status' => 1, 'start_bid' => 10, 'fee' => 0, 'commission_percent' => 0, 'start_at' => time(), 'end_at' => time() + 3600, 'created_at' => time(),
            ]),
        };

        $this->actingAs($this->staff());
        $this->restore($copy, ['p0' => 1])->assertSessionHasErrors('items');

        $this->assertCount(0, $this->inbox());
        $this->assertSame(0, ItemRestore::count());
        $this->assertSame(0, StaffAuditLog::where('action', 'items.restore')->count());
    }

    public function test_undo_takes_the_items_back_only_before_the_player_logs_in(): void
    {
        $copy = $this->lostCopy();
        $this->item('player_inboxitems', 101, 3079);
        $this->actingAs($this->staff());
        $this->restore($copy, ['p0' => 1]);
        $undo = fn () => $this->post(route('admin.players.items.undo', [$this->owner->id, $this->character->id, ItemRestore::latest('id')->value('id')]));

        $undo()->assertSessionHasNoErrors();
        $this->assertSame([3079], $this->inbox()->pluck('itemtype')->map(fn ($id) => (int) $id)->all());
        $this->assertSame('undone', ItemRestore::first()->status);

        // Desfeita, a devolução libera o item de novo; com o jogador já dentro, não dá mais para desfazer.
        $this->restore($copy, ['p0' => 1])->assertSessionHasNoErrors();
        $this->loseEverything();
        $undo()->assertSessionHasErrors('items');
    }

    public function test_items_overwritten_by_a_save_are_marked_as_not_delivered_and_can_be_sent_again(): void
    {
        $copy = $this->lostCopy();
        $this->actingAs($this->staff());
        $this->restore($copy, ['p0' => 1]);
        $this->loseEverything();

        $this->artisan('ot:check-item-restores')->assertSuccessful();

        $this->assertSame('lost', ItemRestore::first()->status);
        $this->restore($copy, ['p0' => 1])->assertSessionHasNoErrors();
        $this->assertCount(1, $this->inbox());
    }

    public function test_copy_page_warns_when_another_character_of_the_account_has_the_item(): void
    {
        $copy = $this->lostCopy();
        $this->item('player_depotitems', 101, 3366, player: $this->player($this->owner, 'Irmao'));

        $this->actingAs($this->staff())->get(route('admin.players.items.show', [$this->owner->id, $this->character->id, $copy->id]))
            ->assertSee('Também: Irmao');
    }

    public function test_copies_from_a_previous_owner_or_another_character_are_not_available(): void
    {
        $copy = $this->lostCopy();
        $other = $this->player($this->owner, 'Outro');
        $this->actingAs($this->staff());
        $this->restore($copy, ['p0' => 1], $other)->assertNotFound();

        $buyer = $this->account('comprador');
        DB::connection('canary')->table('players')->where('id', $this->character->id)->update(['account_id' => $buyer->id]);
        $this->character->account_id = $buyer->id;

        $this->restore($copy, ['p0' => 1])->assertNotFound();
        $this->assertCount(0, $this->inbox());
    }

    public function test_only_staff_with_support_permission_can_give_back_and_never_to_staff_accounts(): void
    {
        $copy = $this->lostCopy();
        $viewer = $this->staff(StaffRole::CommunityManager);
        $this->actingAs($viewer)->get(route('admin.players.items.show', [$this->owner->id, $this->character->id, $copy->id]))->assertOk()->assertDontSee('Devolver itens');
        $this->restore($copy, ['p0' => 1])->assertForbidden();

        $this->actingAs($this->owner)->get(route('admin.players.items', [$this->owner->id, $this->character->id]))->assertForbidden();

        $viewer->staffMember->update(['role' => StaffRole::Support]);
        StaffMember::create(['account_id' => $this->owner->id, 'role' => StaffRole::Support]);
        $this->actingAs($viewer->fresh());
        $this->restore($copy, ['p0' => 1])->assertForbidden();
        $this->assertCount(0, $this->inbox());
    }
}
