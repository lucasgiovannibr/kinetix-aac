<?php

namespace App\Http\Requests;

use App\Models\Canary\Account;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Abrir um ticket de suporte. O personagem vinculado é da própria conta; numa denúncia, o denunciado
 * (reported_name) é um personagem de outra conta. Cada conta tem um limite de tickets não fechados.
 */
class StoreTicketRequest extends FormRequest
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
        $characters = $this->ownCharacters();

        return [
            'category' => ['required', Rule::in(array_keys(Ticket::CATEGORY_INFO))],
            'character_name' => [$characters ? 'required' : 'nullable', Rule::in($characters)],
            'reported_name' => ['exclude_unless:category,report', 'required', 'string', 'max:30', Rule::notIn($characters),
                Rule::exists('canary.players', 'name')->where('deletion', 0)],
            'violation' => ['exclude_unless:category,report', 'required', Rule::in(array_keys(Ticket::VIOLATIONS))],
            'occurred_at' => ['exclude_unless:category,report', 'required', 'date', 'before_or_equal:now', 'after:-1 year'],
            'location' => ['exclude_unless:category,bug,map', 'required_if:category,map', 'nullable', 'string', 'max:120'],
            'steps' => ['exclude_unless:category,bug,map', 'nullable', 'string', 'max:1000'],
            'shop_order_id' => ['exclude_unless:category,payment', 'nullable', 'integer',
                Rule::exists('shop_orders', 'id')->where('account_id', $this->user()->id)],
            'subject' => ['required', 'string', 'min:4', 'max:78'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            ...Ticket::attachmentRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reported_name.exists' => 'Não existe personagem com esse nome.',
            'reported_name.not_in' => 'Você não pode denunciar um personagem da sua própria conta.',
            'occurred_at.before_or_equal' => 'A data do ocorrido não pode estar no futuro.',
            'occurred_at.after' => 'Só aceitamos denúncias de até 1 ano atrás.',
            'shop_order_id.exists' => 'Escolha um pedido da sua conta.',
        ];
    }

    /**
     * Limite de tickets abertos: com o limite atingido, o jogador acompanha os que já tem.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $max = (int) config('ot.tickets.max_open');
            if ($max > 0 && Ticket::ownedBy($this->user()->id)->notClosed()->count() >= $max) {
                $validator->errors()->add('category', "Você já tem {$max} tickets em andamento. Aguarde a resposta ou feche um deles antes de abrir outro.");
            }
        }];
    }

    /**
     * Campos da categoria que vão para tickets.details (só os preenchidos).
     *
     * @return array<string, string>|null
     */
    public function details(): ?array
    {
        $details = array_filter([
            'violation' => $this->validated('violation'),
            'occurred_at' => $this->validated('occurred_at') ? Carbon::parse($this->validated('occurred_at'))->format('Y-m-d H:i') : null,
            'location' => $this->validated('location'),
            'steps' => $this->validated('steps'),
        ], fn ($value) => $value !== null && $value !== '');

        return $details ?: null;
    }

    /**
     * Nomes dos personagens da conta (não excluídos).
     *
     * @return array<int, string>
     */
    private function ownCharacters(): array
    {
        /** @var Account $account */
        $account = $this->user();

        return $account->players()->where('deletion', 0)->pluck('name')->all();
    }
}
