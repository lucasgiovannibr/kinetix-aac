# Guildas — levantamento de regras, funcionalidades e páginas

Base para construir o sistema completo de guildas do site. Junta três fontes:

1. o que o site **já tem** hoje;
2. como o **servidor (Canary, `meu-server/canary/canary-main`)** lê e grava guildas — isso vira regra obrigatória, porque o site e o jogo usam o mesmo banco;
3. como o **Tibia oficial / RubinOT** funcionam (referência das telas), adaptado para o nosso servidor.

---

## 1. O que já existe no site

| Página | Rota | Situação |
|---|---|---|
| Lista de guildas + busca | `GET /guilds` (`guilds`) | Pronta. Logo é só a inicial (`<x-guild.logo>`), descrição usa `guilds.motd`. |
| Criar guilda | `GET/POST /guilds/create` (`guilds.create`, `guilds.store`) | Pronta: nome 3–29 letras/números/espaço, líder sem guilda, level ≥ `ot.guilds.min_level` (8), offline, senha da conta. |
| Página da guilda | `GET /guilds/{name}` (`guilds.show`) | Pronta: dados, líder, guild hall, membros com rank/vocação/level/online. Já calcula `canManage` (rank ≥ 2) e `isMember`, mas **não usa** ainda. |
| Candidaturas | `/guilds/{name}/applications` | Pronta: candidatar (msg 255), aceitar/recusar (rank ≥ 2, personagem offline), cancelar. Tabela do site `guild_applications`. |
| Guerras | `GET /guild-wars`, `/guild-wars/{war}` | Só leitura: ativas, histórico, top 5, kills da guerra. |

**Falta:** convites, painel do líder (membros, ranks, títulos, expulsar, passar liderança, dissolver), sair da guilda, logo e descrição de verdade, abrir/fechar candidaturas, declarar/aceitar/recusar guerra, data de entrada dos membros.

---

## 2. Como o servidor trata guildas (fatos que viram regra)

### 2.1 Tabelas (banco `canary`)

| Tabela | Campos | Quem escreve |
|---|---|---|
| `guilds` | `id, name (único), ownerid (único, FK players CASCADE), creationdata, motd (255), level, residence, balance, points` | Site cria/edita. **O jogo grava `balance`.** |
| `guild_ranks` | `id, guild_id, name, level` (3 líder, 2 vice, 1 membro) | Trigger `oncreate_guilds` cria os 3 ranks; site edita nomes. |
| `guild_membership` | `player_id (PK), guild_id, rank_id, nick (15)` | **Só o site.** O jogo só lê, no login. |
| `guild_invites` | `player_id, guild_id, date` | Só o site. O jogo usa só no Char Bazaar. |
| `guild_wars` | `id, guild1, guild2, name1, name2, status, started, ended, frags_limit, payment, duration_days` | Site cria/aceita; jogo encerra. |
| `guildwar_kills` | `killer, target, killerguild, targetguild, warid, time` | Só o jogo. |
| `houses.guildid` | guild hall | Jogo. |

Status de `guild_wars`: `0` convite · `1` ativa · `2` recusada · `3` cancelada · `4` encerrada.

### 2.2 Comportamento do jogo

1. **Tudo de guilda é lido no login.** `loadPlayerGuild` lê `guild_membership`, o rank e a lista de guerras ativas. Mudança feita pelo site num personagem **online** só vale no próximo login dele.
2. **A guilda fica em memória enquanto houver membro online** (`Game::addGuild`), com nome, ranks e `balance`. Some da memória quando o último membro sai, e aí o jogo **grava `balance`** de volta.
   - Renomear rank com membros online: quem está online continua vendo o nome antigo até a guilda descarregar.
   - **O site nunca pode alterar `guilds.balance`** com a guilda carregada: o jogo sobrescreve depois.
