# Carmelito's Minimercado

Sistema simples para controlar as vendas de um minimercado de encontro de igreja:
quem comprou, quem está devendo, o que foi vendido e o que sobrou no estoque.

Site: https://carmelitos.com.br/

## O que o sistema faz

- **Venda** – escolhe a equipe, a pessoa e os produtos, e lança a compra. Toda compra
  lançada pela tela inicial nasce como pendente (fiado).
- **Compras e pagamentos** – lista quem está devendo, marca como pago (uma compra ou
  todas as pendentes da pessoa) e exclui compras.
- **Formas de pagamento e juros** – cada pagamento registra a forma (Dinheiro, Pix,
  Crédito, Débito, Link de pagamento). Crédito, Débito e Link podem ter uma porcentagem
  de juros, calculada **uma vez por pagamento**, sobre o total pago.
- **Estoque** – cada produto tem uma quantidade. A venda dá baixa, excluir a compra
  devolve. Com 5 unidades ou menos o produto fica em vermelho. Reabastecimentos e
  correções ficam no histórico.
- **Relatório** – valores vendidos/recebidos/a receber, pagamentos por forma, juros,
  produtos mais vendidos, vendas por categoria e por dia, e o que sobrou no estoque.
  Pode ser impresso ou salvo em PDF.
- **Cadastros** – pessoas, equipes, produtos e categorias.

## Tecnologia

- PHP puro (sem framework), com PDO
- MySQL / MariaDB
- HTML, CSS e JavaScript sem bibliotecas
- Hospedagem na VPS da 2N, com Caddy e PHP-FPM (deploy pelo `deploy.sh`)

## Estrutura

```
index.php               Lê o endereço (/acamps/...) e abre a tela do encontro
assets/                 CSS, JS e imagens
vendedor/               Telas de qualquer conta logada
  venda.php             Tela de venda (página inicial do encontro)
  vendas.php, devedores.php, total.php
admin/                  Área administrativa (só administrador)
  index.php             Dashboard
  accounts.php, account.php   Usuários do encontro
  purchase.php          Nova compra (pode já lançar como paga)
  purchases.php         Compras agrupadas por pessoa + marcar como pago
  purchase-view.php     Detalhe de uma compra
  people.php, person.php, teams.php, team.php
  products.php, product.php, categories.php, category.php
  stock.php             Estoque: repor e corrigir quantidades
  stock-history.php     Histórico de reabastecimentos e correções
  fees.php              Juros por forma de pagamento
  report.php            Relatório de vendas
  includes/             Cabeçalho, rodapé e modal de pagamento
api/                    Endpoints JSON usados pelas telas
config/
  database.php          Conexão com o banco (NÃO vai para o git)
  auth.php              Login e permissão: toda tela começa por ele
  context.php           Em qual mercado a conta está e com qual papel
  security.php          Token CSRF
  stock.php             Regras do estoque (limite de "acabando", movimentos)
  payments.php          Formas de pagamento, juros e registro de pagamentos
database/               Scripts SQL de cada mudança no banco
tests/isolamento.php    Confere que um encontro não vê nem altera o outro
docs/                   Documentação e planos de melhorias futuras
```

Cada encontro tem o seu endereço: `/acamps/` (independente) ou
`/paroquia-cidade/encontro/` (de uma paróquia). As telas são as mesmas para todos;
os dados são separados por mercado (`market_id`). O plano completo está em
`docs/plataforma-multi-mercados.md`.

**Ao criar ou mudar uma tela:** começar com `$marketId = market_id();`, filtrar toda
consulta por `market_id = {$marketId}`, gravar `market_id` em todo `INSERT` e rodar
`php tests/isolamento.php` antes de publicar.

## Rodando no computador

1. Ter PHP 8 e MySQL/MariaDB instalados.
2. Criar o banco `carmelitos` e importar um backup do banco do site
   (os arquivos de backup `.sql` não ficam no git).
3. Criar o arquivo `config/database.php` (modelo abaixo).
4. Na pasta do projeto:

   ```
   php -S localhost:8000 index.php
   ```

   O `index.php` no fim é necessário: é ele que entende os endereços dos encontros.

5. Abrir `http://localhost:8000` e fazer login.

### Modelo do `config/database.php`

```php
<?php

$host = '127.0.0.1';
$dbname = 'carmelitos';
$username = 'SEU_USUARIO';
$password = 'SUA_SENHA';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {
    die('Erro ao conectar ao banco de dados.');
}
```

## Banco de dados

Tabelas principais:

| Tabela              | O que guarda                                                    |
|---------------------|-----------------------------------------------------------------|
| `admins`            | Usuários que fazem login                                        |
| `teams`, `people`   | Equipes e pessoas                                               |
| `categories`, `products` | Categorias e produtos (com preço e `stock`)                |
| `purchases`         | Compras: pessoa, total, `status` (pending/paid), `payment_id`   |
| `purchase_items`    | Produtos de cada compra                                         |
| `stock_movements`   | Estoque inicial, reabastecimentos e correções                   |
| `payment_fees`      | Porcentagem de juros de Crédito, Débito e Link                  |
| `purchase_payments` | Cada pagamento: forma, valor das compras, juros e total cobrado |

A tabela `payments` é antiga e não é mais usada pelo código.

### Scripts de mudança (pasta `database/`)

Cada script é rodado **uma vez**, na ordem, no phpMyAdmin (aba SQL):

1. `add_stock.sql` – coluna `stock` nos produtos
2. `add_stock_movements.sql` – histórico do estoque
3. `add_payments.sql` – formas de pagamento e juros

## Publicando (deploy)

1. Rodar `php tests/isolamento.php` (precisa terminar com "OK").
2. Fazer o commit.
3. No Git Bash, dentro da pasta do projeto:

   ```
   ./deploy.sh                                   sem mudança no banco
   ./deploy.sh database/migrations/ARQUIVO.sql   com um script novo
   ```

O `deploy.sh` faz um backup do banco, roda o SQL (se houver) **antes** do código e
publica o último commit: `admin/`, `api/`, `assets/`, `config/`, `vendedor/` e
`index.php`. Cada script SQL só pode rodar uma vez. O `config/database.php` do
servidor não é sobrescrito, porque ele não está no git.

## Melhorias planejadas

- [Usuários e permissões](docs/usuarios-e-permissoes.md) – tela de usuários, perfis
  (administrador, vendedor, visualizador) e registro de quem fez cada venda.
