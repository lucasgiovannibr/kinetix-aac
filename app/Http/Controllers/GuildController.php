<?php

namespace App\Http\Controllers;

use App\Models\Canary\Account;
use App\Models\CharacterDeletion;
use App\Models\GuildApplication;
use App\Models\GuildEvent;
use App\Models\GuildProfile;
use App\Policies\GuildPolicy;
use App\Support\GuildLogo;
use App\Support\Guilds;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class GuildController extends Controller
{
    public function index(Request $request)
    {
        $search = trim(mb_substr((string) $request->query('name', ''), 0, 30));
        $guilds = Guilds::db()->table('guilds')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%'))
            ->orderBy('name')
            ->select('id', 'name', 'motd', 'level')
            ->selectSub(fn ($q) => $q->from('guild_membership')->whereColumn('guild_membership.guild_id', 'guilds.id')->selectRaw('count(*)'), 'members')
            ->paginate(15)->withQueryString();

        // Resumo da lista: a descrição (ou o MOTD, se não houver) e o logo enviado pela guilda.
        $profiles = GuildProfile::whereIn('guild_id', $guilds->pluck('id'))->get()->keyBy('guild_id');
        $guilds->getCollection()->each(function ($g) use ($profiles) {
            $profile = $profiles[$g->id] ?? null;
            $g->summary = $profile?->description ?: trim((string) $g->motd);
            $g->logo = $profile?->logoUrl($g->name);
        });

        return view('guilds.index', compact('guilds', 'search'));
    }

    public function show(Request $request, string $name)
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $members = Guilds::members($guild->id);
        $db = Guilds::db();

        $accountId = $request->user()?->id;
        $profile = GuildProfile::where('guild_id', $guild->id)->first();

        return view('guilds.show', [
            'guild' => $guild,
            'members' => $members,
            'founded' => Carbon::createFromTimestamp($guild->creationdata)->locale('pt_BR')->translatedFormat('j \d\e M. \d\e Y'),
            'hall' => $db->table('houses')->where('guildid', $guild->id)->value('name'),
            'leader' => $members->firstWhere('id', $guild->ownerid),
            'canManage' => Gate::allows('guild.members', $guild),
            'canViewEvents' => Gate::allows('guild.events', $guild),
            'canInvite' => Gate::allows('guild.invite', $guild),
            'description' => $profile?->description,
            'logo' => $profile?->logoUrl($guild->name),
            'invites' => Guilds::invites($guild->id),
            'accountId' => $accountId,
            // Personagens da conta nesta guilda: mudam o próprio título e saem (menos o líder, que passa a liderança ou dissolve).
            'ownMembers' => $accountId ? $members->where('account_id', $accountId)->values() : collect(),
            'nickMax' => Guilds::NICK_MAX,
            'activeWars' => $db->table('guild_wars')->where('status', 1)->where(fn ($q) => $q->where('guild1', $guild->id)->orWhere('guild2', $guild->id))->count(),
        ]);
    }

    /** Painel da liderança: membros (rank, título, expulsar) e, para o líder, ranks. */
    public function manage(Request $request, string $name)
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.members', $guild);

        $accountId = (int) $request->user()->id;
        $level = Guilds::accountRankLevel($guild->id, $accountId);
        $ranks = Guilds::ranks($guild->id);
        $profile = GuildProfile::firstOrNew(['guild_id' => $guild->id]);
        $members = Guilds::members($guild->id)->each(function ($m) use ($level, $ranks, $accountId) {
            $m->own = (int) $m->account_id === $accountId;
            $m->editable = GuildPolicy::levelCanManage($level, $m->rank_level);
            $m->rankOptions = $m->editable
                ? $ranks->filter(fn ($r) => $r->id === $m->rank_id || GuildPolicy::levelCanAssign($level, $m->rank_level, $r->level))->pluck('name', 'id')
                : collect();
        });

        return view('guilds.manage', [
            'guild' => $guild,
            'members' => $members,
            'ranks' => $ranks,
            'canRanks' => Gate::allows('guild.ranks', $guild),
            'canProfile' => Gate::allows('guild.profile', $guild),
            'profileLocked' => $profile->locked_at !== null && $level >= GuildPolicy::VICE,
            'canLeadership' => Gate::allows('guild.leadership', $guild),
            'heirs' => $members->where('rank_level', GuildPolicy::VICE)->pluck('name', 'id')->all(),
            'balance' => (int) ($guild->balance ?? 0),
            'profile' => $profile,
            'logo' => $profile->logoUrl($guild->name),
            'motdMax' => Guilds::MOTD_MAX,
            'descriptionMax' => Guilds::DESCRIPTION_MAX,
            'logoMaxKb' => GuildLogo::MAX_KB,
            'maxRanks' => Guilds::MAX_RANKS,
            'nickMax' => Guilds::NICK_MAX,
            'rankNameMax' => Guilds::RANK_NAME_MAX,
        ]);
    }

    // ------------------------------------------------------------ criar

    public function create(Request $request)
    {
        return view('guilds.create', ['characters' => Guilds::freeCharacters($request->user()->id)]);
    }

    public function store(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string'],
            'leader' => ['required', 'integer'],
            'password' => ['required', 'string'],
        ], [], ['name' => 'nome da guilda', 'leader' => 'líder', 'password' => 'senha']);

        $name = trim(preg_replace('/\s+/', ' ', $data['name']));
        $back = fn (string $field, string $msg) => back()->withInput($request->except('password'))->withErrors([$field => $msg]);

        if (! $account->checkPassword($data['password'])) {
            return $back('password', 'Senha incorreta.');
        }
        if ($error = Guilds::nameError($name)) {
            return $back('name', $error);
        }
        $leader = Guilds::freeCharacters($account->id)->firstWhere('id', (int) $data['leader']);
        if (! $leader) {
            return $back('leader', 'Escolha um personagem seu que não esteja em uma guilda.');
        }
        if ($leader->level < ($min = (int) config('ot.guilds.min_level', 8))) {
            return $back('leader', "O líder precisa ter pelo menos level {$min}.");
        }
        if (Guilds::isOnline($leader->id)) {
            return $back('leader', 'Saia do jogo com este personagem antes de criar a guilda.');
        }
        if (CharacterDeletion::where('player_id', $leader->id)->exists()) {
            return $back('leader', 'Este personagem está agendado para exclusão. Cancele a exclusão antes de criar a guilda.');
        }

        $guildId = Guilds::create($name, $leader->id);
        Guilds::clearPending($leader->id);
        GuildEvent::record($guildId, 'created', actor: $leader->name);

        return redirect()->route('guilds.show', $name)->with('status', "Guilda {$name} criada! {$leader->name} é o líder.");
    }

    // ------------------------------------------------------------ candidaturas

    public function applications(Request $request, string $name)
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $account = $request->user();
        $canManage = Gate::allows('guild.applications', $guild);

        $pending = GuildApplication::where('guild_id', $guild->id)->where('status', 'pending')->latest()->get();
        $mine = GuildApplication::where('guild_id', $guild->id)->where('account_id', $account->id)->latest()->limit(10)->get();
        $players = Guilds::db()->table('players')->whereIn('id', $pending->pluck('player_id')->merge($mine->pluck('player_id')))
            ->get(['id', 'name', 'level', 'vocation'])->keyBy('id');

        return view('guilds.applications', [
            'guild' => $guild,
            'canManage' => $canManage,
            'open' => Guilds::acceptsApplications($guild->id),
            'pending' => $canManage ? $pending : $pending->where('account_id', $account->id),
            'players' => $players,
            'characters' => Guilds::applicableCharacters($account->id),
            'mine' => $mine,
        ]);
    }

    public function apply(Request $request, string $name)
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $account = $request->user();
        $data = $request->validate([
            'player' => ['required', 'integer'],
            'message' => ['nullable', 'string', 'max:255'],
        ], [], ['player' => 'personagem', 'message' => 'mensagem']);

        if (! Guilds::acceptsApplications($guild->id)) {
            return back()->withErrors(['player' => "{$guild->name} não está aceitando candidaturas agora."]);
        }
        $player = Guilds::freeCharacters($account->id)->firstWhere('id', (int) $data['player']);
        if (! $player) {
            return back()->withErrors(['player' => 'Escolha um personagem seu que não esteja em uma guilda.']);
        }
        if (CharacterDeletion::where('player_id', $player->id)->exists()) {
            return back()->withErrors(['player' => "{$player->name} está agendado para exclusão."]);
        }
        if ($other = GuildApplication::where('player_id', $player->id)->where('status', 'pending')->value('guild_id')) {
            $where = (int) $other === (int) $guild->id ? 'nesta guilda' : 'em '.(Guilds::db()->table('guilds')->where('id', $other)->value('name') ?? 'outra guilda');

            return back()->withErrors(['player' => "{$player->name} já tem uma candidatura pendente {$where}. Cancele-a para se candidatar aqui."]);
        }

        GuildApplication::create([
            'guild_id' => $guild->id, 'player_id' => $player->id, 'account_id' => $account->id,
            'message' => $data['message'] ?? null, 'status' => 'pending',
        ]);

        return back()->with('status', "Candidatura de {$player->name} enviada.");
    }

    public function decide(Request $request, string $name, int $application)
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $account = $request->user();
        Gate::authorize('guild.applications', $guild);

        $app = GuildApplication::where('guild_id', $guild->id)->where('status', 'pending')->findOrFail($application);
        $player = Guilds::db()->table('players')->where('id', $app->player_id)->where('deletion', 0)->first();
        $deciderName = Guilds::actorName($guild->id, $account->id);

        if ($request->input('decision') !== 'accept' || ! $player) {
            $app->update(['status' => 'rejected', 'decided_by' => $deciderName]);
            if ($player) {
                GuildEvent::record($guild->id, 'application_rejected', $player->name, actor: $deciderName);
            }

            return back()->with('status', 'Candidatura recusada.');
        }
        if (Guilds::db()->table('guild_membership')->where('player_id', $player->id)->exists()) {
            $app->update(['status' => 'withdrawn']);

            return back()->withErrors(['application' => "{$player->name} já entrou em outra guilda."]);
        }
        if ($error = Guilds::joinError($player)) {
            return back()->withErrors(['application' => $error]);
        }

        $app->update(['status' => 'accepted', 'decided_by' => $deciderName]);
        Guilds::join($guild->id, $player->id);
        GuildEvent::record($guild->id, 'application_accepted', $player->name, actor: $deciderName);

        return back()->with('status', "{$player->name} agora é membro da guilda.");
    }

    /** Abre ou fecha a guilda para candidaturas novas (as pendentes continuam). */
    public function toggleApplications(string $name)
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.applications', $guild);

        $profile = GuildProfile::firstOrNew(['guild_id' => $guild->id]);
        $profile->applications_open = ! ($profile->exists ? $profile->applications_open : true);
        $profile->save();
        GuildEvent::record($guild->id, $profile->applications_open ? 'applications_opened' : 'applications_closed');

        return back()->with('status', $profile->applications_open ? 'A guilda voltou a aceitar candidaturas.' : 'Candidaturas fechadas. As pendentes continuam na lista.');
    }

    public function withdraw(Request $request, string $name, int $application)
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        GuildApplication::where('guild_id', $guild->id)->where('account_id', $request->user()->id)
            ->where('status', 'pending')->findOrFail($application)->update(['status' => 'withdrawn']);

        return back()->with('status', 'Candidatura cancelada.');
    }
}
