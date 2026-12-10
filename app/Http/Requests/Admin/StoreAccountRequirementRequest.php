<?php

namespace App\Http\Requests\Admin;

use App\Models\AccountRequirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Nova pendência na conta. O personagem da troca de nome tem que ser desta conta. A permissão é conferida no controller. */
class StoreAccountRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $accountId = (int) $this->route('account')?->id;

        return [
            'type' => ['required', Rule::in(array_keys(AccountRequirement::TYPES))],
            'player_id' => ['nullable', 'required_if:type,rename_character', 'integer',
                Rule::exists('canary.players', 'id')->where('account_id', $accountId)->where('deletion', 0)],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'due_days' => ['required', 'integer', Rule::in(array_keys(AccountRequirement::DUE_DAYS))],
            'source_ticket_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['player_id.required_if' => 'Escolha o personagem que precisa trocar de nome.'];
    }
}
