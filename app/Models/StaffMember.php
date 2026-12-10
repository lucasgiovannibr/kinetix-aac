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
 *
 * @property StaffRole $role
 * @property list<string>|null $worlds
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
        return ['role' => StaffRole::class, 'worlds' => 'array'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /**
     * O cargo dá esta permissão? Permissão por mundo (ver StaffPermission::isWorldScoped) exige que o mundo
     * esteja na lista do membro; sem mundo informado, só passa quem vale em todos os mundos.
     */
    public function allows(StaffPermission $permission, ?World $world = null): bool
    {
        if (! $this->role->grants($permission)) {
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
