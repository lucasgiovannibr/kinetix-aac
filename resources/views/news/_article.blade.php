{{-- Cartão de uma notícia (ícone da categoria, título e corpo rico) --}}
<div class="bg-[var(--box-inner-bg)] border border-[var(--box-inner-border)] rounded p-3" style="box-shadow:var(--box-inner-shadow)">
    <div class="flex items-center justify-between gap-3 mb-2">
        <div class="flex items-center gap-2">
            <img src="{{ $article->categoryIcon() }}" alt="{{ $article->categoryLabel() }}" class="w-6 h-6 rounded object-cover">
            <h2 class="font-semibold text-xs" style="color:var(--text)"><a class="hover:underline" href="{{ $article->url() }}">{{ $article->title }}</a></h2>
        </div>
    </div>
    <div class="html-content nc-content nc-content news-rich-content text-[var(--text)]">{!! $article->bodyHtml() !!}</div>
    <dialog class="zoom-dialog" aria-label="Imagem ampliada"></dialog>
</div>
