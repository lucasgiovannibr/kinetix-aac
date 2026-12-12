<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Itens marcados na comparação: items[chave] = 1 e, nas pilhas, amounts[chave] = quantidade. */
class RestoreItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'max:300'],
            'amounts' => ['nullable', 'array'],
            'amounts.*' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['items.required' => 'Marque pelo menos um item.', 'items.max' => 'Marque no máximo 300 itens por vez.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['amounts.*' => 'quantidade', 'reason' => 'motivo'];
    }

    /** @return array<string, int> */
    public function chosen(): array
    {
        $amounts = $this->validated('amounts') ?? [];

        return collect($this->validated('items'))->map(fn ($value, $key) => (int) ($amounts[$key] ?? 1))->all();
    }
}
