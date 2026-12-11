<?php

require_once __DIR__ . '/../config/auth.php';

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../config/invites.php';

require_once __DIR__ . '/../config/branding.php';


/*
|--------------------------------------------------------------------------
| ACEITAR CONVITE OU CRIAR SENHA NOVA
|--------------------------------------------------------------------------
|
| Aberta pelo link /convite/CODIGO. O link vale uma vez só
| e tem validade.
|
| Convite: quem já tem conta entra com o WhatsApp e a senha
| que já usa; quem não tem cria a conta aqui mesmo.
|
*/

const INVITE_PASSWORD_MIN = 6;

$code =
    (string) (
        $GLOBALS['routeInviteCode']
        ?? $_GET['c']
        ?? ''
    );

$invite =
    invite_find(
        $pdo,
        $code
    );

$account = auth_account();

$error = '';

$whatsappValue = '';

$nameValue = '';


// Convite de vendedor para um mercado que já encerrou não vale mais.
if (
    $invite !== null &&
    $invite['type'] === 'invite' &&
    $invite['role'] === 'seller' &&
    $invite['market_status'] !== 'open'
) {

    $invite = null;

}



/*
|--------------------------------------------------------------------------
| LOGO DE QUEM CONVIDOU
|--------------------------------------------------------------------------
|
| A do encontro (ou da paróquia dele); no convite de admin
| da paróquia, a da paróquia.
|
*/

$inviteLogo = BRANDING_DEFAULT_LOGO;

if (
    $invite !== null &&
    $invite['type'] === 'invite'
) {

    if ($invite['role'] === 'church_admin') {

        $stmt = $pdo->prepare("
            SELECT updated_at
            FROM logos
            WHERE owner_type = 'church'
              AND owner_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $invite['church_id']
        ]);

        $logoAt = $stmt->fetchColumn();

        if ($logoAt) {

            $inviteLogo =
                branding_logo_url(
                    'church',
                    (int) $invite['church_id'],
                    $logoAt
                );

        }

    } else {

        $stmt = $pdo->prepare("
            SELECT COALESCE(
                ?,
                (SELECT gathering_id FROM markets WHERE id = ?)
            )
        ");

        $stmt->execute([
            $invite['gathering_id'],
            $invite['market_id']
        ]);

        $inviteLogo =
            branding_gathering(
                $pdo,
                (int) $stmt->fetchColumn()
            )['logo_url'];

    }

}


/*
|--------------------------------------------------------------------------
| ENVIO DO FORMULÁRIO
|--------------------------------------------------------------------------
*/

if (
    $invite !== null &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    if (
        !csrf_validate(
            $_POST['csrf_token'] ?? null
        )
    ) {

        http_response_code(403);

        exit('Solicitação inválida. Abra o link de novo.');

    }


    $password =
        (string) ($_POST['password'] ?? '');


    /*
    |--------------------------------------------------------------------------
    | CRIAR SENHA NOVA
    |--------------------------------------------------------------------------
    */

    if ($invite['type'] === 'reset') {

        if (strlen($password) < INVITE_PASSWORD_MIN) {

            $error =
                'A senha precisa ter pelo menos ' .
                INVITE_PASSWORD_MIN . ' caracteres.';

        } elseif ($password !== (string) ($_POST['password_confirm'] ?? '')) {

            $error = 'As duas senhas não são iguais.';

        } else {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE accounts
                SET password_hash = ?
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                $invite['account_id']
            ]);

            invite_mark_used(
                $pdo,
                (int) $invite['id'],
                (int) $invite['account_id']
            );

            $pdo->commit();


            // Já entra com a senha nova.
            auth_login(
                (int) $invite['account_id']
            );

            header('Location: /');
            exit;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | ACEITAR CONVITE JÁ LOGADO
    |--------------------------------------------------------------------------
    */

    elseif ($account !== null) {

        $pdo->beginTransaction();

        invite_accept(
            $pdo,
            $invite,
            (int) $account['id']
        );

        $pdo->commit();

        header('Location: ' . invite_destination($invite));
        exit;

    }


    /*
    |--------------------------------------------------------------------------
    | ACEITAR CONVITE ENTRANDO OU CRIANDO A CONTA
    |--------------------------------------------------------------------------
    */

    else {

        $whatsappValue =
            trim((string) ($_POST['whatsapp'] ?? ''));

        $nameValue =
            trim((string) ($_POST['name'] ?? ''));

        $whatsapp =
            auth_normalize_whatsapp($whatsappValue);

        $existing = null;

        if ($whatsapp !== null) {

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    password_hash,
                    active
                FROM accounts
                WHERE whatsapp = ?
                LIMIT 1
            ");

            $stmt->execute([
                $whatsapp
            ]);

            $existing =
                $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        }


        if ($whatsapp === null) {

            $error = 'WhatsApp inválido. Informe o DDD e o número, ex.: (61) 99999-8888.';

        } elseif ($existing !== null) {

            // Já tem conta: precisa da senha dela.
            if (
                !$existing['active'] ||
                !password_verify(
                    $password,
                    $existing['password_hash']
                )
            ) {

                $error =
                    'Esse WhatsApp já tem conta no Carmelito\'s, e a senha não confere. ' .
                    'Use a senha que você já usa; se esqueceu, peça a quem te convidou um link para criar outra.';

            }

        } elseif ($nameValue === '') {

            $error = 'Informe o seu nome.';

        } elseif (strlen($password) < INVITE_PASSWORD_MIN) {

            $error =
                'Crie uma senha com pelo menos ' .
                INVITE_PASSWORD_MIN . ' caracteres.';

        }


        if ($error === '') {

            $pdo->beginTransaction();

            $accountId =
                $existing !== null
                    ? (int) $existing['id']
                    : null;

            if ($accountId === null) {

                $stmt = $pdo->prepare("
                    INSERT INTO accounts
                    (
                        name,
                        whatsapp,
                        password_hash
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?
                    )
                ");

                $stmt->execute([
                    function_exists('mb_substr')
                        ? mb_substr($nameValue, 0, 100)
                        : substr($nameValue, 0, 100),
                    $whatsapp,
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    )
                ]);

                $accountId =
                    (int) $pdo->lastInsertId();

            }

            invite_accept(
                $pdo,
                $invite,
                $accountId
            );

            $pdo->commit();


            auth_login($accountId);

            header('Location: ' . invite_destination($invite));
            exit;

        }

    }

}

