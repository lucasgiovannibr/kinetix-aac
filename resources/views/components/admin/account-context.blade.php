@props(['context', 'href' => null])
{{--
    Contexto da conta para quem atende em outra tela (ticket, denúncia): notas fixadas da equipe e quantas
    advertências, banimentos e congelamentos a conta já teve. Dados de App\Support\AccountHistory::context().

    Props:
      context: array{notes, notesTotal, warnings, bans, freezes}
      href:    link para a ficha da conta (opcional)

    Exemplo:
      <x-admin.account-context :context="$accountContext" :href="route('admin.players.show', $id)" />
--}}
<div {{ $attributes->class('space-y-2') }}>
    <div class="flex flex-wrap gap-1">
        <x-badge :variant="$context['warnings'] ? 'warning' : 'neutral'" soft icon="triangle-alert">{{ $context['warnings'] }} advertência(s)</x-badge>
        <x-badge :variant="$context['bans'] ? 'danger' : 'neutral'" soft icon="gavel">{{ $context['bans'] }} banimento(s)</x-badge>
        @if ($context['freezes'])<x-badge variant="info" soft icon="snowflake">{{ $context['freezes'] }} congelamento(s)</x-badge>@endif
    </div>
    @foreach ($context['notes'] as $note)
        <x-admin.note :note="$note" />
    @endforeach
    @if ($href)
        <a href="{{ $href }}" class="rt-link block text-[11px]">
            {{ $context['notesTotal'] ? $context['notesTotal'].' nota(s) da equipe e histórico completo na ficha' : 'Histórico completo na ficha' }}
        </a>
    @endif
</div>
