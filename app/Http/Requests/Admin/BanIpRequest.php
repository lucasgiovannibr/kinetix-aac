<?php

namespace App\Http\Requests\Admin;

use App\Support\Punishments;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Banir um IP (o Canary só guarda IPv4). A permissão (players.ban) é conferida no controller. */
class BanIpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ip' => ['required', 'ipv4'],
            'reason' => ['required', Rule::in(array_keys(Punishments::REASONS))],
            'details' => ['nullable', 'required_if:reason,other', 'string', 'max:200'],
            'days' => ['required', 'integer', Rule::in(array_keys(Punishments::DURATIONS))],
        ];
    }
}
