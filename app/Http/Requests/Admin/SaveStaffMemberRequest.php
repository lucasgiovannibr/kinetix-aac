<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffMember;
use App\Support\AccountLookup;
use App\Support\Worlds;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dar um cargo a uma conta (account preenchido) ou mudar o cargo/mundos de quem já é da equipe. */
class SaveStaffMemberRequest extends FormRequest
{
    private ?Account $foundAccount = null;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(StaffPermission::StaffManage->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->route('member') === null;

        return [
            'account' => $creating ? ['required', 'string', 'max:255', $this->newMember(...)] : ['prohibited'],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'all_worlds' => ['boolean'],
            'worlds' => ['array', Rule::requiredIf(! $this->boolean('all_worlds'))],
            'worlds.*' => ['string', Rule::in(Worlds::all()->pluck('slug'))],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['worlds.required' => 'Marque pelo menos um mundo, ou deixe "Todos os mundos" marcado.'];
    }

    /** A conta encontrada pelo campo account (só ao adicionar). */
    public function account(): Account
    {
        return $this->foundAccount;
    }

    public function role(): StaffRole
    {
        return StaffRole::from($this->input('role'));
    }

    /** @return list<string>|null null = todos os mundos */
    public function worlds(): ?array
    {
        return $this->boolean('all_worlds') ? null : array_values(array_unique((array) $this->input('worlds')));
    }

    private function newMember(string $attribute, mixed $value, Closure $fail): void
    {
        $this->foundAccount = AccountLookup::find((string) $value);

        if ($this->foundAccount === null) {
            $fail('Conta não encontrada. Use o número, o nome ou o e-mail exatos da conta.');
        } elseif (StaffMember::where('account_id', $this->foundAccount->id)->exists()) {
            $fail("A conta {$this->foundAccount->name} já faz parte da equipe. Edite o cargo dela na lista.");
        }
    }
}
