<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ForbiddenName;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\Guilds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ForbiddenNameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false,
            'ot.client.canary_config' => null,
            'ot.client.world_name' => 'Lobera',
            'ot.account_creation.enabled' => true,
            'ot.account_creation.world_pvp_type' => null,
        ]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('segredo123'), 'creation' => time()]);
    }

    private function staff(StaffRole $role, string $name = 'staffer'): Account
    {
        $account = $this->account($name);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function player(Account $account, string $name): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId(
            ['name' => $name, 'account_id' => $account->id, 'level' => 20, 'vocation' => 4, 'deletion' => 0, 'conditions' => '']
        );
    }

    public function test_forbidden_terms_block_character_names_on_the_site_and_the_client(): void
    {
        ForbiddenName::create(['term' => 'gm', 'match' => 'word']);
        ForbiddenName::create(['term' => 'admin', 'match' => 'contains']);
        ForbiddenName::create(['term' => 'rook sample', 'match' => 'exact']);
        $account = $this->account('player');
        $this->actingAs($account);

        $this->post('/account/characters', ['name' => 'Gm Lucas', 'sex' => 'male'])->assertSessionHasErrors(['name' => 'Este nome não é permitido. Escolha outro.']);
        $this->post('/account/characters', ['name' => 'Superadmin', 'sex' => 'male'])->assertSessionHasErrors('name');
        $this->post('/account/characters', ['name' => 'Rook  Sample', 'sex' => 'male'])->assertSessionHasErrors('name');
        $this->post('/account/characters', ['name' => 'Sigma Lucas', 'sex' => 'male'])->assertSessionHasNoErrors();
        $this->post('/account/characters', ['name' => 'Rook Sampler', 'sex' => 'male'])->assertSessionHasNoErrors();

        $this->postJson('/api/accountcreation', ['Type' => 'CheckCharacterName', 'CharacterName' => 'Lucas Gm'])
            ->assertOk()->assertJsonPath('IsAvailable', false)->assertJsonPath('errorCode', 96);
    }

    public function test_forbidden_terms_block_guild_names(): void
    {
        ForbiddenName::create(['term' => 'admin', 'match' => 'contains']);
        $account = $this->account('leader');
        $leader = $this->player($account, 'Sir Leader');

        $this->actingAs($account)->post('/guilds', ['name' => 'Admins United', 'leader' => $leader, 'password' => 'segredo123'])
            ->assertSessionHasErrors(['name' => 'Este nome não é permitido. Escolha outro.']);
        $this->assertNull(Guilds::findByName('Admins United'));
    }

    public function test_game_master_adds_tests_and_removes_a_term(): void
    {
        $this->player($this->account('old'), 'Gm Antigo');
        $this->actingAs($this->staff(StaffRole::GameMaster));

        $this->post(route('admin.names.store'), ['term' => '  GM ', 'match' => 'word', 'reason' => 'Finge ser da equipe'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $rule = ForbiddenName::sole();
        $this->assertSame('gm', $rule->term);
        $this->assertSame(1, StaffAuditLog::where('action', 'names.add')->count());

        $this->get(route('admin.names', ['rule' => $rule->id]))->assertOk()->assertSee('Gm Antigo')->assertSee('Pedir troca de nome');
        $this->get(route('admin.names', ['test' => 'Lucas Gm']))->assertSeeText('"Lucas Gm" é bloqueado por "gm" (Palavra): Finge ser da equipe.');
        $this->get(route('admin.names', ['test' => 'Sigma']))->assertSeeText('"Sigma" não bate com nenhum termo da lista.');

        $this->post(route('admin.names.store'), ['term' => 'gm', 'match' => 'word'])->assertSessionHasErrors('term');
        $this->post(route('admin.names.store'), ['term' => 'Gé', 'match' => 'word'])->assertSessionHasErrors('term');

        $this->delete(route('admin.names.destroy', $rule))->assertSessionHas('status');
        $this->assertSame(0, ForbiddenName::count());
        $this->post('/account/characters', ['name' => 'Gm Lucas', 'sex' => 'male'])->assertSessionHasNoErrors();
    }

    public function test_support_without_ban_permission_cannot_manage_the_list(): void
    {
        $this->actingAs($this->staff(StaffRole::Support));

        $this->get(route('admin.names'))->assertForbidden();
        $this->post(route('admin.names.store'), ['term' => 'gm', 'match' => 'word'])->assertForbidden();
        $this->assertSame(0, ForbiddenName::count());
    }
}
