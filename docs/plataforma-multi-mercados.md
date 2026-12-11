# Plano: Carmelito's como plataforma para mercados de encontro

**Situação:** as 9 etapas estão concluídas (09/12 e 11/12/2026). Em aberto: os preços
(seção 12), a revisão jurídica dos termos e os dados de contato em `config/site.php`.

O que a Etapa 7 entregou (planos), com as regras decididas em 11/12/2026:
- **Plano paróquia** (`churches.plan = 'parish'` com `valid_until`): aviso 15 dias antes
  (`PLAN_WARNING_DAYS`), 7 dias de tolerância depois do vencimento (`PLAN_GRACE_DAYS`) e,
  passada a tolerância, os encontros da paróquia ficam só para consulta e recebimento de
  pendências, como um mercado encerrado. Sem data de validade, o plano não vence.
  Tudo em `plan_state()`, `plan_expired()` e `plan_notice()` (`config/context.php`); o
  bloqueio é o mesmo `market_write_blocked()` do mercado encerrado.
- Plano vencido também não deixa criar encontro, criar mercado nem reabrir. O dono nunca
  é bloqueado e renova em `painel/church.php` (+1 mês ou +1 ano, contando da validade
  atual, ou de hoje se já venceu).
- **Avulso** (encontro independente, ou de paróquia sem plano): o mercado nasce liberado e
  o dono marca "pago" em `painel/gathering.php` (`markets.paid`). É só um registro, com o
  selo "Aguardando pagamento" no painel: NÃO bloqueia sozinho.
- Mover um encontro para uma paróquia (ou tirar dela) em `painel/gathering.php`: muda o
  endereço e leva mercados, vendas e pessoas junto.
- Sem cobrança automática: o dono recebe por fora e marca no painel.

A página de apresentação foi refeita no mesmo dia (`site/landing.css`): conta que o
sistema nasceu dentro de um encontro e mostra as telas desenhadas em HTML e CSS, com dados
de exemplo. Uma foto real entra sozinha se for salva como `assets/images/encontro.jpg`.

O que a Etapa 9 entregou (apresentação e termos, pasta `site/`):
- `site/index.php`: página do produto em `/`, para quem não está logado (quem está vai
  direto para o lugar dele). Sem cadastro aberto: botão "Entrar" e, se o WhatsApp de
  contato estiver preenchido, "Quero usar no meu encontro".
- `site/termos.php` em `/termos`: termos de uso e privacidade em linguagem simples,
  ligados no login, no convite e no rodapé. É um RASCUNHO que descreve o que o sistema
  faz; passar por alguém da área jurídica antes de vender para clientes de fora.
- `config/site.php`: WhatsApp de contato, nome do responsável, e-mail e data dos termos.
  O que ficar em branco não aparece.

O que a Etapa 8 entregou (personalização), feita antes da 7:
- `config/branding.php`: o encontro usa a logo e a cor dele; sem elas, as da paróquia;
  sem as da paróquia, as do Carmelito's.
- A logo fica NO BANCO (tabela `logos`, `database/migrations/2026-12-11-logos.sql`) e é
  entregue por `conta/logo.php`. Não usa pasta de uploads: no servidor a pasta do sistema
  é montada só para leitura, e no banco a logo já entra no backup. Só PNG, JPG e WEBP,
  até 500 KB, tipo conferido pelo conteúdo (SVG não entra).
- A cor é uma só (`primary_color`), precisa ser escura (os textos por cima são brancos) e
  gera as variações usadas pelo CSS (`branding_css()`).
- Telas: `admin/branding.php` ("Aparência", admin do encontro) e
  `paroquia/identidade.php` (admin da paróquia). Trocar o nome não muda o endereço.
- Onde aparece: tela de venda inteira e menu do vendedor (cor e logo), topo do painel do
  admin (logo e uma faixa da cor) e a tela do convite (logo). O restante do painel do
  admin continua verde: as cores dele estão escritas dentro de cada tela.

