<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\StaffAuditLog;
use App\Support\Houses;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Casas do jogo: quem tem, aluguel, leilões e mudanças de dono. Ver pede players.view; despejar e transferir
 * pedem players.ban (tiram a casa de alguém). A mudança vale na próxima reinicialização do servidor.
 */
class HouseController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());
        $filters = [
            'filter' => array_key_exists($f = (string) $request->query('filter'), Houses::FILTERS) ? $f : '',
            'town' => $request->integer('town') ?: null,
            'search' => trim((string) $request->query('search')),
            'sort' => array_key_exists($s = (string) $request->query('sort'), Houses::SORTS) ? $s : 'name',
            'dir' => $request->query('dir') === 'desc' ? 'desc' : 'asc',
        ];
        $settings = Houses::settings();

        return view('admin.houses.index', [
            'houses' => Houses::paginate($filters),
            'summary' => Houses::summary(),
            'settings' => $settings,
            'towns' => Houses::db()->table('towns')->whereIn('id', Houses::db()->table('houses')->select('town_id'))->orderBy('name')->pluck('name', 'id')->all(),
            'filterOptions' => $settings['loseAfterDays'] > 0 ? Houses::FILTERS : array_diff_key(Houses::FILTERS, ['inactive' => 0]),
        ] + $filters);
    }

    public function show(int $house): View
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());
        $row = Houses::find($house) ?? abort(404);

        return view('admin.houses.show', [
            'house' => $row,
            'settings' => Houses::settings(),
            'canManage' => Gate::allows(StaffPermission::PlayersBan->value, Worlds::default()),
            'history' => StaffAuditLog::with('actor')->where('target_type', 'house')->where('target_id', $row->id)->latest('id')->limit(20)->get(),
        ]);
    }

    /** Tira a casa do dono na próxima reinicialização (os itens vão para o depot dele). */
    public function evict(Request $request, int $house): RedirectResponse
    {
        $row = $this->manageable($house);
        abort_if((int) $row->owner === 0, 403);
        if ($pending = $this->alreadyPending($row)) {
            return $pending;
        }
        $reason = $this->reason($request);

        if (! Houses::setNewOwner($row, 0)) {
            return $this->changed($house);
        }
        $this->audit('house.evict', $row, $reason, ['owner' => $row->owner_name]);

        return redirect()->route('admin.houses.show', $house)->with('status', "Despejo marcado. {$row->owner_name} perde a casa na próxima reinicialização do servidor, e os itens vão para o depot.");
    }

    /** Passa a casa para outro personagem na próxima reinicialização. */
    public function transfer(Request $request, int $house): RedirectResponse
    {
        $row = $this->manageable($house);
        if ($pending = $this->alreadyPending($row)) {
            return $pending;
        }
        $data = $request->validate([
            'character' => ['required', 'string', 'max:30'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['character' => 'personagem', 'reason' => 'motivo']);

        [$player, $error] = Houses::receiver($data['character'], $row);
        if ($error) {
            return back()->withInput()->withErrors(['character' => $error]);
        }
        if (! Houses::setNewOwner($row, (int) $player->id)) {
            return $this->changed($house);
        }
        $this->audit('house.transfer', $row, $data['reason'], ['previous_owner' => $row->owner_name, 'new_owner' => $player->name]);

        return redirect()->route('admin.houses.show', $house)->with('status', "Transferência marcada: a casa passa para {$player->name} na próxima reinicialização do servidor.");
    }

    /** Desmarca um despejo ou transferência que ainda não aconteceu. */
    public function cancel(Request $request, int $house): RedirectResponse
    {
        $row = $this->manageable($house);
        abort_if((int) $row->new_owner < 0, 403);

        if (! Houses::setNewOwner($row, -1)) {
            return $this->changed($house);
        }
        $this->audit('house.cancel', $row, null, ['cancelled' => (int) $row->new_owner === 0 ? 'despejo' : 'transferência para '.$row->new_owner_name]);

        return redirect()->route('admin.houses.show', $house)->with('status', 'Mudança desmarcada. A casa continua como está.');
    }

    private function manageable(int $house): object
    {
        Gate::authorize(StaffPermission::PlayersBan->value, Worlds::default());
        abort_unless(Houses::settings()['transferOnRestart'], 403, 'Ligue togglehouseTransferOnRestart no config.lua para mudar casas pelo painel.');

        return Houses::find($house) ?? abort(404);
    }

    /** Erro quando a casa já tem um despejo ou transferência marcada (desmarque antes de marcar outra). */
    private function alreadyPending(object $house): ?RedirectResponse
    {
        return (int) $house->new_owner >= 0
            ? redirect()->route('admin.houses.show', $house->id)->withErrors(['house' => 'Esta casa já tem uma mudança marcada. Desmarque antes de marcar outra.'])
            : null;
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motivo'])['reason'];
    }

    private function changed(int $house): RedirectResponse
    {
        return redirect()->route('admin.houses.show', $house)->withErrors(['house' => 'A casa mudou enquanto você olhava (outro dono ou outra mudança marcada). Confira e tente de novo.']);
    }

    private function audit(string $action, object $house, ?string $reason, array $data): void
    {
        StaffAuditLog::record($action, ['type' => 'house', 'id' => (int) $house->id, 'label' => $house->name], $reason, $data);
    }
}
