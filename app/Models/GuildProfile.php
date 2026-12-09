<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Perfil da guilda guardado pelo site: descrição, logo e se aceita candidaturas. */
class GuildProfile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['applications_open' => 'boolean'];
    }

    /** URL do logo (com versão para furar o cache do navegador), ou null para o escudo padrão. */
    public function logoUrl(string $guildName): ?string
    {
        return $this->logo_path ? route('guilds.logo', ['name' => $guildName, 'v' => $this->updated_at?->timestamp]) : null;
    }
}
