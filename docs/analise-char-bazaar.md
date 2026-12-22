# Char Bazaar: análise completa para implementação

Data da análise: 09/12/2026. Referências usadas:

- a página salva do RubinOT (`TibiaWiki/Rubinot/Bazaar - RubinOT.html`, lista "Leilões Atuais", e os bundles JS dela: endpoints, campos, textos e validações);
- o FAQ oficial do Tibia, tópico *Character Auctions* (entradas 132, 191–203 e 220);
- **o nosso próprio servidor** (`meu-server/canary/canary-main/src/game/character_auction/*`, `config.lua`, migração `63.lua`). É ele quem manda: o site tem que seguir o mesmo contrato de banco.

---

## 1. Onde estamos e o que falta

| Parte | Quem faz | Situação |
|---|---|---|
| Criar o leilão (condições, preço inicial, data de fim, destaques) | Cliente 15.40 → servidor (pacote 0x76) | **Pronto no servidor** |
| Iniciar, encerrar, cobrar, pagar o vendedor, transferir o personagem, anular | Ciclo do servidor (`processAuctions`), no startup e no server save | **Pronto no servidor** |
| Cancelar leilão sem lance | Servidor (`/auction cancel <id>`, só GM) | Pronto no servidor e no site (página do leilão e Meus Leilões; `App\Support\BazaarCancellation`) |
| Listar leilões, histórico, meus leilões, meus lances, favoritos | Site | **Pronto (versão simples)** em `BazaarController` + `app/Support/Bazaar.php` |
| **Dar lance** | Site (no Tibia oficial os lances só existem no site) | **Falta. Ninguém grava em `character_auction_bids` hoje.** |
| Página de detalhes do leilão (abas) | Site | **Falta** |
| Modal "Resumo" na lista | Site | **Falta** |
| Pagar um leilão "aguardando pagamento" | Site/ciclo | O ciclo já tenta de novo a cada server save; falta mostrar isso no site |

Conclusão: o servidor está completo; o trabalho do site é **lance**, **detalhes**, **resumo**, **cancelar/abortar** e o **visual** da lista. O texto atual da lista ("Os lances são dados dentro do jogo") está errado e deve sair quando o lance existir.

---

## 2. Regras do Char Bazaar

### 2.1 Configuração do nosso servidor (`config.lua`)

| Chave | Valor | Uso |
|---|---|---|
| `characterAuctionFee` | 50 | Taxa do vendedor, em coins **transferíveis**, reservada ao criar |
| `characterAuctionCommissionPercent` | 12 | Comissão sobre o preço final, arredondada para baixo (a favor do vendedor) |
| `characterAuctionMinBid` | 57 | Menor preço inicial aceito |
| `characterAuctionMinDays` / `MaxDays` | 1 / 28 | Duração permitida (fansites citam 2–28 no oficial; ajustável) |
| `characterAuctionMinLevel` | 8 | Nível mínimo para leiloar |
| `PaymentDays` (código) | 7 | Prazo para o vencedor pagar |
| `MaximumItems` / `MaximumHighlights` (código) | 4 / 5 | Itens em destaque / argumentos de venda (store items contam como argumento) |

O site deve ler esses valores de um lugar só (sugestão: `config/ot.php` → `bazaar`), nunca espalhar números nas views.

### 2.2 Vendedor e personagem (validado pelo servidor ao criar)

Conta: só **um** leilão ativo por conta; 2FA; coins transferíveis ≥ taxa. Personagem: nível ≥ 8; sem casa, sem lance em casa, sem transferência de casa; fora de guild e sem convite; sem ofertas no Market; sem exclusão agendada; sem skull; em protection zone; sem logout block. Casado pode: é divorciado na venda.

Enquanto o leilão está pendente, ativo ou aguardando pagamento, **o personagem não loga** (`protocolgame.cpp`, `isPlayerOnAuction`). Por isso os dados dele ficam congelados e o site pode ler as tabelas do jogo direto para a página de detalhes. O site já bloqueia excluir personagem/conta nesse estado (`CharacterController`, `AccountExtrasController`).

### 2.3 Estados

O leilão começa **no próximo server save** depois de criado (`start_at`). O ciclo só roda no server save e no startup do servidor. Logo, entre `end_at` e o próximo server save o leilão continua com `status = 1` no banco: **o site precisa tratar `end_at <= agora` como encerrado** (sem lance, rótulo "Processando").

