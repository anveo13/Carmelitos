<?php

/*
|--------------------------------------------------------------------------
| CONTAS E PAPÉIS
|--------------------------------------------------------------------------
|
| Ponto único de login e permissão. Toda página e toda
| API começa por uma destas funções:
|
| require_login()      página: qualquer conta ativa
| require_admin()      página: só administrador
| api_require_login()  API: qualquer conta ativa
| api_require_admin()  API: só administrador
|
*/

require_once __DIR__ . '/database.php';

require_once __DIR__ . '/context.php';


/*
|--------------------------------------------------------------------------
| PAPÉIS
|--------------------------------------------------------------------------
*/

const ACCOUNT_ROLES = [

    'admin' => 'Administrador',

    'seller' => 'Vendedor'

];


/*
|--------------------------------------------------------------------------
| SESSÃO
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {

    ini_set(
        'session.cookie_httponly',
        '1'
    );

    ini_set(
        'session.cookie_samesite',
        'Lax'
    );

    if (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) {

        ini_set(
            'session.cookie_secure',
            '1'
        );

    }

    session_start();

}


/*
|--------------------------------------------------------------------------
| ENDEREÇO DENTRO DO SISTEMA
|--------------------------------------------------------------------------
|
| Monta o endereço de uma tela dentro do encontro da
| conta logada:
|
|   auth_url('admin/index.php')  ->  /acamps/admin/index.php
|   auth_url('')                 ->  /acamps/   (tela de venda)
|
| Login e logout não são de nenhum encontro e ficam sem
| o prefixo.
|
*/

function auth_url(
    string $path = ''
): string {

    if (
        in_array(
            $path,
            [
                'admin/login.php',
                'admin/logout.php'
            ],
            true
        )
    ) {
        return '/' . $path;
    }


    $account = auth_account();

    return
        (
            $account !== null
                ? market_prefix($account)
                : ''
        ) .
        '/' . $path;
}


/*
|--------------------------------------------------------------------------
| WHATSAPP
|--------------------------------------------------------------------------
|
| Guarda só os números, com DDD e sem o 55.
| Ex.: "(61) 99999-8888" vira "61999998888".
|
| Retorna null se não parecer um número de WhatsApp.
|
*/

function auth_normalize_whatsapp(
    ?string $value
): ?string {

    $digits =
        preg_replace(
            '/\D+/',
            '',
            (string) $value
        );


    if (
        strlen($digits) >= 12 &&
        strpos($digits, '55') === 0
    ) {

        $digits = substr($digits, 2);

    }


    if (
        strlen($digits) < 10 ||
        strlen($digits) > 11
    ) {
        return null;
    }


    return $digits;
}


/*
|--------------------------------------------------------------------------
| FORMATAR WHATSAPP
|--------------------------------------------------------------------------
|
| "61999998888" vira "(61) 99999-8888".
|
*/

function auth_format_whatsapp(
    ?string $digits
): string {

    if (!$digits) {
        return '';
    }

    return
        '(' . substr($digits, 0, 2) . ') ' .
        substr($digits, 2, -4) . '-' .
        substr($digits, -4);
}


/*
|--------------------------------------------------------------------------
| CONTA LOGADA
|--------------------------------------------------------------------------
|
| Busca a conta e os vínculos no banco a cada página: se
| ela foi desativada ou mudou de papel, vale na hora.
|
| Junto com a conta vêm o mercado em que ela está e o
| papel dela NAQUELE mercado:
|
|   role          'admin', 'seller' ou null (sem mercado)
|   market_id     mercado atual, ou null
|   market_name, market_status,
|   gathering_id, gathering_name, gathering_slug,
|   church_id, church_slug
|   route_denied  true se o endereço é de um encontro que
|                 a conta não pode abrir
|
| Retorna null se não houver conta logada.
|
*/

function auth_account(): ?array
{
    global $pdo, $authAccountCache;


    // Já buscada nesta página (auth_login() limpa para buscar de novo).
    if (is_array($authAccountCache)) {
        return $authAccountCache;
    }


    if (empty($_SESSION['account_id'])) {
        return null;
    }


    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            whatsapp,
            username,
            is_owner
        FROM accounts
        WHERE id = ?
          AND active = 1
        LIMIT 1
    ");

    $stmt->execute([
        $_SESSION['account_id']
    ]);

    $account =
        $stmt->fetch(PDO::FETCH_ASSOC) ?: null;


    // Conta desativada ou removida: encerra a sessão.
    if ($account === null) {

        unset($_SESSION['account_id']);

        return null;

    }


    /*
    | Mercado e papel. Sem nenhum mercado, a conta fica
    | logada mas não abre nada (ver auth_no_market()).
    */

    $context =
        context_resolve(
            (int) $account['id'],
            (bool) $account['is_owner']
        );

    $account += $context ?? [
        'role' => null,
        'market_id' => null,
        'market_name' => null,
        'market_status' => null,
        'gathering_id' => null,
        'gathering_name' => null,
        'gathering_slug' => null,
        'church_id' => null,
        'church_slug' => null,
        'route_denied' => false,
        'admin_level' => null,
        'is_current_market' => true
    ];


    $authAccountCache = $account;

    return $account;
}


