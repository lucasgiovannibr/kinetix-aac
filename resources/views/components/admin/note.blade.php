@props(['note'])
{{--
    Nota interna da equipe (App\Models\AccountNote): texto, autor, data e se está fixada.
    Botões de ação (fixar, apagar) entram no slot.

    Props:
      note: AccountNote (com author carregado)

    Exemplo:
      <x-admin.note :note="$note" />
      <x-admin.note :note="$note"><x-button size="sm">Fixar</x-button></x-admin.note>
--}}
<div {{ $attributes->class(['rounded border p-2 text-[12px]', 'border-gold bg-parchment' => $note->pinned, 'border-line' => ! $note->pinned]) }}>
    <p class="whitespace-pre-line">{{ $note->body }}</p>
    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px] text-muted">
        @if ($note->pinned)<x-icon name="pin" class="size-3" />@endif
        <span>{{ $note->author?->name ?? 'Equipe' }} · {{ $note->created_at->format('d/m/Y H:i') }}</span>
        @if ($slot->isNotEmpty())<span class="ml-auto flex gap-1">{{ $slot }}</span>@endif
    </div>
</div>