| `status` | Servidor | Rótulo no site (RubinOT) | Observação |
|---|---|---|---|
| 0 | Pending | "Iniciando em Breve" / "Prestes a Iniciar" | Aparece em Meus Leilões; não aparece em Leilões Atuais |
| 1 e `end_at > agora` | Running | "Ativo" | Aceita lance |
| 1 e `end_at <= agora` | Running (não processado) | "Processando" | Não aceita lance |
| 2 | AwaitingPayment | "Processando" | Vencedor tem até `payment_due_at`; o ciclo tenta cobrar a cada server save |
| 3 | Finished | "Finalizado" | Vendido (`bidder_account_id` preenchido) ou terminou sem lance |
| 4 | Cancelled | "Cancelado" (ou "Abortado", ver 2.6) | |
| 5 | Annulled | "Cancelado" | Vencedor não pagou |

`STATUS_LABELS` em `app/Support/Bazaar.php` já existe; acrescentar o caso "status 1 vencido = Processando" e diferenciar "Vendido" de "Sem lances" no status 3.

### 2.4 Lance (o que falta construir)

Regras do Tibia (FAQ 192 e 196), que o site deve reproduzir:

- Só com conta logada; **o vendedor não pode dar lance no próprio leilão**.
- O jogador informa o **limite máximo** que aceita pagar (lance por procuração, estilo eBay). Ele paga só o necessário para ficar na frente.
- Só valem **coins transferíveis** (`accounts.coins_transferable`).
- Ao dar o lance, **10% do limite fica reservado** (mínimo **51**). Ex.: limite 1.000 → reserva 100; subir para 2.000 → reserva total 200 (reserva mais 100).
- **Lance não pode ser cancelado.**
- Venceu e tem saldo: o servidor desconta no fim (usa a reserva primeiro). Venceu sem saldo: 7 dias para ter as coins; se não tiver, perde a reserva e o leilão é anulado.

Exemplo do FAQ (preço inicial 700): X dá limite 900 → X lidera; Y dá 800 → X continua, preço sobe para ~801; Y dá 1.000 → Y lidera pagando ~901. O FAQ é ambíguo em 1 coin no caso de um único licitante; **regra adotada** (ver decisões na seção 9):

```
mínimo do próximo lance = current_bid > 0 ? current_bid + 1 : start_bid

novo lance L da conta A (já validado L >= mínimo):
  se não há líder:                líder = A, bid_limit = L, current_bid = start_bid
  se A já é o líder:              só pode subir o próprio limite (L > bid_limit); current_bid não muda
  se L > bid_limit (do líder B):  líder = A, current_bid = min(bid_limit + 1, L), bid_limit = L   → B foi superado
  se L <= bid_limit:              líder continua B, current_bid = min(L + 1, bid_limit)          → A foi superado na hora
```

Empate (L == limite do líder): ganha quem deu primeiro. Mostrar ao usuário, depois do lance, se ele está vencendo ou se foi superado na hora.

**Contrato com o servidor** (o ciclo lê exatamente isto):

- `character_auctions.current_bid` = preço que o líder paga; `bid_limit` = limite do líder; `bidder_account_id` = conta do líder. O ciclo considera "tem lance" quando `bidder_account_id <> 0 AND current_bid > 0`.
- `character_auction_bids` = uma linha por lance: `auction_id`, `account_id`, `bid_limit`, `reserved` (reserva **acrescentada** por aquele lance), `created_at` (Unix). O ciclo soma `reserved` por conta.
- Reserva = mover coins: `coins_transferable -= X`, `coins_reserved += X` na mesma conta, e registrar em `coins_transactions` + `store_history` como o servidor faz (`recordCoins`, descrição tipo `Character Auction bid reserve (Nome)`).
- No fim, o servidor devolve a reserva de quem perdeu, usa a do vencedor, cobra o resto, paga o vendedor (`preço − comissão`), consome a taxa e move o personagem.

**Reserva de quem foi superado: devolvida na hora** (decisão 1). Zerar `reserved` das linhas da conta superada e voltar as coins para transferível, na mesma transação. O servidor continua devolvendo no fim o que ainda estiver reservado, então os dois lados ficam coerentes. A conta superada que der novo lance paga a reserva de novo.

**Transação** (obrigatória, o ciclo usa `SELECT ... FOR UPDATE` na mesma linha):

1. `SELECT ... FROM character_auctions WHERE id = ? FOR UPDATE` (conexão `canary`).
2. Validar: `status = 1`, `start_at <= agora < end_at`, conta ≠ vendedor, `L >= mínimo`, `L <= 999.999.999`, regra do líder (acima).
3. Calcular a reserva nova da conta: `max(51, ceil(L × 10%)) − soma(reserved da conta neste leilão)`; se > 0, `SELECT coins_transferable FROM accounts WHERE id = ? FOR UPDATE` e exigir saldo.
4. Gravar a linha em `character_auction_bids`, mover coins, atualizar o leilão, devolver a reserva do superado (se a decisão for "na hora").
5. Commit. Qualquer erro → rollback e mensagem.