O que a Etapa 6 entregou (equipe e convites):
- Tabela `invites` (`database/migrations/2026-12-11-invites.sql`) e `config/invites.php`.
  O link é `/convite/CODIGO`, vale uma vez, e no banco fica só o resumo do código
  (`code_hash`): o link aparece uma única vez, na tela seguinte à criação
  (`conta/includes/invite-box.php`), com botão de WhatsApp e de copiar.
- Convite (7 dias): em Usuários (vendedor ou admin), e no bloco de administradores do
  painel do dono e do painel da paróquia. Quem não tem conta cria; quem tem entra com a
  senha dela. Criar o acesso direto, com senha, continua existindo.
- Senha nova por link (24 horas): o admin gera para contas que são só do encontro dele;
  para as demais, só o dono, em `painel/accounts.php` (lista de todas as contas, com
  desativar e apagar conta sem vínculo nem histórico).
- Pasta `conta/`: `convite.php`, `perfil.php` (nome; WhatsApp e senha pedem a senha
  atual) e `escolher.php` (onde entrar, para quem tem mais de um lugar).
- `auth_places()`, `auth_home_url()`, `auth_go_home()` e `require_account()` no
  `config/auth.php`: um lugar só vai direto; mais de um, tela de escolha.
- Com o mercado encerrado, a tela Usuários não grava (nem convite nem senha nova): quem
  resolve é o dono, pela lista de contas.

O que a Etapa 5 entregou (painel da paróquia, pasta `paroquia/`):
- Endereço `/paroquia-cidade/` (visão geral) e `/paroquia-cidade/encontro.php` (criar e
  editar encontro, com os administradores dele). O `index.php` da raiz reconhece a
  paróquia pelo primeiro pedaço do endereço; nome de arquivo tem ponto e nunca se confunde
  com o endereço de um encontro.
- `require_church_admin()` no `config/auth.php`: admin da paróquia (vínculo
  `church_admin`) ou dono. O admin da paróquia cai nesse painel ao entrar e vê a faixa
  "Voltar ao painel da paróquia" dentro dos encontros.
- Quem inclui ou tira administradores DA PARÓQUIA é só o dono (painel geral). O admin da
  paróquia cuida dos administradores dos encontros.
- O painel existe para qualquer paróquia com admin, com ou sem plano (o plano é a Etapa 7).
  Nome, logo e cores da paróquia ficam para a Etapa 8.

O que a Etapa 4 entregou (painel geral do dono, pasta `painel/`, endereço `/painel/`):
- `painel/index.php`: paróquias, encontros, mercado atual de cada um com vendido e a
  receber, mercados arquivados (recuperar) e a lista de quem é dono da plataforma.
- `painel/church.php` e `painel/gathering.php`: criar e editar paróquia e encontro
  (independente ou de paróquia), com endereço validado (`panel_slug_error()`), o primeiro
  mercado já aberto e os administradores de cada um. Plano, cobrança e validade da
  paróquia ficam só anotados (o bloqueio é a Etapa 7).
- `require_owner()` no `config/auth.php`: só `accounts.is_owner = 1` abre o painel. O dono
  cai no painel ao entrar e vê uma faixa "Voltar ao meu painel" dentro dos encontros.
- Encontro ou paróquia inativos param de abrir para todos, menos para o dono.
- Convite por link ficou para a Etapa 6: por enquanto o dono cria o administrador com
  WhatsApp e senha. "Marcar pagamento recebido" do avulso ficou para a Etapa 7.
- Atenção: a migração de contas marcou como dono TODAS as contas da antiga tabela
  `admins`. O painel avisa quando há mais de um dono e deixa tirar o acesso.

O que a Etapa 3 entregou (ciclo do mercado):
- Tela `admin/markets.php` ("Mercados"): encerrar, reabrir, arquivar, recuperar, renomear,
  criar o próximo (copiando categorias, produtos com estoque zerado e juros) e "ver este
  mercado" para consultar um anterior (`$_SESSION['view_market_id']`).
- Só um mercado aberto por encontro. Quem pode o quê está em `market_can()`
  (`config/context.php`): encerrar/criar = qualquer admin; reabrir/arquivar = admin da
  paróquia ou dono; recuperar = dono. No encontro independente só o dono reabre e arquiva.