/*
|--------------------------------------------------------------------------
| ATALHOS
|--------------------------------------------------------------------------
*/

function current_account_id(): ?int
{
    $account = auth_account();

    return $account
        ? (int) $account['id']
        : null;
}


function is_admin(): bool
{
    $account = auth_account();

    return
        $account !== null &&
        $account['role'] === 'admin';
}


/*
|--------------------------------------------------------------------------
| TELA INICIAL DE CADA PAPEL
|--------------------------------------------------------------------------
|
| Administrador: dashboard. Vendedor: tela de venda.
|
*/

function auth_home_url(): string
{
    $account = auth_account();

    // Dono da plataforma: o painel geral.
    if (
        $account !== null &&
        $account['is_owner']
    ) {
        return '/painel/';
    }

    // Admin de paróquia: o painel da paróquia.
    if ($account !== null) {

        $churches =
            context_churches((int) $account['id']);

        if (count($churches) > 0) {

            return '/' . $churches[0]['slug'] . '/';

        }

    }

    return is_admin()
        ? auth_url('admin/index.php')
        : auth_url('');
}


/*
|--------------------------------------------------------------------------
| ENTRAR
|--------------------------------------------------------------------------
*/

function auth_login(
    int $accountId
): void {

    global $authAccountCache;

    session_regenerate_id(true);

    $_SESSION['account_id'] = $accountId;

    $authAccountCache = null;
}


/*
|--------------------------------------------------------------------------
| PÁGINAS
|--------------------------------------------------------------------------
*/

function require_login(): array
{
    $account = auth_account();

    if ($account === null) {

        header(
            'Location: ' . auth_url('admin/login.php')
        );

        exit;

    }

    if ($account['market_id'] === null) {

        auth_no_market($account);

    }


    // Endereço de um encontro que não é da conta: volta para o dela.
    if ($account['route_denied']) {

        header(
            'Location: ' . auth_home_url()
        );

        exit;

    }


    // Mercado encerrado: só consulta e recebimento de pendências.
    if (market_write_blocked()) {

        auth_market_closed();

    }


    /*
    | Página aberta direto pelo arquivo (/admin/purchases.php):
    | manda para o endereço do encontro (/acamps/admin/purchases.php).
    */

    if (
        route_gathering_id() === null &&
        ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    ) {

        $script =
            ltrim(
                str_replace(
                    '\\',
                    '/',
                    $_SERVER['SCRIPT_NAME'] ?? ''
                ),
                '/'
            );

        // A tela de venda é a página inicial do encontro.
        if ($script === 'vendedor/venda.php') {

            $script = '';

        }

        $query =
            $_SERVER['QUERY_STRING'] ?? '';

        header(
            'Location: ' . auth_url($script) .
            ($query !== '' ? '?' . $query : '')
        );

        exit;

    }

    return $account;
}


/*
|--------------------------------------------------------------------------
| PAINEL GERAL: SÓ O DONO DA PLATAFORMA
|--------------------------------------------------------------------------
|
| As telas de painel/ não são de nenhum encontro: não
| passam pelo require_login(), que exige um mercado.
|
*/

function require_owner(): array
{
    $account = auth_account();

    if ($account === null) {

        header(
            'Location: ' . auth_url('admin/login.php')
        );

        exit;

    }

    if (!$account['is_owner']) {

        // Sem mercado nenhum, a conta cai na tela "sem acesso".
        if ($account['market_id'] === null) {

            auth_no_market($account);

        }

        header(
            'Location: ' . auth_home_url()
        );

        exit;

    }

    return $account;
}


/*
|--------------------------------------------------------------------------
| PAINEL DA PARÓQUIA: ADMIN DA PARÓQUIA OU DONO
|--------------------------------------------------------------------------
|
| A paróquia vem do endereço (/paroquia-cidade/...).
| Retorna a conta e a paróquia.
|
| Como o painel geral, não passa pelo require_login():
| uma paróquia nova ainda não tem encontro nem mercado.
|
*/

