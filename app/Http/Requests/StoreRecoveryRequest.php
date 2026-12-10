<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pedido de recuperação de conta sem login. Além dos personagens, o visitante precisa dar mais uma prova
 * (mês de criação da conta ou número de um pedido da loja) e um e-mail para contato.
 */
class StoreRecoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'account' => ['required', 'string', 'max:64'],
            'characters' => ['required', 'string', 'max:200'],
            'created' => ['nullable', 'required_without:order_id', 'date_format:Y-m', 'before_or_equal:now'],
            'order_id' => ['nullable', 'integer', 'min:1'],
            'contact_email' => ['required', 'email', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:5000'],
            ...Ticket::attachmentRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'created.required_without' => 'Informe o mês de criação da conta ou o número de um pedido da loja.',
        ];
    }
}
