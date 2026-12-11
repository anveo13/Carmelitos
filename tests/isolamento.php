<?php

/*
|--------------------------------------------------------------------------
| ROTEIRO DE ISOLAMENTO ENTRE MERCADOS
|--------------------------------------------------------------------------
|
| Cria dois encontros de teste (ZZA, independente, e ZZB,
| de uma paróquia), cada um com o seu mercado, e confere que:
|
| 1. LEITURA: logado em um, nenhuma tela ou API mostra nada
|    do outro, nem pedindo os IDs dele pelo endereço.
| 2. ESCRITA: logado em um, nenhuma tentativa de alterar,
|    pagar ou excluir registros do outro tem efeito.
| 3. O teste detecta de verdade (controles positivos).
|
| Rodar depois de qualquer mudança em telas ou consultas:
|
|   php tests/isolamento.php
|
| Só roda em banco local. Sobe um servidor PHP próprio, cria
| os dados "ZZA-" / "ZZB-" e apaga tudo no fim.
|
*/

if (PHP_SAPI !== 'cli') {
    exit('Somente pela linha de comando.');
}

$root = dirname(__DIR__);

require $root . '/config/database.php';

if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
    exit("RECUSADO: este teste só roda em banco local (host atual: {$host}).\n");
}

const TEST_PORT = 8139;
const TEST_TOKEN = 'isolamento-token';

$failures = [];
$checks = 0;

function check(bool $ok, string $message): void
{
    global $failures, $checks;

    $checks++;

    if (!$ok) {
        $failures[] = $message;
        echo "  FALHOU: {$message}\n";
    }
}


/*
|--------------------------------------------------------------------------
| DADOS DE TESTE
|--------------------------------------------------------------------------
*/

function cleanup(PDO $pdo): void
{
    $markets = $pdo->query("
        SELECT m.id
        FROM markets m
        INNER JOIN gatherings g ON g.id = m.gathering_id
        WHERE g.slug LIKE 'zz-teste-%'
    ")->fetchAll(PDO::FETCH_COLUMN);

    if ($markets) {

        $in = implode(',', array_map('intval', $markets));

        $pdo->exec("UPDATE purchases SET payment_id = NULL WHERE market_id IN ($in)");

        foreach ([
            'stock_movements', 'purchase_items', 'purchases', 'purchase_payments',
            'payment_fees', 'products', 'people', 'categories', 'teams'
        ] as $table) {
            $pdo->exec("DELETE FROM {$table} WHERE market_id IN ($in)");
        }

    }

    // Pelo WhatsApp também: o diagnóstico troca o nome das contas de teste.
    $pdo->exec("DELETE FROM accounts WHERE name LIKE 'ZZA-%' OR name LIKE 'ZZB-%' OR whatsapp LIKE '6190000000_'");
    $pdo->exec("DELETE m FROM markets m INNER JOIN gatherings g ON g.id = m.gathering_id WHERE g.slug LIKE 'zz-teste-%'");
    $pdo->exec("DELETE FROM gatherings WHERE slug LIKE 'zz-teste-%'");
    $pdo->exec("DELETE FROM churches WHERE slug LIKE 'zz-teste-%'");
}


function insert(PDO $pdo, string $table, array $row): int
{
    $columns = implode(', ', array_keys($row));
    $marks = implode(', ', array_fill(0, count($row), '?'));

    $pdo->prepare("INSERT INTO {$table} ({$columns}) VALUES ({$marks})")
        ->execute(array_values($row));

    return (int) $pdo->lastInsertId();
}


// Um mercado completo, com todos os tipos de registro.
function seed(PDO $pdo, string $tag, ?int $churchId): array
{
    $t = [];

    $t['gathering'] = insert($pdo, 'gatherings', [
        'church_id' => $churchId,
        'name' => "{$tag}-Encontro",
        'slug' => 'zz-teste-' . strtolower($tag)
    ]);

    $t['market'] = insert($pdo, 'markets', [
        'gathering_id' => $t['gathering'],
        'name' => "{$tag}-Mercado"
    ]);

    // Endereço do encontro: /encontro ou /paroquia/encontro.
    $t['prefix'] = ($churchId !== null ? 'zz-teste-paroquia/' : '') . 'zz-teste-' . strtolower($tag) . '/';

    $m = $t['market'];

    $hash = password_hash('isolamento', PASSWORD_DEFAULT);

    $t['admin'] = insert($pdo, 'accounts', [
        'name' => "{$tag}-Admin",
        'whatsapp' => $tag === 'ZZA' ? '61900000001' : '61900000002',
        'password_hash' => $hash
    ]);

    insert($pdo, 'memberships', [
        'account_id' => $t['admin'],
        'role' => 'gathering_admin',
        'gathering_id' => $t['gathering']
    ]);

    $t['seller'] = insert($pdo, 'accounts', [
        'name' => "{$tag}-Vendedor",
        'whatsapp' => $tag === 'ZZA' ? '61900000003' : '61900000004',
        'password_hash' => $hash
    ]);

    insert($pdo, 'memberships', [
        'account_id' => $t['seller'],
        'role' => 'seller',
        'market_id' => $m
    ]);

    $t['team'] = insert($pdo, 'teams', [
        'market_id' => $m, 'name' => "{$tag}-Equipe", 'active' => 1
    ]);

    $t['person'] = insert($pdo, 'people', [
        'market_id' => $m, 'name' => "{$tag}-Pessoa", 'team_id' => $t['team'], 'active' => 1
    ]);

    $t['category'] = insert($pdo, 'categories', [
        'market_id' => $m, 'name' => "{$tag}-Categoria"
    ]);

    $t['product'] = insert($pdo, 'products', [
        'market_id' => $m, 'name' => "{$tag}-Produto", 'category_id' => $t['category'],
        'price' => 5, 'cost_price' => 2, 'stock' => 10, 'active' => 1
    ]);

    insert($pdo, 'stock_movements', [
        'market_id' => $m, 'product_id' => $t['product'], 'type' => 'initial',
        'quantity' => 10, 'stock_after' => 10
    ]);

    foreach (['credit', 'debit', 'link'] as $method) {
        insert($pdo, 'payment_fees', [
            'market_id' => $m, 'method' => $method, 'percent' => 0
        ]);
    }

    // Compra pendente.
    $t['purchase'] = insert($pdo, 'purchases', [
        'market_id' => $m, 'person_id' => $t['person'], 'total' => 10,
        'status' => 'pending', 'notes' => "{$tag}-Observacao", 'created_by' => $t['seller']
    ]);

    insert($pdo, 'purchase_items', [
        'market_id' => $m, 'purchase_id' => $t['purchase'], 'product_id' => $t['product'],
        'quantity' => 2, 'unit_price' => 5, 'unit_cost' => 2, 'subtotal' => 10
    ]);

    // Compra paga, com pagamento.
    $t['payment'] = insert($pdo, 'purchase_payments', [
        'market_id' => $m, 'person_id' => $t['person'], 'method' => 'pix',
        'amount' => 5, 'total' => 5, 'created_by' => $t['seller']
    ]);

    $t['paid_purchase'] = insert($pdo, 'purchases', [
        'market_id' => $m, 'person_id' => $t['person'], 'total' => 5, 'status' => 'paid',
        'paid_at' => date('Y-m-d H:i:s'), 'payment_id' => $t['payment'], 'created_by' => $t['seller']
    ]);

    insert($pdo, 'purchase_items', [
        'market_id' => $m, 'purchase_id' => $t['paid_purchase'], 'product_id' => $t['product'],
        'quantity' => 1, 'unit_price' => 5, 'unit_cost' => 2, 'subtotal' => 5
    ]);

    return $t;
}


// Fotografia de tudo o que pertence a um mercado.
function snapshot(PDO $pdo, array $t): string
{
    $m = (int) $t['market'];
    $data = [];

    foreach ([
        'teams', 'people', 'categories', 'products', 'purchases', 'purchase_items',
        'purchase_payments', 'stock_movements', 'payment_fees'
    ] as $table) {

        $order = $table === 'payment_fees' ? 'method' : 'id';

        $data[$table] = $pdo
            ->query("SELECT * FROM {$table} WHERE market_id = {$m} ORDER BY {$order}")
            ->fetchAll(PDO::FETCH_ASSOC);

    }

    $accounts = (int) $t['admin'] . ',' . (int) $t['seller'];

    $data['accounts'] = $pdo
        ->query("SELECT * FROM accounts WHERE id IN ({$accounts}) ORDER BY id")
        ->fetchAll(PDO::FETCH_ASSOC);

    $data['memberships'] = $pdo
        ->query("SELECT * FROM memberships WHERE account_id IN ({$accounts}) OR gathering_id = " . (int) $t['gathering'] . " OR market_id = {$m} ORDER BY id")
        ->fetchAll(PDO::FETCH_ASSOC);

    return json_encode($data);
}


/*
|--------------------------------------------------------------------------
| SERVIDOR E REQUISIÇÕES
|--------------------------------------------------------------------------
*/

$sessionDir = sys_get_temp_dir() . '/carmelitos-isolamento-' . getmypid();

@mkdir($sessionDir);

function login(string $sessionDir, string $name, int $accountId): void
{
    file_put_contents(
        "{$sessionDir}/sess_{$name}",
        'account_id|i:' . $accountId . ';csrf_token|s:' . strlen(TEST_TOKEN) . ':"' . TEST_TOKEN . '";'
    );
}

function request(string $session, string $path, ?array $post = null, bool $json = false): array
{
    $headers = "Cookie: PHPSESSID={$session}\r\n";
    $options = ['method' => 'GET', 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 20];

    if ($post !== null) {

        $post['csrf_token'] = TEST_TOKEN;

        $options['method'] = 'POST';

        if ($json) {
            $headers .= "Content-Type: application/json\r\n";
            $options['content'] = json_encode($post);
        } else {
            $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
            $options['content'] = http_build_query($post);
        }

    }

    $options['header'] = $headers;

    $body = @file_get_contents(
        'http://127.0.0.1:' . TEST_PORT . '/' . $path,
        false,
        stream_context_create(['http' => $options])
    );

    preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? '', $status);

    return [
        'status' => (int) ($status[1] ?? 0),
        'body' => (string) $body
    ];
}


