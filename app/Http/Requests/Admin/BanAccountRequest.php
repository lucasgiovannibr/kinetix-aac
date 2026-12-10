<?php

namespace App\Http\Requests\Admin;

use App\Support\Punishments;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Banir uma conta pela ficha. A permissão (players.ban) é conferida no controller. */
class BanAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(array_keys(Punishments::REASONS))],
            'details' => ['nullable', 'required_if:reason,other', 'string', 'max:200'],
            'days' => ['required', 'integer', Rule::in(array_keys(Punishments::DURATIONS))],
            'with_ip' => ['boolean'],
        ];
    }
}