Validação no PHP com Form Request (`PlaceBidRequest`) e a regra de negócio numa classe em `app/Support` (ex.: `BazaarBidding`), testável sem HTTP.

Mensagens (iguais às do RubinOT, já em pt-BR): "Você precisa estar logado para dar um lance.", "Por favor, insira um valor de lance válido.", "Você não pode dar lances no seu próprio leilão.", "Seu lance foi muito baixo.", mais "Coins transferíveis insuficientes para a reserva de X." e "Este leilão já terminou.".

**Fluxo de tela** (igual ao RubinOT): campo numérico + botão "Dar Lance" no card → página **Confirmar Lance** (`/bazaar/{id}/bid?amount=N`) mostrando personagem, lance atual, mínimo, seu limite, **reserva que será feita**, saldo transferível depois da reserva, aviso "lance não pode ser cancelado" → botão confirmar (POST, CSRF, `data-confirm` opcional) → volta para o leilão com `<x-status />`. Throttle na rota (ex.: `throttle:20,1`).

### 2.5 Fim e transferência (já feito pelo servidor; o site só mostra)

- Vendido: personagem vai para a conta do comprador (`players.account_id`), sai da guild, perde convites, divórcio, hirelings ganham nome novo, sai da VIP list do comprador. Fica no **mesmo mundo**. Leva tudo: inventário, depot, inbox, store inbox, stash, outfits, mounts, skills, quests, conquistas, bênçãos, charms, bestiary etc. (FAQ 198).
- Vendedor recebe `preço − floor(preço × 12%)` em coins **transferíveis**. No oficial essas coins podem ficar intransferíveis por até 120 dias (FAQ 199); **aqui não** (decisão 4).
- Só há troca de conta por leilão (FAQ 193); não existe venda direta.
- Leilão sem lance: termina, taxa não volta.

### 2.6 Cancelar e abortar

RubinOT separa dois botões em "Meus Leilões", que batem com `cancelOutcome` do servidor:

| Ação | Quando | Taxa | Texto RubinOT |
|---|---|---|---|
| **Abortar Leilão** | `status = 0` (ainda não começou) | **devolvida** | "Taxa será reembolsada" / "Leilão abortado com sucesso. X coins foram reembolsadas." |
| **Cancelar Leilão** | `status = 1`, sem lance | **perdida** | "Sem reembolso" / "Leilão cancelado com sucesso. Nota: Não há reembolso para leilões cancelados." |
| — | Já tem lance | impossível | — |

O site precisa reproduzir `CharacterAuction::cancelAuction` em PHP (mesma transação: lock do leilão, devolver ou consumir a taxa de `coins_reserved`, devolver reservas de lances, `status = 4`, `finished_at`). Autorização por Policy (`AuctionPolicy::cancel`: dono do leilão). Sugestão: gravar a diferença abortado/cancelado (hoje os dois viram 4); dá para inferir por `finished_at < start_at`.

Outros casos do FAQ 201 (conta deletada/congelada, erro técnico) são do servidor/suporte; não entram no site agora.

---

## 3. Páginas e rotas

RubinOT usa uma API JSON (`/api/bazaar?…`, `/api/bazaar/{id}?view=summary`, `/api/bazaar/{id}/watch` POST/DELETE, `/abort`, `/cancel`, `history`, `myauctions`, `mybids`, `mywatched`). Nós usamos Blade + JS puro, então:

| Rota (nome) | Método | O que faz | Existe? |
|---|---|---|---|
| `/bazaar` (`bazaar`) | GET | Leilões Atuais (status 1, `end_at > agora`) | Sim |
| `/bazaar/history` (`bazaar.history`) | GET | Encerrados nos últimos 30 dias, filtro "Apenas comprados" | Sim (falta o filtro) |
| `/bazaar/my-auctions` (`bazaar.mine`) | GET | Leilões da conta: prestes a começar, em andamento, finalizados, cancelados | Sim |
| `/bazaar/bids` (`bazaar.bids`) | GET | Leilões em que a conta deu lance + "Meu Limite de Lance" + vencendo/superado | Sim (falta o estado) |
| `/bazaar/watched` (`bazaar.watched`) | GET | Favoritos | Sim |
| `/bazaar/{auction}` (`bazaar.show`) | GET | **Detalhes do leilão** com abas | Não |
| `/bazaar/{auction}/summary` (`bazaar.summary`) | GET | Fragmento HTML do **Resumo** (modal), carregado por `fetch` | Não |
| `/bazaar/{auction}/bid` (`bazaar.bid`) | GET | **Confirmar Lance** | Não |
| `/bazaar/{auction}/bid` (`bazaar.bid.store`) | POST | Grava o lance | Não |
| `/bazaar/{auction}/cancel` (`bazaar.cancel`) | POST | Cancelar (com ou sem devolução da taxa) | Sim |
| `/bazaar/{auction}/watch` (`bazaar.watch`) | POST | Favoritar (já existe) | Sim |

