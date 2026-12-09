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
| Monta o endereço a partir da raiz do sistema, esteja
| a página na raiz, em admin/, vendedor/ ou api/.
| Ex.: auth_url('admin/login.php')
|
*/

function auth_url(
    string $path = ''
): string {

    $base =
        str_replace(
            '\\',
            '/',
            dirname($_SERVER['SCRIPT_NAME'] ?? '/')
        );

    $base =
        preg_replace(
            '#/(admin|vendedor|api)$#',
            '',
            $base
        );

    return rtrim($base, '/') . '/' . $path;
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
| Busca a conta no banco a cada página: se ela foi
| desativada ou mudou de papel, vale na hora.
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
            role,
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

    }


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
    return is_admin()
        ? auth_url('admin/index.php')
        : auth_url('index.php');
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

    return $account;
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