- Mercado encerrado: todo POST é barrado no `config/auth.php`, menos as telas da lista
  `MARKET_CLOSED_WRITES` (receber pendências e a própria tela Mercados). Tela nova que
  grava já nasce bloqueada. Os botões continuam aparecendo; o bloqueio é no servidor.
- Vendedor só enxerga mercado aberto: ao encerrar, perde o acesso; no mercado novo
  precisa ser adicionado de novo em Usuários (a conta e a senha são as mesmas).
- Não precisou de SQL novo. O `tests/isolamento.php` ganhou a parte "ciclo do mercado".
- Ficou de fora: datas de início e fim do mercado e o registro de ações (`audit_log`).

Andamento da Etapa 2:
- [x] 2.1 Banco: `churches`, `gatherings`, `markets`, `memberships` e `market_id` nas 9
      tabelas do dia a dia (`database/migrations/2026-12-11-markets.sql`). Os dados de hoje
      viraram o encontro independente **Acamps**, mercado "2026" (id 1). `market_id` nasce
      com padrão 1, então o código antigo continua funcionando; o padrão sai na 2.3.
- [x] 2.2 Contexto único (`config/context.php`, carregado pelo `config/auth.php`): conta,
      igreja, encontro, mercado e papel. O papel vem de `memberships` (a coluna
      `accounts.role` ficou sem uso). Todas as consultas filtram por `market_id()`.
      A tela Usuários mostra só os vínculos do encontro/mercado atual; conta que também
      participa de outros encontros não tem nome, WhatsApp nem senha alterados por aqui.
- [x] 2.3 Roteiro de isolamento: `php tests/isolamento.php` (só banco local). Cria dois
      encontros de teste e confere leitura e escrita cruzadas em todas as telas e APIs
      (as novas entram sozinhas, pela pasta). `market_id` deixou de ter padrão
      (`database/migrations/2026-12-11-market-id-required.sql`).

**Regra para qualquer tela ou consulta nova:** começar com `$marketId = market_id();`,
filtrar toda consulta por `market_id = {$marketId}`, gravar `market_id` em todo INSERT e
rodar `php tests/isolamento.php` antes de publicar. Uma consulta sem filtro faz um
encontro ver os dados de outro.

Ainda sem tela para escolher o mercado quando a conta tem mais de um: entra no primeiro
(admin antes de vendedor, aberto antes de encerrado, mais novo primeiro). Fica para as
Etapas 4 e 6.
- [x] 2.4 Endereços `/acamps/...` e `/paroquia-cidade/encontro/...`. O `index.php` da raiz
      lê o endereço, descobre o encontro e inclui a tela de `admin/`, `vendedor/` ou `api/`
      (os arquivos e os links relativos continuam os mesmos). A tela de venda virou
      `vendedor/venda.php`. `auth_url()` monta os endereços com o prefixo do encontro.
      Endereço antigo (`/admin/x.php`) redireciona para o novo. Não precisou mexer no
      Caddy nem de `.htaccess`: o Caddy já manda endereço sem arquivo para o `index.php`.
      Local: `php -S localhost:8000 index.php`.

**Etapa 2 concluída em 11/12/2026.** Próxima: Etapa 3 (ciclo do mercado).

**Mudança no plano (11/12/2026): encontro independente.** O Acamps, primeiro cliente, não
pertence a nenhuma paróquia (reúne gente de várias). Então um encontro pode existir **sem
igreja** (`gatherings.church_id` vazio) e o endereço dele tem um nível só: `/acamps`.
O endereço de um encontro independente não pode repetir o de uma igreja. Na cobrança ele
funciona como o avulso (valor por mercado) e só o dono reabre ou arquiva. Onde este
documento diz "todo encontro pertence a uma igreja", vale esta regra nova.
A paróquia do dono (Santo Antônio, Cidade Ocidental, encontro Segue-me) ainda é um cliente
a conquistar: entra depois, pelo painel do dono (Etapa 4).

O que a Etapa 1 entregou:
- [x] 1. Contas e login — tabela `accounts`, `config/auth.php` (ponto único de login e
      permissão), login por WhatsApp ou usuário antigo, todas as telas de `admin/` só para
      administrador, venda e APIs só para quem está logado.
