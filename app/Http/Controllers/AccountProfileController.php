<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Informações pessoais (nome, país, telefone). Podem ser editadas a cada 30 dias. */
class AccountProfileController extends Controller
{
    public const EDIT_EVERY_DAYS = 30;

    public static function nextEdit(?object $profile): ?Carbon
    {
        if (! $profile?->updated_at) {
            return null;
        }
        $next = Carbon::parse($profile->updated_at)->addDays(self::EDIT_EVERY_DAYS);

        return $next->isFuture() ? $next : null;
    }

    public function update(Request $request)
    {
        $id = $request->user()->id;
        $profile = DB::table('account_profiles')->where('account_id', $id)->first();
        if ($next = self::nextEdit($profile)) {
            return redirect()->to(route('account.manage').'#perfil')->withErrors(['profile' => 'Próxima edição disponível em '.$next->format('d/m/Y').'.']);
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:80', 'regex:/^[\pL\s\'.-]+$/u'],
            'country' => ['required', Rule::in(config('ot.countries'))],
            'phone' => ['nullable', 'string', 'max:24', 'regex:/^\+?[0-9 ()-]{8,}$/'],
        ], [
            'full_name.regex' => 'Use só letras no nome.',
            'phone.regex' => 'Telefone inválido. Use o formato +55 31 99999-9999.',
        ]);
        $data['full_name'] = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $data['full_name'])));
        $data['phone'] = $data['phone'] ? '+'.preg_replace('/\D/', '', $data['phone']) : null;

        DB::table('account_profiles')->updateOrInsert(['account_id' => $id], $data + ['created_at' => $profile->created_at ?? now(), 'updated_at' => now()]);

        return redirect()->to(route('account.manage').'#perfil')->with('status', 'Informações pessoais salvas.');
    }
}
