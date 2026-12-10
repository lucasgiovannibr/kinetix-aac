<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Casas do jogo (tabela `houses` do Canary) para o painel: lista, resumo e mudança de dono.
 *
 * Mudar de dono segue o caminho do próprio Canary: grava `new_owner` (0 = despejar, id = novo dono, -1 = nada
 * pendente) e o servidor aplica na próxima reinicialização, levando os itens da casa para o depot do dono atual.
 * Isso só acontece com `togglehouseTransferOnRestart = true` no config.lua.
 */
class Houses
{
    /** Filtros da lista: chave => nome. */
    public const FILTERS = [
        '' => 'Todas',
        'rented' => 'Alugadas',
        'free' => 'Livres',
        'auction' => 'Em leilão',
        'pending' => 'Mudança marcada',
        'warnings' => 'Aluguel atrasado',
        'inactive' => 'Dono quase perdendo',
    ];

    /** Colunas que ordenam a lista: chave => coluna. */
    public const SORTS = ['name' => 'houses.name', 'size' => 'houses.size', 'rent' => 'houses.rent', 'paid' => 'houses.paid', 'login' => 'owner.lastlogin'];

    /** Avisa "quase perdendo" quando faltam estes dias para o dono perder a casa por inatividade. */
    public const INACTIVE_WARNING_DAYS = 7;

    public static function db(): Connection
    {
        return DB::connection('canary');
    }

    /**
     * Regras do config.lua que mudam o que a tela mostra (lidas uma vez por requisição).
     *
     * @return array{transferOnRestart: bool, loseAfterDays: int, rentPeriod: string}
     */
    public static function settings(): array
    {
        return once(fn () => [
            'transferOnRestart' => strtolower((string) (CanaryWorld::configValue('togglehouseTransferOnRestart') ?? 'true')) !== 'false',
            'loseAfterDays' => max(0, (int) (CanaryWorld::configValue('houseLoseAfterInactivity') ?? 0)),
            'rentPeriod' => match (strtolower((string) CanaryWorld::configValue('houseRentPeriod'))) {
                'daily' => 'por dia', 'weekly' => 'por semana', 'yearly' => 'por ano', 'never' => 'sem aluguel', default => 'por mês',
            },
        ]);
    }

    /**
     * Números do topo da tela.
     *
     * @return array{total: int, rented: int, free: int, auction: int, pending: int, warnings: int, inactive: ?int}
     */
    public static function summary(): array
    {
        $row = self::db()->table('houses')->selectRaw(
            'COUNT(*) total, SUM(CASE WHEN owner > 0 THEN 1 ELSE 0 END) rented, SUM(CASE WHEN bidder > 0 THEN 1 ELSE 0 END) auction,'
            .' SUM(CASE WHEN new_owner >= 0 THEN 1 ELSE 0 END) pending, SUM(CASE WHEN owner > 0 AND warnings > 0 THEN 1 ELSE 0 END) warnings'
        )->first();

        return [
            'total' => (int) $row->total,
            'rented' => (int) $row->rented,
            'free' => (int) $row->total - (int) $row->rented,
            'auction' => (int) $row->auction,
            'pending' => (int) $row->pending,
            'warnings' => (int) $row->warnings,
            'inactive' => ($limit = self::inactiveSince()) !== null ? self::base()->where('owner.lastlogin', '<', $limit)->count() : null,
        ];
    }

