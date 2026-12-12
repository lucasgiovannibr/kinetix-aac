<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** O que um membro pode fazer, marcado um a um. Gerenciar a equipe fica de fora: é só do cargo de administrador. */
class SaveStaffPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        return (bool) $this->user()?->can(StaffPermission::StaffManage->value)
            && $member->account_id !== $this->user()->id && $member->role !== StaffRole::Admin;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Cargo que estava na tela: se outra pessoa o mudou, as caixas marcadas não valem mais.
            'current_role' => ['required', Rule::in([$this->route('member')->role->value])],
            'permissions' => ['nullable', 'array', $this->requirements(...)],
            'permissions.*' => ['string', 'distinct', Rule::in(array_column(StaffPermission::adjustable(), 'value'))],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['current_role.in' => 'O cargo mudou enquanto você editava. Confira as permissões e salve de novo.'];
    }

    /** @return list<StaffPermission> */
    public function permissions(): array
    {
        return array_map(StaffPermission::from(...), array_values($this->validated('permissions') ?? []));
    }

    private function requirements(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ((array) $value as $name) {
            $permission = is_string($name) ? StaffPermission::tryFrom($name) : null;
            $required = $permission?->requires();
            if ($required && ! in_array($required->value, (array) $value, true)) {
                $fail("\"{$permission->label()}\" precisa também de \"{$required->label()}\".");
            }
        }
    }
}
