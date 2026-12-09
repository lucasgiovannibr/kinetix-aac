# Guia de arquitetura e boas práticas — site do OT Server

Análise do projeto em 09/12/2026 e o padrão que ele deve seguir daqui pra frente.
As regras curtas (o "o quê") estão no `CLAUDE.md` / `AGENTS.md`; este documento explica o "porquê" e o plano.

---

## 1. Onde o projeto está hoje

**Stack:** Laravel 13 (PHP 8.3) · Blade · Tailwind CSS v4 via Vite · JS puro · MySQL (site) + banco do Canary (jogo) · PHPUnit (94 testes de feature).

### Pontos fortes
- **Testes de feature cobrindo as páginas** (94 testes, 922 asserções). Isso foi o que permitiu migrar 130 botões com segurança: qualquer view quebrada aparece como erro 500 no teste.
- **Lógica fora das views na maior parte:** `app/Support/*` (Bazaar, Shop, Highscores, TwoFactor…) concentra regra de negócio em classes testáveis.
- **Tokens de cor** já existiam no `:root` (`--btn-primary-*`, `--box-*`), o que facilita tema e consistência.
- Alguns componentes já existiam (`x-panel`, `x-icon`, `x-field`, `x-status`).

### Problemas encontrados
| # | Problema | Impacto |
|---|----------|---------|
| 1 | **Botões escritos à mão** em 127 lugares, com 5 variações (`rt-btn`, `-secondary`, `-success`, `-danger`, `-sm`) + `pager-btn` duplicando o mesmo visual | Qualquer ajuste visual exigia editar dezenas de arquivos; fácil esquecer um |
| 2 | **CSS fora de camada (`@layer`)**: as classes do site venciam as utilities do Tailwind. Por isso apareciam `!py-2`, `!p-2`, `!w-auto`, e `class="rt-btn py-2"` simplesmente **não fazia nada** (9 botões "grandes" eram iguais aos normais) | Bugs visuais silenciosos e uso de `!important` |
| 3 | **22 prefixos de CSS por página** (`tk-`, `chr-`, `si-`, `dl-`, `vp-`, `mng-`…) e **8 estilos de tabela diferentes** (resolvido: agora é tudo `<x-table>`) | Visual inconsistente entre páginas; CSS cresce a cada página nova |
| 4 | **95 cores hex soltas** em `app.css`, fora dos tokens | Trocar a paleta/marca vira caça ao tesouro |
| 5 | Formulários: `x-field` existe, mas só 9 arquivos usam; vários blocos label + input + `@error` escritos à mão | Mensagem de erro e acessibilidade inconsistentes |
| 6 | View acessando classes do backend (`\App\Http\Controllers\TicketController::SORTS`, `\App\Models\Ticket::CATEGORIES`) | Acoplamento: a view conhece o controller |
| 7 | `onclick=` / `onsubmit=` inline em 8 lugares | Mistura comportamento com markup; dificulta CSP |
| 8 | Rotas com nome de classe completo (`\App\Http\Controllers\...`) em vez de `use`; alguns links fixos (`href="/vip"`, `href="/shop"`) | Ler e renomear rotas fica mais difícil |
| 9 | **O projeto não está em Git** | Sem histórico, sem desfazer, sem revisão. É o risco nº 1 |
| 10 | Logo, fundo e nome visual copiados do RubinOT | Risco legal antes de publicar: precisa da marca própria |
| 11 | Laravel Boost não instalado (o `CLAUDE.md` pede) | Agentes de IA trabalham sem as diretrizes oficiais do Laravel para este projeto |

---

## 2. O que foi feito agora

