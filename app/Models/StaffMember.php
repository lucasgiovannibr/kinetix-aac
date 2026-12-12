<?php

namespace App\Models;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Support\World;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Membro da equipe no site (cargo + mundos onde ele vale). `worlds` null = todos os mundos.
 * `permissions` guarda só o que é diferente do cargo; mudar o cargo apaga essas exceções.
 *
 * @property StaffRole $role
 * @property list<string>|null $worlds
 * @property array<string, bool>|null $permissions
 */
class StaffMember extends Model
{
    protected $guarded = [];

    /**
     * Sempre o banco do site. Sem isso, a relação Account::staffMember() (o Account é do banco do jogo)
     * herdaria a conexão `canary`.
     */
    public function getConnectionName(): ?string
    {
        return $this->connection ?? config('database.default');
    }

    protected function casts(): array
    {
        return ['role' => StaffRole::class, 'worlds' => 'array', 'permissions' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $member) {
            if ($member->isDirty('role')) {
                $member->permissions = null;
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /** Tem a permissão em algum mundo? Vale o cargo, menos nas exceções desta pessoa. Administrador pode sempre tudo. */
    public function grants(StaffPermission $permission): bool
    {
        if ($this->role === StaffRole::Admin || $permission === StaffPermission::StaffManage) {
            return $this->role->grants($permission);
        }

        return $this->permissions[$permission->value] ?? $this->role->grants($permission);
    }

    /** @return list<StaffPermission> */
    public function grantedPermissions(): array
    {
        return array_values(array_filter(StaffPermission::cases(), $this->grants(...)));
    }

    /**
     * Define o que a pessoa pode, guardando só a diferença para o cargo.
     *
     * @param  list<StaffPermission>  $granted
     */
    public function setPermissions(array $granted): void
    {
        $exceptions = [];
        foreach (StaffPermission::adjustable() as $permission) {
            $allowed = in_array($permission, $granted, true);
            if ($allowed !== $this->role->grants($permission)) {
                $exceptions[$permission->value] = $allowed;
            }
        }
        $this->update(['permissions' => $exceptions ?: null]);
    }

    /**
     * Exceções ao cargo, para exibir e para o log.
     *
     * @return array{extra: list<string>, removed: list<string>}
     */
    public function exceptions(): array
    {
        $exceptions = ['extra' => [], 'removed' => []];
        foreach (StaffPermission::adjustable() as $permission) {
            if (isset($this->permissions[$permission->value])) {
                $exceptions[$this->permissions[$permission->value] ? 'extra' : 'removed'][] = $permission->value;
            }
        }

        return $exceptions;
    }

    /**
     * O membro tem esta permissão aqui? Permissão por mundo (ver StaffPermission::isWorldScoped) exige que o mundo
     * esteja na lista do membro; sem mundo informado, só passa quem vale em todos os mundos.
     */
    public function allows(StaffPermission $permission, ?World $world = null): bool
    {
        if (! $this->grants($permission)) {
            return false;
        }
        if (! $permission->isWorldScoped() || $this->worlds === null) {
            return true;
        }

        return $world !== null && in_array($world->slug, $this->worlds, true);
    }

    /** Os mundos onde o membro atua, para exibir ("Todos" quando não há restrição). */
    public function worldsLabel(): string
    {
        return $this->worlds === null ? 'Todos' : implode(', ', $this->worlds);
    }
}
