<?php

namespace App\Http\Requests\Admin;

use App\Models\GameCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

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
            'format' => ['required', Rule::in(['random', 'prefix', 'custom'])],
            'prefix' => ['nullable', 'required_if:format,prefix', 'string', 'regex:/^[A-Za-z0-9]{2,10}$/'],
            'custom_code' => ['nullable', 'required_if:format,custom', 'string', 'regex:/^[A-Za-z0-9-]{4,32}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'prefix.regex' => 'O prefixo deve ter de 2 a 10 letras ou números, sem espaços.',
            'custom_code.regex' => 'O código deve ter de 4 a 32 letras, números ou hífens, sem espaços.',
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ((int) $this->input('vip_days') <= 0 && (int) $this->input('coins') <= 0) {
                $validator->errors()->add('coins', 'O código precisa dar dias de VIP, coins ou os dois.');
            }
            if ($this->input('format') === 'custom' && (int) $this->input('count') !== 1) {
                $validator->errors()->add('count', 'Com código personalizado, crie um código só (aumente os usos por código).');
            }
            if ($this->input('format') === 'custom' && $this->filled('custom_code') && GameCode::matching((string) $this->input('custom_code'))->exists()) {
                $validator->errors()->add('custom_code', 'Já existe um código igual a este.');
            }
        }];
    }

    /** Códigos novos conforme o formato escolhido (aleatório, com prefixo ou o personalizado). */
    public function newCode(): string
    {
        return match ($this->input('format')) {
            'custom' => strtoupper(trim((string) $this->input('custom_code'), '-')),
            'prefix' => GameCode::newCode((string) $this->input('prefix')),
            default => GameCode::newCode(),
        };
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
