<?php

require_once __DIR__ . '/../config/auth.php';

$account = require_account();


/*
|--------------------------------------------------------------------------
| ESCOLHER ONDE ENTRAR
|--------------------------------------------------------------------------
|
| Para a conta que participa de mais de um lugar: vendedor
| em dois encontros, admin de um e vendedor de outro, etc.
|
*/

$places = auth_places();

// Um lugar só não precisa escolher; nenhum, não tem aonde ir.
if (count($places) < 2) {

    auth_go_home();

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

    <title>
        Onde você quer entrar? | Carmelito's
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
        src="/assets/images/logo.png"
        alt="Carmelito's"
        class="account-logo"
    >

    <h1>
        Onde você quer entrar?
    </h1>

    <p class="account-text">
        Olá, <?= htmlspecialchars($account['name']) ?>.
        Sua conta participa de mais de um lugar.
    </p>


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


    <p class="account-help">
        <a href="/conta/perfil.php">Meu perfil</a>
        ·
        <a href="/admin/logout.php">Sair</a>
    </p>


</main>


</body>

</html>
