<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateGameCodeRequest;
use App\Models\Canary\Account;
use App\Models\GameCode;
use App\Models\StaffAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Códigos de resgate (Game Codes) que dão VIP e/ou coins em /account/game-code. */
class GameCodeController extends Controller
{
    private const FILTERS = ['active' => 'Ativos', 'used_up' => 'Esgotados', 'expired' => 'Expirados'];

    public function index(Request $request): View
    {
        $filter = array_key_exists($f = (string) $request->query('status'), self::FILTERS) ? $f : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);

        $codes = GameCode::query()
            ->when($filter === 'expired', fn ($q) => $q->where('expires_at', '<=', now()))
            ->when($filter !== 'expired' && $filter !== '', fn ($q) => $q->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when($filter === 'active', fn ($q) => $q->whereColumn('uses', '<', 'max_uses'))
            ->when($filter === 'used_up', fn ($q) => $q->whereColumn('uses', '>=', 'max_uses'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('code', 'like', '%'.addcslashes(strtoupper($search), '%_\\').'%')
                ->orWhere('note', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.codes.index', [
            'codes' => $codes, 'filter' => $filter, 'search' => $search, 'filters' => self::FILTERS,
            'created' => session('created_codes', []),
            'redemptions' => DB::table('game_code_redemptions')->count(),
        ]);
    }

    public function store(CreateGameCodeRequest $request): RedirectResponse
    {
        $data = $request->codeData();
        $codes = collect(range(1, (int) $request->input('count')))->map(fn () => GameCode::create($data + ['code' => GameCode::newCode()]));

        StaffAuditLog::record('code.create', ['type' => 'game_code', 'id' => $codes->first()->id, 'label' => $codes->first()->describe()], $data['note'], [
            'count' => $codes->count(), 'max_uses' => $data['max_uses'], 'codes' => $codes->pluck('code')->all(),
        ]);

        return redirect()->route('admin.codes')
            ->with('status', $codes->count() === 1 ? 'Código criado.' : "{$codes->count()} códigos criados.")
            ->with('created_codes', $codes->pluck('code')->all());
    }

    public function show(GameCode $code): View
    {
        $redemptions = DB::table('game_code_redemptions')->where('game_code_id', $code->id)->latest('id')->get();

        return view('admin.codes.show', [
            'code' => $code,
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
