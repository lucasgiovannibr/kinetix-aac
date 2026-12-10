<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Criação de códigos de resgate (VIP e/ou coins) pelo painel. */
class CreateGameCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'vip_days' => ['nullable', 'integer', 'min:0', 'max:3650', 'required_without:coins'],
            'coins' => ['nullable', 'integer', 'min:0', 'max:1000000', 'required_without:vip_days'],
            'max_uses' => ['required', 'integer', 'min:1', 'max:100000'],
            'count' => ['required', 'integer', 'min:1', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ((int) $this->input('vip_days') <= 0 && (int) $this->input('coins') <= 0) {
                $validator->errors()->add('coins', 'O código precisa dar dias de VIP, coins ou os dois.');
            }
        }];
    }

    /** @return array{vip_days: int, coins: int, max_uses: int, expires_at: ?Carbon, note: ?string} */
    public function codeData(): array
    {
        return [
            'vip_days' => (int) $this->input('vip_days'),
            'coins' => (int) $this->input('coins'),
            'max_uses' => (int) $this->input('max_uses'),
            'expires_at' => $this->filled('expires_at') ? $this->date('expires_at')->endOfDay() : null,
            'note' => $this->input('note') ?: null,
        ];
    }
}
