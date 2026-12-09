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
            </div>
            <div>
                <x-form.label>Código 2FA (x-code-input)</x-form.label>
                <x-code-input name="demo_code" />
            </div>
        </div>
    </x-panel>

    <x-panel title="Filtros" icon="search">
        <div class="grid gap-2 text-xs sm:grid-cols-3">
            <x-input name="demo_search" placeholder="Nome da guilda" />
            <x-input name="demo_level" type="number" min="0" placeholder="Nível mín." />
            <x-select name="demo_status" :options="['open' => 'Aberto', 'closed' => 'Fechado']" placeholder="Todos os Status" />
        </div>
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
@endsection