- [x] 2. Tela "Usuários" (`admin/accounts.php` e `admin/account.php`): criar vendedor/admin,
      trocar senha, desativar. Chama "Usuários" e não "Equipe" para não confundir com as
      equipes de quem compra.
- [x] 3. Tela do vendedor: menu `vendedor/includes/nav.php`, venda na raiz (com "lançar já
      paga"), `vendedor/vendas.php`, `vendedor/devedores.php`, `vendedor/total.php` e
      `api/person-payment.php`. Regra das pastas: `admin/` = só administrador;
      `vendedor/` e a raiz = qualquer conta logada. Vendedor não lança valor manual.
- [x] 4. "Vendido por Fulano": `created_by` gravado em compras, pagamentos e movimentos de
      estoque; aparece na tela da compra, na lista de compras, no histórico do estoque e
      no bloco "Vendas por vendedor" do relatório. Desconto e cortesia ainda não guardam
      quem fez (só o administrador faz).

Ficou para as próximas etapas: convite por link e redefinição de senha (Etapa 6), perfil
para a própria pessoa trocar WhatsApp e senha (Etapa 6).

Nesta etapa o papel fica em `accounts.role`; na Etapa 2 vira vínculo por mercado
(`memberships`).
**Brief fechado em:** 22/11/2026.
**Substitui e amplia:** [usuarios-e-permissoes.md](usuarios-e-permissoes.md) (aquele plano vira a Etapa 1 deste).

> **Para retomar:** "Leia o docs/plataforma-multi-mercados.md e vamos começar pela Etapa 1."
> Antes de cada etapa, refazer o inventário do código: o projeto continua recebendo
> funcionalidades entre uma conversa e outra.

---

## 1. A ideia

Hoje o Carmelito's é um sistema de um dono só: um login, um mercado, um banco de dados.

A ideia é virar uma **plataforma para mercados cristãos de encontro** — o mercadinho que
funciona durante os 3 ou 4 dias de um encontro. Várias paróquias e vários encontros usam
o mesmo sistema, cada um no seu espaço, com a sua cara, sem ver os dados dos outros.

Não é para mudar o que o sistema faz. É para **replicar** o que já existe e separar quem
pode fazer o quê.

---

## 2. Hierarquia

```
Plataforma (dono)
└── Igreja / paróquia            /sao-jose-taguatinga
    └── Encontro                 /sao-jose-taguatinga/segueme
        └── Mercado (edição)     o mercado de cada realização do encontro
```

### 2.1 Igreja
A paróquia, igreja ou comunidade. **Todo encontro pertence a uma igreja**, mesmo quando
a paróquia não contratou a plataforma (encontro avulso).

- Tem nome, endereço (`slug`), logo e cores.
- O endereço é `nome-da-paroquia-cidade` (ex.: `sao-jose-taguatinga`) e é **único na
  plataforma**. A cidade faz parte do endereço para não haver colisão entre paróquias
  de mesmo nome.

### 2.2 Encontro
Um encontro da igreja: Segue-me, Renascer, etc.

- Endereço único **dentro da igreja**: `/sao-jose-taguatinga/segueme`.
- Herda logo e cores da igreja e pode trocar pelos seus.
- Dois encontros iguais na mesma paróquia:
  - em épocas diferentes → são **mercados** (edições) do mesmo encontro;
  - ao mesmo tempo (raro) → nomes diferentes: `segueme-jovens`, `segueme-casais`.

### 2.3 Mercado (edição)
O mercado de **uma realização** do encontro. É aqui que mora tudo o que é do dia a dia,
e tudo é **volátil** — cada mercado começa do zero:

- categorias e produtos (preço, custo, estoque);
- pessoas e equipes (quem compra);
- compras, itens, descontos e cortesias;
- pagamentos e juros;
- movimentos de estoque;
- vendedores vinculados.

O endereço do encontro sempre abre o **mercado atual** (o aberto; se não houver, o último).
Os anteriores ficam no histórico.

Ao criar um mercado novo, há um botão opcional **"copiar categorias e produtos do mercado
anterior"**: copia nome, categoria, preço e custo, com **estoque zerado**. Pessoas, equipes
e vendas nunca são copiadas.

---

## 3. Planos e cobrança

O endereço é sempre o mesmo (`/igreja/encontro`). O que muda entre paróquia e avulso é
**só o plano contratado**.

| | Plano paróquia | Encontro avulso |
|---|---|---|
| Quem contrata | A paróquia | O próprio encontro |
| Painel da paróquia | Sim, com todos os encontros | Não existe |
| Encontros | Quantos quiser | Só o que contratou |
| Pagamento | **Anual ou mensal**, à escolha | **Valor único por mercado** — cada mercado novo paga de novo |
| Quem administra | Admin da paróquia + admins dos encontros | Admin do encontro |

- **Paróquia que contrata depois:** o encontro avulso passa a ficar sob o painel dela.
  O endereço **não muda**, porque a igreja já estava nele.
- **Assinatura vencida** (paróquia) ou **mercado não pago** (avulso): fica **só para
  consulta** — relatórios e recebimento de pendências. Sem novas vendas, sem novos mercados.
- **No início, sem pagamento automático.** O dono recebe por fora (Pix) e marca no painel
  o plano e a validade de cada cliente. Cobrança automática é um projeto à parte.
- **Sem limites** de vendedores ou mercados por enquanto.
- Preços, regras comerciais e forma de venda: **a definir pelo dono** (ver seção 11).

---

## 4. Níveis de acesso

| Nível | Painel | O que pode |
|---|---|---|
| **Dono da plataforma** | Painel geral | Tudo. Vê todas as igrejas e encontros, entra em qualquer um, convida, define plano e validade, encerra, reabre, arquiva, **recupera arquivados** e apaga de verdade. |
| **Admin da paróquia** | Painel da paróquia | Tudo nos encontros da paróquia dele: cria encontros e mercados, convida admins, entra em cada um e mexe em tudo, encerra, **reabre** e **arquiva** mercados. |
| **Admin do encontro** | Dashboard do mercado (o de hoje) | Tudo dentro do encontro: produtos, preços, custos, estoque, categorias, pessoas, equipes, juros, descontos e cortesias, relatório, vendedores, personalização. **Encerra** o mercado, mas não reabre. |
| **Vendedor** | Tela de venda | Vende, lança compra já paga, recebe pagamento, vê quem está devendo, vê as próprias vendas e o total do mercado. |

O vendedor **não**: cadastra nem altera produtos, preços, estoque, categorias, pessoas,
equipes ou juros; dá desconto ou cortesia; exclui compras.

### Situação do mercado

| Situação | Vendedor | Admin do encontro | Admin da paróquia | Dono |
|---|---|---|---|---|
| **Aberto** | vende e recebe | tudo | tudo | tudo |
| **Encerrado** | sem acesso | recebe pendências e vê relatórios | idem + **reabrir** | tudo |
| **Arquivado** | sem acesso | não vê | não vê | vê e **recupera** |

- **Encerrar:** admin do encontro, admin da paróquia ou dono.
- **Reabrir:** admin da paróquia (nos encontros dela) ou dono. No avulso, só o dono.
- **"Apagar" é arquivar:** o mercado some para a paróquia, mas o dono recupera se foi
  engano. Apagar de verdade é só com o dono.
- Tudo isso é barrado **no servidor**, não só escondido na tela.

---

## 5. Contas, vínculos e convites

### 5.1 Conta
- A conta é **da plataforma**: uma pessoa, um login, para sempre.
- Login: **número do WhatsApp + senha**.
- **Trocar o número:** a própria pessoa troca no perfil, logada e confirmando a senha.
  Quem perdeu o acesso pede ao dono.
- **Esqueci a senha:** o admin (para as contas do espaço dele) ou o dono gera um
  **link de redefinição** e manda pelo WhatsApp. Validade curta, uso único.

### 5.2 Vínculo
Liga uma conta a um nível, com um papel:

| Papel | Vínculo com | Dura |
|---|---|---|
| Admin da paróquia | a igreja | enquanto não for removido |
| Admin do encontro | o encontro | vale para todos os mercados dele |
| Vendedor | o **mercado** | até o mercado encerrar |

- Quando o mercado encerra, o vínculo do vendedor **congela**: ele não vê nem mexe em mais
  nada dali.
- Chamado para vender em outro mercado (do mesmo encontro ou de outro), usa a **mesma
  conta** e ganha um vínculo novo — "reativa o perfil".
- Uma conta pode ter vários vínculos. Com mais de um ativo, escolhe onde entrar depois
  do login.
- **Remover um vendedor no meio do encontro:** ele só perde o acesso. As vendas continuam
  registradas no nome dele.
- Pode haver **mais de um admin** por paróquia e por encontro.

### 5.3 Convites
Sempre por **link**, enviado pelo WhatsApp:

- o dono convida o admin da paróquia ou o admin de um encontro avulso;
- o admin da paróquia convida admins dos encontros;
- o admin do encontro convida outros admins e os vendedores.

Quem convida **escolhe o papel** do convite (admin ou vendedor). O link tem validade e só
funciona uma vez. Quem já tem conta só aceita; quem não tem, cria.

### 5.4 Registro de quem fez
Toda venda, pagamento, reposição de estoque, exclusão, desconto e cortesia guarda **quem
fez**. Aparece nas telas ("vendido por Fulano") e no relatório ("vendas por vendedor").
Quando o dono ou o admin da paróquia age dentro de um encontro, fica registrado no nome dele.

---

## 6. Endereços

| Endereço | O que é |
|---|---|
| `carmelitos.com.br/` | Página de apresentação da plataforma, com botão de login |
| `/login` | Login único. Depois de entrar, leva ao lugar da pessoa (ou à escolha, se tiver mais de um vínculo) |
| `/convite/CODIGO` | Aceitar convite ou redefinir senha |
| `/painel` | Painel geral do dono |
| `/sao-jose-taguatinga` | Painel da paróquia (só existe no plano paróquia) |
| `/sao-jose-taguatinga/segueme` | O encontro: vendedor cai na venda, admin cai no dashboard |
| `/sao-jose-taguatinga/segueme/...` | As telas do mercado (compras, produtos, estoque, relatório...) |

- Nomes reservados, que não podem ser endereço de igreja: `login`, `logout`, `painel`,
  `convite`, `perfil`, `admin`, `api`, `assets`, `config`, `database`, `docs`, `termos`.
- Endereços só com letras minúsculas, números e hífen.
- Precisa de um `.htaccess` na raiz para o Apache encaminhar esses endereços ao sistema.
  A hospedagem atual (cPanel) suporta.
- Os dados de hoje viram a **primeira igreja e o primeiro encontro**, com um mercado.

---

## 7. Telas novas

### 7.1 Página de apresentação (`/`)
O que é o Carmelito's, para quem serve, o que ele faz (fiado por pessoa e equipe, estoque,
pagamentos com juros, relatório) e o botão "Entrar". Sem cadastro aberto: clientes entram
por convite. Link para os termos de uso e privacidade.