Todas as páginas de usuário pedem login (`auth`); a lista e os detalhes são públicos.

---

## 4. Design

### 4.1 Tokens

O tema claro do RubinOT é o nosso (`resources/css/app.css` já tem as mesmas cores). Mapa para não inventar hex:

| RubinOT | Nosso token |
|---|---|
| `--box-content-bg #f4ecd8` | `bg-parchment` |
| `--box-inner-bg #d4c4a8` | `bg-surface` |
| `--box-inner-border #b8a888` | `border-line` |
| `--text-muted #5c4033` | `text-muted` |
| `--foreground #3d2314` | `text-ink` |
| `--text-link #1a4d7a` | `text-link` |
| `--color-danger #c0392b` | `text-danger` / `border-danger` |
| `--color-primary #c4a24d` | `text-primary` |
| botão primário (gradiente azul) | `<x-button>` (variante `primary`) |

As classes `.bz-*` atuais em `app.css` têm hex soltos (`#a8730a`, `#b8ab92`, `#e0a800`, `#fff3`): trocar por tokens ao refazer (regra 2 do CLAUDE.md).

### 4.2 Painel de filtros

Dentro de `<x-panel title="Leilões Atuais" icon="...">`, descrição curta, e uma caixa de filtros com **3 abas** (botões com `aria-pressed`), "Limpar filtros" e "Aplicar" no cabeçalho:

- **Geral**: Mundos (multiseleção) + Categoria de mundo ("(todos os tipos de PvP)", Open, Optional, Retro); Vocações (multiseleção: Sorcerer, Druid, Paladin, Knight, Monk); Nível mín–máx; Lance atual mín–máx; Ordenar por (Data de Término, Data de Início, Lance Atual, Nível, Nome) + direção ("menor / mais antigo", "maior / mais recente"); Buscar com seletor **Nome do Personagem / Nome do Item**.
- **Skills**: tipo de skill (Axe, Club, Distance, Fist, Magic Level, Shielding, Sword, "(sem tipo de skill)") + mín–máx; Magic Level mín–máx.
- **Extras**: Charm Points, Boss Points, Linked Tasks (mín–máx cada).

Hoje temos só vocação, nível, lance, nome e ordenação. Mundo só faz sentido se houver mais de um mundo; com um mundo, esconder. "Nome do Item" exige busca em `player_items`/`player_depotitems`/`player_inboxitems`/`player_stash` por id → precisa da tabela de nomes de itens (ver 6).

Contador "Resultados: 1.139" e paginação numerada (`<x-pagination>`) em cima e embaixo da lista.

### 4.3 Card do leilão (lista)

Grade com 14 px de espaço; card `bg-surface`, cantos 10 px, sombra leve, 12 px de padding. **Borda vermelha (`border-danger`) quando falta menos de 1 h**; o tempo restante também em vermelho.

```
┌──────────────────────────────────────────────────────────────────────┐
│ Nome do Personagem (link)                          [👁 Resumo] [☆]  │
│ Nível: 254 | Vocação: Master Sorcerer | Masculino | Mundo: Auroria   │
├────────┬────────┬───────────────────────────────┬───────────────────┤
│ outfit │ 2×2    │ Início do Leilão:  07 dez, 15:02│ [ valor       ] │
│ 64 px  │ itens  │ Tempo Restante:    11m 41s     │ [ Dar Lance    ] │
│ animado│ 33 px  │               09 dez 2026, 15:00│ ✓ Você está     │
│        │        │ Lance Atual:       51 ◎        │   vencendo       │
├────────┴────────┴───────────────────────────────┴───────────────────┤
│ ◇ 131 distance fighting (Loyalty bonus not included)                │
│ ◇ 36 Magic Level (Loyalty bonus not included)                       │
└──────────────────────────────────────────────────────────────────────┘
```