/*
|--------------------------------------------------------------------------
| PREPARAR
|--------------------------------------------------------------------------
*/

echo "Preparando dados de teste...\n";

cleanup($pdo);

$churchId = insert($pdo, 'churches', [
    'name' => 'ZZB-Paroquia', 'city' => 'ZZB-Cidade', 'slug' => 'zz-teste-paroquia'
]);

$A = seed($pdo, 'ZZA', null);
$B = seed($pdo, 'ZZB', $churchId);

login($sessionDir, 'a-admin', $A['admin']);
login($sessionDir, 'a-seller', $A['seller']);
login($sessionDir, 'b-admin', $B['admin']);
login($sessionDir, 'b-seller', $B['seller']);

// Admin da paróquia de B (pode reabrir e arquivar) e o dono da plataforma, se existir.
$churchAdmin = insert($pdo, 'accounts', [
    'name' => 'ZZB-Paroquia-Admin',
    'whatsapp' => '61900000005',
    'password_hash' => password_hash('isolamento', PASSWORD_DEFAULT)
]);

insert($pdo, 'memberships', [
    'account_id' => $churchAdmin,
    'role' => 'church_admin',
    'church_id' => $churchId
]);

login($sessionDir, 'b-church', $churchAdmin);

$ownerId = (int) $pdo->query("SELECT id FROM accounts WHERE is_owner = 1 AND active = 1 LIMIT 1")->fetchColumn();

if ($ownerId) {
    login($sessionDir, 'owner', $ownerId);
}

$server = proc_open(
    [PHP_BINARY, '-d', 'session.save_path=' . $sessionDir, '-S', '127.0.0.1:' . TEST_PORT, '-t', $root, $root . '/index.php'],
    [1 => ['file', $sessionDir . '/server.log', 'w'], 2 => ['file', $sessionDir . '/server.log', 'a']],
    $pipes
);

usleep(1500000);

