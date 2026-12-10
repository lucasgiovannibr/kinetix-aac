<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\Canary\Player;
use App\Models\ForbiddenName;
use App\Models\StaffAuditLog;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Nomes proibidos: a lista que bloqueia nomes de personagem e de guilda, com teste de nome e quem já usa. */
class ForbiddenNameController extends Controller
{
    /** Quantos personagens que já usam um nome bloqueado aparecem de uma vez. */
    private const EXISTING_LIMIT = 50;

    public function index(Request $request): View
    {
        $this->authorizeNames();
        $search = trim((string) $request->query('search'));
        $test = trim((string) $request->query('test'));
        $rule = $request->integer('rule') ? ForbiddenName::find($request->integer('rule')) : null;

        return view('admin.names.index', [
            'rules' => ForbiddenName::with('author')
                ->when($search !== '', fn ($q) => $q->where('term', 'like', '%'.addcslashes(ForbiddenName::normalize($search), '%_\\').'%'))
                ->latest('id')->paginate(30)->withQueryString(),
            'search' => $search,
            'total' => ForbiddenName::count(),
            'test' => $test,
            'testMatch' => $test !== '' ? ForbiddenName::firstMatch($test) : null,
            'rule' => $rule,
            'existing' => $rule ? $this->existing($rule) : collect(),
            'matches' => ForbiddenName::MATCHES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeNames();
        $request->merge(['term' => ForbiddenName::normalize((string) $request->input('term'))]);
        $data = $request->validate([
            'term' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[a-z0-9 ]+$/',
                Rule::unique('forbidden_names', 'term')->where('match', $request->input('match'))],
            'match' => ['required', Rule::in(array_keys(ForbiddenName::MATCHES))],
            'reason' => ['nullable', 'string', 'max:120'],
        ], [
            'term.regex' => 'Use só letras sem acento, números e espaços (nomes do jogo não aceitam outros caracteres).',
            'term.unique' => 'Este termo já está na lista com esta forma de comparar.',
        ], ['term' => 'termo', 'match' => 'forma de comparar', 'reason' => 'motivo']);

        $rule = ForbiddenName::create($data + ['created_by' => $request->user()->id]);
        StaffAuditLog::record('names.add', $this->target($rule), $rule->reason, ['match' => $rule->match]);
        $existing = $this->existing($rule)->count();

        return redirect()->route('admin.names', $existing ? ['rule' => $rule->id] : [])->with('status', $existing
            ? "\"{$rule->term}\" proibido para nomes novos. ".($existing >= self::EXISTING_LIMIT ? 'Muitos' : $existing).' personagem(ns) já usa(m) um nome assim: veja abaixo.'
            : "\"{$rule->term}\" proibido para nomes novos.");
    }

    public function destroy(ForbiddenName $name): RedirectResponse
    {
        $this->authorizeNames();
        StaffAuditLog::record('names.remove', $this->target($name), data: ['match' => $name->match]);
        $name->delete();

        return redirect()->route('admin.names')->with('status', "\"{$name->term}\" saiu da lista. Nomes com ele voltam a ser aceitos.");
    }

    /**
     * Personagens (não excluídos) cujo nome a regra bloquearia: a regra só vale para nomes novos, então a equipe
     * decide se pede a troca de nome.
     *
     * @return Collection<int, Player>
     */
    private function existing(ForbiddenName $rule): Collection
    {
        $term = $rule->term;
        $query = Player::query()->where('deletion', 0)->select(['id', 'name', 'account_id', 'level', 'vocation']);
        $rule->match === 'exact'
            ? $query->whereRaw('LOWER(name) = ?', [$term])
            : $query->whereRaw('LOWER(name) LIKE ?', ['%'.addcslashes($term, '%_\\').'%']);

        return $query->orderBy('name')->limit(500)->get()
            ->filter(fn (Player $player) => ForbiddenName::blocks($term, $rule->match, ForbiddenName::normalize($player->name)))
            ->take(self::EXISTING_LIMIT)->values();
    }

    /** @return array{type: string, id: int, label: string} */
    private function target(ForbiddenName $rule): array
    {
        return ['type' => 'forbidden_name', 'id' => $rule->id, 'label' => "{$rule->term} ({$rule->matchLabel()})"];
    }

    private function authorizeNames(): void
    {
        Gate::authorize(StaffPermission::PlayersBan->value, Worlds::default());
    }
}
