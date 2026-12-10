<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Poll;
use Illuminate\Http\JsonResponse;

/**
 * hints.json da tela de login do client, no formato do arquivo oficial:
 * [{title, richText, displayAfter?, displayUntil?}]. O client sorteia um item.
 * Vem das notícias do tipo `hint`: title, summary, image, published_at e expires_at; a enquete em destaque aberta
 * entra como o primeiro aviso.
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

        // Enquete em destaque aberta: vira um aviso no client até ela terminar.
        if ($poll = Poll::featuredOpen()->first()) {
            $hints->prepend([
                'title' => 'Enquete: '.$poll->title,
                'richText' => '<p>'.e(trim('Vote no site, em '.route('polls.show', $poll).'. '.($poll->rewardLabel() ? 'Recompensa: '.$poll->rewardLabel().'.' : ''))).'</p>',
                'displayAfter' => $poll->starts_at->getTimestamp(),
                'displayUntil' => $poll->ends_at->getTimestamp(),
            ]);
        }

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