### Componentes novos (`resources/views/components/`)
| Componente | Substitui | Uso |
|---|---|---|
| `<x-button>` | `rt-btn*`, `pager-btn` (130 usos) | `<x-button variant="danger" size="sm" icon="file-warning">Excluir</x-button>` |
| `<x-back-link>` | 13 botões "Voltar para …" | `<x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>` |
| `<x-alert>` | `rt-alert-*`, `dl-warning`, `pi-note` | `<x-alert type="warning" icon="file-warning" title="Atenção">…</x-alert>` |
| `<x-card>` | `<div class="rt-card">` (40 usos) | `<x-card as="form" method="GET" compact>…</x-card>` |
| `<x-stat>` | cartões "número + legenda" | `<x-stat label="Membros">{{ $n }}</x-stat>` |
| `<x-select>` | `<select class="hs-select">` (24 usos) | `<x-select name="status" :options="$opts" placeholder="Todos" />` |
| `<x-pagination>` | `@include('partials.pager')` | `<x-pagination :paginator="$guilds" label="guildas" />` |
| `<x-icon>` (reescrito) | 50 desenhos SVG colados à mão + 4 `<svg>` soltos nas views | Lucide via Blade Icons: 2.400+ ícones por nome, logos em `resources/svg/brands` |
| `<x-badge>` | 5 estilos de selo (`tk-status`, `wd-pvp`, `lg-badge`, `bd-chip`, `sh-bonus`) + 2 montados com Tailwind solto | `<x-badge variant="success">` · `soft` · `pill` · `<x-world.pvp-badge>` |
| `<x-textarea>`, `<x-form-select>`, `<x-checkbox>`, `<x-form.label>`, `<x-form.error>` | 23 blocos `label` + campo + `@error(...)<p class=...>` montados à mão | `<x-textarea name="body" label="Mensagem" mark="required" hint="..." />` |
| `<x-input>`, `<x-code-input>` | `<input class="rt-control">` nos filtros; `tf-box !w-40` repetido no 2FA | `<x-input name="search" :value="$s" />` · `<x-code-input autofocus />` |
| Componentes de domínio | 7 partials `_*.blade.php` com `@include` | `<x-news.article>`, `<x-shop.steps :step="2">`, `<x-guild-war.card>`, `<x-ticket.status>`… |
| `<x-table>` | 8 estilos de tabela (`rt-table`, `chr-table`, `chr-list`, `si-table`, `dl-table`, `vp-table`, `mng-info` e tabelas com Tailwind solto): 42 tabelas | `<x-table scroll>` (lista) · `<x-table variant="info">` (rótulo → valor) |

Componentes antigos ajustados: `x-status` agora usa `x-alert`; `x-field` usa as classes `rt-hint` / `rt-error`.

### CSS
- Novo `resources/css/components.css` com todos os estilos de componente **dentro de `@layer components`**. Resultado: `class="py-2"`, `w-full`, `mb-3` passados a um componente funcionam, sem `!`.
- Botão reescrito com **variáveis por variante**: uma regra de desenho só, cada variante troca 10 variáveis. Adicionar uma variante nova = 1 bloco de variáveis.
- Foco visível no teclado (`:focus-visible`) em todos os botões; link desativado usa `aria-disabled` e não é clicável.
- `hs-select` virou `rt-control` (o controle compacto dos filtros, usado também nos inputs de filtro).

### Ferramentas
- **Catálogo vivo em `/dev/ui`** (só com `APP_ENV=local`): mostra todas as variantes lado a lado. Todo componente novo ganha um exemplo lá.
- **Regras do projeto** no topo de `CLAUDE.md` e `AGENTS.md` (fora do bloco do Boost, para não serem apagadas quando o Boost for instalado).

Os 94 testes continuam passando.

---

## 3. O padrão a seguir (pesquisa de boas práticas)

### 3.1 Componentes Blade — como o Laravel recomenda
1. **Componente anônimo** (só o arquivo `.blade.php`) para UI. Componente com classe PHP (`php artisan make:component`) só quando precisa de lógica/injeção de dependência.
2. **`@props` na primeira linha**, com valores padrão. O que não for prop cai em `$attributes` e deve ir para o elemento raiz com `$attributes->merge([...])` ou `$attributes->class([...])`. Assim quem usa pode passar `id`, `wire:`, `data-*`, `aria-*`, `class` extra sem o componente precisar prever.
3. **Props pequenas e enumeradas** (`variant`, `size`) em vez de booleanos soltos (`primary`, `big`, `red`). Isso é o que Breeze/Jetstream, Flux e shadcn fazem.
4. **Slots nomeados** para regiões (`<x-slot:actions>` no `x-panel`) em vez de passar HTML em prop.
5. **Organização por pasta** quando crescer: `components/ui/*` (genéricos: button, card, alert) e `components/<domínio>/*` (ex.: `components/guild/war-card.blade.php` → `<x-guild.war-card>`). Os parciais com `_` (`guild-wars/_card`, `news/_article`, `shop/_steps`) são candidatos naturais.
6. **Cuidado conhecido:** não coloque comentários `//` dentro de `@props([...])` — o compilador do Blade se perde com `<x-…>` e parênteses ali (foi o erro 500 de hoje). Documente no bloco `{{-- --}}`.

