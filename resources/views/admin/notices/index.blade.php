@extends('layouts.admin')

@section('title', 'Avisos do site')

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
    $stateBadges = ['active' => ['No ar', 'success'], 'scheduled' => ['Agendado', 'info'], 'ended' => ['Encerrado', 'neutral']];
    $durations = ['1 hora' => 1 / 24, '6 horas' => 0.25, '1 dia' => 1, '3 dias' => 3, '7 dias' => 7];
@endphp

@section('header')
    <x-admin.page-header title="Avisos do site" :crumbs="['Conteúdo' => null]"
        description="Faixa no topo de todas as páginas do site: manutenção, evento, problema no servidor. Agende o início e o fim; sem fim, fica até alguém encerrar." />
@endsection

@section('content')
    <x-admin.card :title="$editing ? 'Editar aviso' : 'Novo aviso'" :icon="$editing ? 'pencil' : 'plus'">
        <form method="POST" action="{{ $editing ? route('admin.notices.update', $editing) : route('admin.notices.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-textarea name="message" label="Mensagem" mark="required" rows="2" minlength="5" maxlength="300" required
                placeholder="Ex.: Manutenção hoje às 6h. O servidor volta por volta das 7h." :value="old('message', $editing?->message)" />

            <div>
                <x-form.label mark="required">Tipo</x-form.label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($types as $value => $label)
                        <x-radio name="type" :value="$value" :checked="old('type', $editing?->type ?? 'info') === $value">{{ $label }}</x-radio>
                    @endforeach
                </div>
                <x-form.error name="type" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="link_url" label="Link" icon="link" mark="optional" maxlength="255" :value="old('link_url', $editing?->link_url)"
                    placeholder="/news/12 ou https://discord.gg/..." hint="Página do site (começando com /) ou endereço completo." />
                <x-field name="link_label" label="Texto do link" mark="optional" maxlength="40" :value="old('link_label', $editing?->link_label)"
                    placeholder="Saiba mais" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="starts_at" type="datetime-local" label="Início" mark="optional" :value="old('starts_at', $local($editing?->starts_at))"
                    hint="Vazio = agora." />
                <div>
                    <x-field name="ends_at" type="datetime-local" label="Fim" mark="optional" :value="old('ends_at', $local($editing?->ends_at))"
                        hint="Vazio = fica até alguém encerrar." />
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        @foreach ($durations as $label => $days)
                            <button type="button" class="rt-admin-chip" data-date-add="{{ $days }}" data-date-from="starts_at" data-date-to="ends_at" data-date-now="{{ $local(now()) }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <x-checkbox name="dismissible" unchecked="0" :checked="old('dismissible', $editing?->dismissible ?? true)" hint="Desmarque para avisos que todos precisam ver (ex.: manutenção começando).">
                O jogador pode fechar o aviso
            </x-checkbox>

            <div class="flex justify-end gap-2">
                @if ($editing)
                    <x-button variant="secondary" size="sm" :href="route('admin.notices')">Cancelar</x-button>
                @endif
                <x-button size="sm" :icon="$editing ? 'save' : 'megaphone'">{{ $editing ? 'Salvar' : 'Publicar' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="No ar e agendados" icon="megaphone" flush>
        @if ($current->isEmpty())
            <x-admin.empty icon="megaphone">Nenhum aviso no ar nem agendado.</x-admin.empty>
        @else
            <ul class="divide-y divide-line">
                @foreach ($current as $notice)
                    <li class="space-y-2 p-3">
                        <x-site-notice :notice="$notice->toDisplay()" preview />
                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-muted">
                            <x-badge :variant="$stateBadges[$notice->state()][1]" soft>{{ $stateBadges[$notice->state()][0] }}</x-badge>
                            <span>
                                <x-date :value="$notice->starts_at" /> →
                                @if ($notice->ends_at)
                                    <x-date :value="$notice->ends_at" />
                                @else
                                    sem fim
                                @endif
                            </span>
                            @unless ($notice->dismissible)<span>· não dá para fechar</span>@endunless
                            <span>· {{ $notice->author?->name ?? 'equipe' }}</span>
                            <span class="ml-auto flex flex-wrap gap-1.5">
                                <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.notices', ['edit' => $notice->id])">Editar</x-button>
                                <form method="POST" action="{{ route('admin.notices.end', $notice) }}" data-confirm="Tirar este aviso do site agora?">
                                    @csrf
                                    <x-button variant="secondary" size="sm" icon="square">Encerrar</x-button>
                                </form>
                                <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}" data-confirm="Excluir este aviso? Ele some também do histórico.">
                                    @csrf @method('DELETE')
                                    <x-button variant="danger" size="sm" icon="trash-2" aria-label="Excluir" data-tooltip="Excluir" />
                                </form>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    @if ($ended->isNotEmpty())
        <x-admin.card title="Encerrados" icon="history" flush>
            <x-table scroll>
                <thead><tr><th>Aviso</th><th>Tipo</th><th>No ar</th><th>Por</th><th><span class="sr-only">Ações</span></th></tr></thead>
                <tbody>
                    @foreach ($ended as $notice)
                        <tr>
                            <td class="max-w-md whitespace-normal">{{ $notice->message }}</td>
                            <td>{{ $notice->typeLabel() }}</td>
                            <td class="whitespace-nowrap text-[11px]"><x-date :value="$notice->starts_at" /> → <x-date :value="$notice->ends_at" /></td>
                            <td>{{ $notice->author?->name ?? '—' }}</td>
                            <td class="text-right">
                                <x-button variant="secondary" size="sm" icon="copy" :href="route('admin.notices', ['edit' => $notice->id])" data-tooltip="Editar e reagendar">Reusar</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif
@endsection
