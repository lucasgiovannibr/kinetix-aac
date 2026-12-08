<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\JsonResponse;

/**
 * hints.json da tela de login do client, no formato do arquivo oficial:
 * [{title, richText, displayAfter?, displayUntil?}]. O client sorteia um item.
 * Vem das notícias do tipo `hint`: title, summary, image, published_at e expires_at.
 */
class HintsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $hints = News::published()->where('type', 'hint')->latest('published_at')->limit(200)->get()
            ->reject(fn (News $item) => $item->expires_at?->isPast())
            ->map(fn (News $item) => array_filter([
                'title' => $item->title,
                'richText' => $this->richText($item),
                'displayAfter' => $item->published_at->getTimestamp(),
                'displayUntil' => $item->expires_at?->getTimestamp(),
            ], fn ($value) => $value !== null))
            ->values();

        $response = response()->json($hints);

        // O HTTP do OTClient não lê o corpo sem Content-Length.
        $response->headers->set('Content-Length', (string) strlen($response->getContent()));

        return $response;
    }

    private function richText(News $item): string
    {
        $text = nl2br(e(trim(strip_tags((string) ($item->summary ?: $item->body)))), false);

        return '<table><tbody><tr>'.$this->imageCell((string) $item->image).'<td><p>'.$text.'</p></td></tr></tbody></table>';
    }

    /** Aceita endereço completo ou caminho dentro de public/ (nesse caso informa o tamanho). */
    private function imageCell(string $image): string
    {
        if ($image === '') {
            return '';
        }

        $size = '';
        $url = $image;
        if (! preg_match('#^https?://#i', $image)) {
            $url = url($image);
            // uma imagem ilegível não pode derrubar o arquivo inteiro: segue sem o tamanho
            $info = is_file(public_path($image)) ? @getimagesize(public_path($image)) : false;
            if ($info) {
                $size = ' width="'.$info[0].'" height="'.$info[1].'"';
            }
        }

        return '<td><img src="'.e($url).'"'.$size.'></td>';
    }
}