- **Cabeçalho**: nome em `text-link` 14 px semibold (vai para os detalhes); linha `text-xs text-muted` com nível, vocação, sexo e mundo (mundo em `text-link`). À direita, botão **Resumo** (ícone `scan-eye`, texto escondido no celular) e **estrela** (favoritar; cheia quando favoritado).
- **Corpo** (flex que quebra no celular):
  1. Caixa 68×68 com o **outfit animado** do personagem (looktype + cores + addons).
  2. Grade 2×2 de **4 itens em destaque** (33×33, `title` com o nome; "x5" no canto se quantidade > 1; "[Tier N]" no tooltip). Escondida no celular.
  3. Bloco de datas e preço: Início; Tempo Restante (+ data de fim pequena abaixo); "**Lance Mínimo**" quando não há lance, "**Lance Atual**" quando há; valor com `<x-coin />` (coin transferível).
  4. Caixa de lance (largura 144 px; 100% no celular): input numérico e `<x-button size="sm">Dar Lance</x-button>`. Se a conta deu lance: selo **Vencendo** (verde) ou **Superado** (vermelho) com o limite dela. Se é o dono: sem caixa de lance.
- **Rodapé** (borda superior): até 5 **argumentos de venda** em texto, cada um com o ícone da categoria (12 px). Ícones = `CharacterAuctionHighlightCategory` 0–14 (Skills, Gold, Achievements, Blessings, Store Items, Store Assets, Quests, Bestiary, Cyclopedia Map, Prey/Hunting Tasks, Daily Reward Streak, World Transfer, Exaltation, Bosstiary, Promotion Points). Extrair os ícones do cliente (`usp-category-N`), não copiar do RubinOT.

No **Histórico** o card troca a caixa de lance pelo estado (Finalizado/Cancelado/Processando) e "Lance Vencedor"; em **Meus Leilões**, por "Abortar Leilão"/"Cancelar Leilão" com o aviso de reembolso.

Viram componentes (regra 1 do CLAUDE.md): `<x-bazaar.card>`, `<x-bazaar.outfit>`, `<x-bazaar.item-slot>`, `<x-bazaar.highlight>`, `<x-bazaar.bid-box>`, `<x-bazaar.countdown>`, `<x-bazaar.filters>`.

**Contagem regressiva**: renderizar no servidor (`Bazaar::remaining`) e atualizar por JS com `data-countdown="{end_at}"` em `resources/js/app.js` (formato "3d 4h", "1h 56m", "11m 41s" na última hora). Datas em `America/Sao_Paulo`, formato "09 de dez. de 2026, 15:00".

### 4.4 Modal "Resumo"

Abre por cima da lista (Esc fecha, trava o scroll), carregado por `fetch` de `bazaar.summary` e guardado em cache no JS. Conteúdo:

- Topo: outfit 56 px, nome (link), "Nível · Vocação · Mundo", chips de destaque (ex.: "Soul War disponível", "Primal Ordeal disponível" — derivados de storages de quest).
- Duas colunas (`270px | 1fr`, uma coluna no celular):
  - **Esquerda**: Lance Atual/Mínimo e Tempo Restante; grade 4×N dos itens em destaque; skills em 2 colunas (Magic Level, Fist, Club, Sword, Axe, Distance, Shielding, Fishing; o maior em destaque); Achievement Points, Charm Points, Boss Points, Charm Expansion; "Extras" com ✓/✗: Slot de Hunting Task, Slots de Prey permanentes, Expansão de Task Semanal; Hirelings (quantidade, jobs, outfits).
  - **Direita**: abas compactas **Itens da Loja**, **Outfits**, **Montarias**, **Gems**, **Bestiário**, **Quests**, com "Mostrando X de Y".
- Rodapé: botão **Abrir leilão completo** → `bazaar.show`.

### 4.5 Página de detalhes (`/bazaar/{id}`)

