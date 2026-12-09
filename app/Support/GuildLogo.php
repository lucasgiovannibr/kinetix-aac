<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Logo de guilda: a imagem enviada vira um PNG de 64×64 (proporção mantida, fundo transparente) no disco local.
 * Imagem menor é ampliada sem suavizar (pixel art continua nítida); maior é reduzida com suavização.
 * Regravar com GD descarta qualquer coisa escondida no arquivo original. GIF animado vira imagem parada.
 */
class GuildLogo
{
    public const SIZE = 64;

    /** Tamanho máximo do upload, em KB. */
    public const MAX_KB = 100;

    public const DISK = 'local';

    public static function path(int $guildId): string
    {
        return "guild-logos/{$guildId}.png";
    }

    /** Grava o logo e devolve o caminho no disco. */
    public static function store(int $guildId, UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new RuntimeException('Imagem inválida.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(self::SIZE / $width, self::SIZE / $height);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagealphablending($canvas, true);
        $copy = $scale > 1 ? imagecopyresized(...) : imagecopyresampled(...);
        $copy($canvas, $source, intdiv(self::SIZE - $newWidth, 2), intdiv(self::SIZE - $newHeight, 2), 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        Storage::disk(self::DISK)->put(self::path($guildId), $png);

        return self::path($guildId);
    }

    public static function delete(int $guildId): void
    {
        Storage::disk(self::DISK)->delete(self::path($guildId));
    }
}