### 7.2 Painel geral do dono (`/painel`)
- Igrejas: nome, endereço, plano, validade, quantos encontros.
- Dentro de cada igreja: os encontros, o mercado atual, a situação e o total vendido.
- Criar igreja e encontro; gerar convites.
- Definir plano e validade; marcar pagamento recebido.
- **Entrar** em qualquer painel de paróquia ou encontro. Uma faixa fixa no topo avisa
  onde está e tem o botão "Voltar ao meu painel".
- Mercados arquivados: ver e recuperar.

### 7.3 Painel da paróquia
- Todos os encontros dela, com o mercado atual, a situação e os totais de cada um.
- Criar encontro e mercado; convidar admins.
- Entrar em cada encontro (mesma faixa de aviso).
- Encerrar, reabrir e arquivar mercados.
- Identidade da paróquia: nome, logo, cores.

### 7.4 Admin do encontro
O dashboard e as telas de hoje, mais:

- **Equipe de venda**: convidar (admin ou vendedor), ver vínculos, remover.
- **Personalização**: nome, logo, cores (ou usar as da paróquia).
- **Mercados**: encerrar o atual, criar o próximo (com a opção de copiar produtos),
  ver os relatórios dos anteriores.

### 7.5 Vendedor
- Abre direto na **venda** (a tela inicial de hoje), simples e feita para celular.
- Menu curto: **Vender · Minhas vendas · Quem deve / receber · Total do mercado**.
- Pode lançar compra já paga, escolhendo a forma de pagamento (com juros).
- Não aparece nada de cadastro, estoque, juros, desconto, cortesia ou exclusão.

