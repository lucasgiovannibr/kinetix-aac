@props(['issues', 'byCategory' => false])
{{--
    Props:
    issues: coleção de App\Models\KnownIssue (KnownIssue::visible()->get())
    byCategory: true na criação de ticket: o aviso de uma categoria só aparece com ela marcada (data-show-for)

    Problemas que a equipe já conhece, para o jogador não precisar abrir ticket sobre eles.

    <x-support.known-issues :issues="$knownIssues" />
    <x-support.known-issues :issues="$knownIssues" by-category />
--}}
@if ($issues->isNotEmpty())
    <div {{ $attributes->class(['space-y-2']) }}>
        @foreach ($issues as $issue)
            <x-alert :type="$issue->isResolved() ? 'success' : 'warning'" :icon="$issue->isResolved() ? 'circle-check' : 'triangle-alert'"
                :title="($issue->isResolved() ? 'Resolvido: ' : 'Problema conhecido: ').$issue->title"
                :data-show-for="$byCategory && $issue->category ? $issue->category : null">
                <p class="whitespace-pre-line">{{ $issue->body }}</p>
                <p class="mt-1 text-[10px] opacity-80">
                    @if ($issue->isResolved())
                        Corrigido em {{ $issue->resolved_at->format('d/m/Y H:i') }}.
                    @else
                        A equipe já está cuidando disso: não precisa abrir ticket. Atualizado em {{ $issue->updated_at->format('d/m/Y H:i') }}.
                    @endif
                </p>
            </x-alert>
        @endforeach
    </div>
@endif
