<?php

/*
|--------------------------------------------------------------------------
| ENDEREÇOS DOS ENCONTROS
|--------------------------------------------------------------------------
|
| Todo endereço que não é um arquivo de verdade chega aqui:
|
|   /acamps/                          tela de venda do Acamps
|   /acamps/admin/purchases.php       uma tela do Acamps
|   /sao-jose-taguatinga/segueme/...  encontro de uma paróquia
|   /sao-jose-taguatinga/             painel da paróquia
|
| Este arquivo descobre o encontro pelo endereço e abre a
| tela pedida, que continua sendo o mesmo arquivo de
| admin/, vendedor/ ou api/. Se a conta pode ou não abrir
| aquele encontro é decidido no config/auth.php.
|
| No servidor (Caddy), endereço sem arquivo já cai no
| index.php. Para rodar na sua máquina:
|
|   php -S localhost:8000 index.php
|
*/

$routePath =
    rawurldecode(
        (string) parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        )
    );


/*
|--------------------------------------------------------------------------
| SERVIDOR LOCAL DO PHP
|--------------------------------------------------------------------------
|
| Com "php -S ... index.php" tudo passa por aqui, até os
| arquivos que existem. Esses são devolvidos ao servidor.
|
*/

if (
    PHP_SAPI === 'cli-server' &&
    $routePath !== '/' &&
    $routePath !== '/index.php' &&
    strpos($routePath, '..') === false &&
    is_file(__DIR__ . $routePath)
) {
    return false;
}


require_once __DIR__ . '/config/auth.php';


/*
|--------------------------------------------------------------------------
| NÃO ENCONTRADO
|--------------------------------------------------------------------------
*/

function route_not_found(): void
{
    http_response_code(404);

    header('Content-Type: text/html; charset=utf-8');

    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>Não encontrado | Carmelito\'s</title></head>'
        . '<body style="font-family: system-ui, Arial, sans-serif; text-align: center; padding: 60px 20px; color: #183b28;">'
        . '<h1 style="font-size: 22px;">Endereço não encontrado</h1>'
        . '<p style="color: #708078;">Confira o endereço ou volte para o início.</p>'
        . '<p><a href="/" style="color: #02511F; font-weight: 800;">Ir para o início</a></p>'
        . '</body></html>';

    exit;
}


/*
|--------------------------------------------------------------------------
| INÍCIO
|--------------------------------------------------------------------------
|
| Logado: vai para o lugar da conta (encontro, painel da
| paróquia ou painel geral). Senão: a página de apresentação.
|
*/

if (
    $routePath === '/' ||
    $routePath === '/index.php'
) {

    $routeAccount = auth_account();

    if ($routeAccount === null) {

        // Quem não está logado vê a apresentação do Carmelito's.
        $_SERVER['SCRIPT_NAME'] = '/site/index.php';

        $_SERVER['PHP_SELF'] = '/site/index.php';

        require __DIR__ . '/site/index.php';

        exit;

    }

    // O lugar da conta; a escolha, se tiver mais de um; ou "sem acesso".
    auth_go_home();

}


/*
|--------------------------------------------------------------------------
| PAINEL GERAL DO DONO
|--------------------------------------------------------------------------
|
| /painel/ é uma pasta de verdade. No servidor o Caddy já
| abre o painel/index.php; isto é para o servidor local.
|
*/

if ($routePath === '/painel') {

    header('Location: /painel/');

    exit;

}

if ($routePath === '/painel/') {

    $_SERVER['SCRIPT_NAME'] = '/painel/index.php';

    $_SERVER['PHP_SELF'] = '/painel/index.php';

    require __DIR__ . '/painel/index.php';

    exit;

}


/*
|--------------------------------------------------------------------------
| CONVITE OU REDEFINIÇÃO DE SENHA
|--------------------------------------------------------------------------
|
| /convite/CODIGO abre a tela conta/convite.php.
|
*/