3. **MOTD (atualizado em 18/12/2026):** `IOGuild::loadGuild` passou a ler `motd` quando a guilda é carregada. No jogo, líder e vice-líder editam a mensagem pelo menu "Edit guild message" da aba da guilda (pacotes 0x9B/0xAE/0x9C do cliente 15.40); o servidor corta em 255 caracteres, grava em `guilds.motd` (`IOGuild::saveGuildMotd`) e reenvia ao canal. Mudança feita pelo site com a guilda já carregada só chega ao jogo pelo `guild_motd.lua` (no próximo login de um membro) ou quando a guilda descarrega e carrega de novo. O jogo também **grava `motd`**: o que o site mostrar é o último texto salvo por qualquer dos dois.
4. **Guerra (kills):** no `onDeath` (`data/scripts/creaturescripts/player/death.lua`), se vítima e matador estão em guildas diferentes com guerra `status = 1`, grava em `guildwar_kills`, avisa o placar no canal das duas guildas e, se algum lado chegou em `frags_limit`, encerra (`status 4`) e anuncia "X has just won the war against Y".
   - **`frags_limit = 0` encerra a guerra na primeira morte** (`kills >= 0`). O site precisa exigir limite ≥ 1.
   - A guerra só vale para quem logar **depois** de ela começar (a lista de guerras é carregada no login).
5. **Fim por tempo:** o globalevent `UpdateGuildWarStatus` (a cada 60 s) põe `status 4` quando `ended != 0` e `ended < agora`. Então, ao aceitar, o site grava `started = agora` e `ended = agora + duration_days × 86400`.
6. **Na inicialização do servidor** (`server_initialization.lua`) roda `DELETE FROM guild_wars WHERE status IN (0, 2, 3) ...`. **Todo convite de guerra pendente some quando o servidor reinicia**, e recusadas/canceladas não ficam no histórico. Precisa de patch (seção 6).
7. **`payment` (taxa de guerra) não é usado pelo jogo.** Cobrar taxa do banco da guilda pelo site esbarra no item 2 (o jogo sobrescreve `balance`).
8. **Banco da guilda** (NPC banker): qualquer membro deposita/vê saldo; **só rank ≥ 2 saca** ("guild withdraw").
9. **Canal "Guild Leaders":** só personagens com rank nível 3.
10. **Char Bazaar:** personagem em guilda **ou com convite em `guild_invites`** não pode ser leiloado; quando o leilão conclui, o jogo apaga membership e convites dele.
11. **`guilds.ownerid` tem FK com `ON DELETE CASCADE`:** apagar o personagem líder **apaga a guilda inteira** (ranks, membros, guerras). O servidor apaga personagens com `deletion` vencido na inicialização. Ou seja: **não se pode deixar o líder ser excluído** sem antes passar a liderança.

---

## 3. Regras de cada funcionalidade

### 3.1 Criar guilda *(existe)*
- Conta logada, senha confirmada, personagem da conta **vivo, sem guilda, offline**, level ≥ mínimo (config).
- Nome: 3–29 caracteres, começa com letra, letras/números/espaço simples, único (sem diferenciar maiúsculas).
- Ao criar: o fundador vira membro com rank nível 3 e `guilds.ownerid`; candidaturas pendentes dele são retiradas.
- **A acrescentar:** o fundador não pode ter exclusão agendada; apagar convites dele (`guild_invites`) ao criar.
- Sem fase "em formação": a guilda vale assim que é criada, sem mínimo de membros nem prazo (decisão 7.1).

### 3.2 Convidar personagens *(líder e vice)*
- Convida pelo **nome do personagem** → linha em `guild_invites (player_id, guild_id, date)`.
- Alvo precisa: existir, não estar marcado para exclusão, não estar em guilda, não ter convite pendente desta guilda.
- A guilda vê a lista "Convidados" (nome, data, quem convidou) e pode **cancelar** convites.
- O convidado vê o convite na página da guilda e em **Minha Conta**, e pode **aceitar** ou **recusar**.
- Aceitar: personagem offline (mesma regra de hoje), sem guilda → entra no menor rank; apagar **todos** os convites e retirar candidaturas pendentes dele.
- Convite não expira (o líder cancela).
- Sem limite de membros por guilda (decisão 7.6).