### 3.2 Design system em camadas
```
Tokens (cores, fontes, espaçamentos)  → :root em app.css
  └─ Componentes base (rt-*)          → components.css (@layer components) + components/*.blade.php
       └─ Componentes de domínio       → components/<domínio>/*.blade.php (usam os base)
            └─ Páginas                 → views/* só compõem componentes + utilities de layout
```
Regra de ouro: **página não define cor nem desenho de controle**; só layout (grid, gap, margem) com utilities do Tailwind.

### 3.3 Tailwind v4
- Tema em CSS com `@theme` (já usado). Os tokens de cor do site podem migrar para `@theme` (`--color-primary` etc.) para virarem utilities (`bg-primary`, `text-danger`) e acabar com `text-[var(--color-danger)]` repetido em dezenas de views.
- Estilos próprios em `@layer components`; nunca soltos.
- `@source` para garantir que classes usadas só em PHP sejam encontradas (já existe para a paginação do framework).

### 3.4 Acessibilidade (WCAG 2.1 AA)
- Botão de ação = `<button>`; navegação = `<a>`. O `x-button` decide pela presença de `href`.
- Foco visível, contraste ≥ 4.5:1 no texto, `aria-disabled` em link desativado, `role="alert"` em erro (já no `x-alert`).
- Todo input com `<label for>` — o `x-field` garante isso; por isso usá-lo em todos os formulários.

### 3.5 Backend
- **Controller magro:** valida (Form Request), chama `app/Support` ou um Action, devolve view com dados prontos.
- **Form Requests** para validação e **Policies** para "pode fazer isso?" (líder da guilda, dono do personagem…).
- **Rotas** agrupadas por controller (`Route::controller(GuildController::class)->group(...)`), com `use` no topo e `->name()` em todas.
- **Config/env:** nada de `env()` fora de `config/*.php` (quebra com `config:cache`).
- **Segurança:** throttle nas rotas sensíveis (já existe), CSRF (padrão), não confiar em input do client do jogo.

### 3.6 Qualidade e processo
- **Git imediatamente** (`git init`, `.gitignore` já existe) + commits pequenos. Sem isso, nenhuma das outras práticas protege o projeto.
- **Pint** (`vendor/bin/pint`) para formatar PHP; rodar antes de cada commit.
- **Testes:** manter o hábito; adicionar testes de componente com `$this->blade('<x-button href="/x">Ok</x-button>')->assertSee('href="/x"', false)`.
- **CI** (GitHub Actions): `composer install` → `pint --test` → `php artisan test` → `npm run build` em cada push.
- **Laravel Boost** (`composer require laravel/boost --dev` + `php artisan boost:install`): dá aos agentes de IA as diretrizes oficiais da versão exata do Laravel/Tailwind e ferramentas para ler logs, rotas e o banco.

---

## 4. Plano recomendado (em ordem)

| Prioridade | Tarefa | Esforço |
|---|---|---|
| 🔴 Agora | Colocar o projeto no Git | 10 min |
| 🔴 Agora | Instalar o Laravel Boost | 5 min |
| 🔴 Antes de publicar | Trocar logo, fundo e nome visuais do RubinOT pela marca própria | variável |
| ✅ Feito | `x-field` em todos os formulários + `<x-textarea>`, `<x-checkbox>`, `<x-form-select>`, `<x-input>`, `<x-code-input>` | — |
| ✅ Feito | Cores do tema no `@theme static` (utilitários `text-muted`, `border-line`…); 0 hex e 0 `[var(--…)]` de cor nas views; 0 `!` | — |
| ✅ Feito | Partials `_*.blade.php` viraram componentes de domínio | — |
| ✅ Feito | `onclick`/`onsubmit` inline → `data-confirm`, `data-copy`, `data-href` + `app.js` | — |
| ✅ Feito | Controllers importados com `use`, todas as 117 rotas com nome, views só com `route()` | — |
| ✅ Feito | CI no GitHub Actions: Pint + build + testes + `composer audit` | — |
| ✅ Feito | Mensagens de validação em português (`lang/pt_BR`) | — |
| 🟡 Depois | Hex restantes em classes de página do `app.css` (cores decorativas únicas) e no `rubinot.css` portado | médio |
| 🟡 Depois | Classes `\App\Support\...` chamadas direto nas views (ex.: `Shop::money`) → helpers/dados prontos do controller | pequeno |
