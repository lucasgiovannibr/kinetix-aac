@extends('layouts.admin')

@section('title', 'Parceiros Twitch')

@section('header')
    <x-admin.page-header title="Parceiros Twitch" :crumbs="['Suporte' => null]" description="Streamers que pediram para entrar no programa de parceiros. A mensagem aparece para o streamer na conta dele." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.partners', ['status' => $key])" :active="$status === $key" :count="$counts[$key] ?? 0" :alert="$key === 'pending'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($applications->isEmpty())
            <x-admin.empty icon="twitch">{{ $status === 'pending' ? 'Nenhuma inscrição esperando avaliação.' : 'Nenhuma inscrição nesta situação.' }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Canal</th>
                        <th>Conta</th>
                        <th>Enviada</th>
                        <th>{{ $status === 'pending' ? 'Decisão' : 'Mensagem' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($applications as $app)
                        <tr>
                            <td><a href="https://twitch.tv/{{ $app->channel }}" target="_blank" rel="noopener" class="rt-link font-semibold">{{ $app->channel }}</a></td>
                            <td>
                                @can('players.view')
                                    <a href="{{ route('admin.players.show', $app->account_id) }}" class="rt-link">{{ $accounts[$app->account_id] ?? '#'.$app->account_id }}</a>
                                @else
                                    {{ $accounts[$app->account_id] ?? '#'.$app->account_id }}
                                @endcan
                            </td>
                            <td class="whitespace-nowrap">{{ $app->created_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($status === 'pending')
                                    <form method="POST" action="{{ route('admin.partners.decide', $app) }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <x-input name="note" maxlength="255" placeholder="Mensagem para o streamer (opcional)" aria-label="Mensagem" class="w-60" />
                                        <x-button variant="success" size="sm" name="decision" value="approved" icon="check">Aprovar</x-button>
                                        <x-button variant="danger" size="sm" name="decision" value="rejected" icon="x" data-confirm="Recusar o canal {{ $app->channel }}?">Recusar</x-button>
                                    </form>
                                @else
                                    <span class="text-muted">{{ $app->note ?: '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($applications->hasPages())
            <x-slot:footer><x-pagination :paginator="$applications" label="inscrições" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
