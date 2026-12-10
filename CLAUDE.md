# Regras do projeto (OT Server — site)

Site do servidor (Laravel 13 + Blade + Tailwind v4 + JS puro, sem React). Leia `docs/guia-de-arquitetura.md` para o porquê de cada regra.

## 1. Interface: SEMPRE use componentes
- Nunca escreva à mão um elemento que já tem componente em `resources/views/components/`. Antes de criar markup novo, procure lá.
- Botões: `<x-button>` (variantes `primary|secondary|success|danger`, tamanhos `sm|md|lg`, `href` vira link, `icon`/`icon-right`, `disabled`, `block`, `as`). Proibido `class="rt-btn ..."` direto nas views.
- "Voltar para ...": `<x-back-link :href="...">`.
- Mensagens: `<x-alert type="success|error|warning|info">`; retorno de controller com `->with('status')` → `<x-status />`. Erro de validação num bloco: `<x-alert error="campo" />` (ou `bag="member"` para bolsa nomeada); some sozinho sem erro. Proibido `@error('x')<x-alert ...>{{ $message }}</x-alert>@enderror`.
- Aviso rápido que some sozinho (toast): `->with('toast', 'Texto')` ou `->with('toast', ['message' => ..., 'type' => 'error'])` no controller; `toast('Texto', { type })` no JS; `data-toast="Texto"` (+ `data-toast-type`) num botão. A área `<x-toast.stack>` já está nos layouts.
- Dica ao passar o mouse: `data-tooltip="Texto"` (o `title=""` também vira a tooltip do site; prefira `data-tooltip` em código novo). Botão só com ícone: `aria-label` + `data-tooltip`.
- Caixas internas: `<x-card>` (`as`, `title`, `compact`); número com legenda: `<x-stat label="...">`.
- Selos/etiquetas (status, tipo, conquista): `<x-badge variant="neutral|success|danger|warning|info|gold|purple">` (`soft`, `pill`, `icon`); tipo de PvP: `<x-world.pvp-badge :type>`. Proibido `<span class="rounded bg-... text-[10px]">` montado à mão.
- Tabelas: `<x-table>` (lista com cabeçalho) ou `<x-table variant="info">` (pares rótulo → valor); `scroll` para tabelas largas. Proibido `<table class="...">` com estilo próprio.
- Formulários (rótulo + campo + erro): `<x-field>` (input), `<x-textarea>`, `<x-form-select>` (`options` ou `<option>` no slot), `<x-checkbox>` (texto no slot, `hint`, `unchecked`), `<x-radio>` (par do checkbox: `name`, `value`, `checked`, `hint`); todos aceitam `label`, `icon`, `hint` (prop ou `<x-slot:hint>`), `mark="required|optional"`. Sem `label`, só o campo (rótulo numa célula de tabela). Código 2FA/Recovery Key: `<x-code-input>`. Grupo de rádios: `<x-form.label>` + vários `<x-radio>` + `<x-form.error name>`; opção em cartão: `<x-form.choice>`. Nunca `<input type="checkbox|radio">` solto nas views. Proibido `@error(...)<p class="...">` montado à mão.
- Filtros de lista: `<x-input>` e `<x-select>` (compactos, sem rótulo). Paginação numerada: `<x-pagination :paginator="$x" label="..." />`.
- Busca de lista (GET): `<x-search-bar :action :value placeholder :keep>` (outros filtros no slot, `name`, `button`, `active` para mostrar "Limpar"). Nada de `<form role="search">` montado à mão.
- Coluna que ordena: `<x-table.sort column :sort :direction>` (`first="desc"` para números); o controller lê e valida `?sort=` e `?dir=`.
- Filtros em uso como etiquetas removíveis: `<x-filter-chips :filters>` (lista `['label' => ..., 'params' => [...]]` montada no controller ou em `app/Support`).
- Carregando: `<x-skeleton>` (`lines`, `variant text|box|avatar`); lista que escurece enquanto o filtro carrega: `data-loading-target="#lista"` no `<form>` GET.
- Etapas de um processo (compra, ativar 2FA, andamento de pedido): `<x-steps :steps :current label>` (cada etapa texto ou `['label', 'hint', 'icon', 'state' => done|current|failed|pending]`).
- Senha: `<x-field type="password">` já tem o botão de mostrar/ocultar; em senha nova, `strength` mostra o medidor de força.
- Envio de arquivo: `<x-file-input name accept :max-kb>` (`max` para vários, nome com `[]`; `preview` para miniaturas). Nunca `<input type="file">` solto nem `<x-field type="file">`.
- Histórico de eventos (punições, alterações): `<x-timeline>` + `<x-timeline.item title icon variant :date by>` (detalhe no slot).
- Inicial/foto de alguém em círculo: `<x-avatar :name>` (`src`, `size sm|md|lg`, `tone`).
- Painel de página: `<x-panel title icon>`.
- Barra de progresso: `<x-progress :value :max>` (`variant primary|success|danger|warning|gold`, `size sm|md`, `label`). Proibido `<span style="width: ...%">` montado à mão.
- Abas/filtros em botões no site público: `<x-tabs label :current :items>` (cada item `label`, `href`, `icon`, `hint`, `count`; `tight` para A-Z); no painel, `<x-admin.tabs>`.
- "Clique para ver mais": `<x-disclosure title summary>` (`open`). Nada de `<details>` estilizado à mão no site público.
- Tempo restante que corre sozinho: `<x-countdown :until>` (`ended="Expirado"`).
- Menu de ações "⋯" (linha com 3+ ações ou ação perigosa): `<x-dropdown label>` + `<x-dropdown.item>` (`href`, ou `action` + `method` para formulário, `icon`, `danger`, aceita `data-confirm`).
- Lista vazia ("Nenhum ... encontrado"): `<x-empty icon="...">Texto</x-empty>` (`compact`, `tone="success"`, slot `action` para um botão); no painel da equipe, `<x-admin.empty>`.
- Data: `<x-date :value="$x" />` (Carbon, timestamp do jogo ou texto; `format="datetime|date|day|time|long|long-time|month|relative"`, `empty="—"`). Já põe fuso do servidor, português e dica ao passar o mouse. Proibido `->format('d/m/Y ...')`, `diffForHumans()` ou `Carbon::createFromTimestamp()` direto na view, exceto dentro de atributo HTML (aí `->format()` mesmo).
- Link para personagem: `<x-character.link :name="$nome" />` (`external` abre em outra aba). Nunca monte `route('characters', ['name' => ...])` à mão.
- Linha "Vocação · Level · Mundo": `<x-character.summary :vocation :level :world>` (vocação por nome ou número do jogo; só mostra o que for passado).
- Número: `<x-number :value="$x" />` (`decimals`, `compact` = "1,2 mi" com o valor exato na dica). Proibido `number_format()` na view; dentro de atributo ou texto montado em PHP, `App\Support\DisplayNumber::format($x)`.
- Gold do jogo: `<x-gold :value="$x" />` (`compact`). Online/offline: `<x-online-dot :online>` (`label`, `show-offline`, `offline-tone="danger"`, `pulse`); nada de bolinha `rounded-full bg-...` à mão.
- Texto copiável (código, ID, comando): `<x-copy :value="$x" />` (slot troca o que aparece); botão comum que copia: `data-copy-text="..."`.
- Janela modal: `<x-modal id title icon>` (`size sm|md|lg`, `tone info|question|success|warning|danger`, `:dismissible="false"`, `open`, slot `footer`); abre com `data-modal-open="#id"`, fecha com `data-modal-close`. Proibido `<dialog>` ou overlay montado à mão.
- Valor em Coins: `<x-coin />` antes do número (padrão = transferível; `:transferable="false"` para coins não transferíveis; `:size="24"` em destaque). Não use `<x-icon name="coins">` para saldo/preço.
- Ícones: só `<x-icon name="...">` com nomes do Lucide (https://lucide.dev/icons). Nunca cole `<svg>` nas views. Logo de marca que o Lucide não tem: salve o .svg em `resources/svg/brands/` e adicione o nome na lista `$brands` de `components/icon.blade.php`.
- Se um mesmo trecho de markup aparece 2+ vezes, vire componente (anônimo em `components/`, ou em subpasta, ex.: `components/account/…` → `<x-account.…>`). Nada de partial `_algo.blade.php` com `@include`: componentes de domínio ficam em `components/<área>/` (`<x-news.article>`, `<x-shop.steps>`, `<x-guild-war.card>`…).
- Todo componente novo: `@props([...])` na primeira linha SEM comentários dentro (o compilador do Blade quebra), bloco `{{-- --}}` com props e exemplos, `$attributes->merge()/->class()` no elemento raiz, e um exemplo em `resources/views/dev/ui.blade.php` (catálogo em `/dev/ui`, só local).

## 2. CSS
- Cores só por tokens. As cores do tema ficam no `@theme static` de `resources/css/app.css` e viram utilitários do Tailwind: use `text-muted`, `border-line`, `bg-surface`, `bg-parchment`, `text-link`, `text-success`, `text-danger`, `text-coin`… nas views (nunca `text-[var(--...)]` nem `[#hex]`). No CSS, `var(--color-...)`. Cor nova = token novo no `@theme`; não crie hex solto.
- Estilos de componente vão em `resources/css/components.css`, dentro de `@layer components`, com prefixo `rt-`. Assim utilities do Tailwind no `class` sempre vencem: não use `!` (important).
- Classe de página (`tk-`, `chr-`, `bz-`…) só para o que é realmente único daquela página. Tabela, card, badge e aviso novos usam o componente/estilo `rt-` existente.
- Depois de mudar CSS ou classes Tailwind: `npm run build`.

## 3. Blade / PHP
- Views sem lógica de negócio: consultas e cálculos ficam no controller ou em `app/Support`. Nada de `\App\Http\Controllers\...` dentro de view; passe os dados prontos.
- Nunca `window.confirm`/`alert`/`prompt` (janela nativa do navegador). Para confirmar uma ação: `data-confirm="Pergunta?"` no `<form>`, botão ou link (opcionais `data-confirm-title`, `data-confirm-button`, `data-confirm-variant`, e `data-confirm-type="Nome"` para exigir digitar o nome em ações sem volta), que abre o modal global `<x-modal.dialogs>`; no JS, `await confirmDialog({ message })` / `alertDialog({ message })`.
- Formulário POST já mostra spinner no botão e bloqueia envio duplo (JS). Formulário GET que demora: `data-loading`; para desligar: `data-no-loading`.
- Sem `onclick`/`onsubmit` inline: use `data-*` + `resources/js/app.js`. Já existem: `data-confirm="Pergunta?"` (em `<form>`, botão ou link), `data-copy="#alvo"`, `data-href` (linha clicável), `data-toggle-target`.
- Rotas: nomes em todas (`->name()`), `route('nome')` nas views (nunca URL fixa como `/shop`), controllers importados com `use`.
- Validação em Form Request quando passar de 3 regras; autorização em Policy/Gate.
- Textos fixos em português do Brasil. Mensagens de validação vêm de `lang/pt_BR/validation.php`; nome de campo novo em formulário → adicione em `attributes` lá (ex.: `'subject' => 'título'`).
- Arquivos em UTF-8 com LF (ver `.editorconfig`).

## 4. Antes de entregar
- `php artisan test --compact` precisa passar (feature tests cobrem as páginas).
- `vendor/bin/pint --dirty` para formatar PHP (o CI roda `pint --test` no projeto todo e falha se algo estiver fora do padrão).
- Mudou interface? Abra a página no navegador e confira (incluindo largura de celular).

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