?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="robots"
        content="noindex"
    >

    <title>
        <?= $invite !== null && $invite['type'] === 'reset'
            ? 'Criar senha nova'
            : 'Convite'
        ?> | Carmelito's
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


<body class="account-centered">


<main class="account-card">


    <img
        src="<?= htmlspecialchars($inviteLogo) ?>"
        alt=""
        class="account-logo"
    >


    <?php if ($invite === null): ?>

        <!-- =================================================
             LINK QUE NÃO VALE MAIS
        ================================================== -->

        <h1>
            Este link não vale mais
        </h1>

        <p class="account-text">
            Ele já foi usado, venceu ou foi cancelado.
            Peça um link novo para quem te enviou.
        </p>

        <a
            href="/admin/login.php"
            class="account-button"
        >
            Ir para o login
        </a>


    <?php elseif ($invite['type'] === 'reset'): ?>

        <!-- =================================================
             CRIAR SENHA NOVA
        ================================================== -->

        <h1>
            Criar senha nova
        </h1>

        <p class="account-text">
            Para a conta de
            <strong><?= htmlspecialchars((string) $invite['account_name']) ?></strong>.
        </p>

        <?php if ($error !== ''): ?>

            <div class="account-error">
                ⚠️ <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form
            method="POST"
            autocomplete="off"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrf_token()) ?>"
            >

            <div class="account-field">

                <label for="password">
                    Senha nova
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="<?= INVITE_PASSWORD_MIN ?>"
                    required
                    autofocus
                >

            </div>

            <div class="account-field">

                <label for="passwordConfirm">
                    Repita a senha
                </label>

                <input
                    type="password"
                    id="passwordConfirm"
                    name="password_confirm"
                    autocomplete="new-password"
                    minlength="<?= INVITE_PASSWORD_MIN ?>"
                    required
                >

            </div>

            <button
                type="submit"
                class="account-button"
            >
                Salvar e entrar
            </button>

        </form>


    <?php else: ?>

        <!-- =================================================
             CONVITE
        ================================================== -->

        <h1>
            Você foi convidado
        </h1>

        <p class="account-text">
            Para ser
            <strong><?= htmlspecialchars(invite_describe($invite)) ?></strong>
            no Carmelito's.
        </p>

        <?php if ($error !== ''): ?>

            <div class="account-error">
                ⚠️ <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form
            method="POST"
            autocomplete="on"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrf_token()) ?>"
            >


            <?php if ($account !== null): ?>

                <p class="account-text">
                    Você está logado como
                    <strong><?= htmlspecialchars($account['name']) ?></strong>.
                    O convite vai para esta conta.
                </p>

                <button
                    type="submit"
                    class="account-button"
                >
                    Aceitar convite
                </button>

                <p class="account-help">
                    Não é você?
                    <a href="/admin/logout.php">Sair</a>
                    e abrir o link de novo.
                </p>

            <?php else: ?>

                <div class="account-field">

                    <label for="whatsapp">
                        Seu WhatsApp (com DDD)
                    </label>

                    <input
                        type="tel"
                        id="whatsapp"
                        name="whatsapp"
                        value="<?= htmlspecialchars($whatsappValue) ?>"
                        placeholder="(61) 99999-8888"
                        autocomplete="username"
                        maxlength="20"
                        required
                    >

                </div>

                <div class="account-field">

                    <label for="name">
                        Seu nome
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= htmlspecialchars($nameValue) ?>"
                        placeholder="Como aparece nas vendas"
                        maxlength="100"
                    >

                    <small>
                        Só se você ainda não tem conta no Carmelito's.
                    </small>

                </div>

                <div class="account-field">

                    <label for="password">
                        Senha
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >

                    <small>
                        Já tem conta? Use a senha que você já usa.
                        É a primeira vez? Crie uma com
                        <?= INVITE_PASSWORD_MIN ?> caracteres ou mais.
                    </small>

                </div>

                <button
                    type="submit"
                    class="account-button"
                >
                    Aceitar convite e entrar
                </button>

                <p class="account-help">
                    Ao aceitar, você concorda com os
                    <a href="/termos">termos de uso e privacidade</a>.
                </p>

            <?php endif; ?>

        </form>

    <?php endif; ?>


</main>


</body>

</html>
