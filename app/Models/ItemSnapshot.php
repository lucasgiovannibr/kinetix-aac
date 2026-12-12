<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cópia de todos os itens de um personagem num momento. Crie com App\Support\ItemBackup::capture(). */
class ItemSnapshot extends Model
{
    public const REASONS = ['auto' => 'Automática', 'manual' => 'Feita pela equipe', 'restore' => 'Antes de uma devolução'];

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['taken_at' => 'datetime', 'items' => 'integer', 'account_id' => 'integer'];
    }

    /**
     * @param  list<array{place: string, pid: int, sid: int, id: int, count: int, attributes: string}>  $rows
     */
    public static function encode(array $rows): string
    {
        return base64_encode((string) gzcompress((string) json_encode(array_map(
            fn (array $r) => [$r['place'], $r['pid'], $r['sid'], $r['id'], $r['count'], base64_encode($r['attributes'])], $rows,
        ))));
    }

    /**
     * @return list<array{place: string, pid: int, sid: int, id: int, count: int, attributes: string}>
     */
    public function rows(): array
    {
        return array_map(fn (array $r) => [
            'place' => $r[0], 'pid' => $r[1], 'sid' => $r[2], 'id' => $r[3], 'count' => $r[4], 'attributes' => (string) base64_decode($r[5]),
        ], json_decode((string) gzuncompress((string) base64_decode($this->data)), true, flags: JSON_THROW_ON_ERROR));
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
