<?php

namespace App\Http\Controllers;

/** Documentos legais. O texto de cada um fica em resources/legal/{slug}.php (fácil de editar). */
class LegalController extends Controller
{
    /** Ordem da lista em /legal. */
    public const DOCUMENTS = ['rules', 'agreement', 'extended-agreement', 'membership', 'live-partners', 'privacy', 'cookies'];

    public function index()
    {
        $documents = [];
        foreach (self::DOCUMENTS as $slug) {
            $documents[$slug] = self::load($slug);
        }

        return view('legal.index', compact('documents'));
    }

    public function show(string $slug)
    {
        abort_unless(in_array($slug, self::DOCUMENTS, true), 404);

        return view('legal.show', ['slug' => $slug, 'doc' => self::load($slug), 'updated' => config('ot.legal.updated_at')]);
    }

    public static function load(string $slug): array
    {
        $load = static function (string $path, string $server): array {
            return require $path;
        };

        return $load(resource_path("legal/{$slug}.php"), (string) config('ot.name')) + ['intro' => null, 'sections' => [], 'outro' => null];
    }
}
