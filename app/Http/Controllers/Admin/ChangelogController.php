<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveChangelogRequest;
use App\Models\Changelog;
use App\Models\StaffAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Versões do Changelog (cliente e servidor) pelo painel da equipe. */
class ChangelogController extends Controller
{
    public function index(Request $request): View
    {
        $type = array_key_exists($t = (string) $request->query('type'), Changelog::TYPES) ? $t : '';

        $releases = Changelog::query()
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->orderByRaw('published_at is null desc')
            ->newest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.changelog.index', [
            'releases' => $releases,
            'type' => $type,
            'types' => Changelog::typeOptions(),
            'counts' => ['' => Changelog::count()] + Changelog::query()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->all(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Changelog(['type' => 'server']));
    }

    public function store(SaveChangelogRequest $request): RedirectResponse
    {
        $changelog = Changelog::create($request->changelogData());
        $this->audit('changelog.create', $changelog);

        return redirect()->route('admin.changelog.edit', $changelog)->with('status', 'Versão criada.');
    }

    public function edit(Changelog $changelog): View
    {
        return $this->form($changelog);
    }

    public function update(SaveChangelogRequest $request, Changelog $changelog): RedirectResponse
    {
        $changelog->fill($request->changelogData());
        $changed = array_keys($changelog->getDirty());
        $changelog->save();

        if ($changed !== []) {
            $this->audit('changelog.update', $changelog, ['changed' => $changed]);
        }

        return redirect()->route('admin.changelog.edit', $changelog)->with('status', 'Versão salva.');
    }

    public function destroy(Changelog $changelog): RedirectResponse
    {
        $this->audit('changelog.delete', $changelog, ['published_at' => $changelog->published_at?->toIso8601String()]);
        $changelog->delete();

        return redirect()->route('admin.changelog')->with('status', 'Versão excluída.');
    }

    private function form(Changelog $changelog): View
    {
        return view('admin.changelog.form', ['changelog' => $changelog, 'types' => Changelog::typeOptions()]);
    }

    /** @param  array<string, mixed>  $data */
    private function audit(string $action, Changelog $changelog, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'changelog', 'id' => $changelog->id, 'label' => $changelog->typeLabel().' '.$changelog->version], data: $data);
    }
}