### 3.3 Candidaturas *(existe; ajustes)*
- **Abrir/fechar candidaturas** (líder e vice) — a tela do RubinOT mostra "Guild is accepting applications". Fechada: ninguém novo se candidata; as pendentes continuam.
- Bloco "Não pode se candidatar" explicando os requisitos (como no print): personagem da conta, sem guilda, sem candidatura pendente nesta guilda.
- Cada personagem tem **no máximo 1 candidatura pendente no total**, em qualquer guilda (decisão 7.6). Para tentar outra guilda, cancela a atual.
- Aceitar/recusar: já feito (rank ≥ 2, alvo offline). Ao aceitar, apagar também os convites do personagem.

### 3.4 Membros *(painel)*
| Ação | Quem | Regras |
|---|---|---|
| Mudar rank | Líder: qualquer membro para qualquer rank nível 1–2 (inclusive extras). Vice: só membros nível 1 entre ranks nível 1. | Ninguém vira nível 3 por aqui (isso é "passar liderança"). |
| Título (`nick`) | Líder e vice; o próprio membro pode editar o seu | Máx. **15** caracteres (limite da coluna). Letras, números, espaço. Aparece no jogo como `Nome (título)` após relogar. |
| Expulsar | Líder: qualquer um menos ele mesmo. Vice: só nível 1. | Se online, permitido com aviso "vale no próximo login" (decisão 7.2). |
| Sair da guilda | Qualquer membro, menos o líder | Confirmação (`data-confirm`). |
| Passar liderança | Só o líder | Para um membro (Tibia pede vice). Troca `ownerid`, o novo líder vai para o rank nível 3 e o antigo para nível 2. Pede senha. |
| Dissolver guilda | Só o líder | Pede senha. Bloquear com guerra ativa ou pendente. Apaga a guilda (CASCADE leva ranks, membros, convites). Saldo do banco é perdido — avisar. |

### 3.5 Ranks
- Líder renomeia os ranks (nome até ~30 caracteres, único dentro da guilda).
- **Ranks extras** (decisão 7.4): o líder cria ranks novos com poder de **vice (nível 2)** ou de **membro (nível 1)** — o Canary aceita mais de um rank por nível, porque o jogo procura o rank pelo `id`. Nunca outro rank nível 3.
- Apagar: só ranks extras e **só se estiverem vazios**. Os 3 originais não podem ser apagados.
- Ordem na lista de membros: nível do rank (maior primeiro), depois `id` do rank.
- Vice move membros só entre ranks nível 1; líder move entre quaisquer ranks nível 1 e 2.
- Novo membro entra no rank nível 1 **original** (o de menor `id`), não num extra.
- Aviso na tela: membros online veem o nome novo depois que todos saírem do jogo.

### 3.6 Perfil da guilda
- **Descrição** longa (tela do RubinOT, bloco "Description"): até ~1000 caracteres, texto puro com quebras de linha. Guardar em tabela do site.
- **MOTD** (`guilds.motd`, 255): frase curta, mostrada entre aspas no topo. Hoje a lista usa o MOTD como descrição — passar a usar a descrição (cortada) como no print.
- **Logo**: upload PNG/GIF/JPG, até 100 KB, redimensionado para 64×64; sem logo = escudo padrão. Guardar em `storage/app/public/guild-logos/{id}.png`.
- Quem edita: líder e vice (decisão 7.3).

### 3.7 Guerra de guildas
**Declarar** *(só o líder)*:
- Escolhe a guilda inimiga (busca por nome), **limite de frags** e **duração em dias**.
- Faixas sugeridas (Tibia): frags **10–1000**, duração **7–180 dias**. Nunca `frags_limit = 0`.
- Não pode: contra a própria guilda; se já houver guerra pendente ou ativa entre as duas.
- Cria `guild_wars` com `status 0`, `started = agora` (data do convite), `ended = 0`, `name1/name2` preenchidos.
- Taxa (`payment`): **fora da primeira versão** (seção 2.2, itens 2 e 7).