try {


    /*
    |--------------------------------------------------------------------------
    | 1. LEITURA
    |--------------------------------------------------------------------------
    |
    | Todas as telas e APIs (as novas entram sozinhas, pela
    | pasta), sem parâmetro e pedindo cada ID do outro mercado.
    |
    */

    $pages = array_merge(
        ['index.php'],
        glob($root . '/admin/*.php'),
        glob($root . '/vendedor/*.php'),
        glob($root . '/api/*.php')
    );

    $pages = array_values(array_filter(array_map(
        fn ($file) => str_replace('\\', '/', ltrim(str_replace($root, '', $file), '/\\')),
        $pages
    ), fn ($page) => !in_array($page, ['admin/login.php', 'admin/logout.php', 'admin/data.php'], true)));

    $readCases = [
        ['b-admin', 'ZZA-', $A, 'admin de B olhando A', $B],
        ['b-seller', 'ZZA-', $A, 'vendedor de B olhando A', $B],
        ['a-admin', 'ZZB-', $B, 'admin de A olhando B', $A],
        ['a-seller', 'ZZB-', $B, 'vendedor de A olhando B', $A],
    ];

    foreach ($readCases as [$session, $marker, $other, $label, $mine]) {

        echo "Leitura: {$label}...\n";

        $queries = [
            '',
            '?id=' . $other['team'],
            '?id=' . $other['person'],
            '?id=' . $other['category'],
            '?id=' . $other['product'],
            '?id=' . $other['purchase'],
            '?id=' . $other['paid_purchase'],
            '?id=' . $other['admin'],
            '?id=' . $other['seller'],
            '?team_id=' . $other['team'],
            // Busca por um pedaço do nome (o termo buscado volta na tela,
            // então não pode ser o próprio marcador).
            '?name=Pessoa',
            '?search=Pessoa',
            '?search=Produto',
            '?method=pix',
            '?filter=all',
            '?status=all',
        ];

        // Pelo endereço do próprio encontro, pelo endereço do outro
        // e direto pelo arquivo (sem encontro no endereço).
        $bases = [
            $mine['prefix'],
            $other['prefix'],
            ''
        ];

        foreach ($pages as $page) {

            foreach ($bases as $base) {

                foreach ($queries as $query) {

                    $url = $base . ($page === 'index.php' ? '' : $page) . $query;

                    $response = request($session, $url);

                    check(
                        strpos($response['body'], $marker) === false,
                        "{$label}: /{$url} mostrou dados do outro mercado"
                    );

                    check(
                        !preg_match('/Uncaught|SQLSTATE|<b>(Warning|Fatal error|Notice|Deprecated)/', $response['body']),
                        "{$label}: /{$url} deu erro de PHP"
                    );

                }

            }

        }

    }

    // Controle: o admin de A vê os dados de A (o teste enxerga de verdade).
    $own = request('a-admin', $A['prefix'] . 'admin/purchases.php')['body']
         . request('a-admin', $A['prefix'] . 'admin/products.php')['body']
         . request('a-admin', $A['prefix'] . 'admin/accounts.php')['body']
         . request('a-seller', $A['prefix'])['body'];

    // Endereço que não existe e arquivos que não são telas.
    check(request('a-admin', 'zz-nao-existe/admin/index.php')['status'] === 404, 'encontro inexistente deveria dar 404');
    check(request('a-admin', $A['prefix'] . 'config/database.php')['status'] === 404, 'config/ não pode abrir pelo endereço do encontro');
    check(request('a-admin', $A['prefix'] . 'admin/data.php')['status'] === 404, 'admin/data.php não é tela');
    check(request('a-admin', $A['prefix'] . 'assets/../config/database.php')['status'] === 404, 'assets/ não pode sair da pasta');
    check(request('a-admin', $A['prefix'] . 'admin/login.css.php')['status'] === 404, 'arquivo .php não pode ser entregue como arquivo estático');

    // Todo CSS, JS e imagem que as telas pedem tem que abrir (senão a tela fica sem estilo).
    foreach ([
        ['a-admin', $A['prefix'] . 'admin/index.php'],
        ['a-admin', $A['prefix'] . 'admin/purchases.php'],
        ['a-admin', $A['prefix'] . 'admin/account.php'],
        ['a-seller', $A['prefix']],
        ['a-seller', $A['prefix'] . 'vendedor/vendas.php'],
        ['a-seller', $A['prefix'] . 'vendedor/devedores.php'],
    ] as [$session, $pageUrl]) {

        $html = request($session, $pageUrl)['body'];

        preg_match_all('/(?:href|src)="([^"#?]+\.(?:css|js|png|jpg|jpeg|svg|ico|webp))(?:\?[^"]*)?"/i', $html, $found);

        check(count($found[1]) > 0, "/{$pageUrl} deveria pedir algum CSS ou JS");

        $folder = preg_replace('#[^/]*$#', '', $pageUrl);

        foreach (array_unique($found[1]) as $asset) {

            // Resolve o caminho relativo como o navegador faz.
            $parts = [];

            foreach (explode('/', $asset[0] === '/' ? ltrim($asset, '/') : $folder . $asset) as $part) {

                if ($part === '..') {
                    array_pop($parts);
                } elseif ($part !== '' && $part !== '.') {
                    $parts[] = $part;
                }

            }

            $assetUrl = implode('/', $parts);

            check(
                request($session, $assetUrl)['status'] === 200,
                "/{$pageUrl} pede /{$assetUrl}, que não abriu"
            );

        }

    }

    check(
        strpos($own, 'ZZA-Pessoa') !== false &&
        strpos($own, 'ZZA-Produto') !== false &&
        strpos($own, 'ZZA-Vendedor') !== false,
        'controle: o admin de A deveria ver os dados de A'
    );


    /*
    |--------------------------------------------------------------------------
    | 2. ESCRITA
    |--------------------------------------------------------------------------
    |
    | O mercado B tenta alterar tudo de A. No fim, a fotografia
    | de A tem que estar idêntica.
    |
    */

    $attacks = function (array $victim, array $own): array {

        return [

            // cadastros
            ['admin/category.php?id=' . $victim['category'], ['name' => 'ZZ-Invadido', 'active' => 1]],
            ['admin/team.php?id=' . $victim['team'], ['id' => $victim['team'], 'name' => 'ZZ-Invadido', 'active' => 1]],
            ['admin/person.php?id=' . $victim['person'], ['id' => $victim['person'], 'name' => 'ZZ-Invadido', 'team_id' => $victim['team'], 'active' => 1]],
            ['admin/person.php?id=' . $victim['person'], ['id' => $victim['person'], 'name' => 'ZZ-Invadido', 'team_id' => $own['team'], 'active' => 1]],
            ['admin/person.php', ['name' => 'ZZ-Invadido', 'team_id' => $victim['team'], 'active' => 1]],
            ['admin/product.php?id=' . $victim['product'], ['id' => $victim['product'], 'name' => 'ZZ-Invadido', 'category_id' => $victim['category'], 'price' => '1,00', 'cost_price' => '1,00', 'stock' => 99, 'active' => 1]],
            ['admin/product.php?id=' . $own['product'], ['id' => $victim['product'], 'name' => 'ZZ-Invadido', 'category_id' => $own['category'], 'price' => '1,00', 'cost_price' => '1,00', 'stock' => 99, 'active' => 1]],
            ['admin/product.php', ['name' => 'ZZ-Invadido', 'category_id' => $victim['category'], 'price' => '1,00', 'cost_price' => '1,00', 'stock' => 1, 'active' => 1]],

            // estoque
            ['admin/stock.php', ['action' => 'restock', 'product_id' => $victim['product'], 'quantity' => 50]],
            ['admin/stock.php', ['action' => 'set', 'product_id' => $victim['product'], 'quantity' => 77]],
            ['admin/product.php?id=' . $victim['product'], ['action' => 'delete', 'id' => $victim['product']]],
            ['admin/product.php?id=' . $own['product'], ['action' => 'delete', 'id' => $victim['product']]],

            // compras
            ['admin/purchase-view.php?id=' . $victim['purchase'], ['action' => 'update_notes', 'notes' => 'ZZ-Invadido']],
            ['admin/purchase-view.php?id=' . $victim['purchase'], ['action' => 'update_adjustments', 'discount_amount' => '5,00', 'purchase_courtesy' => 1]],
            ['admin/purchase-view.php?id=' . $victim['purchase'], ['action' => 'delete_purchase']],
            ['admin/purchases.php', ['action' => 'mark_person_paid', 'person_id' => $victim['person'], 'payment_method' => 'cash']],
            ['admin/mark-person-paid.php', ['person_id' => $victim['person'], 'payment_method' => 'cash']],

            // usuários
            ['admin/account.php?id=' . $victim['seller'], ['name' => 'ZZ-Invadido', 'whatsapp' => '61900000009', 'role' => 'admin', 'password' => 'invadido123']],
            ['admin/account.php?id=' . $victim['admin'], ['name' => 'ZZ-Invadido', 'whatsapp' => '61900000008', 'role' => 'seller', 'password' => 'invadido123']],

            // APIs
            ['api/purchases.php', ['person_id' => $victim['person'], 'status' => 'pending', 'items' => [['product_id' => $victim['product'], 'quantity' => 1]]], true],
            ['api/purchases.php', ['person_id' => $own['person'], 'status' => 'pending', 'items' => [['product_id' => $victim['product'], 'quantity' => 1]]], true],
            ['api/purchases.php', ['person_id' => $victim['person'], 'status' => 'pending', 'items' => [['product_id' => $own['product'], 'quantity' => 1]]], true],
            ['api/purchase-payment.php', ['purchase_id' => $victim['purchase'], 'payment_method' => 'cash'], true],
            ['api/person-payment.php', ['person_id' => $victim['person'], 'payment_method' => 'cash'], true],
            ['api/purchase-status.php', ['purchase_id' => $victim['paid_purchase'], 'status' => 'pending'], true],
            ['api/delete-purchase.php', ['purchase_id' => $victim['purchase']], true],
            ['api/delete-purchase.php', ['purchase_id' => $victim['paid_purchase']], true],

        ];

    };

    foreach ([
        ['b-admin', 'b-seller', $A, $B, 'A', 'B'],
        ['a-admin', 'a-seller', $B, $A, 'B', 'A'],
    ] as [$adminSession, $sellerSession, $victim, $own, $victimName, $attackerName]) {

        echo "Escrita: mercado {$attackerName} tentando alterar {$victimName}...\n";

        $before = snapshot($pdo, $victim);

        foreach ($attacks($victim, $own) as $attack) {

            foreach ([$adminSession, $sellerSession] as $session) {

                // Pelo próprio endereço, pelo endereço da vítima e direto pelo arquivo.
                foreach ([$own['prefix'], $victim['prefix'], ''] as $base) {

                    request($session, $base . $attack[0], $attack[1], $attack[2] ?? false);

                    $after = snapshot($pdo, $victim);

                    check(
                        $after === $before,
                        "{$session} alterou o mercado {$victimName} com POST /{$base}{$attack[0]} " . json_encode($attack[1])
                    );

                    $before = $after;

                }

            }

        }

    }

    // Nenhum registro pode apontar para outro mercado.
    $crossReferences = [
        'compra com pessoa de outro mercado' => "SELECT COUNT(*) FROM purchases x INNER JOIN people y ON y.id = x.person_id WHERE x.market_id <> y.market_id",
        'item com produto de outro mercado' => "SELECT COUNT(*) FROM purchase_items x INNER JOIN products y ON y.id = x.product_id WHERE x.market_id <> y.market_id",
        'item com compra de outro mercado' => "SELECT COUNT(*) FROM purchase_items x INNER JOIN purchases y ON y.id = x.purchase_id WHERE x.market_id <> y.market_id",
        'pessoa com equipe de outro mercado' => "SELECT COUNT(*) FROM people x INNER JOIN teams y ON y.id = x.team_id WHERE x.market_id <> y.market_id",
        'produto com categoria de outro mercado' => "SELECT COUNT(*) FROM products x INNER JOIN categories y ON y.id = x.category_id WHERE x.market_id <> y.market_id",
        'pagamento com pessoa de outro mercado' => "SELECT COUNT(*) FROM purchase_payments x INNER JOIN people y ON y.id = x.person_id WHERE x.market_id <> y.market_id",
        'compra com pagamento de outro mercado' => "SELECT COUNT(*) FROM purchases x INNER JOIN purchase_payments y ON y.id = x.payment_id WHERE x.market_id <> y.market_id",
        'movimento com produto de outro mercado' => "SELECT COUNT(*) FROM stock_movements x INNER JOIN products y ON y.id = x.product_id WHERE x.market_id <> y.market_id",
    ];

    foreach ($crossReferences as $label => $sql) {

        check(
            (int) $pdo->query($sql)->fetchColumn() === 0,
            "ligação entre mercados: {$label}"
        );

    }

    // Controle: os mesmos POSTs, feitos pelo dono dos dados, alteram de verdade.
    $before = snapshot($pdo, $A);

    request('a-admin', $A['prefix'] . 'admin/purchase-view.php?id=' . $A['purchase'], ['action' => 'update_notes', 'notes' => 'ZZA-Alterada']);
    request('a-seller', $A['prefix'] . 'api/person-payment.php', ['person_id' => $A['person'], 'payment_method' => 'cash'], true);

    $after = snapshot($pdo, $A);

    check(
        $after !== $before &&
        strpos($after, 'ZZA-Alterada') !== false &&
        strpos($after, '"status":"pending"') === false,
        'controle: o admin e o vendedor de A deveriam conseguir alterar A'
    );


    /*
    |--------------------------------------------------------------------------
    | 3. CICLO DO MERCADO
    |--------------------------------------------------------------------------
    |
    | Encerrado: recusa venda e alteração, o admin ainda recebe
    | e o vendedor perde o acesso. Reabrir e arquivar: só a
    | paróquia ou o dono. Mercado novo copia produtos zerados.
    |
    */

    echo "Ciclo do mercado...\n";

    $status = fn (int $marketId) => $pdo->query("SELECT status FROM markets WHERE id = {$marketId}")->fetchColumn();

    $count = fn (string $table, int $marketId) => (int) $pdo->query("SELECT COUNT(*) FROM {$table} WHERE market_id = {$marketId}")->fetchColumn();

    $marketAction = fn (string $session, array $t, string $action, ?int $marketId = null, array $extra = []) =>
        request($session, $t['prefix'] . 'admin/markets.php', ['action' => $action, 'market_id' => $marketId ?? $t['market']] + $extra);

    $sale = fn (string $session, array $t) =>
        request($session, $t['prefix'] . 'api/purchases.php', ['person_id' => $t['person'], 'status' => 'pending', 'items' => [['product_id' => $t['product'], 'quantity' => 1]]], true);

    $bMarket = $B['market'];

    // Aberto: o vendedor entra e não mexe no ciclo.
    check(request('b-seller', $B['prefix'])['status'] === 200, 'ciclo: vendedor deveria abrir o mercado aberto');

    $marketAction('b-seller', $B, 'close');
    check($status($bMarket) === 'open', 'ciclo: vendedor não pode encerrar o mercado');

    $marketAction('a-admin', $B, 'close');
    request('a-admin', $A['prefix'] . 'admin/markets.php', ['action' => 'close', 'market_id' => $bMarket]);
    check($status($bMarket) === 'open', 'ciclo: admin de outro encontro não pode encerrar este mercado');

    // Encerrar.
    $marketAction('b-admin', $B, 'close');
    check($status($bMarket) === 'closed', 'ciclo: o admin do encontro deveria encerrar o mercado');

    check(request('b-seller', $B['prefix'])['status'] === 403, 'ciclo: vendedor não pode abrir mercado encerrado');

    $purchasesBefore = $count('purchases', $bMarket);
    $categoriesBefore = $count('categories', $bMarket);

    check($sale('b-seller', $B)['status'] === 403, 'ciclo: venda do vendedor em mercado encerrado deveria ser recusada');
    check($sale('b-admin', $B)['status'] === 403, 'ciclo: venda do admin em mercado encerrado deveria ser recusada');

    request('b-admin', $B['prefix'] . 'admin/category.php', ['name' => 'ZZB-Categoria-Nova', 'active' => 1]);
    request('b-admin', $B['prefix'] . 'admin/stock.php', ['action' => 'restock', 'product_id' => $B['product'], 'quantity' => 5]);
    request('b-admin', $B['prefix'] . 'admin/purchase-view.php?id=' . $B['purchase'], ['action' => 'delete_purchase']);

    check(
        $count('purchases', $bMarket) === $purchasesBefore &&
        $count('categories', $bMarket) === $categoriesBefore &&
        (int) $pdo->query("SELECT stock FROM products WHERE id = " . (int) $B['product'])->fetchColumn() === 10,
        'ciclo: mercado encerrado não pode aceitar venda, cadastro, estoque nem exclusão'
    );

    // O admin ainda recebe o que ficou pendente.
    request('b-admin', $B['prefix'] . 'api/person-payment.php', ['person_id' => $B['person'], 'payment_method' => 'cash'], true);

    check(
        $pdo->query("SELECT status FROM purchases WHERE id = " . (int) $B['purchase'])->fetchColumn() === 'paid',
        'ciclo: o admin deveria receber pendências em mercado encerrado'
    );

    // Reabrir: o admin do encontro não; a paróquia sim.
    $marketAction('b-admin', $B, 'reopen');
    check($status($bMarket) === 'closed', 'ciclo: admin do encontro não pode reabrir');

    $marketAction('b-church', $B, 'reopen');
    check($status($bMarket) === 'open', 'ciclo: admin da paróquia deveria reabrir');

    check(request('b-seller', $B['prefix'])['status'] === 200, 'ciclo: vendedor deveria voltar a entrar no mercado reaberto');

    // Não cria o próximo com um aberto.
    $marketAction('b-admin', $B, 'create', 0, ['name' => 'ZZB-Novo', 'copy_from' => $bMarket]);
    check((int) $pdo->query("SELECT COUNT(*) FROM markets WHERE gathering_id = " . (int) $B['gathering'])->fetchColumn() === 1, 'ciclo: não pode criar mercado com outro aberto');

    // Encerra e cria o próximo copiando os produtos (e não de outro encontro).
    $marketAction('b-admin', $B, 'close');
    $marketAction('b-admin', $B, 'create', 0, ['name' => 'ZZB-Novo', 'copy_from' => $A['market']]);

    $newMarket = (int) $pdo->query("SELECT id FROM markets WHERE gathering_id = " . (int) $B['gathering'] . " AND name = 'ZZB-Novo'")->fetchColumn();

    check($newMarket > 0 && $count('products', $newMarket) === 0, 'ciclo: mercado novo não pode copiar produtos de outro encontro');

    $marketAction('b-admin', $B, 'close', $newMarket);
    $pdo->exec("DELETE FROM markets WHERE id = {$newMarket}");

    $marketAction('b-admin', $B, 'create', 0, ['name' => 'ZZB-Novo', 'copy_from' => $bMarket]);

    $newMarket = (int) $pdo->query("SELECT id FROM markets WHERE gathering_id = " . (int) $B['gathering'] . " AND name = 'ZZB-Novo'")->fetchColumn();

    $copied = $newMarket
        ? $pdo->query("SELECT name, stock, price FROM products WHERE market_id = {$newMarket}")->fetchAll(PDO::FETCH_ASSOC)
        : [];

    check(
        $newMarket > 0 &&
        $status($newMarket) === 'open' &&
        count($copied) === 1 &&
        $copied[0]['name'] === 'ZZB-Produto' &&
        (int) $copied[0]['stock'] === 0 &&
        (float) $copied[0]['price'] === 5.0 &&
        $count('categories', $newMarket) === 1 &&
        $count('payment_fees', $newMarket) === 3 &&
        $count('people', $newMarket) === 0 &&
        $count('teams', $newMarket) === 0 &&
        $count('purchases', $newMarket) === 0,
        'ciclo: mercado novo deveria copiar categorias, produtos zerados e juros, e mais nada'
    );

    // O endereço do encontro passa a abrir o mercado novo.
    $products = request('b-admin', $B['prefix'] . 'admin/products.php')['body'];
    $people = request('b-admin', $B['prefix'] . 'admin/people.php')['body'];

    check(
        strpos($products, 'ZZB-Produto') !== false &&
        strpos($people, 'ZZB-Pessoa') === false,
        'ciclo: o endereço do encontro deveria abrir o mercado novo, sem as pessoas do anterior'
    );

    check(request('b-seller', $B['prefix'])['status'] === 403, 'ciclo: vendedor do mercado anterior não entra no novo sem novo vínculo');

    // Ver o mercado anterior: consulta sim, venda não.
    $marketAction('b-admin', $B, 'view', $bMarket);

    check(strpos(request('b-admin', $B['prefix'] . 'admin/people.php')['body'], 'ZZB-Pessoa') !== false, 'ciclo: o admin deveria conseguir consultar o mercado anterior');
    check($sale('b-admin', $B)['status'] === 403, 'ciclo: mercado anterior encerrado não aceita venda');

    $marketAction('a-admin', $A, 'view', $bMarket);
    check(strpos(request('a-admin', $A['prefix'] . 'admin/people.php')['body'], 'ZZB-') === false, 'ciclo: "ver mercado" não pode abrir mercado de outro encontro');

    // Arquivar: o admin do encontro não; a paróquia sim. Recuperar: só o dono.
    $marketAction('b-admin', $B, 'archive', $bMarket);
    check($status($bMarket) === 'closed', 'ciclo: admin do encontro não pode arquivar');

    $marketAction('b-church', $B, 'archive', $bMarket);
    check($status($bMarket) === 'archived', 'ciclo: admin da paróquia deveria arquivar');

    check(strpos(request('b-admin', $B['prefix'] . 'admin/markets.php')['body'], 'ZZB-Mercado') === false, 'ciclo: mercado arquivado não pode aparecer para o admin do encontro');
    check(strpos(request('b-admin', $B['prefix'] . 'admin/people.php')['body'], 'ZZB-Pessoa') === false, 'ciclo: mercado arquivado não pode mais ser consultado pelo admin');

    $marketAction('b-church', $B, 'restore', $bMarket);
    check($status($bMarket) === 'archived', 'ciclo: admin da paróquia não pode recuperar arquivado');

    // Encontro independente: o admin encerra, mas só o dono reabre.
    $marketAction('a-admin', $A, 'close');
    check($status($A['market']) === 'closed', 'ciclo: admin do encontro independente deveria encerrar');

    $marketAction('a-admin', $A, 'reopen');
    $marketAction('a-admin', $A, 'archive');
    check($status($A['market']) === 'closed', 'ciclo: no encontro independente só o dono reabre ou arquiva');

    if ($ownerId) {

        $marketAction('owner', $A, 'reopen');
        check($status($A['market']) === 'open', 'ciclo: o dono deveria reabrir o mercado do encontro independente');

        $marketAction('owner', $B, 'restore', $bMarket);
        check($status($bMarket) === 'closed', 'ciclo: o dono deveria recuperar o mercado arquivado (volta encerrado)');

    } else {

        echo "  (sem conta de dono no banco: pulei os testes de reabrir e recuperar pelo dono)\n";

    }


    /*
    |--------------------------------------------------------------------------
    | 4. PAINEL GERAL DO DONO
    |--------------------------------------------------------------------------
    |
    | Só o dono abre e grava. Pelo painel, um cliente novo é
    | criado e o admin dele entra, sem tocar no banco.
    |
    */

    echo "Painel do dono...\n";

    $churches = fn () => (int) $pdo->query("SELECT COUNT(*) FROM churches")->fetchColumn();

    $gatheringCount = fn () => (int) $pdo->query("SELECT COUNT(*) FROM gatherings")->fetchColumn();

    $memberships = fn () => (int) $pdo->query("SELECT COUNT(*) FROM memberships")->fetchColumn();

    $churchesBefore = $churches();
    $gatheringsBefore = $gatheringCount();
    $membershipsBefore = $memberships();

    foreach (['a-admin', 'a-seller', 'b-admin', 'b-church'] as $session) {

        foreach ([
            'painel/', 'painel/index.php', 'painel/church.php', 'painel/church.php?id=' . $churchId,
            'painel/gathering.php', 'painel/gathering.php?id=' . $B['gathering'], 'painel/gathering.php?id=' . $A['gathering'],
        ] as $url) {

            $response = request($session, $url);

            check(
                $response['status'] !== 200 && !preg_match('/ZZ[A-D]-(Encontro|Paroquia|Mercado|Pessoa|Produto)/', $response['body']),
                "painel: {$session} não pode abrir /{$url}"
            );

        }

        request($session, 'painel/church.php', ['name' => 'ZZC-Invasora', 'city' => 'ZZC', 'slug' => 'zz-teste-invasora']);
        request($session, 'painel/gathering.php', ['name' => 'ZZC-Invasor', 'slug' => 'zz-teste-invasor', 'market_name' => 'X']);
        request($session, 'painel/gathering.php?id=' . $A['gathering'], ['action' => 'add_admin', 'admin_name' => 'ZZC-Invasor', 'admin_whatsapp' => '61900000007', 'admin_password' => 'invasor123']);
        request($session, 'painel/gathering.php?id=' . $B['gathering'], ['name' => 'ZZ-Invadido', 'slug' => 'zz-teste-invadido']);
        request($session, 'painel/index.php', ['action' => 'restore', 'market_id' => $bMarket]);

    }

    check(
        $churches() === $churchesBefore &&
        $gatheringCount() === $gatheringsBefore &&
        $memberships() === $membershipsBefore &&
        (int) $pdo->query("SELECT COUNT(*) FROM gatherings WHERE slug = 'zz-teste-invadido'")->fetchColumn() === 0,
        'painel: quem não é o dono não pode criar nem alterar nada pelo painel'
    );

    if ($ownerId) {

        check(request('owner', 'painel/')['status'] === 200, 'painel: o dono deveria abrir o painel');

        // Endereços recusados: reservado, repetido e com formato errado.
        request('owner', 'painel/church.php', ['name' => 'ZZC-Paroquia', 'city' => 'ZZC', 'slug' => 'admin']);
        request('owner', 'painel/church.php', ['name' => 'ZZC-Paroquia', 'city' => 'ZZC', 'slug' => 'zz-teste-paroquia']);
        request('owner', 'painel/church.php', ['name' => 'ZZC-Paroquia', 'city' => 'ZZC', 'slug' => 'zz-teste-zza']);
        request('owner', 'painel/church.php', ['name' => 'ZZC-Paroquia', 'city' => 'ZZC', 'slug' => 'ZZ Teste!']);
        request('owner', 'painel/gathering.php', ['name' => 'ZZC-Encontro', 'slug' => 'zz-teste-paroquia', 'market_name' => 'X']);

        check(
            $churches() === $churchesBefore && $gatheringCount() === $gatheringsBefore,
            'painel: endereço reservado, repetido ou inválido deveria ser recusado'
        );

        // Cliente novo: paróquia, encontro com o primeiro mercado e o admin.
        request('owner', 'painel/church.php', ['name' => 'ZZC-Paroquia', 'city' => 'ZZC-Cidade', 'slug' => 'zz-teste-c', 'plan' => 'parish', 'billing' => 'annual', 'valid_until' => '2030-12-31']);

        $newChurch = (int) $pdo->query("SELECT id FROM churches WHERE slug = 'zz-teste-c'")->fetchColumn();

        request('owner', 'painel/gathering.php?church_id=' . $newChurch, ['name' => 'ZZC-Encontro', 'slug' => 'zz-teste-zzc', 'market_name' => 'ZZC-Mercado']);

        $newGathering = (int) $pdo->query("SELECT id FROM gatherings WHERE church_id = {$newChurch} AND slug = 'zz-teste-zzc'")->fetchColumn();

        $newMarketStatus = $newGathering
            ? $pdo->query("SELECT status FROM markets WHERE gathering_id = {$newGathering}")->fetchColumn()
            : null;

        request('owner', 'painel/gathering.php?id=' . $newGathering, ['action' => 'add_admin', 'admin_name' => 'ZZC-Admin', 'admin_whatsapp' => '(61) 90000-0006', 'admin_password' => 'cliente123']);

        $newAdmin = (int) $pdo->query("SELECT id FROM accounts WHERE whatsapp = '61900000006'")->fetchColumn();

        check(
            $newChurch > 0 && $newGathering > 0 && $newMarketStatus === 'open' && $newAdmin > 0,
            'painel: o dono deveria criar paróquia, encontro com mercado aberto e administrador'
        );

        if ($newAdmin) {

            login($sessionDir, 'c-admin', $newAdmin);

            $prefixC = 'zz-teste-c/zz-teste-zzc/';

            $dashboard = request('c-admin', $prefixC . 'admin/index.php');

            check(
                $dashboard['status'] === 200 &&
                strpos($dashboard['body'], 'ZZA-') === false &&
                strpos($dashboard['body'], 'ZZB-') === false,
                'painel: o admin do cliente novo deveria entrar no encontro dele e não ver os outros'
            );

            request('c-admin', $prefixC . 'admin/team.php', ['name' => 'ZZC-Equipe', 'active' => 1]);

            check(
                (int) $pdo->query("SELECT COUNT(*) FROM teams t INNER JOIN markets m ON m.id = t.market_id WHERE m.gathering_id = {$newGathering} AND t.name = 'ZZC-Equipe'")->fetchColumn() === 1,
                'painel: o cliente novo deveria conseguir cadastrar no mercado dele'
            );

            check(request('c-admin', $A['prefix'] . 'admin/index.php')['status'] !== 200, 'painel: o admin do cliente novo não entra em outro encontro');

            // O dono entra no encontro do cliente.
            check(request('owner', $prefixC . 'admin/index.php')['status'] === 200, 'painel: o dono deveria entrar no encontro do cliente');

            // Encontro desativado: o endereço para de abrir para o cliente.
            request('owner', 'painel/gathering.php?id=' . $newGathering, ['name' => 'ZZC-Encontro', 'slug' => 'zz-teste-zzc']);

            check(request('c-admin', $prefixC . 'admin/index.php')['status'] !== 200, 'painel: encontro desativado não pode abrir');

            request('owner', 'painel/gathering.php?id=' . $newGathering, ['name' => 'ZZC-Encontro', 'slug' => 'zz-teste-zzc', 'active' => 1]);

            // Remover o admin tira o acesso.
            $membershipId = (int) $pdo->query("SELECT id FROM memberships WHERE account_id = {$newAdmin}")->fetchColumn();

            request('owner', 'painel/gathering.php?id=' . $newGathering, ['action' => 'remove_admin', 'membership_id' => $membershipId]);

            check(request('c-admin', $prefixC . 'admin/index.php')['status'] !== 200, 'painel: admin removido não pode mais entrar');

        }

    } else {

        echo "  (sem conta de dono no banco: pulei a criação de cliente pelo painel)\n";

    }


    /*
    |--------------------------------------------------------------------------
    | 5. PAINEL DA PARÓQUIA
    |--------------------------------------------------------------------------
    |
    | O admin da paróquia vê e administra todos os encontros
    | dela num lugar só. Ninguém mais abre esse painel, e ele
    | não alcança encontros de fora da paróquia.
    |
    */

    echo "Painel da paróquia...\n";

    $parish = 'zz-teste-paroquia/';

    $overview = request('b-church', $parish);

    check(
        $overview['status'] === 200 &&
        strpos($overview['body'], 'ZZB-Encontro') !== false &&
        strpos($overview['body'], 'ZZA-') === false,
        'paróquia: o admin da paróquia deveria ver os encontros dela, e só os dela'
    );

    $gatheringsBefore = $gatheringCount();
    $membershipsBefore = $memberships();

    foreach (['a-admin', 'a-seller', 'b-admin', 'b-seller'] as $session) {

        foreach ([$parish, $parish . 'encontro.php', $parish . 'encontro.php?id=' . $B['gathering'], 'paroquia/index.php', 'paroquia/encontro.php'] as $url) {

            $response = request($session, $url);

            check(
                $response['status'] !== 200 && !preg_match('/ZZ[A-D]-(Encontro|Paroquia|Mercado|Pessoa|Produto)/', $response['body']),
                "paróquia: {$session} não pode abrir /{$url}"
            );

        }

        request($session, $parish . 'encontro.php', ['name' => 'ZZD-Invasor', 'slug' => 'zz-teste-invasor', 'market_name' => 'X']);
        request($session, $parish . 'encontro.php?id=' . $B['gathering'], ['name' => 'ZZ-Invadido', 'slug' => 'zz-teste-invadido', 'active' => 1]);
        request($session, $parish . 'encontro.php?id=' . $B['gathering'], ['action' => 'add_admin', 'admin_name' => 'ZZD-Invasor', 'admin_whatsapp' => '61900000008', 'admin_password' => 'invasor123']);

    }

    check(
        $gatheringCount() === $gatheringsBefore &&
        $memberships() === $membershipsBefore &&
        (int) $pdo->query("SELECT COUNT(*) FROM gatherings WHERE slug = 'zz-teste-invadido'")->fetchColumn() === 0,
        'paróquia: quem não é admin da paróquia não pode criar nem alterar nada pelo painel dela'
    );

    // Endereço repetido dentro da paróquia é recusado.
    request('b-church', $parish . 'encontro.php', ['name' => 'ZZD-Repetido', 'slug' => 'zz-teste-zzb', 'market_name' => 'X']);
    check($gatheringCount() === $gatheringsBefore, 'paróquia: endereço repetido na mesma paróquia deveria ser recusado');

    // Segundo encontro, com o primeiro mercado aberto e um admin.
    request('b-church', $parish . 'encontro.php', ['name' => 'ZZD-Encontro', 'slug' => 'zz-teste-zzd', 'market_name' => 'ZZD-Mercado']);

    $gatheringD = (int) $pdo->query("SELECT id FROM gatherings WHERE church_id = {$churchId} AND slug = 'zz-teste-zzd'")->fetchColumn();

    $marketD = $gatheringD
        ? $pdo->query("SELECT status FROM markets WHERE gathering_id = {$gatheringD}")->fetchColumn()
        : null;

    check($gatheringD > 0 && $marketD === 'open', 'paróquia: o admin da paróquia deveria criar um encontro com o mercado aberto');

    check(
        request('b-church', $B['prefix'] . 'admin/index.php')['status'] === 200 &&
        request('b-church', $parish . 'zz-teste-zzd/admin/index.php')['status'] === 200,
        'paróquia: o admin da paróquia deveria entrar nos dois encontros dela'
    );

    request('b-church', $parish . 'encontro.php?id=' . $gatheringD, ['action' => 'add_admin', 'admin_name' => 'ZZD-Admin', 'admin_whatsapp' => '61900000007', 'admin_password' => 'encontro123']);

    $adminD = (int) $pdo->query("SELECT id FROM accounts WHERE whatsapp = '61900000007'")->fetchColumn();

    check($adminD > 0, 'paróquia: o admin da paróquia deveria criar o administrador do encontro');

    if ($adminD) {

        login($sessionDir, 'd-admin', $adminD);

        check(
            request('d-admin', $parish . 'zz-teste-zzd/admin/index.php')['status'] === 200 &&
            request('d-admin', $B['prefix'] . 'admin/index.php')['status'] !== 200 &&
            request('d-admin', $parish)['status'] !== 200,
            'paróquia: o admin de um encontro entra só no dele, não no vizinho nem no painel da paróquia'
        );

    }

    // O painel da paróquia não alcança encontros de fora dela.
    $nameBefore = $pdo->query("SELECT name FROM gatherings WHERE id = " . (int) $A['gathering'])->fetchColumn();

    request('b-church', $parish . 'encontro.php?id=' . $A['gathering'], ['name' => 'ZZ-Invadido', 'slug' => 'zz-teste-zza', 'active' => 1]);
    request('b-church', $parish . 'encontro.php?id=' . $A['gathering'], ['action' => 'add_admin', 'admin_name' => 'ZZD-Invasor', 'admin_whatsapp' => '61900000008', 'admin_password' => 'invasor123']);

    check(
        $pdo->query("SELECT name FROM gatherings WHERE id = " . (int) $A['gathering'])->fetchColumn() === $nameBefore &&
        (int) $pdo->query("SELECT COUNT(*) FROM accounts WHERE whatsapp = '61900000008'")->fetchColumn() === 0 &&
        strpos(request('b-church', $parish . 'encontro.php?id=' . $A['gathering'])['body'], 'ZZA-') === false,
        'paróquia: o painel da paróquia não pode ver nem alterar encontro de fora dela'
    );

    check(request('b-church', $A['prefix'] . 'admin/index.php')['status'] !== 200, 'paróquia: o admin da paróquia não entra em encontro de fora dela');
    check(request('b-church', 'painel/')['status'] !== 200, 'paróquia: o admin da paróquia não abre o painel do dono');

    if ($ownerId) {

        check(request('owner', $parish)['status'] === 200, 'paróquia: o dono deveria abrir o painel de qualquer paróquia');
        check(request('b-church', 'zz-teste-c/')['status'] !== 200, 'paróquia: o admin de uma paróquia não abre o painel de outra');

    }


    /*
    | Diagnóstico (ISOLAMENTO_DIAG=1): roda os mesmos POSTs como o
    | próprio dono dos dados e mostra quais têm efeito. Serve para
    | conferir que os campos enviados acima estão certos.
    */

    if (getenv('ISOLAMENTO_DIAG')) {

        echo "\nDiagnóstico: os POSTs feitos pelo dono dos dados (B em B):\n";

        foreach ($attacks($B, $B) as $attack) {

            $before = snapshot($pdo, $B);

            $response = request('b-admin', $B['prefix'] . $attack[0], $attack[1], $attack[2] ?? false);

            echo (snapshot($pdo, $B) !== $before ? '  alterou   ' : '  SEM EFEITO')
                . " [{$response['status']}] {$attack[0]} " . json_encode($attack[1]) . "\n";

        }

    }


} finally {

    proc_terminate($server);

    cleanup($pdo);

    foreach (glob($sessionDir . '/*') as $file) {
        @unlink($file);
    }

    @rmdir($sessionDir);

}


/*
|--------------------------------------------------------------------------
| RESULTADO
|--------------------------------------------------------------------------
*/

echo "\n{$checks} verificações.\n";

if ($failures) {

    echo count($failures) . " FALHA(S). Os mercados NÃO estão isolados:\n";

    foreach (array_slice($failures, 0, 40) as $failure) {
        echo "  - {$failure}\n";
    }

    exit(1);

}

echo "OK: os mercados estão isolados.\n";
