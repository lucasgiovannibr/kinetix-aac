<?php

namespace App\Http\Requests\Admin;

use App\Models\Canary\Account;
use App\Support\AccountLookup;
use App\Support\CoinLedger;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ajuste manual de coins de uma conta pela equipe. */
class AdjustCoinsRequest extends FormRequest
{
    private ?Account $target = null;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'account' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail) {
                $this->target = AccountLookup::find((string) $value);
                if (! $this->target) {
                    $fail('Nenhuma conta com esse número, nome ou e-mail.');
                }
            }],
            'operation' => ['required', Rule::in(['add', 'remove'])],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'column' => ['required', Rule::in(array_keys(CoinLedger::COLUMNS))],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }

    public function target(): Account
    {
        return $this->target;
    }

    /** Quantidade com sinal: negativa quando é para tirar. */
    public function signedAmount(): int
    {
        return $this->input('operation') === 'remove' ? -(int) $this->input('amount') : (int) $this->input('amount');
    }
}