### 7.6 Perfil
Nome, trocar WhatsApp, trocar senha, e a lista dos mercados em que a pessoa está.

### 7.7 Termos de uso e privacidade
Página simples, publicada antes de abrir para clientes de fora: a plataforma guarda nomes
e dívidas de pessoas de várias organizações.

---

## 8. Banco de dados

**Um banco só para todos.** O isolamento é feito por uma coluna que diz a qual **mercado**
cada registro pertence.

### Tabelas novas

| Tabela | Guarda |
|---|---|
| `accounts` | Contas: nome, WhatsApp (único), senha, se é o dono da plataforma, ativa |
| `churches` | Igrejas: nome, `slug` (único), cidade, logo, cores, plano (paróquia ou nenhum), tipo de cobrança (anual/mensal), validade |
| `gatherings` | Encontros: igreja, nome, `slug` (único na igreja), logo e cores próprios (opcionais) |
| `markets` | Mercados: encontro, nome (ex.: "2026"), datas, situação (aberto/encerrado/arquivado), pago (avulso), quem encerrou e quando |
| `memberships` | Vínculos: conta, papel, e a igreja, o encontro ou o mercado; situação |
| `invites` | Convites e redefinições de senha: código, tipo, papel, alvo, validade, usado por |
| `audit_log` | Ações importantes: quem, o quê, onde, quando |