**Responder** *(só o líder da guilda convidada)*:
- **Aceitar** → `status 1`, `started = agora`, `ended = agora + dias`. Aviso: "vale para quem entrar no jogo a partir de agora".
- **Recusar** → `status 2`, `ended = agora`.

**Cancelar** *(líder que declarou, só enquanto `status 0`)* → `status 3`.

**Expiração do convite:** 72 h (é o que a query de limpeza do servidor já sugere). Mostrar "expira em".

**Fim:** automático por frags (jogo) ou por tempo (globalevent). O site já calcula vencedor e "por limite".

**Render-se** *(só o líder, guerra `status 1`, decisão 7.5)*: pede senha e confirmação; grava `status 4`, `ended = agora` e a guilda que se rendeu. O vencedor passa a ser **o outro lado, independente do placar**; a página mostra "vitória por rendição".
- Precisa de coluna nova `surrender_guild` (int, padrão 0) em `guild_wars` — seguro, porque o Canary sempre lista as colunas nas queries. O cálculo de vencedor em `GuildWarController::wars()` passa a olhar essa coluna primeiro.
- No jogo: a query de kills só conta guerras `status 1`, então mortes depois da rendição já não contam; quem está online continua vendo a guerra (caveira/escudo) até relogar.
- Anúncio no jogo ("X se rendeu a Y") não é possível pelo site; fica só na página.

### 3.8 Página pública da guilda (melhorias do print)
- Logo, mundo, data de fundação, MOTD entre aspas, cartões **Membros** e **Guild Hall**, bloco **Descrição**.
- Tabela de membros: Rank (ordenável), Nome e Título, Vocação, Level, **Data de entrada**, Status (online/offline), botão para **ocultar offline**.
- Botões: Guerras (com contagem), Candidaturas, e para membros: **Gerenciar** (rank ≥ 2) / **Sair da guilda**.
- Lista "Convidados" (Tibia mostra publicamente: nome + data).

### 3.9 Minha Conta
- Na lista de personagens: guilda e rank de cada um.
- Bloco "Convites de guilda" com aceitar/recusar.
- **Bloquear excluir personagem que é líder** de guilda (CASCADE, seção 2.2 item 11) — mensagem "passe a liderança ou dissolva a guilda antes".

---

## 4. Permissões (resumo)

| Ação | Líder (3) | Vice (2) | Membro (1) | Não membro |
|---|:-:|:-:|:-:|:-:|
| Ver guilda, membros, guerras | ✔ | ✔ | ✔ | ✔ |
| Candidatar-se / aceitar convite | — | — | — | ✔ (personagem sem guilda) |
| Sair da guilda | ✖ | ✔ | ✔ | — |
| Editar o próprio título | ✔ | ✔ | ✔ | — |
| Convidar / cancelar convite | ✔ | ✔ | ✖ | — |
| Aceitar / recusar candidatura, abrir/fechar | ✔ | ✔ | ✖ | — |
| Títulos de outros, expulsar, mudar rank | ✔ todos | ✔ só nível 1 | ✖ | — |
| Descrição, MOTD, logo | ✔ | ✔ | ✖ | — |
| Ranks (renomear/criar/apagar) | ✔ | ✖ | ✖ | — |
| Declarar / aceitar / recusar / cancelar guerra, render-se | ✔ | ✖ | ✖ | — |
| Passar liderança, dissolver | ✔ | ✖ | ✖ | — |

O "rank da conta" é o maior rank entre os personagens da conta na guilda (`Guilds::accountRankLevel`, já existe). Implementar como **`GuildPolicy`** (regra do projeto: autorização em Policy/Gate).

