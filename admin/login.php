<?php

/*
|--------------------------------------------------------------------------
| SESSÃO + BANCO
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';


/*
|--------------------------------------------------------------------------
| JÁ ESTÁ LOGADO
|--------------------------------------------------------------------------
*/

if (auth_account() !== null) {

    header(
        'Location: ' . auth_home_url()
    );

    exit;

}


/*
|--------------------------------------------------------------------------
| ERRO
|--------------------------------------------------------------------------
*/

$erro = '';


/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
|
| Entra com o WhatsApp ou com o nome de usuário
| (contas antigas).
|
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {


    $username =
        trim(
            $_POST['username'] ?? ''
        );


    $password =
        $_POST['password'] ?? '';


    /*
    |--------------------------------------------------------------------------
    | VALIDAÇÃO
    |--------------------------------------------------------------------------
    */

    if (
        $username === '' ||
        $password === ''
    ) {

        $erro =
            'Preencha o WhatsApp e a senha.';

    } else {


        /*
        |--------------------------------------------------------------------------
        | BUSCAR CONTA
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            SELECT
                id,
                password_hash,
                active

            FROM accounts

            WHERE whatsapp = ?
               OR username = ?

            LIMIT 1
        ");


        $stmt->execute([
            auth_normalize_whatsapp($username),
            $username
        ]);


        $account =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        /*
        |--------------------------------------------------------------------------
        | VALIDAR LOGIN
        |--------------------------------------------------------------------------
        */

        if (
            $account &&
            $account['active'] == 1 &&
            password_verify(
                $password,
                $account['password_hash']
            )
        ) {

            auth_login(
                (int) $account['id']
            );


            /*
            |--------------------------------------------------------------------------
            | REDIRECIONAR
            |--------------------------------------------------------------------------
            |
            | Administrador: dashboard. Vendedor: tela de venda.
            |
            */

            header(
                'Location: ' . auth_home_url()
            );

            exit;


        } else {


            /*
            |--------------------------------------------------------------------------
            | LOGIN INVÁLIDO
            |--------------------------------------------------------------------------
            */

            $erro =
                'WhatsApp ou senha incorretos.';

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

    <title>
        Login | Carmelito's
    </title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/images/logo.png"
    >

</head>


<body>


    <h1>
        🛒 Carmelito's
    </h1>


    <h2>
        Entrar
    </h2>


    <?php if ($erro): ?>

        <p style="color: red;">

            <?= htmlspecialchars(
                $erro
            ) ?>

        </p>

    <?php endif; ?>


    <form
        method="POST"
        autocomplete="on"
    >


        <div>

            <label
                for="username"
            >

                WhatsApp (com DDD) ou usuário

            </label>


            <input
                type="text"
                placeholder="(61) 99999-8888"
                id="username"
                name="username"
                autocomplete="username"
                required
            >

        </div>


        <br>


        <div>

            <label
                for="password"
            >

                Senha

            </label>


            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

        </div>


        <br>


        <button
            type="submit"
        >

            Entrar

        </button>


    </form>


</body>

</html>