Referência: `TibiaWiki/Rubinot/View Bazaar - RubinOT.html` (leilão #322168). O RubinOT carrega tudo com **uma** chamada (`/api/bazaar/{id}`) e pagina as abas no navegador. Nós renderizamos no servidor: aba Geral na carga, as outras via `?tab=items` (link normal, funciona sem JS) ou `fetch` do fragmento.

**Estrutura (de cima para baixo):**

1. **Voltar aos Leilões** (`<x-back-link>`).
2. **Hero** (flex, `space-between`):
   - à esquerda: sobretítulo `DETALHES DO LEILÃO · #322168` (10 px, maiúsculas, espaçamento .12em, `text-muted`); **nome** grande (22–28 px, bold, `text-link`, link para a página do personagem); linha `Nível: 1982 | Vocação: Master Sorcerer | Feminino | Mundo: Auroria` (12 px, `text-muted`);
   - à direita: **placa de status** (caixa 190 px, `bg-surface`, borda `border-line`): rótulo `STATUS` pequeno e o estado em 17 px com ícone — **Ativo** verde, **Abortado/Cancelado** `text-danger`, e os demais (Iniciando em Breve, Processando, Finalizado) em `text-ink`.
3. **Resumo** (caixa `bg-surface`, 14–16 px de padding):
   - linha principal (flex que quebra): **retrato** 68×68 com o outfit animado e o selo **Novo** no canto superior esquerdo (leilão iniciado há pouco — sugerimos < 24 h); grade **2×2 de itens** (33 px) com o **tier** num selo marrom no canto (`#aa7626` → criar token `--color-tier`); **datas** (Início do Leilão; Tempo Restante com ícone de relógio; data de fim pequena à direita); **preço** separado por borda à esquerda: "Lance Mínimo:"/"Lance Atual:" pequeno e o valor em 23 px `text-link` com a coin de 18 px;
   - **barra de lance** (borda superior, alinhada à direita): input 120 px + botão "Dar Lance" com ícone `gavel`. Mesmas regras da lista (dono não vê; leilão fechado não vê). Se a conta deu lance: "Vencendo"/"Superado" à esquerda da barra;
   - **argumentos de venda** (borda superior): até 5 linhas com ícone da categoria (14 px) + texto em `text-muted` 12 px.
4. **Painel "Detalhes do personagem"** (`<x-panel>`): grade `158px | 1fr`:
   - **menu de abas vertical** à esquerda (caixa arredondada, botões de 39 px com ícone 15 px + texto 11 px semibold + seta `chevron-right` só na aba ativa; ativa com fundo do cabeçalho do box e texto branco). Em tablet vira linha que quebra; **no celular vira um `<select>`** "Detalhes do personagem";
   - **conteúdo**: título da seção (16 px, bold, `text-link`, ícone 19 px, borda inferior) e o conteúdo da aba. Tabelas 12 px com linhas zebradas.
5. (Admin) caixa vermelha com informações internas do leilão — só para staff.

**Abas, ícone (Lucide), o que mostrar e de onde vem no Canary:**

| Aba | Ícone | Conteúdo (RubinOT) | Fonte no nosso banco | Fazer? |
|---|---|---|---|---|
| **Geral** | `layout-dashboard` | Duas tabelas lado a lado (uma coluna no celular). **Tabela 1**: Pontos de Vida, Mana, Capacidade, Bênçãos (`29/8` = cargas/tipos), Montarias, Outfits, Títulos. **Tabela 2 — skills com barra de progresso**: Axe, Club, Distance, Fishing, Fist, **Magic Level (barra azul)**, Shielding, Sword (barras verdes), cada uma com nível + `%` (2 casas). **Lista**: Data de Criação, Experiência, Ouro, Pontos de Conquista, Expansão de Charm (sim/não), Charm Points Disponíveis/Gastos, Minor Charm Echoes Disponíveis/Gastos, Sequência de Recompensa Diária, Pontos de Hunting Task, Tarefas Vinculadas, Expansão Permanente de Task Semanal, Slots de Prey Permanentes, Prey Wildcards, Hirelings, Trabalhos de Hireling, Outfits de Hireling, Exalted Dust (`663/4600`), Pontos de Boss, Pontos de Wheel (`8/1968`) | `players` (healthmax, manamax, cap, experience, balance + ouro em itens, maglevel/manaspent, skill_*/skill_*_tries, prey_wildcard, task_points, boss_points, forge_dusts/forge_dust_level), `player_charms`, `player_prey`, `player_taskhunt`, `player_hirelings`, `player_wheeldata`, `kv_store` (achievements/points, titles), storages de outfits/mounts. **% de skill** exige a fórmula de tries por vocação do Canary (`vocations.xml`: skill base e multiplicador). **Data de criação**: o Canary não grava; mostrar só se existir (`player_options`/site) | Sim |
| **Itens** | `backpack` | Total de itens únicos, busca, grade de itens com quantidade e tier; tooltip com imbuements e cargas; paginação | `player_items`, `player_depotitems`, `player_inboxitems`, `player_stash` (soma por item id + tier; atributos em BLOB) | Sim |
| **Cosméticos** | `sparkles` | Sub-abas com contagem: Outfits (com os 2 addons marcados), Montarias, Familiares, Auras, Telas de Login; "Mostrando X de Y" | `player_storage`: faixa `PSTRG_OUTFITS_RANGE_START` (10.001.000+) e `PSTRG_MOUNTS_RANGE_START` (10.002.001+, bits de 31 em 31), `PSTRG_FAMILIARS_RANGE_START` (10.003.000+). Auras/Telas de Login: sem sistema no servidor | Outfits, Montarias, Familiares |
| **Bênçãos** | `shield-check` | Nome da bênção + quantidade | `players.blessings1..8` | Sim |
| **Charms** | `zap` | Nome do charm, tipo, grau, custo | `player_charms` | Sim |
| **Títulos** | `crown` | Títulos desbloqueados | `kv_store` `titles` | Sim |
| **Bestiário** | `book-open` | Monstro, kills, completo; busca; paginação | `player_storage` `STORAGEVALUE_BESTIARYKILLCOUNT + raceId` + tabela de monstros (raceId → nome, kills para completar) | Sim (precisa da tabela de monstros) |
| **Mastery** | `crown` | Monstro, mastery (bônus ganhos 1/2/3) | sem equivalente confirmado | Não por agora |
| **Bosstiary** | `trophy` | Boss, etapa, kills; busca | `player_bosstiary` | Sim |
| **Gems** | `gem` | Gem, nível, Mod 1/2/3 (domínio, bônus lesser/regular/supreme) | `player_wheeldata` (BLOB) | Depois |
| **Proficiência** | `sword` | Arma, nível, XP, maestria, perks ativos | `kv_store` `weapon-proficiency` (por id de arma) | Depois |
| **Battlepass** | `trophy` | Temporada, deluxe, pontos da loja, passos resgatados | sistema do RubinOT; não temos | Não |
| **Quests** | `scroll-text` | Quest, missões feitas/em progresso; busca | `player_storage` + mapa de quests (storages → nome/missão) | Depois (precisa do mapa) |
| **Conquistas** | `trophy` | Total, busca, nome, pontos, grau (Normal/Raro/Elite), data | `kv_store` `achievements` (`unlocked`) + lista de conquistas do servidor | Sim |
| **Bounty** | `target` | Pontos de bounty, tokens de reroll, efeitos (dano, roubo de vida, loot, bestiário em dobro) com nível/valor | `players.bounty_points_earned` + sistema do servidor (confirmar) | Depois |
| **Hirelings** | `bot` | Quantidade, jobs liberados, outfits, lista (outfit, sexo) | `player_hirelings` + storages de jobs/outfits | Sim |

Observações de implementação:

- **`kv_store` guarda valores serializados (protobuf do Canary)**: o PHP precisa de um leitor para os tipos usados (inteiro, string, mapa). Fazer isso uma vez em `app/Support/CanaryKv.php`.
- Abas que dependem de tabelas de dados do cliente/servidor (nomes de itens, monstros por raceId, quests, conquistas) ficam para depois de importar esses dados (seção 6). Até lá, a aba não aparece.
- Como o personagem não loga durante o leilão, os dados não mudam: **cachear por leilão** (`Cache::remember("bazaar.details.$id", …)`) e montar tudo numa classe (`app/Support/BazaarCharacterDetails`), nunca na view.
- Componentes novos: `<x-bazaar.hero>` (nome + placa de status), `<x-bazaar.summary>` (o resumo do topo, reaproveitado no modal "Resumo" da lista), `<x-bazaar.skill-bar>`, `<x-bazaar.tabs>` (menu vertical + select no celular, JS com `data-*` em `app.js`).

**Tela Confirmar Lance do RubinOT** (mesmo arquivo de CSS): coluna central de 680 px; cabeçalho com ícone em caixa 48 px + título 23 px + subtítulo; **caixa do valor** grande (rótulo em maiúsculas e o lance em 38 px `text-link` com a coin); embaixo, 3 colunas com personagem/nível/mundo etc. (`dt` em maiúsculas 10 px); **aviso** com borda esquerda dourada; botões alinhados à esquerda. Nossa tela atual usa `<x-table variant="info">`; dá para trazer esse visual quando refizermos as telas do Bazaar.

---

## 5. Segurança e cuidados

- **Corrida com o servidor**: todo lance/cancelamento numa transação com `FOR UPDATE` no leilão e na conta, na conexão `canary`. O ciclo faz o mesmo, então não há venda com lance pela metade.
- Nunca aceitar lance com `end_at <= agora`, mesmo com `status = 1`.
- Coins: só transferíveis; nunca deixar `coins_transferable` negativo; registrar toda movimentação em `coins_transactions` e `store_history` (aparece no "Histórico da Loja" do jogador).
- Lance do próprio vendedor: bloquear pela **conta**, não pelo personagem.
- Throttle nas rotas POST; CSRF; Policy para cancelar; nunca confiar no `amount` da query string na confirmação (revalidar no POST).
- Valor máximo: 999.999.999 (limite do servidor) e inteiro positivo.
- Exclusão de conta com lance ativo: o FAQ (RubinOT `terminationReqNoBids`) exige "nenhum lance ativo" — acrescentar essa checagem em `AccountExtrasController` junto da de leilão.

---

## 6. Recursos visuais que faltam

1. **Imagens de itens** por id do cliente (RubinOT usa `objects/hd/{id}.gif`). Extrair do nosso cliente (pasta `PARSE-CLIENT`) para `public/images/items/{id}.gif` + um arquivo de nomes (id → nome) para tooltip e para o filtro "Nome do Item".
2. **Outfit animado** (looktype, cores, addons, montaria). RubinOT gera uma tira de 8 quadros e anima com CSS `steps(8)`. Precisa de um gerador de outfit (endpoint que monta o PNG a partir dos sprites) — serve também para a página de personagem.
3. **Ícones das categorias de destaque** (`usp-category-0…14`) e da coin transferível (já temos `<x-coin />`).

Sem isso o card funciona com fallback (sem imagem, só texto), então dá para entregar o lance antes.

---

## 7. Testes (feature, PHPUnit)

- Lance: primeiro lance; lance abaixo do mínimo; vendedor tentando dar lance; leilão vencido (`end_at` passado com status 1); leilão pendente; saldo insuficiente para a reserva; superar o líder (preço = limite antigo + 1); lance menor que o limite do líder (líder continua, preço sobe); líder subindo o próprio limite (reserva só da diferença); reserva mínima 51; devolução da reserva do superado.
- Cancelar/abortar: pendente devolve taxa; ativo sem lance perde taxa; com lance é recusado; só o dono.
- Páginas: lista, detalhes, resumo, confirmar lance (logado e deslogado).

A regra de preço/reserva deve ficar numa classe pura para ter teste unitário igual ao `character_auction_rules_test.cpp` do servidor.

---

## 8. Ordem sugerida

1. **Lance** (regra + transação + confirmar + mensagens) e estado vencendo/superado em "Meus Lances". Corrigir o texto "lances no jogo".
2. **Abortar/Cancelar** em "Meus Leilões".
3. **Card novo** da lista (componentes, contagem regressiva, borda de última hora, itens em destaque, ícones de categoria).
4. **Página de detalhes** com as abas que têm dados.
5. **Modal Resumo**.
6. Filtros Skills/Extras, "Nome do Item", "Apenas comprados".
7. Imagens de itens e gerador de outfit.

---

## 9. Decisões (tomadas em 09/12/2026)

1. **Reserva de quem é superado: devolvida na hora.** O site zera o `reserved` das linhas da conta superada e devolve as coins para transferível na mesma transação do lance novo.
2. **Primeiro lance pode ser igual ao preço inicial** (`L >= start_bid`). Depois disso, mínimo = `current_bid + 1`.
3. **Sem prorrogação do fim** (sem anti-sniping). `end_at` é fixo.
4. **Coins da venda não ficam bloqueadas:** o vendedor recebe transferível, como o servidor já faz. Nada muda no C++.
5. **Duração mínima continua 1 dia** (máximo 28). `config.lua` fica como está.
6. **2FA não é exigido para dar lance**; só o vendedor precisa (o servidor já cobra isso ao criar).

---

## Fontes

- RubinOT: páginas salvas `TibiaWiki/Rubinot/Bazaar - RubinOT.html` (lista) e `View Bazaar - RubinOT.html` (detalhes), com os bundles JS/CSS.
- FAQ oficial do Tibia, tópico *Character Auctions*: <https://www.tibia.com/support/?subtopic=gethelp&topicid=72> (entradas 132, 191, 192, 193, 195, 196, 197, 198, 199, 200, 201, 202, 203, 220).
- Duração 2–28 dias e comissão de 12% (não confirmados no FAQ): <https://www.tibiaqa.com/19216/how-long-does-an-auction-to-buy-a-character-take>, <https://www.tibiaqa.com/19228/what-happens-selling-price-commission-character-trade-doesnt-through>.
- Nosso servidor: `meu-server/canary/canary-main/src/game/character_auction/`, `config.lua` (linhas 400–409), `data-otservbr-global/migrations/63.lua`.
