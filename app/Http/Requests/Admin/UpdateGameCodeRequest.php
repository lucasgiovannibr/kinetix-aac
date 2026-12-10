<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Edição de um código de resgate: validade, máximo de usos e anotação (o prêmio não muda). */
class UpdateGameCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'max_uses' => ['required', 'integer', 'min:'.max(1, (int) $this->route('code')->uses), 'max:100000'],
            'expires_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['max_uses.min' => 'O código já foi usado :min vezes; o máximo não pode ser menor que isso.'];
    }

    /** @return array{max_uses: int, expires_at: ?Carbon, note: ?string} */
    public function codeData(): array
    {
        return [
            'max_uses' => (int) $this->input('max_uses'),
            'expires_at' => $this->filled('expires_at') ? Carbon::parse($this->input('expires_at'), config('app.timezone'))->endOfDay() : null,
            'note' => $this->input('note') ?: null,
        ];
    }
}