A tabela `admins` de hoje é migrada para `accounts` + `memberships`.

### Tabelas que ganham `market_id`

`categories`, `products`, `teams`, `people`, `purchases`, `purchase_items`,
`purchase_payments`, `stock_movements`, `payment_fees`.

- Unicidades passam a valer **dentro do mercado** (ex.: nome de categoria).
- `payment_fees` passa a ter uma linha por forma de pagamento **por mercado**.

### Tabelas que ganham "quem fez" (`created_by` → `accounts.id`)

`purchases`, `purchase_payments`, `stock_movements`, e os registros de desconto/cortesia.

### Migração dos dados atuais
Criar uma igreja, um encontro e um mercado para o que existe hoje, e marcar todos os
registros com esse mercado. Registros antigos ficam sem "quem fez".
A tabela antiga `payments`, sem uso, pode ser removida nessa migração.

---

## 9. O ponto que exige cuidado

Hoje **cada tela faz suas próprias consultas**, sem noção de igreja, encontro ou mercado.
São cerca de 35 arquivos PHP em `admin/` e `api/`, cada um com a sua checagem de login.

Com vários clientes, **toda** consulta precisa filtrar pelo mercado certo. Uma consulta
esquecida faz um encontro ver ou alterar dados de outro. Esse é o maior risco do projeto.

Como reduzir o risco:

1. **Um ponto único de contexto** (`config/context.php`): a partir do endereço e da sessão,
   descobre a conta, a igreja, o encontro, o mercado e o papel — e barra quem não tem
   vínculo. Toda página começa por ele, no lugar do `if (!isset($_SESSION['admin_id']))`
   repetido.
2. **Funções de permissão** (`can('sell')`, `require_role(...)`), chamadas em todo lugar
   que grava. Esconder botão não protege nada sozinho.
3. **IDs vindos do navegador sempre conferidos com o mercado**: abrir a compra nº 50 de
   outro encontro tem que dar "não encontrado".
4. **Roteiro de isolamento**: dois encontros de teste em igrejas diferentes, e uma
   sequência que tenta, logado em um, ler e alterar cada tipo de registro do outro.
5. **Mercado encerrado, arquivado ou com plano vencido bloqueia no servidor.**

---

## 10. Ordem de construção

O sistema continua funcionando ao fim de cada etapa.

