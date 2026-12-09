@extends('layouts.app')

@section('title', 'Gerenciar Conta')

@php
    $fmt = fn ($ts) => \Illuminate\Support\Carbon::createFromTimestamp($ts)->locale('pt_BR')->translatedFormat('j \d\e M. \d\e Y, H:i:s');
@endphp

@section('content')
    <x-status />

    {{-- Informações Gerais --}}
    <x-panel title="Informações Gerais" icon="user">
        <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>

        <table class="mng-info">
            <tbody>
                <tr><th><x-icon name="mail" class="w-3 h-3" />Endereço de E-mail</th><td>{{ $account->email }}</td></tr>
                <tr><th><x-icon name="hourglass" class="w-3 h-3" />Criado</th><td>{{ $account->creation ? $fmt($account->creation) : '—' }}</td></tr>
                <tr><th><x-icon name="user" class="w-3 h-3" />Nome da Conta</th><td>{{ $account->name }}</td></tr>
                <tr><th><x-icon name="crown" class="w-3 h-3" />Status da Conta</th>
                    <td>
                        {{ $vip['active'] ? 'Conta VIP' : 'Conta Gratuita' }}
                        @if ($vip['active'] && $vip['ends_at']?->isFuture())<span class="text-[var(--text-muted)]">(até {{ $fmt($vip['ends_at']->timestamp) }})</span>@endif
                    </td>
                </tr>
                <tr><th><x-icon name="coins" class="w-3 h-3" />Coins</th>
                    <td>{{ number_format($account->coins + $account->coins_transferable, 0, ',', '.') }} <span class="text-[10px] text-[var(--text-muted)]">(Incluindo: {{ number_format($account->coins_transferable, 0, ',', '.') }} transferíveis)</span></td>
                </tr>
                <tr><th><x-icon name="award" class="w-3 h-3" />Tournament Coins</th><td>{{ number_format($account->tournament_coins, 0, ',', '.') }}</td></tr>
                <tr><th><x-icon name="sparkles" class="w-3 h-3" />Pontos de Lealdade</th><td>{{ number_format($loyalty, 0, ',', '.') }} <a href="{{ route('vip') }}" class="rt-link text-[10px]">(ver títulos)</a></td></tr>
            </tbody>
        </table>

        <div class="mt-3 border-t border-[var(--box-inner-border)] pt-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon name="award" class="w-3.5 h-3.5" />Badges da Conta</p>
                    <p class="text-[10px] text-[var(--text-muted)]">As seguintes badges da conta são exibidas se outros jogadores procurarem seu personagem.</p>
                </div>
                <x-button variant="secondary" size="sm" icon="settings" :href="route('account.badges')">Editar</x-button>
            </div>
            @if ($badges)
                <div class="mt-2 flex flex-wrap gap-1.5">@foreach ($badges as $id)<span class="bd-chip"><x-icon name="award" class="w-3 h-3" />{{ \App\Support\AccountBadges::BADGES[$id][0] }}</span>@endforeach</div>
            @else
                <p class="mt-1 text-[11px] text-[var(--text-muted)]">Nenhuma badge desbloqueada ainda.</p>
            @endif
        </div>

        <div class="mt-3 border-t border-[var(--box-inner-border)] pt-3">
            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold"><x-icon name="shield-check" class="w-3.5 h-3.5" />Segurança</p>
            <div class="flex flex-wrap gap-1.5">
                <x-button variant="secondary" size="sm" icon="key-round" :href="route('account.password')">Alterar Senha</x-button>
                <x-button variant="secondary" size="sm" icon="mail" :href="route('account.email')">Alterar E-mail</x-button>
                <x-button variant="secondary" size="sm" icon="shield-check" :href="route('account.sessions')">Sessões Ativas</x-button>
                <x-button variant="secondary" size="sm" icon="hourglass" :href="route('account.temp-password')">Senha Temporária</x-button>
                <x-button variant="secondary" size="sm" icon="link" :href="route('account.connections')">Contas Conectadas</x-button>
            </div>
        </div>
    </x-panel>

    {{-- Autenticação de dois fatores --}}
    @php
        $step = session('2fa_step');
        $secret = session('2fa_secret');
    @endphp
    <x-panel title="Autenticação de Dois Fatores" icon="shield-check" id="2fa">
        @error('twofa')<p class="mb-3 rounded border border-[var(--color-danger)] bg-red-50 px-3 py-2 text-center text-xs font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror

        @if ($twofa)
            <div class="mb-3 flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-full border border-[var(--color-success)] bg-[var(--box-inner-bg)] text-[var(--color-success)]"><x-icon :name="$twofa === 'app' ? 'lock' : 'mail'" class="w-4 h-4" /></span>
                <div>
                    <p class="text-xs font-semibold text-[var(--color-success)]">2FA Ativado</p>
                    <p class="text-[10px] text-[var(--text-muted)]">{{ $twofa === 'app' ? 'O login pede o código do aplicativo autenticador.' : 'O login pede um código enviado para '.$account->email.'.' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('account.2fa.disable') }}" class="tf-form">
                @csrf
                <p class="text-xs font-semibold">Desativar 2FA</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input type="password" name="password" required autocomplete="current-password" class="rt-input" placeholder="Senha da conta">
                    <input name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="rt-input text-center tracking-[.3em]" placeholder="{{ $twofa === 'app' ? 'Código do app' : 'Código do e-mail' }}">
                </div>
                <div class="flex justify-center gap-2">
                    @if ($twofa === 'email')<x-button variant="secondary" size="sm" form="tf-disable-request">Enviar código</x-button>@endif
                    <x-button variant="danger" size="sm">Desativar</x-button>
                </div>
            </form>
            @if ($twofa === 'email')<form id="tf-disable-request" method="POST" action="{{ route('account.2fa.disable.request') }}">@csrf</form>@endif

        @elseif ($step === 'app_key')
            @if ($hasRecoveryKey)
                <form method="POST" action="{{ route('account.2fa.app.key') }}" class="text-center" data-rk-form>
                    @csrf
                    <p class="mb-4 text-left text-xs">Digite sua Recovery Key para configurar a autenticação de dois fatores.</p>
                    <div class="mb-5 flex items-center justify-center gap-2 sm:gap-3">
                        @for ($i = 0; $i < 4; $i++)
                            @if ($i)<span class="text-[var(--text-muted)]">-</span>@endif
                            <input name="key[]" maxlength="5" required autocomplete="off" @if (! $i) autofocus @endif class="tf-box" placeholder="XXXXX" aria-label="Parte {{ $i + 1 }} da Recovery Key">
                        @endfor
                    </div>
                    <div class="flex justify-center gap-2">
                        <x-button variant="secondary" form="tf-cancel">Cancelar</x-button>
                        <x-button disabled data-rk-submit>Continuar</x-button>
                    </div>
                </form>
            @else
                <div class="py-2 text-center text-xs">
                    <p class="mb-3">Para usar um aplicativo autenticador, a conta precisa de uma Recovery Key. É com ela que você recupera a conta se perder o celular.</p>
                    <div class="flex justify-center gap-2">
                        <x-button variant="secondary" form="tf-cancel">Cancelar</x-button>
                        <x-button :href="route('account.recovery-key')">Comprar Recovery Key</x-button>
                    </div>
                </div>
            @endif

        @elseif ($step === 'app_qr' && $secret)
            <form method="POST" action="{{ route('account.2fa.app.confirm') }}" class="tf-form text-center">
                @csrf
                @php $otpUri = \App\Support\Totp::uri($secret, $account->name, config('ot.name')); @endphp
                <p class="text-xs">1. No aplicativo autenticador (Google Authenticator, Authy, Microsoft Authenticator), escaneie o QR code:</p>
                <div class="tf-qr" data-qr="{{ $otpUri }}" role="img" aria-label="QR code para o aplicativo autenticador"></div>
                <p class="text-[11px] text-[var(--text-muted)]">Não consegue escanear? Escolha <strong>digitar a chave</strong> no aplicativo, ou no celular <a href="{{ $otpUri }}" class="rt-link">abra direto no aplicativo</a>.</p>
                <p class="rk-key !text-base">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
                <p class="text-xs">2. Digite o código de 6 dígitos que o aplicativo mostrar:</p>
                <input name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" autofocus class="tf-box !w-40 tracking-[.3em]" placeholder="000000">
                <div class="flex justify-center gap-2">
                    <x-button variant="secondary" form="tf-cancel">Cancelar</x-button>
                    <x-button>Ativar</x-button>
                </div>
            </form>

        @elseif ($step === 'email_intro' || $step === 'email_code')
            <div class="text-center">
                <x-icon name="mail" class="mx-auto mb-2 w-9 h-9 text-[#c8a24a]" />
                <p class="text-sm font-semibold">Ativar 2FA por E-mail</p>
                @if ($step === 'email_intro')
                    <p class="mx-auto mt-1 max-w-lg text-xs text-[var(--text-muted)]">Ative a autenticação por código de e-mail para sua conta! Como primeiro passo, clique em "Solicitar" para receber um código de verificação por e-mail.</p>
                    <form method="POST" action="{{ route('account.2fa.email.request') }}" class="mt-4 flex justify-center gap-2">
                        @csrf
                        <x-button variant="secondary" form="tf-cancel">Cancelar</x-button>
                        <x-button>Solicitar</x-button>
                    </form>
                @else
                    <p class="mx-auto mt-1 max-w-lg text-xs text-[var(--text-muted)]">Digite o código de 6 dígitos que enviamos para <strong>{{ $account->email }}</strong>. Ele vale por 10 minutos.</p>
                    <form method="POST" action="{{ route('account.2fa.email.confirm') }}" class="mt-3 space-y-3">
                        @csrf
                        <input name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" autofocus class="tf-box !w-40 tracking-[.3em]" placeholder="000000">
                        <div class="flex justify-center gap-2">
                            <x-button variant="secondary" form="tf-cancel">Cancelar</x-button>
                            <x-button variant="secondary" form="tf-resend">Reenviar</x-button>
                            <x-button>Ativar</x-button>
                        </div>
                    </form>
                    <form id="tf-resend" method="POST" action="{{ route('account.2fa.email.request') }}">@csrf</form>
                @endif
            </div>

        @else
            <div class="mb-3 flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-full border border-[var(--box-inner-border)] bg-[var(--box-inner-bg)]"><x-icon name="shield-check" class="w-4 h-4" /></span>
                <div>
                    <p class="text-xs font-semibold">2FA Desativado</p>
                    <p class="text-[10px] text-[var(--text-muted)]">Adicione uma camada extra de segurança à sua conta.</p>
                </div>
            </div>
            <div class="space-y-2">
                @foreach ([['app', 'lock', 'Aplicativo Autenticador', 'Use apps como Google Authenticator ou Authy'], ['email', 'mail', 'Autenticação por E-mail', 'Receba um código por e-mail ao fazer login']] as [$method, $ico, $title, $desc])
                    <form method="POST" action="{{ route('account.2fa.start') }}" class="mng-row">
                        @csrf
                        <input type="hidden" name="method" value="{{ $method }}">
                        <x-icon :name="$ico" class="w-4 h-4 shrink-0 text-[var(--color-primary-dark)]" />
                        <div class="flex-1"><p class="text-xs font-semibold">{{ $title }}</p><p class="text-[10px] text-[var(--text-muted)]">{{ $desc }}</p></div>
                        <x-button size="sm" class="w-[64px]">Ativar</x-button>
                    </form>
                @endforeach
            </div>
        @endif
        <form id="tf-cancel" method="POST" action="{{ route('account.2fa.cancel') }}">@csrf</form>
    </x-panel>

    {{-- Informações pessoais --}}
    @php
        $nextEdit = \App\Http\Controllers\AccountProfileController::nextEdit($profile);
        $editing = $errors->has('full_name') || $errors->has('country') || $errors->has('phone') || ! $profile;
    @endphp
    <x-panel title="Informações Pessoais" icon="home" id="perfil">
        <x-slot:actions>
            <button type="button" class="pi-toggle" data-collapse="#perfil-body" aria-expanded="true" aria-label="Recolher"><x-icon name="chevron-down" class="w-4 h-4 rotate-180" /></button>
        </x-slot:actions>
        <div id="perfil-body">
            @error('profile')<p class="mb-2 text-center text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            @if (! $editing)
                <table class="mng-info">
                    <tbody>
                        <tr><th><x-icon name="user" class="w-3 h-3" />Nome Completo</th><td>{{ $profile->full_name }}</td></tr>
                        <tr><th><x-icon name="globe" class="w-3 h-3" />País</th><td>{{ $profile->country }}</td></tr>
                        <tr><th><x-icon name="phone" class="w-3 h-3" />Telefone</th><td>{{ $profile->phone ?: '—' }}</td></tr>
                    </tbody>
                </table>
                @if ($nextEdit)
                    <x-alert type="info" icon="info" class="mt-3">Você pode editar suas informações a cada 30 dias. Próxima edição disponível em {{ $nextEdit->format('d/m/Y') }}.</x-alert>
                @else
                    <details class="mt-3">
                        <x-button as="summary" variant="secondary" size="sm" class="list-none">Editar</x-button>
                        @include('account._profile-form')
                    </details>
                @endif
            @else
                <p class="mb-2 text-xs">Preencha seus dados. Eles só aparecem para você e ajudam a equipe a confirmar que a conta é sua em um atendimento.</p>
                @include('account._profile-form')
            @endif
        </div>
    </x-panel>

    {{-- Produtos disponíveis --}}
    <x-panel title="Produtos Disponíveis" icon="ticket">
        <div class="space-y-2">
            @foreach ([
                ['crown', 'Minhas Assinaturas', 'Veja o status da sua assinatura VIP e gerencie ou cancele.', 'Gerenciar', route('account.subscriptions')],
                ['key-round', 'Serviços Extras', 'Solicite uma Recovery Key se precisar de uma nova.', 'Comprar Recovery Key', route('account.recovery-key')],
                ['ticket', 'Usar Game Code', 'Resgate um código de jogo por dias VIP ou Coins.', 'Resgatar Código', route('account.game-code')],
            ] as [$ico, $title, $desc, $btn, $href])
                <div class="mng-row">
                    <div class="flex-1">
                        <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon :name="$ico" class="w-3.5 h-3.5" />{{ $title }}</p>
                        <p class="text-[10px] text-[var(--text-muted)]">{{ $desc }}</p>
                    </div>
                    <x-button size="sm" :href="$href" :disabled="$href === '#'" :title="$href === '#' ? 'Em breve' : null" class="w-[132px]">{{ $btn }}</x-button>
                </div>
            @endforeach
        </div>
    </x-panel>

    {{-- Histórico --}}
    <x-panel title="Histórico" icon="hourglass">
        <div class="space-y-2">
            @foreach ([['Histórico de Pagamentos', 'Contém todos os dados históricos de seus pagamentos.'], ['Histórico da Loja', 'Contém todos os dados históricos sobre suas compras, incluindo Coins e VIP.']] as [$title, $desc])
                <div class="mng-row">
                    <div class="flex-1"><p class="text-xs font-semibold">{{ $title }}</p><p class="text-[10px] text-[var(--text-muted)]">{{ $desc }}</p></div>
                    <x-button size="sm" href="{{ route('shop') }}#historico" class="w-[96px]">Ver Histórico</x-button>
                </div>
            @endforeach
        </div>
    </x-panel>

    {{-- Histórico de punições (account_bans / account_ban_history do Canary) --}}
    <x-panel title="Histórico de Punições" icon="file-warning">
        @if ($punishments->isEmpty())
            <div class="py-4 text-center text-xs text-[var(--text-muted)]">
                <svg viewBox="0 0 24 24" class="mx-auto mb-2 w-7 h-7 text-[var(--color-success)]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                Sua conta não possui punições registradas.
            </div>
        @else
            <table class="rt-table rt-table-striped">
                <thead><tr><th>Motivo</th><th>Aplicada em</th><th>Termina em</th><th class="text-right">Situação</th></tr></thead>
                <tbody>
                    @foreach ($punishments as $p)
                        <tr>
                            <td>{{ $p->reason }}</td>
                            <td>{{ $fmt($p->banned_at) }}</td>
                            <td>{{ $p->ends_at > 0 ? $fmt($p->ends_at) : 'Permanente' }}</td>
                            <td class="text-right font-semibold {{ $p->active ? 'text-[var(--color-danger)]' : 'text-[var(--text-muted)]' }}">{{ $p->active ? 'Ativa' : 'Encerrada' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-panel>

    {{-- Exclusão de conta --}}
    <x-panel title="Exclusão de Conta" icon="user">
        <div class="mng-row">
            <div class="flex-1">
                <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon name="file-warning" class="w-3.5 h-3.5 text-[var(--color-danger)]" />Excluir Conta</p>
                <p class="text-[10px] text-[var(--text-muted)]">
                    @if ($deletion)<span class="font-semibold text-[var(--color-danger)]">Exclusão agendada para {{ $deletion->delete_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}.</span>@else Exclua permanentemente sua conta e todos os dados associados.@endif
                </p>
            </div>
            <x-button variant="danger" size="sm" :href="route('account.terminate')" class="w-[132px]">{{ $deletion ? 'Ver Exclusão' : 'Solicitar Exclusão' }}</x-button>
        </div>
    </x-panel>
@endsection
