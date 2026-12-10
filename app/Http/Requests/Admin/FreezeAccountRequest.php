<?php

namespace App\Http\Requests\Admin;

use App\Models\AccountFreeze;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Congelar uma conta para análise. A permissão (players.ban) é conferida na rota. */
class FreezeAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'level' => ['required', Rule::in(array_keys(AccountFreeze::LEVELS))],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'player_message' => ['required', 'string', 'min:10', 'max:2000'],
            'review_days' => ['required', 'integer', Rule::in(array_keys(AccountFreeze::REVIEW_DAYS))],
        ];
    }
}
