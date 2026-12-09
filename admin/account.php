<?php

/*
|--------------------------------------------------------------------------
| ADMINISTRADOR
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';

$currentAccount = require_admin();

require_once __DIR__ . '/../config/security.php';


/*
|--------------------------------------------------------------------------
| TAMANHO MÍNIMO DA SENHA
|--------------------------------------------------------------------------
*/

const ACCOUNT_PASSWORD_MIN = 6;


/*
|--------------------------------------------------------------------------
| ID DO USUÁRIO
|--------------------------------------------------------------------------
*/

$accountId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);


/*
|--------------------------------------------------------------------------
| ERRO
|--------------------------------------------------------------------------
*/

$error = '';


/*
|--------------------------------------------------------------------------
| DADOS INICIAIS
|--------------------------------------------------------------------------
*/

$account = [

    'id' => null,

    'name' => '',

    'whatsapp' => '',

    'username' => null,

    'role' => 'seller',

    'is_owner' => 0,

    'active' => 1

];


/*
|--------------------------------------------------------------------------
| CARREGAR USUÁRIO
|--------------------------------------------------------------------------
*/

if ($accountId) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            whatsapp,
            username,
            role,
            is_owner,
            active
        FROM accounts
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $accountId
    ]);

    $foundAccount =
        $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$foundAccount) {

        header('Location: accounts.php');
        exit;

    }


    $account = $foundAccount;

}


$isEditing =
    !empty($account['id']);


/*
|--------------------------------------------------------------------------
| PAPEL E SITUAÇÃO TRAVADOS
|--------------------------------------------------------------------------
|
| Ninguém desativa nem rebaixa a própria conta, nem a
| conta do dono. Assim sempre sobra um administrador.
|
*/

$isSelf =
    $isEditing &&
    (int) $account['id'] === (int) $currentAccount['id'];

$isLocked =
    $isSelf ||
    (bool) $account['is_owner'];


