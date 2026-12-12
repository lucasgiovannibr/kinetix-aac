@extends('layouts.app')

@section('title', 'Catálogo de Componentes')

{{-- Catálogo vivo dos componentes (só existe com APP_ENV=local). Ao criar um componente novo, adicione um exemplo aqui. --}}
@section('content')
    <x-panel title="Botões (x-button)" icon="sparkles">
        <div class="space-y-3">
            @foreach (['md', 'sm', 'lg'] as $size)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="w-8 text-[10px] text-muted">{{ $size }}</span>
                    <x-button :size="$size" type="button">Primary</x-button>
                    <x-button :size="$size" variant="secondary" type="button">Secondary</x-button>
                    <x-button :size="$size" variant="success" type="button" icon="download">Success</x-button>
                    <x-button :size="$size" variant="danger" type="button" icon="file-warning">Danger</x-button>
                    <x-button :size="$size" type="button" disabled>Disabled</x-button>
                    <x-button :size="$size" href="#" disabled>Link desativado</x-button>
                </div>
            @endforeach
            <div class="flex flex-wrap items-center gap-2">
                <x-back-link href="#">Voltar para Conta</x-back-link>
                <x-button href="#" icon-right="chevron-right">Próxima publicação</x-button>
            </div>
            <x-button block type="button">Block</x-button>
        </div>
    </x-panel>

    <x-panel title="Alertas (x-alert)" icon="info">
        <div class="space-y-2">
            <x-alert>Alterações salvas com sucesso.</x-alert>
            <x-alert type="error">O nome escolhido já está em uso.</x-alert>
            <x-alert type="error" icon="file-warning">A loja ainda não está ativa.</x-alert>
            <x-alert type="warning" icon="file-warning" title="Atenção: esta ação é permanente" class="text-xs"><p>Depois do prazo, a conta não pode ser recuperada.</p></x-alert>
            <x-alert type="info" icon="info">Você pode editar suas informações a cada 30 dias.</x-alert>
        </div>
    </x-panel>

    <x-panel title="Modais (x-modal, data-confirm)" icon="app-window">
        <p class="mb-3 text-xs">Confirmação de ação: só <code>data-confirm</code> no formulário, botão ou link. O modal copia o texto e a cor do botão.</p>
        <div class="flex flex-wrap gap-2">
            <form method="GET" action="{{ route('dev.ui') }}" data-confirm="Salvar as alterações do personagem?">
                <x-button icon="check">Salvar</x-button>
            </form>
            <form method="GET" action="{{ route('dev.ui') }}" data-confirm="Excluir a notícia? Não dá para desfazer.">
                <x-button variant="danger" icon="trash-2">Excluir</x-button>
            </form>
            <x-button variant="secondary" :href="route('dev.ui')" data-confirm="Sair desta página?" data-confirm-title="Sair sem salvar" data-confirm-button="Sair">Link com confirmação</x-button>
            <x-button variant="secondary" type="button" data-modal-open="#ui-modal-regras" icon="scroll-text">Modal com conteúdo</x-button>
            <x-button variant="secondary" type="button" data-modal-open="#ui-modal-aviso" icon="triangle-alert">Modal de aviso</x-button>
        </div>

        <x-modal id="ui-modal-regras" title="Regras do Servidor" icon="scroll-text">
            <p class="mb-2">Conteúdo livre: texto, <x-badge variant="gold">selos</x-badge>, tabelas e formulários.</p>
            <x-field name="ui_modal_nome" label="Nome do personagem" icon="user" />
            <x-slot:footer>
                <x-button type="button" variant="secondary" data-modal-close>Fechar</x-button>
                <x-button type="button" data-modal-close icon="check">Entendi</x-button>
            </x-slot:footer>
        </x-modal>

        <x-modal id="ui-modal-aviso" size="sm" tone="warning" title="Atenção" :dismissible="false">
            Este modal só fecha pelo botão (sem Esc, X ou clique fora).
            <x-slot:footer><x-button type="button" data-modal-close>Entendi</x-button></x-slot:footer>
        </x-modal>
    </x-panel>

    <x-panel title="Toast, tooltip e botão enviando" icon="bell-ring">
        <p class="mb-2 text-xs">Toast: <code>->with('toast', '...')</code> no controller, <code>toast('...')</code> no JS ou <code>data-toast</code> num botão.</p>
        <div class="mb-4 flex flex-wrap gap-2">
            <x-button type="button" data-toast="Lance registrado com sucesso." icon="circle-check">Sucesso</x-button>
            <x-button type="button" variant="danger" data-toast="Saldo insuficiente para este lance." data-toast-type="error" icon="circle-x">Erro</x-button>
            <x-button type="button" variant="secondary" data-toast="O leilão termina em 5 minutos." data-toast-type="warning" icon="triangle-alert">Aviso</x-button>
            <x-button type="button" variant="secondary" data-toast="Servidor reinicia às 06:00." data-toast-type="info" icon="info">Info</x-button>
        </div>

        <p class="mb-2 text-xs">Tooltip: <code>data-tooltip="..."</code> (o <code>title="..."</code> antigo também vira tooltip do site).</p>
        <div class="mb-4 flex flex-wrap items-center gap-3 text-xs">
            <x-button size="sm" variant="secondary" type="button" icon="settings" data-tooltip="Configurações da conta" aria-label="Configurações" />
            <span class="underline decoration-dotted" data-tooltip="Experiência multiplicada até o nível 50.">Taxa 15x</span>
            <span class="underline decoration-dotted" title="Vem de um title= comum.">Com title</span>
        </div>

        <p class="mb-2 text-xs">Botão enviando: todo formulário POST mostra o spinner no botão e não envia duas vezes (GET só com <code>data-loading</code>; <code>data-no-loading</code> desliga).</p>
        <form method="GET" action="{{ route('dev.ui') }}" data-loading>
            <x-button icon="gavel">Dar lance</x-button>
        </form>
    </x-panel>

    <x-panel title="Vazio, data e personagem (x-empty, x-date, x-character.link)" icon="calendar">
        <div class="grid gap-3 sm:grid-cols-3">
            <x-card compact><x-empty compact>Nenhuma bênção.</x-empty></x-card>
            <x-card compact><x-empty icon="circle-check" tone="success">Sua conta não possui punições.</x-empty></x-card>
            <x-card compact>
                <x-empty icon="ticket">
                    Nenhum ticket encontrado.
                    <x-slot:action><x-button size="sm" icon="plus" :href="route('dev.ui')">Criar ticket</x-button></x-slot:action>
                </x-empty>
            </x-card>
        </div>
        <x-table variant="info" class="mt-3">
            <tr><th>datetime (padrão)</th><td><x-date :value="now()->subHours(3)" /></td></tr>
            <tr><th>date / day / time</th><td><x-date :value="now()" format="date" /> · <x-date :value="now()" format="day" /> · <x-date :value="now()" format="time" /></td></tr>
            <tr><th>long / long-time</th><td><x-date :value="now()" format="long" /> · <x-date :value="now()" format="long-time" /></td></tr>
            <tr><th>relative</th><td><x-date :value="now()->subDays(2)" format="relative" /></td></tr>
            <tr><th>timestamp do jogo</th><td><x-date :value="now()->addDay()->timestamp" format="relative" /></td></tr>
            <tr><th>sem data</th><td><x-date :value="null" empty="—" /></td></tr>
            <tr><th>personagem</th><td><x-character.link name="Bubble" /> · <x-character.link name="Bubble" class="font-semibold" external /></td></tr>
        </x-table>
    </x-panel>

    <x-panel title="Progresso, abas, ver mais, contagem e menu" icon="list-plus">
        <div class="grid gap-3 sm:grid-cols-2">
            <x-card compact class="space-y-2">
                <x-progress :value="37" label="37% do período" />
                <x-progress :value="8" :max="10" variant="gold" />
                <x-progress :value="64" size="md" variant="success" />
                <x-progress :value="90" size="md" variant="danger" />
            </x-card>
            <x-card compact class="space-y-2 text-xs">
                <p>Termina em <strong><x-countdown :until="now()->addMinutes(3)->addSeconds(20)" /></strong> · <x-countdown :until="now()->addHours(5)" /> · <x-countdown :until="now()->addDays(2)" /> · <x-countdown :until="now()->subMinute()" ended="Expirado" /></p>
                <div class="flex items-center justify-between">
                    <span>Menu de ações (⋯):</span>
                    <x-dropdown label="Ações do exemplo">
                        <x-dropdown.item href="#" icon="square-pen">Editar</x-dropdown.item>
                        <x-dropdown.item data-toast="Copiado!" icon="copy">Copiar</x-dropdown.item>
                        <x-dropdown.item href="#" data-confirm="Excluir o exemplo?" data-confirm-type="Exemplo" icon="trash-2" danger>Excluir (digitar o nome)</x-dropdown.item>
                    </x-dropdown>
                </div>
            </x-card>
        </div>
        <x-tabs label="Exemplo de abas" current="news" class="mt-3" :items="['all' => ['label' => 'Todas', 'href' => '#', 'icon' => 'layers'], 'news' => ['label' => 'Notícias', 'href' => '#', 'icon' => 'newspaper', 'count' => 12], 'events' => ['label' => 'Eventos', 'href' => '#', 'hint' => 'Eventos do servidor']]" />
        <x-tabs label="Filtrar por letra" current="B" tight class="mt-2" :items="collect(range('A', 'H'))->mapWithKeys(fn ($l) => [$l => ['label' => $l, 'href' => '#']])->all()" />
        <div class="mt-3 rounded border border-line">
            <x-disclosure title="Uso de programas proibidos" summary="Bots, macros e afins.">Detalhes que aparecem ao abrir.</x-disclosure>
            <x-disclosure title="Já começa aberto" open>Conteúdo visível.</x-disclosure>
        </div>
        <x-alert error="exemplo" class="mt-3" />
        <p class="mt-2 text-[11px] text-muted"><code>&lt;x-alert error="campo" /&gt;</code> só aparece quando o campo tem erro de validação.</p>
    </x-panel>

    <x-panel title="Números, gold, online, resumo e copiar" icon="hash">
        <x-table variant="info">
            <tbody>
                <tr><th>x-number</th><td><x-number :value="1234567" /> · <x-number :value="12.345" :decimals="1" /> · <x-number :value="1234567" compact /> · <x-number :value="2500000000" compact /></td></tr>
                <tr><th>x-gold</th><td><x-gold :value="150000" /> · <x-gold :value="12500000" compact /> · <x-gold :value="null" /></td></tr>
                <tr><th>x-online-dot</th><td class="space-x-3"><x-character.link name="Bubble" /> <x-online-dot online /> <x-online-dot online label /> <x-online-dot :online="false" label /> <x-online-dot :online="false" label offline-tone="danger" /> <x-online-dot :online="false" show-offline /> <x-online-dot online pulse /></td></tr>
                <tr><th>x-character.summary</th><td><x-character.summary vocation="Elder Druid" :level="241" world="OTServBR-Global" /><br><x-character.summary :vocation="1" :level="8" class="text-[10px] text-muted" /></td></tr>
                <tr><th>x-copy</th><td><x-copy value="BEMVINDO2026" class="font-mono" /> · <x-copy value='alana sio "nome"' label="Copiar comando" class="font-mono" /> · <x-button size="sm" variant="secondary" icon="copy" data-copy-text="texto do botão">Botão que copia</x-button></td></tr>
            </tbody>
        </x-table>
    </x-panel>

    <x-panel title="Busca, ordenação, filtros e carregando" icon="list-filter">
        <x-search-bar :action="route('dev.ui')" value="exemplo" placeholder="Nome ou conta" :keep="['tab' => 'x']">
            <x-select name="cat" :options="['a' => 'Categoria A', 'b' => 'Categoria B']" placeholder="Todas as categorias" aria-label="Categoria" class="w-40" />
        </x-search-bar>
        <x-table class="mt-3">
            <thead><tr>
                <x-table.sort column="name" sort="level" direction="desc">Nome</x-table.sort>
                <x-table.sort column="level" sort="level" direction="desc" first="desc" align="center">Nível</x-table.sort>
                <th>Vocação</th>
            </tr></thead>
            <tbody><tr><td>Bubble</td><td class="text-center">241</td><td>Elder Druid</td></tr></tbody>
        </x-table>
        <x-filter-chips class="mt-3" :filters="[['label' => 'Vocação: Druid', 'params' => ['vocation']], ['label' => 'Nível: 100 a 200', 'params' => ['level_min', 'level_max']]]" />
        <div class="mt-3 grid gap-3 sm:grid-cols-[2.5rem_1fr_8rem] items-center">
            <x-skeleton variant="avatar" class="size-10" />
            <x-skeleton :lines="3" />
            <x-skeleton variant="box" class="h-16" />
        </div>
        <div id="dev-loading-demo" class="rt-loading mt-3 rounded border border-line p-2 text-xs" aria-busy="true">Lista atual esmaecida enquanto o filtro carrega (<code>data-loading-target</code>).</div>
    </x-panel>

    <x-panel title="Etapas, senha, arquivo, linha do tempo e avatar" icon="list-ordered">
        <x-steps :steps="['Escolher', 'Revisar', 'Pagamento']" :current="2" label="Etapas da compra" />
        <x-steps class="mt-4" label="Andamento do pedido" :steps="[
            ['label' => 'Pedido criado', 'icon' => 'shopping-cart', 'state' => 'done', 'hint' => '10/12/2026 14:00'],
            ['label' => 'Pagamento falhou', 'icon' => 'x', 'state' => 'failed', 'hint' => 'Pendente'],
            ['label' => '250 coins creditadas', 'icon' => 'coins', 'hint' => 'Pendente'],
        ]" />
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <x-field name="dev_password" label="Nova senha" type="password" icon="lock" autocomplete="new-password" strength />
            <x-field name="dev_password_current" label="Senha atual" type="password" icon="lock" autocomplete="off" />
            <x-file-input name="dev_logo" label="Logo" accept="image/png,image/jpeg" :max-kb="100" preview hint="PNG ou JPG até 100 KB." />
            <x-file-input name="dev_files[]" label="Anexos" accept="image/*" :max="3" :max-kb="2048" button="Anexar imagem" icon="image-plus" preview mark="optional" />
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-timeline label="Exemplo de histórico">
                <x-timeline.item title="Banida por 7 dias" icon="gavel" variant="danger" :date="now()->subDay()" by="Admin">Uso de programa não autorizado.</x-timeline.item>
                <x-timeline.item title="Advertência" icon="triangle-alert" variant="warning" :date="now()->subDays(9)" by="Tutor" />
                <x-timeline.item title="Conta criada" icon="user-plus" variant="success" :date="now()->subYear()" />
            </x-timeline>
            <div class="flex flex-wrap items-center gap-2">
                <x-avatar name="Bubble" size="sm" />
                <x-avatar name="Eternal Oblivion" />
                <x-avatar name="Kharos" size="lg" />
                <x-avatar name="Admin" tone="gold" size="lg" />
                <x-avatar name="Logo" src="/images/brand/icon.png" size="lg" />
            </div>
        </div>
    </x-panel>

    <x-panel title="Cards (x-card, x-stat)" icon="book-open">
        <div class="grid gap-2 sm:grid-cols-3">
            <x-card title="Título do card">Conteúdo de um card comum.</x-card>
            <x-card as="a" href="#" compact>Card clicável (compact)</x-card>
            <x-stat label="Membros" class="text-center">42</x-stat>
        </div>
    </x-panel>

    <x-panel title="Selos (x-badge)" icon="award">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['neutral', 'success', 'danger', 'warning', 'info', 'gold', 'purple'] as $variant)
                    <x-badge :variant="$variant">{{ $variant }}</x-badge>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['neutral', 'success', 'danger', 'warning', 'info', 'gold', 'purple'] as $variant)
                    <x-badge :variant="$variant" soft>{{ $variant }} soft</x-badge>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <x-badge variant="gold" soft pill icon="award">Veterano</x-badge>
                <x-badge variant="success" class="uppercase">Aberta</x-badge>
                <x-world.pvp-badge type="Optional PvP" />
                <x-world.pvp-badge type="Open PvP" />
                <x-world.pvp-badge type="Retro Open PvP" />
                <x-world.pvp-badge type="Hardcore PvP" />
            </div>
        </div>
    </x-panel>

    <x-panel title="Coins (x-coin)" icon="coins">
        <div class="flex flex-wrap items-center gap-4 text-xs">
            <span class="inline-flex items-center gap-1"><x-coin />1.500 Coins</span>
            <span class="inline-flex items-center gap-1"><x-coin :transferable="false" />250 Coins (não transferíveis)</span>
            <span class="inline-flex items-center gap-1"><x-coin cosmetic />3 Cosmetic Tokens</span>
            <x-coin :size="24" />
            <x-coin :transferable="false" :size="24" />
            <x-coin :size="36" />
        </div>
    </x-panel>

    <x-panel title="Tabelas (x-table)" icon="file-text">
        <div class="grid gap-3 md:grid-cols-2">
            <x-table scroll>
                <thead><tr><th>Nome</th><th>Vocação</th><th class="text-right">Nível</th></tr></thead>
                <tbody>
                    <tr><td><a href="#" class="rt-link">Knight Hero</a></td><td>Elite Knight</td><td class="text-right">312</td></tr>
                    <tr><td><a href="#" class="rt-link">Mage Lord</a></td><td>Master Sorcerer</td><td class="text-right">287</td></tr>
                    <tr><td><a href="#" class="rt-link">Druid Bloom</a></td><td>Elder Druid</td><td class="text-right">250</td></tr>
                </tbody>
            </x-table>
            <x-table variant="info">
                <tbody>
                    <tr><th><x-icon name="user" class="w-3 h-3" />Nome</th><td>Knight Hero</td></tr>
                    <tr><th><x-icon name="award" class="w-3 h-3" />Vocação</th><td>Elite Knight</td></tr>
                    <tr><th><x-icon name="zap" class="w-3 h-3" />Nível</th><td>312</td></tr>
                </tbody>
            </x-table>
        </div>
    </x-panel>

    <x-panel title="Ícones (x-icon)" icon="sparkles">
        <p class="mb-2 text-[11px] text-muted">Qualquer nome de <a href="https://lucide.dev/icons" class="rt-link" target="_blank" rel="noopener">lucide.dev/icons</a> funciona. Logos de marcas ficam em resources/svg/brands.</p>
        <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
            @foreach (['crown', 'coins', 'swords', 'skull', 'shield-check', 'key-round', 'user-plus', 'trophy', 'calendar', 'ticket', 'circle-check', 'circle-x', 'discord', 'google', 'twitch', 'instagram'] as $ico)
                <x-card compact class="flex flex-col items-center gap-1 text-[10px]"><x-icon :name="$ico" class="w-5 h-5" />{{ $ico }}</x-card>
            @endforeach
        </div>
    </x-panel>

    <x-panel title="Formulários" icon="pen-line">
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="demo_name" label="Nome do Personagem" icon="user" mark="required" placeholder="Ex: Knight Hero" hint="Entre 3 e 29 letras." />
            <x-form-select name="demo_sex" label="Sexo" icon="users" :options="['male' => 'Masculino', 'female' => 'Feminino']" />
            <x-textarea name="demo_comment" label="Comentário" mark="optional" rows="3" placeholder="Aparece na página pública." />
            <div class="space-y-3">
                <x-field name="demo_world" label="Mundo (desativado)" value="OTServBR-Global" disabled />
                <x-checkbox name="demo_terms" hint="Segunda linha menor, opcional.">Li e aceito as <a href="#" class="rt-link">regras</a></x-checkbox>
                <div class="flex flex-wrap gap-4">
                    <x-checkbox name="demo_check_on" checked>Marcada</x-checkbox>
                    <x-checkbox name="demo_check_off" disabled>Desativada</x-checkbox>
                    <x-checkbox name="demo_check_lock" checked disabled>Marcada e desativada</x-checkbox>
                </div>
            </div>
            <fieldset class="space-y-1.5">
                <x-form.label>Rádios (x-radio)</x-form.label>
                <x-radio name="demo_plan" value="month" checked hint="Renova todo mês.">VIP mensal</x-radio>
                <x-radio name="demo_plan" value="year">VIP anual</x-radio>
                <x-radio name="demo_plan" value="life" disabled>Vitalício (indisponível)</x-radio>
                <x-form.error name="demo_plan" />
            </fieldset>
            <div>
                <x-form.label>Código 2FA (x-code-input)</x-form.label>
                <x-code-input name="demo_code" />
            </div>
            <x-form.option-list name="demo_options" label="Opções (x-form.option-list)" :values="['Sim', 'Não']" :max="5" mark="required" hint="Enter cria a próxima; colar várias linhas cria uma opção por linha." class="mb-4" />
            <fieldset class="sm:col-span-2">
                <x-form.label>Tipo (x-form.choice)</x-form.label>
                <div class="grid gap-2 sm:grid-cols-3">
                    <x-form.choice name="demo_type" value="a" icon="newspaper" title="Notícia" description="Página própria no site." checked />
                    <x-form.choice name="demo_type" value="b" icon="zap" title="Atualização rápida" description="Uma linha na lista da página inicial." />
                    <x-form.choice name="demo_type" value="c" icon="lightbulb" title="Dica do client" description="Aparece dentro do client." />
                </div>
            </fieldset>
        </div>
    </x-panel>

    <x-panel title="Filtros" icon="search">
        <div class="grid gap-2 text-xs sm:grid-cols-3">
            <x-input name="demo_search" placeholder="Nome da guilda" />
            <x-input name="demo_level" type="number" min="0" placeholder="Nível mín." />
            <x-select name="demo_status" :options="['open' => 'Aberto', 'closed' => 'Fechado']" placeholder="Todos os Status" />
        </div>
    </x-panel>
    <x-panel title="Painel da equipe (x-admin.*, x-stat large)" icon="shield-check">
        <div class="mb-3 grid grid-cols-2 gap-3 sm:grid-cols-[16rem_1fr]">
            <div class="h-80"><x-admin.sidebar :groups="['Geral' => [['label' => 'Painel', 'icon' => 'layout-dashboard', 'href' => '#', 'active' => true]], 'Jogadores' => [['label' => 'Banimentos', 'icon' => 'gavel', 'href' => null, 'active' => false]], 'Sistema' => [['label' => 'Log de Auditoria', 'icon' => 'scroll-text', 'href' => '#', 'active' => false]]]" /></div>
            <div class="space-y-3">
                <x-stat label="Jogadores online" icon="users" large>1.178</x-stat>
                <x-stat label="Membros">12</x-stat>
            </div>
        </div>
        <x-admin.audit-table :logs="collect([(new \App\Models\StaffAuditLog)->forceFill(['action' => 'staff.grant', 'world' => 'auroria', 'target_label' => 'Fulano', 'reason' => 'Novo GM', 'ip' => '127.0.0.1', 'created_at' => now()])])" />
    </x-panel>
    <x-panel title="Resultado de enquete (x-poll.results)" icon="chart-bar">
        <x-poll.results :options="collect([(new \App\Models\PollOption)->forceFill(['id' => 1, 'text' => 'Sim, quero o merge']), (new \App\Models\PollOption)->forceFill(['id' => 2, 'text' => 'Não, manter os mundos']), (new \App\Models\PollOption)->forceFill(['id' => 3, 'text' => 'Tanto faz'])])" :counts="[1 => 42, 2 => 17, 3 => 5]" :my-vote="2" />
    </x-panel>

    <x-panel title="Conversa de ticket (x-ticket.thread)" icon="life-buoy">
        <x-ticket.thread staff-names :ticket="(new \App\Models\Ticket)->forceFill(['id' => 1])->setRelation('messages', collect([
            (new \App\Models\TicketMessage)->forceFill(['from_staff' => false, 'author' => 'Jogador', 'body' => 'Meu personagem ficou preso na parede do depot.', 'created_at' => now()->subHour()])->setRelation('attachments', collect()),
            (new \App\Models\TicketMessage)->forceFill(['from_staff' => true, 'author' => 'god', 'body' => 'Já foi movido para o templo. Obrigado pelo aviso!', 'created_at' => now()])->setRelation('attachments', collect()),
        ]))" />
    </x-panel>

    <x-panel title="Mensagem pronta (x-ticket.reply-button)" icon="message-square-text">
        <input type="hidden" id="ticket-reply-id">
        <x-ticket.reply-button :reply="(new \App\Models\TicketReply)->forceFill(['id' => 1, 'title' => 'Saudação'])" text="Olá, Fulano!" target="#ui-ticket-reply" />
        <x-textarea name="ui_ticket_reply" id="ui-ticket-reply" label="Mensagem" rows="2" />
    </x-panel>

    <x-panel title="Anexos de ticket (x-ticket.attach)" icon="image-plus">
        <x-ticket.attach />
    </x-panel>

    <x-panel title="Problemas conhecidos (x-support.known-issues)" icon="triangle-alert">
        <x-support.known-issues :issues="collect([
            (new \App\Models\KnownIssue)->forceFill(['title' => 'Coins do PIX demorando', 'body' => 'Pagamentos via PIX estão levando até 1 hora.', 'updated_at' => now()]),
            (new \App\Models\KnownIssue)->forceFill(['title' => 'Queda do servidor às 14h', 'body' => 'Itens perdidos foram devolvidos.', 'resolved_at' => now(), 'updated_at' => now()]),
        ])" />
    </x-panel>

    <x-panel title="Prazo, nota e avaliação de ticket (x-ticket.deadline, x-ticket.stars, x-ticket.rating)" icon="star">
        <div class="flex flex-wrap items-center gap-4">
            <x-ticket.deadline :ticket="(new \App\Models\Ticket)->forceFill(['status' => 'open', 'priority' => 'high', 'last_reply_at' => now()->subHours(14)])" />
            <x-ticket.deadline :ticket="(new \App\Models\Ticket)->forceFill(['status' => 'open', 'priority' => 'low', 'last_reply_at' => now()])" />
            <x-ticket.stars :value="4" />
        </div>
        <x-ticket.rating class="mt-3" action="#" :ticket="(new \App\Models\Ticket)->forceFill(['status' => 'closed', 'rating' => 5])" />
    </x-panel>

    <x-panel title="Gráfico de barras do painel (x-admin.bars)" icon="chart-column">
        <x-admin.bars class="max-w-md" label="Online por hora" unit="online" from="10h" to="15h"
            :bars="[['label' => '10h', 'value' => 40], ['label' => '11h', 'value' => 85], ['label' => '12h', 'value' => null], ['label' => '13h', 'value' => 120], ['label' => '14h', 'value' => 96], ['label' => '15h', 'value' => 60]]" />
    </x-panel>

    <x-panel title="Histórico da conta (x-admin.account-timeline)" icon="history">
        <x-admin.account-timeline account-id="1" :history="['kind' => '', 'from' => null, 'to' => null, 'retentionDays' => 180,
            'chips' => [['key' => '', 'label' => 'Tudo', 'href' => '#', 'count' => 1], ['key' => 'access', 'label' => 'Acessos', 'href' => '#', 'count' => 1]],
            'items' => new \Illuminate\Pagination\LengthAwarePaginator([(object) ['title' => 'Entrou no site', 'icon' => 'log-in', 'variant' => 'neutral', 'date' => now(), 'by' => null,
                'detail' => null, 'ip' => '127.0.0.1', 'agent' => 'Chrome em Windows', 'url' => null, 'link' => null]], 1, 30)]" />
    </x-panel>

    <x-panel title="Nota interna e contexto da conta (x-admin.note, x-admin.account-context)" icon="notebook-pen">
        @php
            $demoNote = (new \App\Models\AccountNote)->forceFill(['body' => 'Avisado no ticket #120 sobre linguagem. Próxima vez, banimento.', 'pinned' => true, 'created_at' => now()]);
        @endphp
        <div class="grid max-w-2xl gap-3 md:grid-cols-2">
            <x-admin.note :note="$demoNote"><x-button variant="secondary" size="sm" icon="pin-off">Desafixar</x-button></x-admin.note>
            <x-admin.account-context :context="['notes' => collect([$demoNote]), 'notesTotal' => 3, 'warnings' => 1, 'bans' => 2, 'freezes' => 0]" href="#" />
        </div>
    </x-panel>

    <x-panel title="Ação de suporte da ficha (x-admin.support-action)" icon="life-buoy">
        <div class="grid max-w-2xl gap-3 md:grid-cols-2">
            <x-admin.support-action action="#" title="Encerrar sessões" description="Derruba o login no site e no jogo." button="Encerrar" icon="log-out" />
            <x-admin.support-action action="#" title="Trocar e-mail" button="Trocar" icon="mail" confirm="Trocar o e-mail?">
                <x-field name="email" type="email" placeholder="novo@email.com" />
            </x-admin.support-action>
        </div>
    </x-panel>

    <x-panel title="Busca rápida do painel (x-admin.command)" icon="search">
        <p class="mb-2 text-xs text-muted">No painel ela abre com Ctrl+K. Aqui, as páginas filtram ao digitar; a busca no servidor só responde para quem é da equipe.</p>
        <x-button type="button" variant="secondary" icon="search" data-modal-open="#admin-command">Abrir busca rápida</x-button>
        <x-admin.command :url="route('admin.search')" :groups="[
            'Jogadores' => [['label' => 'Contas', 'icon' => 'user-search', 'href' => '#'], ['label' => 'Busca de itens', 'icon' => 'package-search', 'href' => '#']],
            'Suporte' => [['label' => 'Tickets', 'icon' => 'life-buoy', 'href' => '#']],
        ]" />
    </x-panel>

    <x-panel title="Cargo da equipe (x-admin.staff-role-fields)" icon="shield-user">
        <x-admin.staff-role-fields class="max-w-md" multi-world role="gamemaster" :member-worlds="['auroria']"
            :roles="['admin' => 'Administrador', 'gamemaster' => 'Gamemaster', 'support' => 'Suporte']"
            :worlds="collect([(object) ['slug' => 'auroria', 'name' => 'Auroria'], (object) ['slug' => 'belaria', 'name' => 'Belaria']])" />
    </x-panel>

    <x-panel title="Painel da equipe: cabeçalho, abas e blocos (x-admin.*)" icon="layout-dashboard">
        <div class="space-y-4 rounded bg-night p-4">
            <x-admin.page-header title="Conta exemplo" :crumbs="['Jogadores' => null, 'Contas' => '#']" description="Cabeçalho de página com selos, números, ações e abas.">
                <x-slot:badges><x-badge variant="gold" soft icon="crown">VIP 12 dias</x-badge></x-slot:badges>
                <x-slot:actions><x-button size="sm" icon="coins">Ajustar coins</x-button></x-slot:actions>
                <x-slot:meta>
                    <x-admin.meta icon="users"><strong>4</strong> personagens</x-admin.meta>
                    <x-admin.meta><x-coin :size="14" /><strong>1.250</strong></x-admin.meta>
                </x-slot:meta>
                <x-slot:tabs>
                    <x-admin.tabs current="overview" :tabs="['overview' => ['label' => 'Resumo', 'href' => '#'], 'payments' => ['label' => 'Pagamentos', 'href' => '#', 'count' => 3]]" />
                </x-slot:tabs>
            </x-admin.page-header>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <x-admin.kpi label="Receita do mês" icon="trending-up" href="#" hint="12 pedidos pagos">R$ 540,00</x-admin.kpi>
                <x-admin.kpi label="Jogadores online" icon="users" hint="Recorde: 142">87</x-admin.kpi>
                <x-admin.kpi label="Tickets aguardando" icon="life-buoy" href="#" hint="3 há mais de 24 h" alert>8</x-admin.kpi>
            </div>

            <x-admin.card title="Pedidos" icon="receipt" flush>
                <x-slot:toolbar>
                    <div class="mr-auto flex flex-wrap gap-1.5">
                        <x-admin.chip href="#" active :count="182">Pagos</x-admin.chip>
                        <x-admin.chip href="#" :count="1" alert>Falta creditar</x-admin.chip>
                    </div>
                    <x-search-bar action="#" placeholder="Pedido ou conta" />
                </x-slot:toolbar>
                <x-admin.empty icon="receipt">Nenhum pedido encontrado com esses filtros.</x-admin.empty>
                <x-slot:footer><span class="text-[11px] text-muted">Rodapé (paginação, botões)</span></x-slot:footer>
            </x-admin.card>

            <x-admin.card title="Precisa de atenção" icon="bell" flush>
                <x-admin.attention :items="[
                    ['label' => 'Pedidos pagos sem crédito', 'icon' => 'receipt', 'count' => 2, 'href' => '#', 'variant' => 'danger'],
                    ['label' => 'Leilões travados em Processando', 'icon' => 'store', 'count' => 0, 'href' => '#', 'variant' => 'warning'],
                ]" />
            </x-admin.card>

            <div class="rt-admin-savebar"><x-button variant="success" icon="save">Salvar alterações</x-button></div>
        </div>
    </x-panel>

    <x-panel title="Situação de pedido e de leilão (x-shop.order-status, x-bazaar.status)" icon="tag">
        <div class="flex flex-wrap items-center gap-2">
            <x-shop.order-status :order="new \App\Models\ShopOrder(['status' => 'paid', 'coins' => 250])" />
            <x-shop.order-status :order="new \App\Models\ShopOrder(['status' => 'pending'])" />
            @foreach ([0, 1, 2, 3, 4] as $status)<x-bazaar.status :status="$status" />@endforeach
        </div>
    </x-panel>

    <x-panel title="Aviso do topo do site (x-site-notice)" icon="megaphone">
        <div class="space-y-2">
            <x-site-notice preview :notice="['key' => '1-1', 'message' => 'Manutenção hoje às 6h. O servidor volta por volta das 7h.', 'type' => 'warning', 'icon' => 'triangle-alert', 'alert' => 'warning', 'link_url' => '/news', 'link_label' => 'Saiba mais', 'dismissible' => true]" />
            <x-site-notice preview :notice="['key' => '2-1', 'message' => 'Servidor fora do ar. Já estamos verificando.', 'type' => 'danger', 'icon' => 'octagon-alert', 'alert' => 'error', 'link_url' => null, 'link_label' => null, 'dismissible' => false]" />
            <x-site-notice preview :notice="['key' => '3-1', 'message' => 'Evento de XP dobrada no fim de semana!', 'type' => 'success', 'icon' => 'sparkles', 'alert' => 'success', 'link_url' => null, 'link_label' => null, 'dismissible' => true]" />
        </div>
    </x-panel>

    <x-panel title="Mudança de saldo de coins (x-admin.coin-change)" icon="coins">
        <div class="flex flex-wrap gap-4 text-sm">
            <x-admin.coin-change :amount="1500" type="Transferíveis" />
            <x-admin.coin-change :amount="-300" />
        </div>
    </x-panel>

    <x-panel title="Extrato e ajuste de coins (x-admin.coin-ledger, x-admin.coin-adjust-form)" icon="coins">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[2fr_1fr]">
            <x-admin.coin-ledger :rows="collect([
                (object) ['timestamp' => now(), 'account_id' => 1, 'account_name' => 'tester', 'description' => 'Loja do site: pedido #12', 'coin_type' => 3, 'type' => 1, 'amount' => 250],
                (object) ['timestamp' => now(), 'account_id' => 1, 'account_name' => 'tester', 'description' => 'Character Auction bid reserve (Sir Test)', 'coin_type' => 3, 'type' => 2, 'amount' => 900],
            ])" />
            <x-admin.coin-adjust-form />
        </div>
    </x-panel>

    <x-panel title="Conta em análise (x-account.freeze-notice)" icon="snowflake">
        <x-account.freeze-notice :freeze="new \App\Models\AccountFreeze(['level' => 'full', 'ticket_id' => null])" />
        <x-account.freeze-notice :freeze="new \App\Models\AccountFreeze(['level' => 'economy', 'ticket_id' => null])" />
    </x-panel>

    <x-panel title="Pendências da conta (x-account.requirements-notice)" icon="list-checks">
        <x-account.requirements-notice :requirements="collect([
            new \App\Models\AccountRequirement(['type' => 'rename_character', 'player_name' => 'Xx Matador Xx', 'status' => 'pending', 'due_at' => now()->addDays(3)]),
            new \App\Models\AccountRequirement(['type' => 'enable_two_factor', 'status' => 'pending', 'due_at' => now()->subDay()]),
        ])" />
    </x-panel>

    <x-panel title="Conquistas por grau (x-account.achievement-group)" icon="trophy">
        <form data-max-checked="5">
            <x-account.achievement-group :grade="2" :selected="['Alumni']" :per-page="2" :items="[
                ['name' => 'Alumni', 'description' => 'Graduado da Academia de Edron.', 'secret' => false, 'unlocked' => true],
                ['name' => 'Castlemania', 'description' => 'Leu os diários dos vampiros.', 'secret' => true, 'unlocked' => true],
                ['name' => 'Culinary Master', 'description' => 'Mestre da cozinha.', 'secret' => false, 'unlocked' => false],
            ]" />
        </form>
    </x-panel>
    <x-panel title="Char Bazaar (x-bazaar.*)" icon="gavel">
        <x-bazaar.range label="Nível" name="level" :min="100" class="mb-3 text-xs" />
        <x-bazaar.tabs :tabs="['general' => ['Geral', 'layout-dashboard'], 'items' => ['Itens', 'backpack']]" active="general" url="#">
            <div class="space-y-3">
                <x-bazaar.stats :rows="['Pontos de Vida' => 10055, 'Bênçãos' => '6/8']">
                    <x-bazaar.skill-bar name="Magic Level" :level="12" :percent="3.5" magic />
                    <x-bazaar.skill-bar name="Sword Fighting" :level="98" :percent="41.27" />
                </x-bazaar.stats>
                <x-bazaar.cosmetics title="Outfits" :items="[['name' => 'Citizen', 'addons' => 3], ['name' => 'Hunter', 'addons' => 1], ['name' => 'Mage', 'addons' => 0]]" />
                <x-bazaar.cosmetics title="Montarias" icon="footprints" :items="['Widow Queen', 'Racing Bird']" empty="Nenhuma." />
                <x-bazaar.item-grid label="Total de itens únicos" :items="[['name' => 'Gold Coin', 'count' => 150], ['name' => 'Magic Plate Armor', 'count' => 1], ['name' => 'Mana Potion', 'count' => 42]]" :total="3" search="demo_items" :keep="['tab' => 'items']" />
            </div>
        </x-bazaar.tabs>
    </x-panel>
    <x-panel title="Guerras (x-guild-war.*)" icon="swords">
        <x-guild-war.invite :war="(object) ['frags_limit' => 100, 'duration_days' => 30, 'start' => now()->subHours(5)->locale('pt_BR'), 'expires' => now()->addHours(67)->locale('pt_BR')]" opponent="Demo Guild">
            <x-button variant="success" size="sm" icon="check">Aceitar</x-button>
            <x-button variant="danger" size="sm" icon="x">Recusar</x-button>
        </x-guild-war.invite>
    </x-panel>
    <x-panel title="Changelog (x-changelog.*)" icon="scroll-text">
        @php
            $demoClient = new \App\Models\Changelog(['type' => 'client', 'version' => 'v1.002', 'entries' => "Primeira alteração.\nSegunda alteração.\nTerceira alteração.", 'published_at' => now()]);
            $demoClient->id = 900001;
            $demoServer = new \App\Models\Changelog(['type' => 'server', 'version' => 'v2.1', 'entries' => "Item um.\nItem dois.\nItem três.", 'published_at' => now()->subWeek()]);
            $demoServer->id = 900002;
        @endphp
        <div class="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
            <x-changelog.latest type="client" :release="$demoClient" />
            <x-changelog.latest type="server" />
        </div>
        <div class="space-y-3">
            <x-changelog.release :release="$demoClient" latest />
            <x-changelog.release :release="$demoServer" :preview="2" />
        </div>
    </x-panel>
@endsection
