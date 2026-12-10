<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\GuildEvent;
use App\Models\GuildProfile;
use App\Models\StaffAuditLog;
use App\Support\GuildLogo;
use App\Support\GuildModeration;
use App\Support\Guilds;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Moderação de guildas. Ver pede players.view; apagar texto, tirar logo e travar o perfil pedem players.support;
 * renomear e dissolver pedem players.ban. Tudo vai para o log de auditoria e para o registro da guilda.
 */
class GuildModerationController extends Controller
{
    public function index(Request $request): View
    {
        $this->allow(StaffPermission::PlayersView);
        $filters = [
            'search' => trim((string) $request->query('search')),
            'sort' => array_key_exists($s = (string) $request->query('sort'), GuildModeration::SORTS) ? $s : 'name',
            'dir' => $request->query('dir') === 'desc' ? 'desc' : 'asc',
            'locked' => $request->boolean('locked'),
        ];

        return view('admin.guilds.index', [
            'guilds' => GuildModeration::paginate($filters),
            'recent' => $filters['search'] === '' && ! $filters['locked'] ? GuildModeration::recentChanges() : collect(),
        ] + $filters);
    }

    public function show(int $guild): View
    {
        $this->allow(StaffPermission::PlayersView);
        $row = GuildModeration::find($guild) ?? abort(404);
        $world = Worlds::default();

        return view('admin.guilds.show', [
            'guild' => $row,
            'members' => Guilds::members($row->id),
            'events' => GuildEvent::where('guild_id', $row->id)->latest('id')->limit(30)->get(),
            'hall' => Guilds::db()->table('houses')->where('guildid', $row->id)->first(['id', 'name']),
            'canModerate' => Gate::allows(StaffPermission::PlayersSupport->value, $world),
            'canBan' => Gate::allows(StaffPermission::PlayersBan->value, $world),
            'staffLog' => StaffAuditLog::with('actor')->where('target_type', 'guild')->where('target_id', $row->id)->latest('id')->limit(20)->get(),
        ]);
    }

    /** Apaga a descrição (site) ou a mensagem do dia (jogo). */
    public function clearText(Request $request, int $guild, string $field): RedirectResponse
    {
        $this->allow(StaffPermission::PlayersSupport);
        abort_unless(in_array($field, ['description', 'motd'], true), 404);
        $row = GuildModeration::find($guild) ?? abort(404);
        $reason = $this->reason($request);

        $text = $field === 'motd' ? trim((string) $row->motd) : (string) $row->description;
        if ($text === '') {
            return back()->with('status', 'Não havia texto para apagar.');
        }
        $field === 'motd'
            ? Guilds::db()->table('guilds')->where('id', $row->id)->update(['motd' => ''])
            : GuildProfile::where('guild_id', $row->id)->update(['description' => null]);

        $what = $field === 'motd' ? 'apagou a mensagem do dia' : 'apagou a descrição';
        $this->record($row, "guild.clear_{$field}", $what, $reason, ['text' => mb_strimwidth($text, 0, 300, '…')]);

        return back()->with('status', $field === 'motd' ? 'Mensagem do dia apagada.' : 'Descrição apagada.');
    }

    public function removeLogo(Request $request, int $guild): RedirectResponse
    {
        $this->allow(StaffPermission::PlayersSupport);
        $row = GuildModeration::find($guild) ?? abort(404);
        $reason = $this->reason($request);
        abort_unless($row->logo, 404);

        GuildLogo::delete($row->id);
        GuildProfile::where('guild_id', $row->id)->update(['logo_path' => null]);
        $this->record($row, 'guild.remove_logo', 'removeu o logo', $reason);

        return back()->with('status', 'Logo removido. A guilda volta a usar o escudo padrão.');
    }

    /** Trava ou libera o perfil: travado, líder e vice não mudam descrição, mensagem do dia nem logo. */
    public function lock(Request $request, int $guild): RedirectResponse
    {
        $this->allow(StaffPermission::PlayersSupport);
        $row = GuildModeration::find($guild) ?? abort(404);
        $locking = $row->locked_at === null;
        $reason = $locking ? $this->reason($request) : null;

        GuildProfile::updateOrCreate(['guild_id' => $row->id], $locking
            ? ['locked_at' => now(), 'locked_reason' => $reason]
            : ['locked_at' => null, 'locked_reason' => null]);
        $this->record($row, $locking ? 'guild.lock' : 'guild.unlock', $locking ? 'travou o perfil da guilda' : 'liberou o perfil da guilda', $reason);

        return back()->with('status', $locking
            ? 'Perfil travado. Líder e vice não conseguem mudar descrição, mensagem do dia e logo até alguém liberar.'
            : 'Perfil liberado. Líder e vice voltam a poder editar.');
    }

    /** Troca o nome (ofensivo, golpe...). Segue as regras de nome de guilda, inclusive os nomes proibidos. */
    public function rename(Request $request, int $guild): RedirectResponse
    {
        $this->allow(StaffPermission::PlayersBan);
        $row = GuildModeration::find($guild) ?? abort(404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['name' => 'nome novo', 'reason' => 'motivo']);
        $name = trim(preg_replace('/\s+/', ' ', $data['name']));

        if (strcasecmp($name, $row->name) !== 0 && ($error = Guilds::nameError($name))) {
            return back()->withInput()->withErrors(['name' => $error]);
        }
        Guilds::db()->table('guilds')->where('id', $row->id)->update(['name' => $name]);
        $this->record($row, 'guild.rename', "trocou o nome da guilda de {$row->name} para {$name}", $data['reason'], ['old_name' => $row->name, 'new_name' => $name], $name);

        return redirect()->route('admin.guilds.show', $row->id)
            ->with('status', "Guilda renomeada para {$name}. Dentro do jogo, o nome novo aparece quando a guilda for recarregada (todos os membros offline ou reinicialização).");
    }

    /** Apaga a guilda (membros, ranks, convites, perfil e logo). Guerras antigas continuam no histórico. */
    public function dissolve(Request $request, int $guild): RedirectResponse
    {
        $this->allow(StaffPermission::PlayersBan);
        $row = GuildModeration::find($guild) ?? abort(404);
        $reason = $this->reason($request);

        $online = Guilds::db()->table('guild_membership')->join('players_online', 'players_online.player_id', '=', 'guild_membership.player_id')
            ->where('guild_membership.guild_id', $row->id)->count();
        if ($online > 0) {
            return back()->withErrors(['guild' => "Há {$online} membro(s) online. Dissolva quando todos estiverem offline, senão o jogo pode manter a guilda na memória."]);
        }

        Guilds::dissolve($row);
        StaffAuditLog::record('guild.dissolve', $this->target($row), $reason, ['members' => $row->members, 'leader' => $row->leader_name]);

        return redirect()->route('admin.guilds')->with('status', "Guilda {$row->name} dissolvida.");
    }

    private function allow(StaffPermission $permission): void
    {
        Gate::authorize($permission->value, Worlds::default());
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motivo'])['reason'];
    }

    /** Log de auditoria + linha no registro da guilda (que o líder vê). */
    private function record(object $guild, string $action, string $what, ?string $reason, array $data = [], ?string $label = null): void
    {
        StaffAuditLog::record($action, $this->target($guild, $label), $reason, $data);
        GuildEvent::record($guild->id, 'moderated', detail: $what, actor: 'Equipe');
    }

    /** @return array{type: string, id: int, label: string} */
    private function target(object $guild, ?string $label = null): array
    {
        return ['type' => 'guild', 'id' => (int) $guild->id, 'label' => $label ?? $guild->name];
    }
}