/*
|--------------------------------------------------------------------------
| SALVAR
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    /*
    |--------------------------------------------------------------------------
    | VALIDAR CSRF
    |--------------------------------------------------------------------------
    */

    if (
        !csrf_validate(
            $_POST['csrf_token'] ?? null
        )
    ) {

        http_response_code(403);

        exit(
            'Solicitação inválida.'
        );

    }


    /*
    |--------------------------------------------------------------------------
    | DADOS DO FORMULÁRIO
    |--------------------------------------------------------------------------
    */

    $name =
        trim(
            $_POST['name'] ?? ''
        );

    $whatsappInput =
        trim(
            $_POST['whatsapp'] ?? ''
        );

    $whatsapp =
        auth_normalize_whatsapp(
            $whatsappInput
        );

    $password =
        (string) ($_POST['password'] ?? '');

    $role =
        (string) ($_POST['role'] ?? '');

    $active =
        isset($_POST['active'])
            ? 1
            : 0;


    if ($isLocked) {

        $role = $account['role'];

        $active = (int) $account['active'];

    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAÇÃO
    |--------------------------------------------------------------------------
    */

    if ($name === '') {

        $error =
            'Informe o nome.';

    } elseif (
        $whatsappInput !== '' &&
        $whatsapp === null
    ) {

        $error =
            'WhatsApp inválido. Informe o DDD e o número, ex.: (61) 99999-8888.';

    } elseif (
        $whatsapp === null &&
        empty($account['username'])
    ) {

        // Sem WhatsApp só as contas antigas, que entram pelo usuário.
        $error =
            'Informe o WhatsApp: é com ele que a pessoa entra no sistema.';

    } elseif (!isset(ACCOUNT_ROLES[$role])) {

        $error =
            'Escolha o papel do usuário.';

    } elseif (
        !$isEditing &&
        $password === ''
    ) {

        $error =
            'Crie uma senha para o usuário.';

    } elseif (
        $password !== '' &&
        strlen($password) < ACCOUNT_PASSWORD_MIN
    ) {

        $error =
            'A senha precisa ter pelo menos ' .
            ACCOUNT_PASSWORD_MIN . ' caracteres.';

    } else {


        /*
        |--------------------------------------------------------------------------
        | WHATSAPP DUPLICADO
        |--------------------------------------------------------------------------
        */

        $duplicated = false;

        if ($whatsapp !== null) {

            $stmt = $pdo->prepare("
                SELECT id
                FROM accounts
                WHERE whatsapp = ?
                  AND id != ?
                LIMIT 1
            ");

            $stmt->execute([
                $whatsapp,
                (int) $account['id']
            ]);

            $duplicated =
                (bool) $stmt->fetch();

        }


        if ($duplicated) {

            $error =
                'Já existe um usuário com esse WhatsApp.';

        } elseif ($isEditing) {


            /*
            |--------------------------------------------------------------------------
            | EDITAR
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                UPDATE accounts
                SET
                    name = ?,
                    whatsapp = ?,
                    role = ?,
                    active = ?
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $name,
                $whatsapp,
                $role,
                $active,
                $account['id']
            ]);


            // Senha em branco = continua a mesma.
            if ($password !== '') {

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
                    $account['id']
                ]);

            }


            header('Location: accounts.php?saved=1');
            exit;

        } else {


            /*
            |--------------------------------------------------------------------------
            | NOVO USUÁRIO
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                INSERT INTO accounts
                (
                    name,
                    whatsapp,
                    password_hash,
                    role,
                    active
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ");

            $stmt->execute([
                $name,
                $whatsapp,
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                $role,
                $active
            ]);


            header('Location: accounts.php?saved=1');
            exit;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | MANTER DADOS
    |--------------------------------------------------------------------------
    */

    $account['name'] = $name;

    $account['whatsapp'] = $whatsapp ?? $whatsappInput;

    $account['role'] =
        isset(ACCOUNT_ROLES[$role])
            ? $role
            : 'seller';

    $account['active'] = $active;

}


/*
|--------------------------------------------------------------------------
| TÍTULO
|--------------------------------------------------------------------------
*/

$pageTitle =
    $isEditing
        ? 'Editar usuário'
        : 'Novo usuário';


// WhatsApp já validado aparece formatado; o digitado errado, como veio.
$whatsappValue =
    auth_normalize_whatsapp($account['whatsapp']) !== null
        ? auth_format_whatsapp(
            auth_normalize_whatsapp($account['whatsapp'])
        )
        : (string) $account['whatsapp'];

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
        <?= $pageTitle ?> | Carmelito's
    </title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .account-page {

            width:
                min(
                    700px,
                    calc(100% - 30px)
                );

            margin: 0 auto;

            padding:
                35px 0 60px;
        }


        .account-page-heading {

            display: flex;

            align-items: center;

            justify-content:
                space-between;

            gap: 20px;

            margin-bottom: 25px;
        }


        .account-page-heading h1 {

            margin: 0;

            color: #123d26;

            font-size: 30px;
        }


        .account-page-heading p {

            margin:
                6px 0 0;

            color: #708078;
        }


        .back-link {

            color: #02511F;

            text-decoration: none;

            font-weight: 700;

            white-space: nowrap;
        }


        /* =====================================================
           CARD
        ===================================================== */

        .account-form-card {

            background: white;

            border:
                1px solid #e1e7e3;

            border-radius: 18px;

            padding: 25px;

            box-shadow:
                0 3px 12px
                rgba(16, 54, 30, 0.04);
        }


        /* =====================================================
           FORM
        ===================================================== */

        .form-group {

            margin-bottom: 20px;
        }


        .form-group label {

            display: block;

            margin-bottom: 8px;

            color: #183b28;

            font-size: 13px;

            font-weight: 800;
        }


        .form-group input,
        .form-group select {

            width: 100%;

            height: 50px;

            box-sizing: border-box;

            padding:
                0 14px;

            border:
                1px solid #dce3df;

            border-radius: 10px;

            background: white;

            color: #183b28;

            font-size: 14px;

            outline: none;
        }


        .form-group input:focus,
        .form-group select:focus {

            border-color: #087A3D;

            box-shadow:
                0 0 0 3px
                rgba(8, 122, 61, 0.07);
        }


        .form-group select:disabled {

            background: #f3f5f4;

            color: #7a857f;
        }


        .field-help {

            margin-top: 6px;

            color: #8a948e;

            font-size: 11px;
        }


        /* =====================================================
           STATUS
        ===================================================== */

        .active-box {

            display: flex;

            align-items: center;

            justify-content:
                space-between;

            gap: 20px;

            padding: 15px;

            margin-bottom: 25px;

            border-radius: 12px;

            background: #f6f8f6;
        }


        .active-info strong {

            display: block;

            color: #183b28;

            font-size: 14px;
        }


        .active-info span {

            display: block;

            margin-top: 4px;

            color: #7a857f;

            font-size: 11px;
        }


        /* =====================================================
           SWITCH
        ===================================================== */

        .switch {

            position: relative;

            width: 48px;

            height: 27px;

            flex-shrink: 0;
        }


        .switch input {

            opacity: 0;

            width: 0;

            height: 0;
        }


        .slider {

            position: absolute;

            inset: 0;

            cursor: pointer;

            background: #cfd6d1;

            border-radius: 30px;

            transition:
                0.2s ease;
        }


        .slider::before {

            content: '';

            position: absolute;

            width: 21px;

            height: 21px;

            left: 3px;

            top: 3px;

            background: white;

            border-radius: 50%;

            transition:
                0.2s ease;

            box-shadow:
                0 1px 3px
                rgba(0, 0, 0, 0.15);
        }


        .switch input:checked
        + .slider {

            background: #49C83B;
        }


        .switch input:checked
        + .slider::before {

            transform:
                translateX(21px);
        }


        .switch input:disabled
        + .slider {

            cursor: not-allowed;

            opacity: 0.6;
        }


        /* =====================================================
           ERROR
        ===================================================== */

        .form-error {

            margin-bottom: 20px;

            padding:
                13px 15px;

            border-radius: 10px;

            background: #fff0ed;

            color: #a63f22;

            font-size: 13px;

            font-weight: 600;
        }


        /* =====================================================
           BUTTONS
        ===================================================== */

        .form-actions {

            display: flex;

            gap: 10px;

            padding-top: 5px;
        }


        .cancel-button,
        .save-button {

            flex: 1;

            min-height: 52px;

            border: 0;

            border-radius: 11px;

            display: flex;

            align-items: center;

            justify-content: center;

            text-decoration: none;

            font-size: 14px;

            font-weight: 800;

            cursor: pointer;
        }


        .cancel-button {

            background: #eef2ef;

            color: #526158;
        }


        .save-button {

            background: #49C83B;

            color: white;
        }


        .save-button:hover {

            background: #3eb532;
        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 600px) {

            .account-page {

                width:
                    calc(100% - 20px);

                padding-top: 22px;
            }


            .account-page-heading {

                align-items:
                    flex-start;

                flex-direction:
                    column;
            }


            .account-page-heading h1 {

                font-size: 25px;
            }


            .account-form-card {

                padding: 18px;
            }


            .form-actions {

                flex-direction:
                    column-reverse;
            }

        }

    </style>

</head>


<body>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<main class="account-page">


    <!-- =====================================================
         TÍTULO
    ====================================================== -->

    <div class="account-page-heading">

        <div>

            <h1>
                <?= $isEditing
                    ? '✏️ Editar usuário'
                    : '👤 Novo usuário'
                ?>
            </h1>

            <p>
                <?= $isEditing
                    ? 'Atualize os dados ou troque a senha.'
                    : 'Crie o acesso e passe o WhatsApp e a senha para a pessoa.'
                ?>
            </p>

        </div>


        <a
            href="accounts.php"
            class="back-link"
        >
            ← Voltar
        </a>

    </div>


    <!-- =====================================================
         FORMULÁRIO
    ====================================================== -->

    <section class="account-form-card">


        <?php if ($error): ?>

            <div class="form-error">

                ⚠️
                <?= htmlspecialchars(
                    $error
                ) ?>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            autocomplete="off"
        >


            <!-- =================================================
                 CSRF
            ================================================== -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    csrf_token()
                ) ?>"
            >


            <!-- =================================================
                 NOME
            ================================================== -->

            <div class="form-group">

                <label for="name">
                    Nome
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars(
                        $account['name']
                    ) ?>"
                    placeholder="Ex.: Maria Souza"
                    maxlength="100"
                    required
                >

                <div class="field-help">
                    É o nome que aparece nas vendas ("vendido por").
                </div>

            </div>


            <!-- =================================================
                 WHATSAPP
            ================================================== -->

            <div class="form-group">

                <label for="whatsapp">
                    WhatsApp (com DDD)
                </label>

                <input
                    type="tel"
                    id="whatsapp"
                    name="whatsapp"
                    value="<?= htmlspecialchars(
                        $whatsappValue
                    ) ?>"
                    placeholder="(61) 99999-8888"
                    maxlength="20"
                    <?= empty($account['username'])
                        ? 'required'
                        : ''
                    ?>
                >

                <div class="field-help">

                    A pessoa entra no sistema com este número e a senha.

                    <?php if (!empty($account['username'])): ?>

                        Esta conta também entra pelo usuário
                        "<?= htmlspecialchars($account['username']) ?>".

                    <?php endif; ?>

                </div>

            </div>


            <!-- =================================================
                 PAPEL
            ================================================== -->

            <div class="form-group">

                <label for="role">
                    Papel
                </label>

                <select
                    id="role"
                    name="role"
                    <?= $isLocked
                        ? 'disabled'
                        : ''
                    ?>
                >

                    <?php foreach (ACCOUNT_ROLES as $roleKey => $roleLabel): ?>

                        <option
                            value="<?= $roleKey ?>"
                            <?= $account['role'] === $roleKey
                                ? 'selected'
                                : ''
                            ?>
                        >
                            <?= htmlspecialchars($roleLabel) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <div class="field-help">

                    <?php if ($isLocked): ?>

                        <?= $isSelf
                            ? 'Você não pode mudar o papel da sua própria conta.'
                            : 'O papel da conta do dono não pode ser mudado.'
                        ?>

                    <?php else: ?>

                        Vendedor: vende, recebe pagamento e vê quem deve.
                        Administrador: pode tudo.

                    <?php endif; ?>

                </div>

            </div>


            <!-- =================================================
                 SENHA
            ================================================== -->

            <div class="form-group">

                <label for="password">
                    <?= $isEditing
                        ? 'Nova senha'
                        : 'Senha'
                    ?>
                </label>

                <input
                    type="text"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="<?= ACCOUNT_PASSWORD_MIN ?>"
                    <?= $isEditing
                        ? ''
                        : 'required'
                    ?>
                >

                <div class="field-help">

                    Pelo menos <?= ACCOUNT_PASSWORD_MIN ?> caracteres.

                    <?= $isEditing
                        ? 'Deixe em branco para manter a senha atual.'
                        : 'Anote para passar à pessoa: depois de salvar ela não aparece mais.'
                    ?>

                </div>

            </div>


            <!-- =================================================
                 STATUS
            ================================================== -->

            <div class="active-box">

                <div class="active-info">

                    <strong>
                        Usuário ativo
                    </strong>

                    <span>

                        <?php if ($isLocked): ?>

                            <?= $isSelf
                                ? 'Você não pode desativar a sua própria conta.'
                                : 'A conta do dono não pode ser desativada.'
                            ?>

                        <?php else: ?>

                            Usuário inativo não consegue entrar.
                            As vendas dele continuam registradas.

                        <?php endif; ?>

                    </span>

                </div>


                <label class="switch">

                    <input
                        type="checkbox"
                        name="active"
                        value="1"
                        <?= $account['active']
                            ? 'checked'
                            : ''
                        ?>
                        <?= $isLocked
                            ? 'disabled'
                            : ''
                        ?>
                    >

                    <span class="slider"></span>

                </label>

            </div>


            <!-- =================================================
                 AÇÕES
            ================================================== -->

            <div class="form-actions">

                <a
                    href="accounts.php"
                    class="cancel-button"
                >
                    Cancelar
                </a>

                <button
                    type="submit"
                    class="save-button"
                >
                    <?= $isEditing
                        ? '💾 Salvar alterações'
                        : '💾 Criar usuário'
                    ?>
                </button>

            </div>


        </form>


    </section>


</main>


<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>
