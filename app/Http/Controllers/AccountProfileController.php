<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountProfileRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Informações pessoais (nome, país, telefone, data de nascimento). Podem ser editadas a cada 30 dias. */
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

    public function update(UpdateAccountProfileRequest $request)
    {
        $id = $request->user()->id;
        $profile = DB::table('account_profiles')->where('account_id', $id)->first();
        if ($next = self::nextEdit($profile)) {
            return redirect()->to(route('account.manage').'#perfil')->withErrors(['profile' => 'Próxima edição disponível em '.$next->format('d/m/Y').'.']);
        }

        $data = $request->validated();
        $data['full_name'] = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $data['full_name'])));
        $data['phone'] = ($data['phone'] ?? null) ? '+'.preg_replace('/\D/', '', $data['phone']) : null;
        $data['birth_date'] ??= null;

        DB::table('account_profiles')->updateOrInsert(['account_id' => $id], $data + ['created_at' => $profile->created_at ?? now(), 'updated_at' => now()]);

        return redirect()->to(route('account.manage').'#perfil')->with('status', 'Informações pessoais salvas.');
    }
}