---

## 5. Páginas e rotas propostas

| Página | Rota (nome) | Conteúdo |
|---|---|---|
| Lista | `GET /guilds` (`guilds`) | + logo real, descrição cortada. |
| Criar | `/guilds/create` | Existe. |
| Guilda | `GET /guilds/{name}` (`guilds.show`) | + descrição, data de entrada, ocultar offline, convidados, botões Gerenciar / Sair. |
| Candidaturas | `/guilds/{name}/applications` | + abrir/fechar, bloco de requisitos. |
| **Gerenciar** | `GET /guilds/{name}/manage` (`guilds.manage`) | Abas: **Membros** (rank, título, expulsar) · **Convites** (convidar, cancelar) · **Ranks** · **Perfil** (descrição, MOTD, logo) · **Liderança** (passar, dissolver). |
| Ações de membro | `POST /guilds/{name}/members/{player}/rank` · `…/nick` · `DELETE …/members/{player}` | |
| Sair | `POST /guilds/{name}/leave` (`guilds.leave`) | |
| Convites | `POST /guilds/{name}/invites` · `DELETE /guilds/{name}/invites/{player}` · `POST …/invites/{player}/accept` · `…/decline` | Aceitar/recusar também em Minha Conta. |
| Perfil | `PUT /guilds/{name}/profile` · `POST …/logo` | |
| Ranks | `PUT /guilds/{name}/ranks` (renomear) · `POST …/ranks` (criar) · `DELETE …/ranks/{rank}` (apagar vazio) | |
| Liderança | `POST /guilds/{name}/leader` · `DELETE /guilds/{name}` | Pedem senha. |
| **Guerras da guilda** | `GET /guilds/{name}/wars` (`guilds.wars`) | Convites recebidos/enviados (aceitar, recusar, cancelar), formulário "Declarar guerra" (líder), ativas e histórico da guilda. |
| Declarar / responder | `POST /guilds/{name}/wars` · `POST …/wars/{war}/accept` · `…/decline` · `…/cancel` · `…/surrender` | |
| Guerras (geral) | `/guild-wars`, `/guild-wars/{war}` | Existem. |

Cada controller com Form Request para validação, `data-confirm` nos botões destrutivos, componentes do projeto (`<x-panel>`, `<x-table>`, `<x-field>`, `<x-badge>` para rank/status…).

---

## 6. Mudanças de dados e no servidor

### 6.1 Tabelas novas no banco do site
- `guild_profiles`: `guild_id (único)`, `description (text, null)`, `logo_path (null)`, `applications_open (bool, padrão true)`, timestamps.
- `guild_member_joins` *(ou um log de eventos)*: `guild_id`, `player_id`, `joined_at` — o Canary não guarda data de entrada. Membros atuais ficam sem data (mostrar "—") ou recebem a data de criação da guilda.
- *Opcional:* `guild_events` (entrou, saiu, expulso, rank, guerra) para um histórico da guilda — e daí se tira a data de entrada.
- Convites usam a tabela do Canary `guild_invites` (assim o Char Bazaar já bloqueia personagem convidado). Se quiser guardar "quem convidou", criar coluna/tabela do site à parte.

### 6.2 Patches no Canary
0. ✅ **`death.lua` — bug corrigido (09/12/2026):** `handleGuildWar` e `checkAndUpdateGuildWarScore` chamavam `local function`s declaradas mais abaixo no arquivo; em Lua isso vira global `nil`, então a primeira kill de guerra dava erro e **nenhuma kill de guerra era contada**. Agora as funções são declaradas antes.
1. ✅ **`server_initialization.lua`** (feito): trocar a limpeza para não apagar convites válidos nem o histórico:
   `DELETE FROM guild_wars WHERE status = 0 AND started + 72*3600 <= agora` (e manter `2`/`3`, ou apagá-los só depois de N dias).
