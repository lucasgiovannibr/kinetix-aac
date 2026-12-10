<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTutorApplicationRequest;
use App\Models\TutorApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Candidatura ao cargo de tutor, com requisitos e acompanhamento (antes era uma categoria de ticket). */
class TutorController extends Controller
{
    public function index(Request $request): View
    {
        $account = $request->user();

        return view('account.tutor', [
            'application' => TutorApplication::where('account_id', $account->id)->first(),
            'characters' => $account->players()->where('deletion', 0)->where('level', '>=', TutorApplication::MIN_LEVEL)->orderByDesc('level')
                ->get(['name', 'level'])->mapWithKeys(fn ($p) => [$p->name => "{$p->name} (level {$p->level})"]),
            'minLevel' => TutorApplication::MIN_LEVEL,
            'minDays' => TutorApplication::MIN_ACCOUNT_DAYS,
        ]);
    }

    public function apply(StoreTutorApplicationRequest $request): RedirectResponse
    {
        TutorApplication::updateOrCreate(['account_id' => $request->user()->id],
            $request->validated() + ['status' => 'pending', 'note' => null, 'decided_by' => null, 'decided_at' => null]);

        return redirect()->route('account.tutor')->with('status', 'Candidatura enviada! A equipe vai analisar e a resposta aparece nesta página.');
    }
}
