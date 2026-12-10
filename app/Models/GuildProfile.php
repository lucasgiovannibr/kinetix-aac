<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Perfil da guilda guardado pelo site: descrição, logo, se aceita candidaturas e a trava da equipe. */
class GuildProfile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['applications_open' => 'boolean', 'locked_at' => 'datetime'];
    }

    /** A equipe travou o perfil desta guilda (líder e vice não editam descrição, mensagem do dia nem logo)? */
    public static function isLocked(int $guildId): bool
    {
        return self::where('guild_id', $guildId)->whereNotNull('locked_at')->exists();
    }

    /** URL do logo (com versão para furar o cache do navegador), ou null para o escudo padrão. */
    public function logoUrl(string $guildName): ?string
    {
        return $this->logo_path ? route('guilds.logo', ['name' => $guildName, 'v' => $this->updated_at?->timestamp]) : null;
    }
}
