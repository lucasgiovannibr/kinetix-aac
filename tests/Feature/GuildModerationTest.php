<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ForbiddenName;
use App\Models\GuildEvent;
use App\Models\GuildProfile;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\GuildLogo;
use App\Support\Guilds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuildModerationTest extends TestCase
{
    use RefreshDatabase;

    private int $guildId;

    private Account $leader;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
        Storage::fake(GuildLogo::DISK);

        $this->leader = $this->account('leader');
        $leaderId = (int) DB::connection('canary')->table('players')->insertGetId([
            'name' => 'Sir Leader', 'account_id' => $this->leader->id, 'level' => 50, 'vocation' => 4, 'deletion' => 0, 'conditions' => '',
        ]);
        $this->guildId = Guilds::create('Bad Guild', $leaderId);
        DB::connection('canary')->table('guilds')->where('id', $this->guildId)->update(['motd' => 'Mensagem ofensiva']);
        GuildLogo::store($this->guildId, UploadedFile::fake()->image('logo.png', 64, 64));
        GuildProfile::create(['guild_id' => $this->guildId, 'description' => 'Descrição ofensiva', 'logo_path' => GuildLogo::path($this->guildId)]);
        GuildEvent::record($this->guildId, 'profile', actor: 'Sir Leader');
    }

    private function account(string $name, ?StaffRole $role = null): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        if ($role) {
            StaffMember::create(['account_id' => $account->id, 'role' => $role]);
        }

        return $account;
    }

    public function test_support_reviews_and_cleans_a_guild_profile(): void
    {
        $this->actingAs($this->account('support', StaffRole::Support));

        $this->get(route('admin.guilds'))->assertOk()->assertSee('Para revisar')->assertSee('Bad Guild')->assertSee('Descrição ofensiva');
        $this->get(route('admin.guilds.show', $this->guildId))->assertOk()->assertSee('Mensagem ofensiva')->assertDontSee('Dissolver guilda');

        $this->post(route('admin.guilds.clear', [$this->guildId, 'description']), ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->post(route('admin.guilds.clear', [$this->guildId, 'description']), ['reason' => 'Ofensa a jogador'])->assertSessionHas('status');
        $this->post(route('admin.guilds.clear', [$this->guildId, 'motd']), ['reason' => 'Ofensa a jogador'])->assertSessionHas('status');
        $this->post(route('admin.guilds.logo.remove', $this->guildId), ['reason' => 'Imagem ofensiva'])->assertSessionHas('status');

        $this->assertNull(GuildProfile::where('guild_id', $this->guildId)->value('description'));
        $this->assertSame('', DB::connection('canary')->table('guilds')->where('id', $this->guildId)->value('motd'));
        Storage::disk(GuildLogo::DISK)->assertMissing(GuildLogo::path($this->guildId));
        $this->assertSame('Descrição ofensiva', StaffAuditLog::where('action', 'guild.clear_description')->sole()->data['text']);
        $this->assertSame(3, GuildEvent::where('guild_id', $this->guildId)->where('type', 'moderated')->count());

        $this->post(route('admin.guilds.rename', $this->guildId), ['name' => 'Good Guild', 'reason' => 'Nome ofensivo'])->assertForbidden();
    }

    public function test_locked_profile_stops_the_leader_until_unlocked(): void
    {
        $this->actingAs($this->account('support', StaffRole::Support))
            ->post(route('admin.guilds.lock', $this->guildId), ['reason' => 'Repostou a ofensa'])->assertSessionHas('status');

        $this->actingAs($this->leader)->put('/guilds/Bad Guild/profile', ['motd' => 'De novo'])->assertForbidden();
        $this->get('/guilds/Bad Guild/manage')->assertOk()->assertSee('Perfil travado pela equipe')->assertSee('Repostou a ofensa');
        $this->get('/guilds/Bad Guild/events')->assertOk()->assertSee('A equipe do servidor travou o perfil da guilda.');

        $this->actingAs(Account::where('name', 'support')->sole())->post(route('admin.guilds.lock', $this->guildId))->assertSessionHas('status');
        $this->actingAs($this->leader)->put('/guilds/Bad Guild/profile', ['motd' => 'Paz'])->assertSessionHasNoErrors();
    }

    public function test_game_master_renames_with_name_rules_and_dissolves(): void
    {
        ForbiddenName::create(['term' => 'admin', 'match' => 'contains']);
        $this->actingAs($this->account('gm', StaffRole::GameMaster));

        $this->post(route('admin.guilds.rename', $this->guildId), ['name' => 'Admin Guild', 'reason' => 'Nome ofensivo'])->assertSessionHasErrors('name');
        $this->post(route('admin.guilds.rename', $this->guildId), ['name' => 'Peaceful  Guild', 'reason' => 'Nome ofensivo'])->assertSessionHas('status');
        $this->assertSame('Peaceful Guild', DB::connection('canary')->table('guilds')->where('id', $this->guildId)->value('name'));

        $this->post(route('admin.guilds.dissolve', $this->guildId), ['reason' => 'Guilda de golpe'])->assertRedirect(route('admin.guilds'));
        $this->assertNull(Guilds::findByName('Peaceful Guild'));
        $this->assertSame(['guild.rename', 'guild.dissolve'], StaffAuditLog::orderBy('id')->pluck('action')->all());
    }
}
