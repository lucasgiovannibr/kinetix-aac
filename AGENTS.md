# Regras do projeto (OT Server — site)

Site do servidor (Laravel 13 + Blade + Tailwind v4 + JS puro, sem React). Leia `docs/guia-de-arquitetura.md` para o porquê de cada regra.

## 1. Interface: SEMPRE use componentes
- Nunca escreva à mão um elemento que já tem componente em `resources/views/components/`. Antes de criar markup novo, procure lá.
- Botões: `<x-button>` (variantes `primary|secondary|success|danger`, tamanhos `sm|md|lg`, `href` vira link, `icon`/`icon-right`, `disabled`, `block`, `as`). Proibido `class="rt-btn ..."` direto nas views.
- "Voltar para ...": `<x-back-link :href="...">`.
- Mensagens: `<x-alert type="success|error|warning|info">`; retorno de controller com `->with('status')` → `<x-status />`.
- Caixas internas: `<x-card>` (`as`, `title`, `compact`); número com legenda: `<x-stat label="...">`.
- Formulários: `<x-field>` para input com label/erro; `<x-select>` para filtros; paginação numerada: `<x-pagination :paginator="$x" label="..." />`.
- Painel de página: `<x-panel title icon>`; ícones: `<x-icon name>` (adicione o desenho novo no próprio componente).
- Se um mesmo trecho de markup aparece 2+ vezes, vire componente (anônimo em `components/`, ou em subpasta, ex.: `components/account/…` → `<x-account.…>`).
- Todo componente novo: `@props([...])` na primeira linha SEM comentários dentro (o compilador do Blade quebra), bloco `{{-- --}}` com props e exemplos, `$attributes->merge()/->class()` no elemento raiz, e um exemplo em `resources/views/dev/ui.blade.php` (catálogo em `/dev/ui`, só local).

## 2. CSS
- Cores só por tokens (`var(--...)` definidos em `:root` de `resources/css/app.css`). Não crie hex solto novo.
- Estilos de componente vão em `resources/css/components.css`, dentro de `@layer components`, com prefixo `rt-`. Assim utilities do Tailwind no `class` sempre vencem: não use `!` (important).
- Classe de página (`tk-`, `chr-`, `bz-`…) só para o que é realmente único daquela página. Tabela, card, badge e aviso novos usam o componente/estilo `rt-` existente.
- Depois de mudar CSS ou classes Tailwind: `npm run build`.

## 3. Blade / PHP
- Views sem lógica de negócio: consultas e cálculos ficam no controller ou em `app/Support`. Nada de `\App\Http\Controllers\...` dentro de view; passe os dados prontos.
- Sem `onclick`/`onsubmit` novos inline: use `data-*` + `resources/js/app.js`.
- Rotas: nomes em todas (`->name()`), `route('nome')` nas views (nunca URL fixa como `/shop`), controllers importados com `use`.
- Validação em Form Request quando passar de 3 regras; autorização em Policy/Gate.
- Textos fixos em português do Brasil; se o idioma for ativado, use `__()`.
- Arquivos em UTF-8 com LF (ver `.editorconfig`).

## 4. Antes de entregar
- `php artisan test --compact` precisa passar (feature tests cobrem as páginas).
- `vendor/bin/pint --dirty` para formatar PHP.
- Mudou interface? Abra a página no navegador e confira (incluindo largura de celular).

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
