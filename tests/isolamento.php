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
