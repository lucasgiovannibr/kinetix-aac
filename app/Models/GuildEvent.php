<?php

namespace App\Models;

use App\Support\Guilds;
use Illuminate\Database\Eloquent\Model;

/**
 * Evento do registro da guilda (docs/guildas.md, etapa 8). Só o que passa pelo site: o que acontece dentro do jogo
 * (fim de guerra por kills ou por tempo, banco) não entra aqui.
 *
 * `actor` = personagem que fez a ação, `target` = personagem ou guilda afetada, `detail` = rank, limites da guerra etc.
 * Guerras geram dois eventos: o tipo normal na guilda que agiu e o tipo `*_by` na outra guilda.
 */
class GuildEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    /** Tipo => [ícone do Lucide, texto com {actor}, {target} e {detail}]. */
    public const TYPES = [
        'created' => ['flag', '{actor} fundou a guilda.'],
        'invited' => ['mail', '{actor} convidou {target}.'],
        'invite_cancelled' => ['mail-x', '{actor} cancelou o convite de {target}.'],
        'invite_declined' => ['mail-x', '{target} recusou o convite.'],
        'joined' => ['user-plus', '{target} entrou na guilda.'],
        'application_accepted' => ['user-check', '{target} entrou na guilda (candidatura aceita por {actor}).'],
        'application_rejected' => ['user-x', '{actor} recusou a candidatura de {target}.'],
        'applications_opened' => ['door-open', '{actor} abriu as candidaturas.'],
        'applications_closed' => ['door-closed', '{actor} fechou as candidaturas.'],
        'left' => ['log-out', '{target} saiu da guilda.'],
        'kicked' => ['user-minus', '{actor} expulsou {target}.'],
        'rank_changed' => ['arrow-up-down', '{actor} mudou o rank de {target} para {detail}.'],
        'rank_created' => ['plus', '{actor} criou o rank {detail}.'],
        'rank_deleted' => ['trash-2', '{actor} apagou o rank {detail}.'],
        'ranks_renamed' => ['pencil', '{actor} renomeou os ranks.'],
        'profile' => ['file-pen', '{actor} editou o perfil da guilda.'],
        'logo' => ['image', '{actor} trocou o logo.'],
        'logo_removed' => ['image-off', '{actor} removeu o logo.'],
        'moderated' => ['shield-alert', 'A equipe do servidor {detail}.'],
        'leadership' => ['crown', '{actor} passou a liderança para {target}.'],
        'war_declared' => ['swords', '{actor} declarou guerra contra {target} ({detail}).'],
        'war_declared_by' => ['swords', '{target} declarou guerra contra a guilda ({detail}).'],
        'war_accepted' => ['swords', '{actor} aceitou a guerra contra {target}.'],
        'war_accepted_by' => ['swords', '{target} aceitou a guerra. Ela começou.'],
        'war_declined' => ['shield-off', '{actor} recusou a guerra de {target}.'],
        'war_declined_by' => ['shield-off', '{target} recusou a guerra.'],
        'war_cancelled' => ['shield-off', '{actor} cancelou o convite de guerra para {target}.'],
        'war_cancelled_by' => ['shield-off', '{target} cancelou o convite de guerra.'],
        'war_surrendered' => ['flag-off', '{actor} rendeu a guilda na guerra contra {target}.'],
        'war_surrendered_by' => ['trophy', '{target} se rendeu. A guilda venceu a guerra.'],
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** Grava um evento. Sem `$actor`, usa o personagem de maior rank da conta logada na guilda. */
    public static function record(int $guildId, string $type, ?string $target = null, ?string $detail = null, ?string $actor = null): self
    {
        $actor ??= auth()->id() ? Guilds::actorName($guildId, (int) auth()->id()) : null;

        return static::create(['guild_id' => $guildId, 'type' => $type, 'actor' => $actor, 'target' => $target, 'detail' => $detail]);
    }

    public function icon(): string
    {
        return self::TYPES[$this->type][0] ?? 'circle';
    }

    public function text(): string
    {
        return strtr(self::TYPES[$this->type][1] ?? $this->type, [
            '{actor}' => $this->actor ?? 'Alguém',
            '{target}' => (string) $this->target,
            '{detail}' => (string) $this->detail,
        ]);
    }
}
