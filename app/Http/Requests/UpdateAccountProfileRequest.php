<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Informações pessoais da conta: nome, país, telefone e data de nascimento. */
class UpdateAccountProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:80', 'regex:/^[\pL\s\'.-]+$/u'],
            'country' => ['required', Rule::in(config('ot.countries'))],
            'phone' => ['nullable', 'string', 'max:24', 'regex:/^\+?[0-9 ()-]{8,}$/'],
            'birth_date' => ['nullable', 'date', 'after:1900-01-01', 'before:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.regex' => 'Use só letras no nome.',
            'phone.regex' => 'Telefone inválido. Use o formato +55 31 99999-9999.',
        ];
    }
}
