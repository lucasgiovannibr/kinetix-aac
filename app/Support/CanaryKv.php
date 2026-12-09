<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Leitura da tabela `kv_store` do Canary.
 *
 * As chaves são texto ("player.12.titles.unlocked.Legend of the Club") e o valor é um ValueWrapper
 * serializado em protobuf (src/protobuf/kv.proto): str_value=1, int_value=2, double_value=3,
 * array_value=4, map_value=5, bool_value=6.
 */
class CanaryKv
{
    /**
     * Todas as chaves que começam com `$prefix`, sem o prefixo, com o valor decodificado.
     *
     * @return array<string, mixed>
     */
    public static function scope(string $prefix): array
    {
        $prefix = rtrim($prefix, '.').'.';
        $rows = DB::connection('canary')->table('kv_store')
            ->where('key_name', 'like', str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $prefix).'%')
            ->get(['key_name', 'value']);

        $out = [];
        foreach ($rows as $row) {
            $out[substr($row->key_name, strlen($prefix))] = self::decode((string) $row->value);
        }

        return $out;
    }

    public static function get(string $key): mixed
    {
        $value = DB::connection('canary')->table('kv_store')->where('key_name', $key)->value('value');

        return $value === null ? null : self::decode((string) $value);
    }

    /** Decodifica um ValueWrapper. Valor inválido vira null. */
    public static function decode(string $bytes): mixed
    {
        $pos = 0;
        $len = strlen($bytes);
        $value = null;
        while ($pos < $len) {
            $tag = self::varint($bytes, $pos);
            $field = $tag >> 3;
            $wire = $tag & 7;
            if ($wire === 0) {
                $raw = self::varint($bytes, $pos);
                $value = match ($field) {
                    // int32 negativo vem como varint de 64 bits: no PHP (int de 64 bits) já fica negativo.
                    6 => $raw !== 0,
                    default => $raw,
                };
            } elseif ($wire === 1) {
                $value = unpack('e', substr($bytes, $pos, 8))[1];
                $pos += 8;
            } elseif ($wire === 2) {
                $size = self::varint($bytes, $pos);
                $chunk = substr($bytes, $pos, $size);
                $pos += $size;
                $value = match ($field) {
                    1 => $chunk,
                    4 => self::array($chunk),
                    5 => self::map($chunk),
                    default => null,
                };
            } else {
                return null;
            }
        }

        return $value;
    }

    /** @return list<mixed> */
    private static function array(string $bytes): array
    {
        $out = [];
        foreach (self::fields($bytes) as [$field, $chunk]) {
            if ($field === 1) {
                $out[] = self::decode($chunk);
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function map(string $bytes): array
    {
        $out = [];
        foreach (self::fields($bytes) as [$field, $item]) {
            if ($field !== 1) {
                continue;
            }
            $key = '';
            $value = null;
            foreach (self::fields($item) as [$f, $chunk]) {
                if ($f === 1) {
                    $key = $chunk;
                } elseif ($f === 2) {
                    $value = self::decode($chunk);
                }
            }
            $out[$key] = $value;
        }

        return $out;
    }

    /**
     * Campos length-delimited de uma mensagem.
     *
     * @return list<array{int, string}>
     */
    private static function fields(string $bytes): array
    {
        $pos = 0;
        $len = strlen($bytes);
        $out = [];
        while ($pos < $len) {
            $tag = self::varint($bytes, $pos);
            if (($tag & 7) !== 2) {
                return $out;
            }
            $size = self::varint($bytes, $pos);
            $out[] = [$tag >> 3, substr($bytes, $pos, $size)];
            $pos += $size;
        }

        return $out;
    }

    private static function varint(string $bytes, int &$pos): int
    {
        $result = 0;
        $shift = 0;
        $len = strlen($bytes);
        while ($pos < $len) {
            $byte = ord($bytes[$pos++]);
            $result |= ($byte & 0x7F) << $shift;
            if ($byte < 0x80) {
                break;
            }
            $shift += 7;
        }

        return $result;
    }
}
