@extends('layouts.app')

@section('title', 'Candidatura a Tutor')

@section('content')
    <x-panel title="Candidatura a Tutor" icon="graduation-cap">
        <x-status />
        <x-back-link :href="route('support')" class="mb-3">Voltar para o suporte</x-back-link>
        <p class="text-xs">Tutores ajudam os novatos no canal Help, explicam as regras e avisam a equipe sobre problemas. Não têm poder de punir: o trabalho é orientar.</p>
        <x-table variant="info" class="mt-3">
            <tr><th>Personagem</th><td>Level {{ $minLevel }} ou mais</td></tr>
            <tr><th>Conta</th><td>Criada há pelo menos {{ $minDays }} dias, sem punição recente</td></tr>
            <tr><th>Postura</th><td>Paciência, educação e bom português</td></tr>
        </x-table>
    </x-panel>

    @if ($application && $application->status !== 'rejected')
        <x-panel title="Sua candidatura" icon="clipboard-list">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <x-badge :variant="$application->statusVariant()" soft>{{ \App\Models\TutorApplication::STATUSES[$application->status] }}</x-badge>
                <span>{{ $application->character_name }} · enviada em <x-date :value="$application->created_at" format="date" /></span>
            </div>
            @if ($application->note)
                <x-alert type="info" class="mt-3">Mensagem da equipe: {{ $application->note }}</x-alert>
            @elseif ($application->status === 'pending')
                <p class="mt-2 text-[11px] text-muted">A equipe responde por aqui. Não precisa abrir ticket.</p>
            @endif
        </x-panel>
    @else
        <x-panel title="Enviar candidatura" icon="send">
            @if ($application)
                <x-alert type="warning" class="mb-3">Sua candidatura anterior foi recusada{{ $application->note ? ': '.$application->note : '.' }} Você pode enviar de novo.</x-alert>
            @endif
            @if ($characters->isEmpty())
                <x-alert type="info">Você ainda não tem um personagem com level {{ $minLevel }}. Volte quando tiver!</x-alert>
            @else
                <form method="POST" action="{{ route('account.tutor.apply') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <x-form-select name="character_name" label="Personagem" icon="user" mark="required" required :options="$characters->all()" placeholder="Selecione..." />
                        <x-field name="hours_per_week" type="number" label="Horas por semana" icon="clock" mark="required" min="1" max="80" required />
                        <x-field name="languages" label="Idiomas" icon="languages" mark="required" maxlength="100" required placeholder="Português, Espanhol..." />
                    </div>
                    <x-textarea name="experience" label="Experiência" mark="required" rows="4" minlength="30" maxlength="2000" required
                        placeholder="Há quanto tempo joga, se já foi tutor ou moderador em outro jogo..." />
                    <x-textarea name="motivation" label="Por que quer ser tutor?" mark="required" rows="4" minlength="30" maxlength="2000" required />
                    <div class="flex justify-end border-t border-line pt-3">
                        <x-button icon="send">Enviar candidatura</x-button>
                    </div>
                </form>
            @endif
        </x-panel>
    @endif
@endsection
