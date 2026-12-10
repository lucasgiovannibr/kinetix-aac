<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateGameCodeRequest;
use App\Http\Requests\Admin\UpdateGameCodeRequest;
use App\Models\Canary\Account;
use App\Models\GameCode;
use App\Models\StaffAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Códigos de resgate (Game Codes) que dão VIP e/ou coins em /account/game-code. */
class GameCodeController extends Controller
{
    private const FILTERS = ['active' => 'Ativos', 'used_up' => 'Esgotados', 'expired' => 'Expirados'];

    public function index(Request $request): View
    {
        $filter = array_key_exists($f = (string) $request->query('status'), self::FILTERS) ? $f : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);
        $batch = preg_match('/^[0-9A-Za-z]{26}$/', $b = (string) $request->query('batch')) ? $b : null;

        $codes = GameCode::query()
            ->with('creator:id,name')
            ->when($batch, fn ($q) => $q->where('batch', $batch))
            ->when($filter === 'expired', fn ($q) => $q->where('expires_at', '<=', now()))
            ->when($filter !== 'expired' && $filter !== '', fn ($q) => $q->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when($filter === 'active', fn ($q) => $q->whereColumn('uses', '<', 'max_uses'))
            ->when($filter === 'used_up', fn ($q) => $q->whereColumn('uses', '>=', 'max_uses'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('code', 'like', '%'.addcslashes(strtoupper($search), '%_\\').'%')
                ->orWhereRaw("replace(code, '-', '') like ?", ['%'.addcslashes(GameCode::key($search), '%_\\').'%'])
                ->orWhere('note', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $monthStart = now()->startOfMonth();
        $active = fn () => GameCode::where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->whereColumn('uses', '<', 'max_uses');
        $given = DB::table('game_code_redemptions')->join('game_codes', 'game_codes.id', '=', 'game_code_redemptions.game_code_id')
            ->where('game_code_redemptions.created_at', '>=', $monthStart)
            ->selectRaw('count(*) as total, coalesce(sum(game_codes.coins), 0) as coins, coalesce(sum(game_codes.vip_days), 0) as vip_days')->first();

        return view('admin.codes.index', [
            'codes' => $codes, 'filter' => $filter, 'search' => $search, 'batch' => $batch, 'filters' => self::FILTERS,
            'batchSizes' => GameCode::whereIn('batch', $codes->pluck('batch')->filter()->unique())->selectRaw('batch, count(*) as total')->groupBy('batch')->pluck('total', 'batch'),
            'created' => session('created_codes', []),
            'createdBatch' => session('created_batch'),
            'stats' => [
                'active' => $active()->count(),
                'expiringSoon' => $active()->whereBetween('expires_at', [now(), now()->addDays(7)])->count(),
                'redemptions' => DB::table('game_code_redemptions')->count(),
                'monthRedemptions' => (int) $given->total,
                'monthCoins' => (int) $given->coins,
                'monthVipDays' => (int) $given->vip_days,
            ],
        ]);
    }

    public function store(CreateGameCodeRequest $request): RedirectResponse
    {
        $data = $request->codeData() + ['created_by' => $request->user()->id];
        $count = (int) $request->input('count');
        $data['batch'] = $count > 1 ? (string) Str::ulid() : null;
        $codes = collect(range(1, $count))->map(fn () => GameCode::create($data + ['code' => $request->newCode()]));

        StaffAuditLog::record('code.create', ['type' => 'game_code', 'id' => $codes->first()->id, 'label' => $codes->first()->describe()], $data['note'], [
            'count' => $codes->count(), 'max_uses' => $data['max_uses'], 'codes' => $codes->pluck('code')->all(),
        ]);

        return redirect()->route('admin.codes')
            ->with('status', $codes->count() === 1 ? 'Código criado.' : "{$codes->count()} códigos criados.")
            ->with('created_codes', $codes->pluck('code')->all())
            ->with('created_batch', $data['batch']);
    }

    /** Muda validade, usos e anotação. Uma validade futura reativa um código desativado. */
    public function update(UpdateGameCodeRequest $request, GameCode $code): RedirectResponse
    {
        $before = $code->only(['max_uses', 'expires_at', 'note']);
        $code->update($request->codeData());
        $changes = collect($code->getChanges())->except('updated_at');

        if ($changes->isNotEmpty()) {
            StaffAuditLog::record('code.update', ['type' => 'game_code', 'id' => $code->id, 'label' => $code->code], null, [
                'from' => collect($before)->only($changes->keys())->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('d/m/Y') : $v)->all(),
                'to' => $changes->map(fn ($v, $k) => $k === 'expires_at' && $v ? $code->expires_at->setTimezone(config('app.timezone'))->format('d/m/Y') : $v)->all(),
            ]);
        }

        return back()->with('status', $changes->isEmpty() ? 'Nada mudou.' : 'Código atualizado.');
    }

    /** Planilha (CSV) dos códigos de um lote ou da lista filtrada: para distribuir num sorteio. */
    public function export(Request $request): StreamedResponse
    {
        $batch = preg_match('/^[0-9A-Za-z]{26}$/', $b = (string) $request->query('batch')) ? $b : null;
        $codes = GameCode::query()->when($batch, fn ($q) => $q->where('batch', $batch))->latest('id')->limit(5000)->get();
        StaffAuditLog::record('code.export', [], null, ['batch' => $batch, 'count' => $codes->count()]);
        $tz = config('app.timezone');

        return response()->streamDownload(function () use ($codes, $tz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Código', 'Prêmio', 'Usos', 'Máximo de usos', 'Válido até', 'Situação', 'Anotação'], ';');
            foreach ($codes as $code) {
                fputcsv($out, [$code->code, $code->describe(), $code->uses, $code->max_uses, $code->expires_at?->setTimezone($tz)->format('d/m/Y'), $code->statusLabel(), $code->note], ';');
            }
            fclose($out);
        }, ($batch ? 'lote-' : 'codigos-').now()->setTimezone($tz)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(GameCode $code): View
    {
        $redemptions = DB::table('game_code_redemptions')->where('game_code_id', $code->id)->latest('id')->get();

        $byDay = $redemptions->groupBy(fn ($r) => Carbon::parse($r->created_at)->setTimezone(config('app.timezone'))->format('Y-m-d'))->map->count();

        return view('admin.codes.show', [
            'code' => $code->load('creator:id,name'),
            'batchSize' => $code->batchSize(),
            'daily' => $byDay->sortKeys()->take(-30),
            'redemptions' => $redemptions,
            'accounts' => Account::whereIn('id', $redemptions->pluck('account_id'))->pluck('name', 'id'),
        ]);
    }

    /** Desativar = expirar agora: quem já resgatou continua com o prêmio. */
    public function disable(GameCode $code): RedirectResponse
    {
        if ($code->status() === 'expired') {
            return back()->with('status', 'Este código já está expirado.');
        }

        $code->update(['expires_at' => now()]);
        StaffAuditLog::record('code.disable', ['type' => 'game_code', 'id' => $code->id, 'label' => $code->code]);

        return back()->with('status', 'Código desativado. Ninguém mais consegue usar.');
    }
}
