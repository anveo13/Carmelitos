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
        Entrar | Carmelito's
    </title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/images/logo.png"
    >

    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        * {

            box-sizing: border-box;
        }


        body {

            margin: 0;

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;

            padding: 20px;

            background:
                linear-gradient(
                    160deg,
                    #02511F 0%,
                    #0a7a35 100%
                );

            font-family:
                system-ui,
                -apple-system,
                'Segoe UI',
                Roboto,
                Arial,
                sans-serif;

            color: #183b28;
        }


        /* =====================================================
           CARD
        ===================================================== */

        .login-card {

            width:
                min(100%, 400px);

            padding:
                34px 28px 28px;

            border-radius: 20px;

            background: white;

            box-shadow:
                0 22px 60px
                rgba(0, 0, 0, 0.25);
        }


        .login-logo {

            display: block;

            width: 110px;

            height: 110px;

            margin:
                0 auto 14px;

            object-fit: contain;
        }


        .login-card h1 {

            margin: 0;

            text-align: center;

            font-size: 24px;

            color: #123d26;
        }


        .login-subtitle {

            margin:
                6px 0 24px;

            text-align: center;

            color: #708078;

            font-size: 14px;
        }


        /* =====================================================
           FORM
        ===================================================== */

        .form-group {

            margin-bottom: 16px;
        }


        .form-group label {

            display: block;

            margin-bottom: 7px;

            font-size: 13px;

            font-weight: 800;
        }


        .form-group input {

            width: 100%;

            height: 50px;

            padding:
                0 14px;

            border:
                1px solid #dce3df;

            border-radius: 10px;

            background: white;

            color: #183b28;

            /* 16px evita o zoom automático no iPhone */
            font-size: 16px;

            outline: none;
        }


        .form-group input:focus {

            border-color: #087A3D;

            box-shadow:
                0 0 0 3px
                rgba(8, 122, 61, 0.1);
        }


        .password-field {

            position: relative;
        }


        .password-field input {

            padding-right: 78px;
        }


        .password-toggle {

            position: absolute;

            top: 0;

            right: 0;

            height: 50px;

            padding:
                0 14px;

            border: 0;

            background: transparent;

            color: #02511F;

            font-size: 12px;

            font-weight: 800;

            cursor: pointer;
        }


        .login-error {

            margin-bottom: 18px;

            padding:
                12px 14px;

            border-radius: 10px;

            background: #fff0ed;

            color: #a63f22;

            font-size: 13px;

            font-weight: 600;
        }


        .login-button {

            width: 100%;

            min-height: 52px;

            margin-top: 6px;

            border: 0;

            border-radius: 11px;

            background: #02511F;

            color: white;

            font-size: 15px;

            font-weight: 800;

            cursor: pointer;
        }


        .login-button:hover {

            background: #036b29;
        }


        .login-help {

            margin:
                18px 0 0;

            text-align: center;

            color: #8a948e;

            font-size: 12px;
        }

    </style>

</head>


<body>


<main class="login-card">


    <img
        src="../assets/images/logo.png"
        alt="Carmelito's"
        class="login-logo"
    >


    <h1>
        Carmelito's
    </h1>

    <p class="login-subtitle">
        Entre para vender e acompanhar o mercado.
    </p>


    <?php if ($erro): ?>

        <div class="login-error">

            ⚠️
            <?= htmlspecialchars(
                $erro
            ) ?>

        </div>

    <?php endif; ?>


    <form
        method="POST"
        autocomplete="on"
    >


        <div class="form-group">

            <label for="username">
                WhatsApp ou usuário
            </label>

            <input
                type="text"
                id="username"
                name="username"
                value="<?= htmlspecialchars(
                    $_POST['username'] ?? ''
                ) ?>"
                placeholder="(61) 99999-8888"
                autocomplete="username"
                required
                <?= $erro
                    ? ''
                    : 'autofocus'
                ?>
            >

        </div>


        <div class="form-group">

            <label for="password">
                Senha
            </label>

            <div class="password-field">

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                    <?= $erro
                        ? 'autofocus'
                        : ''
                    ?>
                >

                <button
                    type="button"
                    class="password-toggle"
                    id="passwordToggle"
                >
                    Mostrar
                </button>

            </div>

        </div>


        <button
            type="submit"
            class="login-button"
        >
            Entrar
        </button>


    </form>


    <p class="login-help">
        Esqueceu a senha? Fale com o administrador do mercado.
    </p>

    <p class="login-help">
        <a
            href="/termos"
            style="color: #8a948e;"
        >
            Termos de uso e privacidade
        </a>
    </p>


</main>


<script>

/*
|--------------------------------------------------------------------------
| MOSTRAR / OCULTAR SENHA
|--------------------------------------------------------------------------
*/

const passwordInput =
    document.getElementById('password');

const passwordToggle =
    document.getElementById('passwordToggle');


passwordToggle.addEventListener(
    'click',
    () => {

        const hidden =
            passwordInput.type === 'password';

        passwordInput.type =
            hidden
                ? 'text'
                : 'password';

        passwordToggle.textContent =
            hidden
                ? 'Ocultar'
                : 'Mostrar';

    }
);

</script>


</body>

</html>
