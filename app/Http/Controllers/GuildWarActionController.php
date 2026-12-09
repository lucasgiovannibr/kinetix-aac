<?php

namespace App\Http\Controllers;

use App\Models\GuildEvent;
use App\Support\Guilds;
use App\Support\GuildWars;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Guerras de uma guilda: página da guilda, declarar, aceitar, recusar, cancelar e render-se (só o líder age).
 * Mudanças valem no jogo para quem logar depois (a lista de guerras é lida no login).
 */
class GuildWarActionController extends Controller
{
    public function index(Request $request, string $name): View
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $wars = GuildWars::list(fn ($q) => $q->where(fn ($q) => $q->where('guild1', $guild->id)->orWhere('guild2', $guild->id)));
        $pending = $wars->filter(fn ($w) => $w->status === GuildWars::INVITE && ! $w->expired);

        return view('guilds.wars', [
            'guild' => $guild,
            'canManage' => $request->user() && Gate::allows('guild.wars', $guild),
            'received' => $pending->where('guild2', (int) $guild->id)->values(),
            'sent' => $pending->where('guild1', (int) $guild->id)->values(),
            'active' => $wars->where('status', GuildWars::ACTIVE)->values(),
            'history' => $wars->where('status', GuildWars::ENDED)->take(30)->values(),
            'fragsMin' => GuildWars::FRAGS_MIN,
            'fragsMax' => GuildWars::FRAGS_MAX,
            'daysMin' => GuildWars::DAYS_MIN,
            'daysMax' => GuildWars::DAYS_MAX,
            'inviteHours' => GuildWars::INVITE_HOURS,
        ]);
    }

    public function store(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.wars', $guild);
        $data = $request->validate([
            'enemy' => ['required', 'string', 'max:'.Guilds::NAME_MAX],
            'frags' => ['required', 'integer', 'between:'.GuildWars::FRAGS_MIN.','.GuildWars::FRAGS_MAX],
            'days' => ['required', 'integer', 'between:'.GuildWars::DAYS_MIN.','.GuildWars::DAYS_MAX],
        ]);

        $enemy = Guilds::findByName(trim($data['enemy']));
        if (! $enemy) {
            return back()->withInput()->withErrors(['enemy' => 'Guilda não encontrada.']);
        }
        if ((int) $enemy->id === (int) $guild->id) {
            return back()->withInput()->withErrors(['enemy' => 'Escolha outra guilda.']);
        }
        if (GuildWars::hasOpenWar($guild->id, $enemy->id)) {
            return back()->withInput()->withErrors(['enemy' => "Já existe uma guerra ativa ou um convite pendente com {$enemy->name}."]);
        }

        GuildWars::declare($guild, $enemy, (int) $data['frags'], (int) $data['days']);
        $this->log('war_declared', $guild->id, $guild->name, $enemy->id, $enemy->name, "{$data['frags']} frags, {$data['days']} dias");

        return back()->with('status', "Guerra declarada contra {$enemy->name}. A liderança deles tem ".GuildWars::INVITE_HOURS.' horas para responder.');
    }

    public function accept(string $name, int $war): RedirectResponse
    {
        [, $w] = $this->load($name, $war, 'guild2', GuildWars::INVITE);
        if ($w->expired) {
            return back()->withErrors(['war' => 'Este convite expirou.']);
        }
        if (GuildWars::hasOpenWar($w->guild1, $w->guild2, activeOnly: true)) {
            return back()->withErrors(['war' => "Já existe uma guerra ativa com {$w->name1}."]);
        }

        $now = now()->timestamp;
        if (! GuildWars::transition($w->id, GuildWars::INVITE, ['status' => GuildWars::ACTIVE, 'started' => $now, 'ended' => $now + $w->duration_days * 86400])) {
            return back()->withErrors(['war' => 'Este convite já foi respondido.']);
        }
        $this->log('war_accepted', $w->guild2, $w->name2, $w->guild1, $w->name1);

        return back()->with('status', "Guerra contra {$w->name1} começou. Ela vale no jogo para quem entrar a partir de agora.");
    }

    public function decline(string $name, int $war): RedirectResponse
    {
        [, $w] = $this->load($name, $war, 'guild2', GuildWars::INVITE);
        if (GuildWars::transition($w->id, GuildWars::INVITE, ['status' => GuildWars::DECLINED, 'ended' => now()->timestamp])) {
            $this->log('war_declined', $w->guild2, $w->name2, $w->guild1, $w->name1);
        }

        return back()->with('status', "Convite de guerra de {$w->name1} recusado.");
    }

    public function cancel(string $name, int $war): RedirectResponse
    {
        [, $w] = $this->load($name, $war, 'guild1', GuildWars::INVITE);
        if (GuildWars::transition($w->id, GuildWars::INVITE, ['status' => GuildWars::CANCELLED, 'ended' => now()->timestamp])) {
            $this->log('war_cancelled', $w->guild1, $w->name1, $w->guild2, $w->name2);
        }

        return back()->with('status', "Convite de guerra para {$w->name2} cancelado.");
    }

    public function surrender(Request $request, string $name, int $war): RedirectResponse
    {
        [$guild, $w] = $this->load($name, $war, null, GuildWars::ACTIVE);
        $request->validate(['password' => ['required', 'string']], ['password.required' => 'Digite a senha da conta para confirmar.']);
        if (! $request->user()->checkPassword($request->input('password'))) {
            return back()->withErrors(['surrender' => 'Senha incorreta.']);
        }

        $mine = (int) $guild->id === $w->guild1;
        [$enemyId, $enemy] = $mine ? [$w->guild2, $w->name2] : [$w->guild1, $w->name1];
        if (GuildWars::transition($w->id, GuildWars::ACTIVE, ['status' => GuildWars::ENDED, 'ended' => now()->timestamp, 'surrender_guild' => $guild->id])) {
            $this->log('war_surrendered', $guild->id, $guild->name, $enemyId, $enemy);
        }

        return back()->with('status', "{$guild->name} se rendeu. {$enemy} venceu a guerra.");
    }

    /** Registra a ação nas duas guildas: `$type` na que agiu e `{$type}_by` na outra. */
    private function log(string $type, int $guildId, string $guildName, int $otherId, string $otherName, ?string $detail = null): void
    {
        GuildEvent::record($guildId, $type, $otherName, $detail);
        GuildEvent::create(['guild_id' => $otherId, 'type' => $type.'_by', 'target' => $guildName, 'detail' => $detail]);
    }

    /**
     * Guilda (só o líder age) e a guerra dela no status esperado.
     *
     * @param  'guild1'|'guild2'|null  $side  lado que a guilda precisa ocupar (null = qualquer um)
     * @return array{0: object, 1: object}
     */
    private function load(string $name, int $warId, ?string $side, int $status): array
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.wars', $guild);
        $war = GuildWars::find($warId);
        $sides = $side ? [$side] : ['guild1', 'guild2'];
        if (! $war || $war->status !== $status || ! collect($sides)->contains(fn ($s) => $war->{$s} === (int) $guild->id)) {
            abort(404);
        }

        return [$guild, $war];
    }
}
