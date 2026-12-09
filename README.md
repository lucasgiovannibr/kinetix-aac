# Site do OT Server

Site oficial de um servidor de Tibia baseado no **[Canary](https://github.com/opentibiabr/canary)**. Tem notícias, contas, personagens, rankings, guildas, bazar, loja e suporte, e também faz o login e a criação de conta do client do jogo.

**Stack:** Laravel 13 (PHP 8.3) · Blade · Tailwind CSS v4 + Vite · JavaScript puro · MySQL · PHPUnit · Laravel Boost

---

## Funcionalidades

| Área | O que tem |
|---|---|
| **Público** | Notícias e "Últimas atualizações", calendário de eventos, informações do servidor, rates e stages, VIP, guia para iniciantes, download do client, mundos, equipe, documentos legais |
| **Comunidade** | Busca de personagens, rankings (highscores), últimas mortes, kill stats, banimentos, guildas e guerras, enquetes, Char Bazaar |
| **Conta** | Cadastro e login, recuperação de senha e Recovery Key, autenticação em dois fatores (app ou e-mail), sessões ativas, senha temporária, contas conectadas (Google, Discord, Twitch), badges, informações pessoais, exclusão de conta |
| **Personagens** | Criar, editar, ocultar, definir principal, agendar exclusão |
| **Loja** | Coins, VIP e assinaturas via Stripe, Game Codes, histórico de pedidos |
| **Suporte** | Tickets com categorias, anexos de imagem e respostas da equipe |
| **Streamers** | Programa de parceiros da Twitch (Live Store) |
| **Client do jogo** | `POST /api/login` (ou `/login.php`) e `POST /api/accountcreation`, compatíveis com o client 13+ e o OTClient |

---

## Requisitos

- PHP **8.3+** com as extensões `pdo_mysql`, `mbstring`, `openssl`, `gd`
- Composer 2
- Node.js 20+ e npm
- MySQL 8 (ou MariaDB): o **mesmo banco do Canary**
- Opcional: Docker, para subir o MySQL com `docker compose`

## Instalação

```bash
# 1. Dependências
composer install
npm install

# 2. Ambiente
cp .env.example .env
php artisan key:generate
# edite o .env: banco, nome do servidor, IP/porta do jogo (veja a tabela abaixo)

# 3. Banco (opcional: MySQL local via Docker)
docker compose up -d
php artisan migrate

# 4. Front-end
npm run build
```

`php artisan migrate` é seguro num banco que já tem o `schema.sql` do Canary: as tabelas do jogo que já existem são ignoradas (veja `app/Support/CanaryMigration.php`).

## Rodando em desenvolvimento

```bash
composer run dev          # servidor PHP + Vite (hot reload) + fila
# ou separado:
php artisan serve         # http://127.0.0.1:8000
npm run dev
php artisan schedule:work # tarefas agendadas (créditos da loja, exclusões)
```

Em produção, configure o cron do Laravel para rodar `php artisan schedule:run` a cada minuto e rode `php artisan optimize` no deploy (inclui o cache dos ícones).

## Configuração (.env)

Os valores do servidor ficam em `config/ot.php` e são lidos do `.env`. Os principais:

| Variável | Para que serve |
|---|---|
| `DB_*` | Banco do site (pode ser o mesmo do Canary) |
| `CANARY_DB_*` | Banco do jogo (contas, players, guildas…) |
| `OT_NAME` | Nome do servidor exibido no site |
| `OT_WORLD_NAME`, `OT_GAME_HOST`, `OT_GAME_PORT`, `OT_WORLD_LOCATION` | Mundo enviado ao client no login |
| `OT_AUTH_TYPE` | `session` ou `password`: tem que ser igual ao `authType` do `config.lua` |
| `OT_CANARY_CONFIG` | Caminho do `config.lua` do Canary (tipo de PvP, rates) |
| `OT_STAGES_LUA`, `OT_EVENTS_JSON` | Stages de experiência e calendário de eventos do Canary |
| `OT_CLIENT_VERSION`, `OT_CLIENT_DOWNLOAD_URL` | Versão e link de download do client |
| `OT_DISCORD_URL`, `OT_INSTAGRAM_URL`, `OT_WIKI_URL` | Links das redes |
| `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | Pagamentos da loja (webhook em `POST /stripe/webhook`) |
| `GOOGLE_*`, `DISCORD_*`, `TWITCH_*` | Login social (callback em `/connections/{provider}/callback`) |

Nunca envie o `.env` para o Git.

## Comandos do servidor

| Comando | O que faz |
|---|---|
| `php artisan ot:poll "Título" "Opção A" "Opção B" --days=7` | Cria uma enquete |
| `php artisan ot:game-code --days=30 --coins=0 --count=10` | Gera Game Codes |
| `php artisan ot:twitch-partner [canal] [--reject]` | Lista, aprova ou recusa streamers |
| `php artisan hints:import [arquivo]` | Importa as dicas da página inicial |
| `php artisan ot:shop-credit` | Credita pedidos pagos (roda sozinho pelo agendador) |
| `php artisan ot:delete-characters` | Executa exclusões agendadas (roda sozinho pelo agendador) |

## Estrutura

```
app/
  Console/Commands/   comandos ot:* acima
  Http/Controllers/   controllers do site e da API do client (Api/)
  Models/             models do site; Models/Canary/ = tabelas do jogo
  Support/            regras de negócio (Shop, Bazaar, Highscores, TwoFactor…)
resources/
  views/components/   componentes Blade reutilizáveis (x-button, x-card…)
  views/              páginas, agrupadas por área
  css/                app.css (tokens e páginas), components.css, rubinot.css (layout)
  js/app.js           comportamento das páginas (sem framework)
routes/web.php        site · routes/api.php: client do jogo
tests/Feature/        testes de cada página e fluxo
docs/                 guia de arquitetura e boas práticas
```

## Interface: componentes

Toda a interface é montada com componentes Blade em `resources/views/components/`. Não escreva botão, card ou alerta "na mão":

```blade
<x-panel title="Minha Conta" icon="user">
    <x-alert type="warning" icon="file-warning" title="Atenção">Esta ação é permanente.</x-alert>

    <x-card class="mt-3">
        <x-button :href="route('account.manage')" icon="settings">Gerenciar Conta</x-button>
        <x-button variant="danger" size="sm">Excluir</x-button>
    </x-card>
</x-panel>
```

| Componente | Uso |
|---|---|
| `x-panel` | Painel de página com cabeçalho |
| `x-button` | Botão ou link: `variant` (primary, secondary, success, danger), `size` (sm, md, lg), `icon`, `disabled` |
| `x-back-link` | Botão "Voltar para …" |
| `x-card`, `x-stat` | Caixa interna; número com legenda |
| `x-alert`, `x-status` | Mensagens: success, error, warning, info |
| `x-field`, `x-textarea`, `x-form-select`, `x-checkbox` | Campos de formulário com rótulo, dica e erro (`mark="required|optional"`) |
| `x-code-input` | Caixa de código 2FA / Recovery Key |
| `x-input`, `x-select` | Campos compactos dos filtros de lista |
| `x-badge` | Selo curto (status, tipo, conquista): 7 cores, `soft`, `pill`, `icon` |
| `x-table` | Tabela: lista com cabeçalho ou `variant="info"` (rótulo → valor) |
| `x-coin` | Ícone de Coin do servidor (padrão: transferível; `:transferable="false"` para não transferível; `size` em múltiplos de 12) |
| `x-pagination` | Paginação numerada |
| `x-news.article`, `x-shop.steps`, `x-shop.not-configured`, `x-guild.logo`, `x-guild-war.card`, `x-ticket.status`, `x-account.profile-form` | Componentes de domínio (antes eram partials `_*.blade.php`) |
| `x-icon` | Ícones do [Lucide](https://lucide.dev/icons) via Blade Icons (`<x-icon name="crown" />`); logos de marcas em `resources/svg/brands` |

Com `APP_ENV=local`, o catálogo de todos os componentes fica em **`/dev/ui`**.

## Qualidade

```bash
php artisan test --compact   # testes (precisam passar antes de cada commit)
vendor/bin/pint --dirty      # formatação do PHP
npm run build                # compila CSS/JS
```

## Para quem contribui (pessoas e IA)

- Regras do projeto: [`CLAUDE.md`](CLAUDE.md) / [`AGENTS.md`](AGENTS.md)
- Arquitetura, decisões e próximos passos: [`docs/guia-de-arquitetura.md`](docs/guia-de-arquitetura.md)
- O **Laravel Boost** está instalado: agentes de IA (Claude Code etc.) usam o servidor MCP de `.mcp.json` e as skills em `.claude/skills/`. Depois de atualizar pacotes, rode `php artisan boost:update`.

## Aviso

O layout visual foi inspirado em outro servidor, e a logo e as imagens de fundo atuais são provisórias. Troque-as pela identidade própria do servidor antes de publicar.

Tibia é marca registrada da CipSoft GmbH. Este projeto não tem relação com a CipSoft.
