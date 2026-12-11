<?php

require_once __DIR__ . '/../config/auth.php';

$account = require_account();

require_once __DIR__ . '/../config/security.php';


/*
|--------------------------------------------------------------------------
| MEU PERFIL
|--------------------------------------------------------------------------
|
| A própria pessoa troca o nome, o WhatsApp e a senha.
| WhatsApp e senha pedem a senha atual: quem pegar o
| celular desbloqueado não toma a conta.
|
*/

const PROFILE_PASSWORD_MIN = 6;

$error = '';

$done = '';


/*
|--------------------------------------------------------------------------
| SENHA ATUAL CONFERE?
|--------------------------------------------------------------------------
*/

function profile_password_ok(
    PDO $pdo,
    int $accountId,
    string $password
): bool {

    $stmt = $pdo->prepare("
        SELECT password_hash
        FROM accounts
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $accountId
    ]);

    return password_verify(
        $password,
        (string) $stmt->fetchColumn()
    );
}


/*
|--------------------------------------------------------------------------
| SALVAR
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !csrf_validate(
            $_POST['csrf_token'] ?? null
        )
    ) {

        http_response_code(403);

        exit('Solicitação inválida.');

    }


    $action =
        (string) ($_POST['action'] ?? '');

    $currentPassword =
        (string) ($_POST['current_password'] ?? '');


    /*
    |--------------------------------------------------------------------------
    | NOME
    |--------------------------------------------------------------------------
    */

    if ($action === 'name') {

        $name =
            trim((string) ($_POST['name'] ?? ''));

        if ($name === '') {

            $error = 'Informe o seu nome.';

        } else {

            $stmt = $pdo->prepare("
                UPDATE accounts
                SET name = ?
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                function_exists('mb_substr')
                    ? mb_substr($name, 0, 100)
                    : substr($name, 0, 100),
                $account['id']
            ]);

            $done = 'name';

        }

    }


    /*
    |--------------------------------------------------------------------------
    | WHATSAPP
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'whatsapp') {

        $whatsapp =
            auth_normalize_whatsapp(
                (string) ($_POST['whatsapp'] ?? '')
            );

        $taken = false;

        if ($whatsapp !== null) {

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM accounts
                WHERE whatsapp = ?
                  AND id != ?
            ");

            $stmt->execute([
                $whatsapp,
                $account['id']
            ]);

            $taken =
                (int) $stmt->fetchColumn() > 0;

        }


        if ($whatsapp === null) {

            $error = 'WhatsApp inválido. Informe o DDD e o número, ex.: (61) 99999-8888.';

        } elseif (
            !profile_password_ok(
                $pdo,
                (int) $account['id'],
                $currentPassword
            )
        ) {

            $error = 'A senha atual não confere. O WhatsApp não foi alterado.';

        } elseif ($taken) {

            $error = 'Esse WhatsApp já é de outra conta.';

        } else {

            $stmt = $pdo->prepare("
                UPDATE accounts
                SET whatsapp = ?
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $whatsapp,
                $account['id']
            ]);

            $done = 'whatsapp';

        }

    }


    /*
    |--------------------------------------------------------------------------
    | SENHA
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'password') {

        $newPassword =
            (string) ($_POST['new_password'] ?? '');

        if (
            !profile_password_ok(
                $pdo,
                (int) $account['id'],
                $currentPassword
            )
        ) {

            $error = 'A senha atual não confere. A senha não foi alterada.';

        } elseif (strlen($newPassword) < PROFILE_PASSWORD_MIN) {

            $error =
                'A senha nova precisa ter pelo menos ' .
                PROFILE_PASSWORD_MIN . ' caracteres.';

        } elseif ($newPassword !== (string) ($_POST['new_password_confirm'] ?? '')) {

            $error = 'As duas senhas novas não são iguais.';

        } else {

            $stmt = $pdo->prepare("
                UPDATE accounts
                SET password_hash = ?
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                ),
                $account['id']
            ]);

            $done = 'password';

        }

    }


    if ($done !== '') {

        header('Location: perfil.php?done=' . $done);
        exit;

    }

}


$doneMessages = [
    'name' => '✅ Nome alterado.',
    'whatsapp' => '✅ WhatsApp alterado. Na próxima vez, entre com o número novo.',
    'password' => '✅ Senha alterada.'
];

$doneMessage =
    $doneMessages[$_GET['done'] ?? ''] ?? '';

$places = auth_places();

?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Meu perfil | Carmelito's
    </title>

    <link
        rel="icon"
        type="image/png"
        href="/assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="/conta/conta.css?v=<?= filemtime(__DIR__ . '/conta.css') ?>"
    >

</head>


<body>


<main class="account-card wide">


    <div class="account-top">

        <a href="/">
            ← Voltar
        </a>

        <a href="/admin/logout.php">
            Sair
        </a>

    </div>

    <h1>
        Meu perfil
    </h1>

    <p class="account-text">
        A sua conta é a mesma em todos os encontros do Carmelito's.
    </p>


    <?php if ($doneMessage !== ''): ?>

        <div class="account-flash">
            <?= htmlspecialchars($doneMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="account-error">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         ONDE EU ESTOU
    ====================================================== -->

    <h2 style="margin-top: 0; padding-top: 0; border-top: 0;">
        Onde eu participo
    </h2>

    <?php if (count($places) === 0): ?>

        <p class="account-text" style="text-align: left;">
            Sua conta não está em nenhum mercado aberto no momento.
        </p>

    <?php endif; ?>

    <?php foreach ($places as $place): ?>

        <a
            href="<?= htmlspecialchars($place['url']) ?>"
            class="account-place"
        >

            <div>

                <strong>
                    <?= htmlspecialchars($place['label']) ?>
                </strong>

                <small>
                    <?= htmlspecialchars($place['detail']) ?>
                </small>

            </div>

            <span>
                Entrar →
            </span>

        </a>

    <?php endforeach; ?>



    <!-- =====================================================
         NOME
    ====================================================== -->

    <h2>
        Nome
    </h2>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrf_token()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="name"
        >

        <div class="account-field">

            <label for="name">
                Como aparece nas vendas
            </label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= htmlspecialchars($account['name']) ?>"
                maxlength="100"
                required
            >

        </div>

        <button
            type="submit"
            class="account-button"
        >
            Salvar nome
        </button>

    </form>



    <!-- =====================================================
         WHATSAPP
    ====================================================== -->

    <h2>
        WhatsApp
    </h2>

    <form
        method="POST"
        autocomplete="off"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrf_token()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="whatsapp"
        >

        <div class="account-field">

            <label for="whatsapp">
                Número (com DDD)
            </label>

            <input
                type="tel"
                id="whatsapp"
                name="whatsapp"
                value="<?= htmlspecialchars(auth_format_whatsapp($account['whatsapp'])) ?>"
                placeholder="(61) 99999-8888"
                maxlength="20"
                required
            >

            <small>

                É com ele que você entra no sistema.

                <?php if (!empty($account['username'])): ?>

                    Sua conta também entra pelo usuário
                    "<?= htmlspecialchars($account['username']) ?>".

                <?php endif; ?>

            </small>

        </div>

        <div class="account-field">

            <label for="whatsappPassword">
                Sua senha atual
            </label>

            <input
                type="password"
                id="whatsappPassword"
                name="current_password"
                autocomplete="current-password"
                required
            >

        </div>

        <button
            type="submit"
            class="account-button"
        >
            Trocar WhatsApp
        </button>

    </form>



    <!-- =====================================================
         SENHA
    ====================================================== -->

    <h2>
        Senha
    </h2>

    <form
        method="POST"
        autocomplete="off"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrf_token()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="password"
        >

        <div class="account-field">

            <label for="currentPassword">
                Senha atual
            </label>

            <input
                type="password"
                id="currentPassword"
                name="current_password"
                autocomplete="current-password"
                required
            >

        </div>

        <div class="account-field">

            <label for="newPassword">
                Senha nova
            </label>

            <input
                type="password"
                id="newPassword"
                name="new_password"
                autocomplete="new-password"
                minlength="<?= PROFILE_PASSWORD_MIN ?>"
                required
            >

        </div>

        <div class="account-field">

            <label for="newPasswordConfirm">
                Repita a senha nova
            </label>

            <input
                type="password"
                id="newPasswordConfirm"
                name="new_password_confirm"
                autocomplete="new-password"
                minlength="<?= PROFILE_PASSWORD_MIN ?>"
                required
            >

            <small>
                Esqueceu a senha atual? Peça ao administrador do seu
                encontro um link para criar outra.
            </small>

        </div>

        <button
            type="submit"
            class="account-button"
        >
            Trocar senha
        </button>

    </form>


</main>


</body>

</html>