    /**
     * Lista filtrada e ordenada.
     *
     * @param  array{filter: string, town: ?int, search: string, sort: string, dir: string}  $f
     */
    public static function paginate(array $f, int $perPage = 30): LengthAwarePaginator
    {
        $query = self::base()
            ->when($f['town'], fn (Builder $q, int $town) => $q->where('houses.town_id', $town))
            ->when($f['search'] !== '', function (Builder $q) use ($f) {
                $like = '%'.addcslashes($f['search'], '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('houses.name', 'like', $like)->orWhere('owner.name', 'like', $like));
            });

        match ($f['filter']) {
            'rented' => $query->where('houses.owner', '>', 0),
            'free' => $query->where('houses.owner', 0),
            'auction' => $query->where('houses.bidder', '>', 0),
            'pending' => $query->where('houses.new_owner', '>=', 0),
            'warnings' => $query->where('houses.owner', '>', 0)->where('houses.warnings', '>', 0),
            'inactive' => $query->where('owner.lastlogin', '<', self::inactiveSince() ?? 0),
            default => null,
        };

        return $query->orderBy(self::SORTS[$f['sort']] ?? 'houses.name', $f['dir'] === 'desc' ? 'desc' : 'asc')->orderBy('houses.id')
            ->paginate($perPage)->withQueryString()->through(self::decorate(...));
    }

    /** Uma casa com dono, cidade, guilda, quem deu o lance e quem vai receber. */
    public static function find(int $id): ?object
    {
        $house = self::base()->where('houses.id', $id)
            ->leftJoin('guilds', 'guilds.id', '=', 'houses.guildid')
            ->leftJoin('players as next', 'next.id', '=', 'houses.new_owner')
            ->addSelect(['guilds.name as guild_name', 'next.name as new_owner_name', 'next.account_id as new_owner_account'])
            ->first();

        return $house ? self::decorate($house) : null;
    }

    /** Situação da casa para o selo: [texto, variante do <x-badge>]. */
    public static function status(object $house): array
    {
        return match (true) {
            (int) $house->new_owner === 0 => ['Despejo marcado', 'danger'],
            (int) $house->new_owner > 0 => ['Transferência marcada', 'warning'],
            (int) $house->bidder > 0 && (int) $house->owner === 0 => ['Em leilão', 'info'],
            (int) $house->state === 3 => ['Leilão de transferência', 'info'],
            (int) $house->state === 4 => ['Mudança do dono', 'warning'],
            (int) $house->owner > 0 => ['Alugada', 'success'],
            default => ['Livre', 'neutral'],
        };
    }

    /** Dias até o dono perder a casa por inatividade (negativo = já passou, null = regra desligada ou sem dono). */
    public static function daysUntilLost(object $house): ?int
    {
        $days = self::settings()['loseAfterDays'];
        if ($days === 0 || ! $house->owner_lastlogin) {
            return null;
        }

        return $days - intdiv(time() - (int) $house->owner_lastlogin, 86400);
    }

    /**
     * Marca o novo dono para a próxima reinicialização: 0 = despejar, id do personagem = transferir, -1 = desmarcar.
     * Só grava se a casa ainda estiver como a equipe viu (mesmo dono e mesma mudança pendente).
     */
    public static function setNewOwner(object $house, int $newOwner): bool
    {
        return self::db()->table('houses')->where('id', $house->id)->where('owner', $house->owner)->where('new_owner', $house->new_owner)
            ->update(['new_owner' => $newOwner]) === 1;
    }

    /**
     * Personagem que pode receber a casa: existe, não está excluído e não tem outra casa (nem vai receber uma).
     *
     * @return array{0: ?object, 1: ?string} [personagem, erro]
     */
    public static function receiver(string $name, object $house): array
    {
        $player = self::db()->table('players')->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->first(['id', 'name', 'account_id', 'deletion']);
        if (! $player || (int) $player->deletion !== 0) {
            return [null, 'Personagem não encontrado.'];
        }
        if ((int) $player->id === (int) $house->owner) {
            return [null, 'Este personagem já é o dono da casa.'];
        }
        $other = self::db()->table('houses')->where('id', '!=', $house->id)
            ->where(fn (Builder $q) => $q->where('owner', $player->id)->orWhere('new_owner', $player->id))->value('name');
        if ($other) {
            return [null, "{$player->name} já tem (ou vai receber) a casa {$other}."];
        }

        return [$player, null];
    }

    /** Junta à linha o selo de situação (status) e os dias até perder por inatividade (days_until_lost). */
    private static function decorate(object $house): object
    {
        $house->status = self::status($house);
        $house->days_until_lost = self::daysUntilLost($house);

        return $house;
    }

    /** Casa com dono e cidade, para lista e detalhe. */
    private static function base(): Builder
    {
        return self::db()->table('houses')
            ->leftJoin('players as owner', 'owner.id', '=', 'houses.owner')
            ->leftJoin('towns', 'towns.id', '=', 'houses.town_id')
            ->select([
                'houses.*', 'towns.name as town_name', 'owner.name as owner_name', 'owner.account_id as owner_account',
                'owner.level as owner_level', 'owner.vocation as owner_vocation', 'owner.lastlogin as owner_lastlogin',
            ]);
    }

    /** Login mais antigo que ainda não está "quase perdendo" (null = regra de inatividade desligada). */
    private static function inactiveSince(): ?int
    {
        $days = self::settings()['loseAfterDays'];

        return $days > 0 ? time() - max(0, $days - self::INACTIVE_WARNING_DAYS) * 86400 : null;
    }
}