| Etapa | Entrega | Como saber que terminou |
|---|---|---|
| **1. Contas e papéis** | `accounts`, login por WhatsApp, papéis admin e vendedor no mercado atual, bloqueio no servidor, tela do vendedor, "vendido por" | um vendedor entra, vende e recebe, e não consegue abrir nem gravar nada de admin |
| **2. Igrejas, encontros e mercados** | as tabelas novas, `market_id` em tudo, endereços `/igreja/encontro`, contexto único, dados atuais migrados | dois encontros de teste não enxergam nada um do outro (roteiro de isolamento) |
| **3. Ciclo do mercado** | encerrar, reabrir, arquivar, recuperar; mercado novo com cópia de produtos; relatórios dos anteriores; congelamento dos vendedores | mercado encerrado recusa venda; admin ainda recebe; vendedor perde o acesso |
| **4. Painel geral do dono** | igrejas, encontros, convites, entrar nos painéis, plano e validade | cliente novo é criado e convidado sem tocar no banco |
| **5. Painel da paróquia** | visão de todos os encontros, criar encontro, convidar admins, entrar em cada um | uma paróquia com dois encontros administra os dois de um lugar só |
| **6. Equipe e convites** | convites por link com escolha de papel, redefinição de senha, perfil, conta com vários vínculos | o mesmo vendedor trabalha em dois mercados com uma conta só |
| **7. Planos** | paróquia × avulso, validade, modo consulta quando vence, mover avulso para a paróquia | plano vencido deixa o encontro só para consulta |
| **8. Personalização** | nome, logo e cores por igreja e por encontro | dois encontros com caras diferentes |
| **9. Apresentação e termos** | página em `/` com login, termos de uso e privacidade | visitante entende o produto e consegue entrar |

A Etapa 1 pode ir ao ar sozinha e já entrega o "vendido por Fulano" no mercado atual.
A Etapa 2 é a mais delicada: mexe em todas as tabelas e em todas as telas.

---

## 11. Infraestrutura

- A hospedagem atual (Turbo Cloud, cPanel) atende no começo.
- Mudanças de banco continuam sendo scripts em `database/migrations/`, rodados no
  phpMyAdmin **antes** do deploy. A migração da Etapa 2 altera todas as tabelas:
  **backup completo do banco antes** e ensaio numa cópia.
- Logos enviadas pelos clientes precisam de uma pasta fora do git, que o deploy não apague,
  com validação do tipo e do tamanho da imagem.
- Com vários clientes dependendo do sistema durante um encontro, vale um **backup
  automático diário** (hoje é manual).

---

## 12. Ainda em aberto

1. **Modelo de negócio.** O dono vai explicar como quer que funcione a venda da
   plataforma: preços da paróquia (anual e mensal) e do mercado avulso, e eventuais
   limites por plano. Até lá: sem limites, e plano e validade marcados à mão.
2. **Como a paróquia e o encontro avulso chegam até a plataforma** (hoje: só por convite
   do dono).

### Raciocínio para chegar nos preços (ponto de partida, não tabela)

Os valores não travam a construção: o sistema só guarda o plano e a validade.

- **Começar pelo avulso.** O cliente compara com o que o mercado dele fatura no encontro.
  Faixa para testar nas conversas: 1% a 3% do faturamento típico de um mercado,
  cobrado como **valor fixo**.
- **Paróquia a partir do avulso.** O anual precisa compensar para quem faz dois ou três
  encontros por ano: algo como o preço de dois avulsos, com encontros ilimitados.
  O mensal é o anual dividido por 12 com um acréscimo, para o anual parecer vantagem.
- **Testar antes de fixar.** Os primeiros clientes (o próprio encontro do dono e um ou
  dois conhecidos) entram de graça ou com desconto, em troca de uso real e da resposta
  "quanto você pagaria?".
- **Evitar no começo:** cobrar porcentagem das vendas (obriga a auditar o cliente),
  muitos planos (bastam paróquia e avulso) e limites por plano.
- **Custo a considerar:** hospedagem e domínio são baixos; o custo real é o tempo de
  suporte nos fins de semana de encontro, maior nas paróquias.

As faixas acima não vêm de pesquisa de mercado; servem só para abrir a conversa com os
primeiros clientes.