function require_church_admin(): array
{
    global $pdo;

    $account = auth_account();

    if ($account === null) {

        header(
            'Location: ' . auth_url('admin/login.php')
        );

        exit;

    }


    $churches =
        context_churches((int) $account['id']);

    $churchId = route_church_id();


    // Aberta direto pelo arquivo: manda para o endereço da paróquia.
    if ($churchId === null) {

        if (
            !$account['is_owner'] &&
            count($churches) === 0 &&
            $account['market_id'] === null
        ) {

            auth_no_market($account);

        }

        header(
            'Location: ' . auth_home_url()
        );

        exit;

    }


    $church = null;

    foreach ($churches as $row) {

        if ((int) $row['id'] === $churchId) {

            $church = $row;

        }

    }


    // O dono abre o painel de qualquer paróquia.
    if (
        $church === null &&
        $account['is_owner']
    ) {

        $stmt = $pdo->prepare("
            SELECT
                id,
                name,
                city,
                slug
            FROM churches
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $churchId
        ]);

        $church =
            $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    }


    // Paróquia de outra pessoa: volta para o lugar da conta.
    if ($church === null) {

        if (
            count($churches) === 0 &&
            $account['market_id'] === null
        ) {

            auth_no_market($account);

        }

        header(
            'Location: ' . auth_home_url()
        );

        exit;

    }

    return [
        $account,
        $church
    ];
}


/*
|--------------------------------------------------------------------------
| MERCADO ENCERRADO
|--------------------------------------------------------------------------
|
| Resposta para qualquer tentativa de gravar num mercado
| encerrado ou arquivado (fora o recebimento de pendências).
|
*/

function auth_market_closed(): void
{
    http_response_code(403);

    $back =
        htmlspecialchars(auth_url('admin/markets.php'));

    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercado encerrado | Carmelito's</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; background: #F7F8F7; font-family: system-ui, -apple-system, 'Segoe UI', Arial, sans-serif; color: #183b28; }
        main { width: min(100%, 440px); padding: 30px 26px; border-radius: 18px; background: #fff; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08); text-align: center; }
        h1 { margin: 0 0 10px; font-size: 21px; }
        p { margin: 0 0 22px; color: #708078; font-size: 14px; line-height: 1.5; }
        a { display: inline-block; padding: 13px 22px; border-radius: 11px; background: #02511F; color: #fff; font-weight: 800; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>🔒 Este mercado está encerrado</h1>
        <p>
            Nada foi alterado. Um mercado encerrado serve só para
            consulta e para receber o que ficou pendente. Para vender
            ou mudar cadastros, o mercado precisa ser reaberto ou é
            preciso criar o próximo.
        </p>
        <a href="{$back}">Ver os mercados</a>
    </main>
</body>
</html>
HTML;

    exit;
}


/*
|--------------------------------------------------------------------------
| CONTA SEM MERCADO
|--------------------------------------------------------------------------
|
| A conta existe, mas não está em nenhum mercado aberto:
| vendedor de mercado encerrado, ou vínculo removido.
|
*/

function auth_no_market(
    array $account
): void {

    http_response_code(403);

    $name =
        htmlspecialchars($account['name']);

    $logout =
        htmlspecialchars(auth_url('admin/logout.php'));

    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sem acesso | Carmelito's</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; background: #F7F8F7; font-family: system-ui, -apple-system, 'Segoe UI', Arial, sans-serif; color: #183b28; }
        main { width: min(100%, 420px); padding: 30px 26px; border-radius: 18px; background: #fff; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08); text-align: center; }
        h1 { margin: 0 0 10px; font-size: 21px; }
        p { margin: 0 0 22px; color: #708078; font-size: 14px; line-height: 1.5; }
        a { display: inline-block; padding: 13px 22px; border-radius: 11px; background: #02511F; color: #fff; font-weight: 800; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>Olá, {$name}</h1>
        <p>
            Sua conta não está em nenhum mercado aberto no momento.
            Se o encontro já terminou, é isso mesmo. Se você deveria
            ter acesso, fale com o administrador do mercado.
        </p>
        <a href="{$logout}">Sair</a>
    </main>
</body>
</html>
HTML;

    exit;
}


function require_admin(): array
{
    $account = require_login();

    // Vendedor não abre telas de administrador.
    if ($account['role'] !== 'admin') {

        header(
            'Location: ' . auth_home_url()
        );

        exit;

    }

    return $account;
}


/*
|--------------------------------------------------------------------------
| APIs
|--------------------------------------------------------------------------
*/

function api_require_login(): array
{
    $account = auth_account();

    if ($account === null) {

        auth_api_deny(
            401,
            'Sessão expirada. Entre novamente.'
        );

    }

    if ($account['market_id'] === null) {

        auth_api_deny(
            403,
            'Sua conta não está em nenhum mercado aberto.'
        );

    }

    if ($account['route_denied']) {

        auth_api_deny(
            403,
            'Sua conta não tem acesso a este encontro.'
        );

    }

    if (market_write_blocked()) {

        auth_api_deny(
            403,
            'Este mercado está encerrado: não aceita novas vendas nem alterações.'
        );

    }

    return $account;
}


function api_require_admin(): array
{
    $account = api_require_login();

    if ($account['role'] !== 'admin') {

        auth_api_deny(
            403,
            'Somente o administrador pode fazer isso.'
        );

    }

    return $account;
}


function auth_api_deny(
    int $status,
    string $message
): void {

    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}
