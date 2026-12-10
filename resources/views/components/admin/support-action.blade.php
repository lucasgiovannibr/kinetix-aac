@props(['action', 'title', 'description' => null, 'button', 'icon' => null, 'variant' => 'secondary', 'confirm' => null])
{{--
    Ação de suporte da ficha da conta: título, explicação, campos extras (slot), motivo obrigatório e botão.
    O motivo vai no campo `support_reason` e fica no log de auditoria.

    Props:
      action:      URL do POST
      title:       nome da ação
      description: o que acontece (opcional)
      button:      texto do botão
      icon:        ícone do Lucide no botão
      variant:     variante do x-button (padrão secondary)
      confirm:     pergunta de confirmação (data-confirm), opcional

    Exemplo:
      <x-admin.support-action :action="route('admin.players.support.sessions', 1)" title="Encerrar sessões"
          description="Derruba o login no site e no jogo." button="Encerrar" icon="log-out" />
      <x-admin.support-action ... button="Trocar"><x-field name="email" label="Novo e-mail" /></x-admin.support-action>
--}}
<form method="POST" action="{{ $action }}" @if ($confirm) data-confirm="{{ $confirm }}" @endif {{ $attributes->class('flex flex-col gap-2 rounded border border-line p-3') }}>
    @csrf
    <div>
        <p class="text-[13px] font-semibold">{{ $title }}</p>
        @if ($description)<p class="text-[11px] text-muted">{{ $description }}</p>@endif
    </div>
    {{ $slot }}
    <div class="mt-auto flex flex-wrap items-center gap-1.5">
        <x-input name="support_reason" maxlength="255" required placeholder="Motivo (vai para o log)" aria-label="Motivo de {{ $title }}" class="min-w-0 flex-1" />
        <x-button :variant="$variant" size="sm" :icon="$icon">{{ $button }}</x-button>
    </div>
</form>