2. ✅ **`death.lua` → `endGuildWarIfLimitReached`** (feito): só encerrar se `fragsLimit > 0` (proteção extra além da validação do site).
3. ✅ **MOTD no jogo:** primeiro feito pelo script de login `guild_motd.lua` (copia `guilds.motd` para a guilda em memória). Em 18/12/2026 o Canary passou a ler `motd` em `IOGuild::loadGuild` e a gravá-lo quando a mensagem é editada no jogo; o script ficou para pegar mudança do site com a guilda carregada.
4. *(Opcional, taxa de guerra)*: cobrar `payment` dentro do jogo (Lua no aceite ou no login do líder), nunca pelo site.

---

## 7. Decisões tomadas (09/12/2026)

1. **Guilda em formação:** não. A guilda vale assim que é criada.
2. **Personagem online:** misto. Entrar na guilda (aceitar convite ou candidatura) exige o personagem offline. Expulsar, mudar rank e título são permitidos com aviso "vale no próximo login".
3. **Perfil (descrição, MOTD, logo):** líder e vice editam.
4. **Ranks:** renomear os 3 padrão **e** criar ranks extras (nível vice ou membro); apagar só extras vazios.
5. **Guerra:** sem taxa por enquanto (cobrar só no futuro, dentro do servidor). **Render-se entra agora.**
6. **Limites:** 1 candidatura pendente por personagem no total; sem limite de membros.

---

## 8. Ordem sugerida de implementação

1. ✅ `GuildPolicy` (habilidades `guild.*` no Gate) + patches do Canary (6.2 itens 0–2) + bloquear exclusão de personagem/conta de líder + bloquear fundar guilda com personagem agendado para exclusão.
2. ✅ Convites (convidar, cancelar, aceitar, recusar — na página da guilda e em Minha Conta) + "Sair da guilda". Ainda não guarda quem convidou.
3. ✅ Painel **Gerenciar** (`/guilds/{name}/manage`): membros (rank, título, expulsar) e ranks (renomear, criar extras até 10, apagar extras vazios). O dono muda o título do próprio personagem na página da guilda.
4. ✅ Perfil (painel Gerenciar, líder e vice): descrição (tabela `guild_profiles`), MOTD, logo (PNG 64×64 em `storage/app/private/guild-logos`, servido por `/guilds/{name}/logo`) + página pública com descrição, data de entrada (`guild_member_joins`; quem já era membro fica com "—") e ocultar offline.
5. ✅ Candidaturas abrir/fechar (`guild_profiles.applications_open`) + bloco de requisitos + limite de 1 pendente por personagem + personagem agendado para exclusão não se candidata.
6. ✅ Guerras (página `/guilds/{name}/wars`, só o líder age): declarar (10–1000 kills, 7–180 dias), aceitar, recusar, cancelar, expiração de 72 h, render-se com senha (coluna `surrender_guild`, vencedor = o outro lado).
7. ✅ Passar liderança (só para um vice; o antigo líder vira vice) e dissolver (bloqueado com guerra ativa/pendente ou membro online; histórico de guerras fica). Ambos pedem senha, no painel Liderança do Gerenciar.
8. ✅ Registro de eventos (tabela `guild_events`, página `/guilds/{name}/events`, só membros): fundação, convites, entradas, saídas, expulsões, ranks, perfil, candidaturas, liderança e guerras (nas duas guildas). Só o que passa pelo site; fim de guerra por kills/tempo fica na página de Guerras. Apagado ao dissolver.
   ✅ MOTD no jogo sem recompilar: `data/scripts/creaturescripts/player/guild_motd.lua` lê `guilds.motd` no login e chama `guild:setMotd()` (vale a partir do próximo login; precisa reiniciar o servidor ou recarregar os scripts).
   Taxa de guerra continua fora (decisão 7.5): quando entrar, cobrar dentro do jogo, nunca pelo site.

Cada etapa com feature test (`tests/Feature/GuildTest.php` ou arquivos por área) e conferência no navegador (desktop e celular).
