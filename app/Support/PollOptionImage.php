<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imagem de uma opção de enquete: o arquivo enviado é regravado com GD (descarta qualquer coisa escondida nele),
 * reduzido para caber em 800×800 e salvo como WebP (ou PNG, se o PHP não tiver WebP) no disco local.
 * O nome é aleatório: editar a enquete recria as opções, mas as imagens são reaproveitadas pelo caminho.
 */
class PollOptionImage
{
    public const MAX_SIDE = 800;

    /** Tamanho máximo do upload, em KB. */
    public const MAX_KB = 2048;

    public const DISK = 'local';

    public static function directory(int $pollId): string
    {
        return "poll-options/{$pollId}";
    }

    /** Grava a imagem e devolve o caminho no disco. */
    public static function store(int $pollId, UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new RuntimeException('Imagem inválida.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $webp = function_exists('imagewebp');
        ob_start();
        $webp ? imagewebp($canvas, null, 82) : imagepng($canvas);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        $path = self::directory($pollId).'/'.Str::random(24).($webp ? '.webp' : '.png');
        Storage::disk(self::DISK)->put($path, $bytes);

        return $path;
    }

    /** Copia a imagem de outra enquete (ao duplicar) e devolve o caminho novo. */
    public static function copy(int $pollId, string $path): ?string
    {
        $disk = Storage::disk(self::DISK);
        if (! $disk->exists($path)) {
            return null;
        }
        $target = self::directory($pollId).'/'.Str::random(24).'.'.pathinfo($path, PATHINFO_EXTENSION);
        $disk->copy($path, $target);

        return $target;
    }

    /** @param  iterable<string|null>  $paths */
    public static function delete(iterable $paths): void
    {
        $paths = array_values(array_filter(is_array($paths) ? $paths : iterator_to_array($paths)));
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }

    public static function deleteAll(int $pollId): void
    {
        Storage::disk(self::DISK)->deleteDirectory(self::directory($pollId));
    }
}
