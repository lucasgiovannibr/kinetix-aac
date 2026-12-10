@extends('layouts.app')

@section('title', 'Gerenciar Conta')

@php
    $fmt = fn ($ts) => \Illuminate\Support\Carbon::createFromTimestamp($ts)->locale('pt_BR')->translatedFormat('j \d\e M. \d\e Y, H:i:s');
@endphp

@section('content')
    {{-- Informações Gerais --}}
    <x-panel title="Informações Gerais" icon="user">
        <x-status />
        <x-account.freeze-notice :freeze="$accountFreeze" />
        <x-account.requirements-notice :requirements="$pendingRequirements" />
        <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>

        <x-table variant="info">
            <tbody>
                <tr><th><x-icon name="mail" class="w-3 h-3" />Endereço de E-mail</th>
                    <td class="flex items-center justify-between gap-2">{{ $account->email }}<a href="{{ route('account.email') }}" class="text-muted hover:text-link" title="Alterar E-mail" aria-label="Alterar E-mail"><x-icon name="square-pen" class="w-3.5 h-3.5" /></a></td>
                </tr>
                <tr><th><x-icon name="user" class="w-3 h-3" />Nome da Conta</th><td>{{ $account->name }}</td></tr>
                <tr><th><x-icon name="cake" class="w-3 h-3" />Data de Nascimento</th><td>{{ $birthDate ?? '—' }}</td></tr>
                <tr><th><x-icon name="calendar" class="w-3 h-3" />Criado</th><td>{{ $account->creation ? $fmt($account->creation) : '—' }}</td></tr>
                <tr><th><x-icon name="clock" class="w-3 h-3" />Último Login (Website)</th><td>{{ $lastWebLogin ? $fmt(\Illuminate\Support\Carbon::parse($lastWebLogin)->timestamp) : '—' }}</td></tr>
                <tr><th><x-icon name="crown" class="w-3 h-3" />Status da Conta</th>
                    <td>
                        {{ $vip['active'] ? 'Conta VIP' : 'Conta Gratuita' }}
                        @if ($vip['active'] && $vip['ends_at']?->isFuture())<span class="text-muted">(até {{ $fmt($vip['ends_at']->timestamp) }})</span>@endif
                    </td>
                </tr>
                <tr><th><x-icon name="coins" class="w-3 h-3" />Coins</th>
                    <td class="inline-flex flex-wrap items-center gap-1">
                        <strong class="text-coin"><x-number :value="$account->totalCoins()" /></strong><x-coin :transferable="false" />
                        <span class="text-[10px] text-muted">(Incluindo: <strong class="text-purple"><x-number :value="$account->coins_transferable" /></strong> <x-coin /> transferíveis)</span>
                    </td>
                </tr>
                <tr><th><x-icon name="star" class="w-3 h-3" />Pontos de Lealdade</th><td><strong class="text-coin"><x-number :value="$loyalty" /></strong></td></tr>
                <tr><th><x-coin cosmetic class="mr-1.5" />Cosmetic Tokens</th>
                    <td>
                        <span class="inline-flex items-center gap-1"><strong class="text-purple"><x-number :value="$cosmeticTokens" /></strong><x-coin cosmetic /></span>
                        <span class="block text-[10px] text-muted">Os tokens pertencem a cada personagem e são obtidos no Reward Calendar.</span>
                    </td>
                </tr>
            </tbody>
        </x-table>

        <div class="mt-3 border-t border-line pt-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon name="star" class="w-3.5 h-3.5" />Badges da Conta</p>
                    <p class="text-[10px] text-muted">As seguintes badges da conta são exibidas se outros jogadores procurarem seu personagem.</p>
                </div>
                <x-button variant="secondary" size="sm" icon="square-pen" :href="route('account.badges')">Editar</x-button>
            </div>
            @if ($badges)
                <div class="mt-2 flex flex-wrap gap-1.5">@foreach ($badges as $id)<x-badge variant="gold" soft pill icon="award">{{ \App\Support\AccountBadges::BADGES[$id][0] }}</x-badge>@endforeach</div>
            @else
                <p class="mt-1 text-[11px] text-muted">Nenhuma badge desbloqueada ainda.</p>
            @endif
        </div>

        <div class="mt-3 border-t border-line pt-3">
            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold"><x-icon name="shield" class="w-3.5 h-3.5" />Segurança</p>
            <div class="flex flex-wrap gap-1.5">
                <x-button variant="secondary" size="sm" icon="key-round" :href="route('account.password')">Alterar Senha</x-button>
                <x-button variant="secondary" size="sm" icon="clock" :href="route('account.temp-password')">Senha Temporária</x-button>
                <x-button variant="secondary" size="sm" icon="mail" :href="route('account.email')">Alterar E-mail</x-button>
                <x-button variant="secondary" size="sm" icon="shield" :href="route('account.sessions')">Sessões Ativas</x-button>
                <x-button variant="secondary" size="sm" icon="link" :href="route('account.connections')">Contas Conectadas</x-button>
            </div>
        </div>
    </x-panel>

    {{-- Autenticação de dois fatores --}}
    @php
        $step = session('2fa_step');
        $secret = session('2fa_secret');
    @endphp
    <x-panel title="Autenticação de Dois Fatores" icon="shield" id="2fa">
        <x-alert error="twofa" class="mb-3 text-center" />
        @if (! $twofa && ($step === 'app_key' || ($step === 'app_qr' && $secret)))
            <x-steps :steps="['Recovery Key', 'Escanear o QR code', '2FA ativo']" :current="$step === 'app_key' ? 1 : 2" label="Etapas para ativar o 2FA" class="mx-auto mb-4 max-w-md" />
        @endif

        @if ($twofa)
            <div class="mb-3 flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-full border border-success bg-surface text-success"><x-icon :name="$twofa === 'app' ? 'lock' : 'mail'" class="w-4 h-4" /></span>
                <div>
                    <p class="text-xs font-semibold text-success">2FA Ativado</p>
                    <p class="text-[10px] text-muted">{{ $twofa === 'app' ? 'O login pede o código do aplicativo autenticador.' : 'O login pede um código enviado para '.$account->email.'.' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('account.2fa.disable') }}" class="tf-form">
                @csrf
                <p class="text-xs font-semibold">Desativar 2FA</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <x-field name="password" id="tf-disable-password" type="password" required autocomplete="current-password" placeholder="Senha da conta" aria-label="Senha da conta" />
                    <x-field name="code" id="tf-disable-code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="text-center tracking-[.3em]" :placeholder="$twofa === 'app' ? 'Código do app' : 'Código do e-mail'" :aria-label="$twofa === 'app' ? 'Código do app' : 'Código do e-mail'" />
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
                            @if ($i)<span class="text-muted">-</span>@endif
                            <x-code-input name="key[]" :digits="false" maxlength="5" :autofocus="! $i" placeholder="XXXXX" aria-label="Parte {{ $i + 1 }} da Recovery Key" />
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
                <p class="text-[11px] text-muted">Não consegue escanear? Escolha <strong>digitar a chave</strong> no aplicativo, ou no celular <a href="{{ $otpUri }}" class="rt-link">abra direto no aplicativo</a>.</p>
                <p class="rk-key rk-key-sm">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
                <p class="text-xs">2. Digite o código de 6 dígitos que o aplicativo mostrar:</p>
                <x-code-input autofocus />
                <div class="flex justify-center gap-2">
                    <x-button variant="secondary" form="tf-cancel">Cancelar</x-button>
                    <x-button>Ativar</x-button>
                </div>
            </form>

        @elseif ($step === 'email_intro' || $step === 'email_code')
            <div class="text-center">
                <x-icon name="mail" class="mx-auto mb-2 w-9 h-9 text-gold" />
                <p class="text-sm font-semibold">Ativar 2FA por E-mail</p>
                @if ($step === 'email_intro')
                    <p class="mx-auto mt-1 max-w-lg text-xs text-muted">Ative a autenticação por código de e-mail para sua conta! Como primeiro passo, clique em "Solicitar" para receber um código de verificação por e-mail.</p>
                    <form method="POST" action="{{ route('account.2fa.email.request') }}" class="mt-4 flex justify-center gap-2">
                        @csrf
                        <x-button variant="secondary" form="tf-cancel">Cancelar</x-button>
                        <x-button>Solicitar</x-button>
                    </form>
                @else
                    <p class="mx-auto mt-1 max-w-lg text-xs text-muted">Digite o código de 6 dígitos que enviamos para <strong>{{ $account->email }}</strong>. Ele vale por 10 minutos.</p>
                    <form method="POST" action="{{ route('account.2fa.email.confirm') }}" class="mt-3 space-y-3">
                        @csrf
                        <x-code-input autofocus />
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
                <span class="grid size-10 place-items-center rounded-full bg-surface"><x-icon name="shield" class="w-5 h-5" /></span>
                <div>
                    <p class="text-xs font-semibold">2FA Desativado</p>
                    <p class="text-[10px] text-muted">Adicione uma camada extra de segurança à sua conta.</p>
                </div>
            </div>
            <div class="space-y-2 border-t border-line pt-3">
                @foreach ([['app', 'smartphone', 'Aplicativo Autenticador', 'Use apps como Google Authenticator ou Authy'], ['email', 'mail', 'Autenticação por E-mail', 'Receba um código por e-mail ao fazer login']] as [$method, $ico, $title, $desc])
                    <form method="POST" action="{{ route('account.2fa.start') }}" class="mng-row">
                        @csrf
                        <input type="hidden" name="method" value="{{ $method }}">
                        <x-icon :name="$ico" class="w-5 h-5 shrink-0 text-goldenrod" />
                        <div class="flex-1"><p class="text-xs font-semibold">{{ $title }}</p><p class="text-[10px] text-muted">{{ $desc }}</p></div>
                        <x-button size="sm" class="w-[64px]">Ativar</x-button>
                    </form>
                @endforeach
            </div>
        @endif
        <form id="tf-cancel" method="POST" action="{{ route('account.2fa.cancel') }}">@csrf</form>
    </x-panel>

    {{-- Informações pessoais --}}
    @php
        $editing = $errors->hasAny(['full_name', 'country', 'phone', 'birth_date']) || ! $profile;
    @endphp
    <x-panel title="Informações Pessoais" icon="home" id="perfil">
        <x-slot:actions>
            <button type="button" class="pi-toggle" data-collapse="#perfil-body" aria-expanded="true" aria-label="Recolher"><x-icon name="chevron-down" class="w-4 h-4 rotate-180" /></button>
        </x-slot:actions>
        <div id="perfil-body">
            <x-form.error name="profile" class="mb-2 text-center" />
            @if (! $editing)
                <x-table variant="info">
                    <tbody>
                        <tr><th><x-icon name="user" class="w-3 h-3" />Nome Completo</th><td>{{ $profile->full_name }}</td></tr>
                        <tr><th><x-icon name="globe" class="w-3 h-3" />País</th><td>{{ $profile->country }}</td></tr>
                        <tr><th><x-icon name="phone" class="w-3 h-3" />Telefone</th><td>{{ $profile->phone ?: '—' }}</td></tr>
                        <tr><th><x-icon name="cake" class="w-3 h-3" />Data de Nascimento</th><td>{{ $birthDate ?? '—' }}</td></tr>
                    </tbody>
                </x-table>
                @if ($nextEdit)
                    <x-alert type="info" icon="info" class="mt-3">Você pode editar suas informações a cada 30 dias. Próxima edição disponível em <x-date :value="$nextEdit" format="date" />.</x-alert>
                @else
                    <details class="mt-3">
                        <x-button as="summary" variant="secondary" size="sm" class="list-none">Editar</x-button>
                        <x-account.profile-form :profile="$profile" />
                    </details>
                @endif
            @else
                <p class="mb-2 text-xs">Preencha seus dados. Eles só aparecem para você e ajudam a equipe a confirmar que a conta é sua em um atendimento.</p>
                <x-account.profile-form :profile="$profile" />
            @endif
        </div>
    </x-panel>

    {{-- Produtos disponíveis --}}
    <x-panel title="Produtos Disponíveis" icon="shopping-bag">
        <div class="space-y-2">
            @foreach ([
                ['refresh-cw', 'Minhas Assinaturas', 'Veja o status da sua assinatura VIP e gerencie ou cancele.', 'Gerenciar', route('account.subscriptions')],
                ['key-round', 'Serviços Extras', 'Solicite uma Recovery Key se precisar de uma nova.', 'Comprar Recovery Key', route('account.recovery-key')],
                ['gift', 'Usar Game Code', 'Resgate um código de jogo por dias VIP ou Coins.', 'Resgatar Código', route('account.game-code')],
            ] as [$ico, $title, $desc, $btn, $href])
                <div class="mng-row">
                    <div class="flex-1">
                        <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon :name="$ico" class="w-3.5 h-3.5" />{{ $title }}</p>
                        <p class="text-[10px] text-muted">{{ $desc }}</p>
                    </div>
                    <x-button size="sm" :href="$href" :disabled="$href === '#'" :title="$href === '#' ? 'Em breve' : null" class="w-[132px]">{{ $btn }}</x-button>
                </div>
            @endforeach
        </div>
    </x-panel>

    {{-- Histórico --}}
    <x-panel title="Histórico" icon="history">
        <div class="space-y-2">
            @foreach ([['Histórico de Pagamentos', 'Contém todos os dados históricos de seus pagamentos.'], ['Histórico da Loja', 'Contém todos os dados históricos sobre suas compras, incluindo Coins e VIP.']] as [$title, $desc])
                <div class="mng-row">
                    <div class="flex-1"><p class="text-xs font-semibold">{{ $title }}</p><p class="text-[10px] text-muted">{{ $desc }}</p></div>
                    <x-button size="sm" href="{{ route('shop') }}#historico" class="w-[96px]">Ver Histórico</x-button>
                </div>
            @endforeach
        </div>
    </x-panel>

    {{-- Histórico de punições (account_bans / account_ban_history do Canary) --}}
    <x-panel title="Histórico de Punições" icon="ban">
        @if ($punishments->isEmpty())
            <x-empty icon="circle-check" tone="success">
                Sua conta não possui punições registradas.
            </x-empty>
        @else
            <x-table>
                <thead><tr><th>Motivo</th><th>Aplicada em</th><th>Termina em</th><th class="text-right">Situação</th></tr></thead>
                <tbody>
                    @foreach ($punishments as $p)
                        <tr>
                            <td>{{ $p->reason }}</td>
                            <td>{{ $fmt($p->banned_at) }}</td>
                            <td>{{ $p->ends_at > 0 ? $fmt($p->ends_at) : 'Permanente' }}</td>
                            <td class="text-right font-semibold {{ $p->active ? 'text-danger' : 'text-muted' }}">{{ $p->active ? 'Ativa' : 'Encerrada' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-panel>

    {{-- Exclusão de conta --}}
    <x-panel title="Exclusão de Conta" icon="user-x">
        <div class="mng-row">
            <div class="flex-1">
                <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon name="triangle-alert" class="w-3.5 h-3.5 text-danger" />Excluir Conta</p>
                <p class="text-[10px] text-muted">
                    @if ($deletion)<span class="font-semibold text-danger">Exclusão agendada para <x-date :value="$deletion->delete_at" />.</span>@else Exclua permanentemente sua conta e todos os dados associados.@endif
                </p>
            </div>
            <x-button variant="danger" size="sm" :href="route('account.terminate')" class="w-[132px]">{{ $deletion ? 'Ver Exclusão' : 'Solicitar Exclusão' }}</x-button>
        </div>
    </x-panel>
@endsection