if (preg_match('#^/convite/([a-f0-9]{1,64})/?$#', $routePath, $routeMatch)) {

    $routeInviteCode = $routeMatch[1];

    $_SERVER['SCRIPT_NAME'] = '/conta/convite.php';

    $_SERVER['PHP_SELF'] = '/conta/convite.php';

    require __DIR__ . '/conta/convite.php';

    exit;

}


/*
|--------------------------------------------------------------------------
| TERMOS DE USO E PRIVACIDADE
|--------------------------------------------------------------------------
*/

if (rtrim($routePath, '/') === '/termos') {

    $_SERVER['SCRIPT_NAME'] = '/site/termos.php';

    $_SERVER['PHP_SELF'] = '/site/termos.php';

    require __DIR__ . '/site/termos.php';

    exit;

}


/*
|--------------------------------------------------------------------------
| DESCOBRIR O ENCONTRO
|--------------------------------------------------------------------------
|
| /encontro/...             encontro independente (sem paróquia)
| /paroquia/encontro/...    encontro de uma paróquia
|
*/

$routeSegments =
    explode(
        '/',
        trim($routePath, '/')
    );

$routeSlug = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

$routeGatheringId = null;

$routeRest = [];


if (preg_match($routeSlug, $routeSegments[0])) {

    $stmt = $pdo->prepare("
        SELECT id
        FROM gatherings
        WHERE slug = ?
          AND church_id IS NULL
          AND active = 1
        LIMIT 1
    ");

    $stmt->execute([
        $routeSegments[0]
    ]);

    $routeGatheringId =
        $stmt->fetchColumn() ?: null;

    $routeRest =
        array_slice($routeSegments, 1);


    /*
    | Não é encontro independente: pode ser uma paróquia.
    */

    $routeChurchId = null;

    if ($routeGatheringId === null) {

        $stmt = $pdo->prepare("
            SELECT id
            FROM churches
            WHERE slug = ?
              AND active = 1
            LIMIT 1
        ");

        $stmt->execute([
            $routeSegments[0]
        ]);

        $routeChurchId =
            $stmt->fetchColumn() ?: null;

    }


    /*
    |--------------------------------------------------------------------------
    | PAINEL DA PARÓQUIA
    |--------------------------------------------------------------------------
    |
    | /paroquia-cidade/               visão geral da paróquia
    | /paroquia-cidade/encontro.php   uma tela do painel dela
    |
    | O nome de arquivo tem ponto, então nunca se confunde
    | com o endereço de um encontro.
    |
    */

    if (
        $routeChurchId !== null &&
        count($routeSegments) === 1
    ) {

        if (substr($routePath, -1) !== '/') {

            header('Location: ' . $routePath . '/');

            exit;

        }

        $_SERVER['SCRIPT_NAME'] = '/paroquia/index.php';

        $_SERVER['PHP_SELF'] = '/paroquia/index.php';

        require __DIR__ . '/paroquia/index.php';

        exit;

    }

    if (
        $routeChurchId !== null &&
        count($routeSegments) === 2 &&
        preg_match('/^[a-z0-9-]+\.php$/', $routeSegments[1]) &&
        is_file(__DIR__ . '/paroquia/' . $routeSegments[1])
    ) {

        $_SERVER['SCRIPT_NAME'] = '/paroquia/' . $routeSegments[1];

        $_SERVER['PHP_SELF'] = '/paroquia/' . $routeSegments[1];

        require __DIR__ . '/paroquia/' . $routeSegments[1];

        exit;

    }


    if (
        $routeChurchId !== null &&
        isset($routeSegments[1]) &&
        preg_match($routeSlug, $routeSegments[1])
    ) {

        $stmt = $pdo->prepare("
            SELECT id
            FROM gatherings
            WHERE church_id = ?
              AND slug = ?
              AND active = 1
            LIMIT 1
        ");

        $stmt->execute([
            $routeChurchId,
            $routeSegments[1]
        ]);

        $routeGatheringId =
            $stmt->fetchColumn() ?: null;

        $routeRest =
            array_slice($routeSegments, 2);

    }

}


if ($routeGatheringId === null) {

    route_not_found();

}


$routeTarget =
    implode('/', $routeRest);


/*
|--------------------------------------------------------------------------
| /acamps  ->  /acamps/
|--------------------------------------------------------------------------
|
| Sem a barra no fim, os links da tela de venda (assets/...,
| api/...) apontariam para o lugar errado.
|
*/

if (
    $routeTarget === '' &&
    substr($routePath, -1) !== '/'
) {

    $routeQuery =
        $_SERVER['QUERY_STRING'] ?? '';

    header(
        'Location: ' . $routePath . '/' .
        ($routeQuery !== '' ? '?' . $routeQuery : '')
    );

    exit;

}


/*
|--------------------------------------------------------------------------
| ARQUIVOS (css, js, imagens)
|--------------------------------------------------------------------------
|
| /acamps/assets/css/app.css é o mesmo /assets/css/app.css,
| e /acamps/admin/admin.css é o mesmo /admin/admin.css.
|
| Só os tipos da lista abaixo, e só dentro de assets/,
| admin/ e vendedor/. Arquivo .php nunca é entregue assim.
|
*/

$routeTypes = [
    'css' => 'text/css; charset=utf-8',
    'js' => 'application/javascript; charset=utf-8',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon',
    'woff2' => 'font/woff2'
];

$routeExtension =
    strtolower(
        pathinfo($routeTarget, PATHINFO_EXTENSION)
    );

if (
    isset($routeTypes[$routeExtension]) &&
    preg_match('#^(assets|admin|vendedor)/#', $routeTarget, $routeFolder)
) {

    $routeFile =
        realpath(__DIR__ . '/' . $routeTarget);

    $routeAllowed =
        realpath(__DIR__ . '/' . $routeFolder[1]);

    if (
        $routeFile === false ||
        $routeAllowed === false ||
        strpos($routeFile, $routeAllowed . DIRECTORY_SEPARATOR) !== 0 ||
        !is_file($routeFile)
    ) {

        route_not_found();

    }

    // A sessão não é usada aqui e não pode impedir o cache.
    session_write_close();

    header_remove('Pragma');

    header_remove('Expires');


    /*
    | O navegador guarda o arquivo, mas pergunta se mudou a
    | cada uso (resposta 304, sem baixar de novo). Assim uma
    | alteração no CSS aparece na hora.
    */

    $routeEtag =
        '"' . md5(filemtime($routeFile) . '-' . filesize($routeFile)) . '"';

    header('Cache-Control: public, no-cache');

    header('ETag: ' . $routeEtag);

    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $routeEtag) {

        http_response_code(304);

        exit;

    }

    header('Content-Type: ' . $routeTypes[$routeExtension]);

    header('Content-Length: ' . filesize($routeFile));

    readfile($routeFile);

    exit;

}


/*
|--------------------------------------------------------------------------
| TELA PEDIDA
|--------------------------------------------------------------------------
|
| Só arquivos de admin/, vendedor/ e api/. O admin/data.php
| não é tela: é incluído pelo dashboard.
|
*/

if (
    $routeTarget === '' ||
    $routeTarget === 'index.php'
) {

    $routeTarget = 'vendedor/venda.php';

}

if (
    !preg_match(
        '#^(admin|vendedor|api)/[a-z0-9-]+\.php$#',
        $routeTarget
    ) ||
    $routeTarget === 'admin/data.php' ||
    !is_file(__DIR__ . '/' . $routeTarget)
) {

    route_not_found();

}


// As telas usam o nome do próprio arquivo (menu ativo, por exemplo).
$_SERVER['SCRIPT_NAME'] = '/' . $routeTarget;

$_SERVER['PHP_SELF'] = '/' . $routeTarget;

require __DIR__ . '/' . $routeTarget;
