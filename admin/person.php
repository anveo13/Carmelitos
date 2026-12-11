<?php


/*
|--------------------------------------------------------------------------
| ADMINISTRADOR
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';

require_admin();

$marketId = market_id();


/*
|--------------------------------------------------------------------------
| BANCO + SEGURANÇA
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../config/security.php';


/*
|--------------------------------------------------------------------------
| ID DA PESSOA
|--------------------------------------------------------------------------
*/

$personId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);


/*
|--------------------------------------------------------------------------
| MENSAGENS
|--------------------------------------------------------------------------
*/

$error = '';


/*
|--------------------------------------------------------------------------
| DADOS INICIAIS
|--------------------------------------------------------------------------
*/

$person = [

    'id' => null,

    'name' => '',

    'team_id' => '',

    'active' => 1

];


/*
|--------------------------------------------------------------------------
| CARREGAR PESSOA PARA EDIÇÃO
|--------------------------------------------------------------------------
*/

if ($personId) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            team_id,
            active

        FROM people

        WHERE id = ?
          AND market_id = {$marketId}

        LIMIT 1
    ");


    $stmt->execute([
        $personId
    ]);


    $foundPerson =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    if (!$foundPerson) {

        header(
            'Location: people.php'
        );

        exit;

    }


    $person =
        $foundPerson;

}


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

    $submittedId =
        filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );


    $name =
        trim(
            $_POST['name'] ?? ''
        );


    $teamId =
        filter_var(
            $_POST['team_id'] ?? null,
            FILTER_VALIDATE_INT
        );


    $active =
        isset(
            $_POST['active']
        )
            ? 1
            : 0;


    /*
    |--------------------------------------------------------------------------
    | VALIDAÇÕES
    |--------------------------------------------------------------------------
    */

    if ($name === '') {

        $error =
            'Informe o nome da pessoa.';


    } elseif (!$teamId) {

        $error =
            'Selecione uma equipe.';


    } else {


        /*
        |--------------------------------------------------------------------------
        | VALIDAR EQUIPE
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            SELECT
                id

            FROM teams

            WHERE id = ?
              AND market_id = {$marketId}

            LIMIT 1
        ");


        $stmt->execute([
            $teamId
        ]);


        if (!$stmt->fetch()) {

            $error =
                'Equipe não encontrada.';


        } else {


            /*
            |--------------------------------------------------------------------------
            | EDITAR
            |--------------------------------------------------------------------------
            */

            if ($submittedId) {


                $stmt = $pdo->prepare("
                    UPDATE people

                    SET
                        name = ?,
                        team_id = ?,
                        active = ?

                    WHERE id = ?
                      AND market_id = {$marketId}

                    LIMIT 1
                ");


                $stmt->execute([

                    $name,

                    $teamId,

                    $active,

                    $submittedId

                ]);


                header(
                    'Location: people.php'
                );

                exit;


            }


            /*
            |--------------------------------------------------------------------------
            | NOVA PESSOA
            |--------------------------------------------------------------------------
            */

            else {


                $stmt = $pdo->prepare("
                    INSERT INTO people
                    (
                        market_id,
                        name,
                        team_id,
                        active
                    )

                    VALUES
                    (
                        {$marketId},
                        ?,
                        ?,
                        ?
                    )
                ");


                $stmt->execute([

                    $name,

                    $teamId,

                    $active

                ]);


                header(
                    'Location: people.php'
                );

                exit;

            }

        }

    }


    /*
    |--------------------------------------------------------------------------
    | MANTER DADOS NO FORMULÁRIO
    |--------------------------------------------------------------------------
    */

    $person['name'] =
        $name;


    $person['team_id'] =
        $teamId ?: '';


    $person['active'] =
        $active;

}


/*
|--------------------------------------------------------------------------
| EQUIPES
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        id,
        name,
        active

    FROM teams
    WHERE market_id = {$marketId}

    ORDER BY
        active DESC,
        name ASC
");


$teams =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/*
|--------------------------------------------------------------------------
| TÍTULO
|--------------------------------------------------------------------------
*/

$isEditing =
    !empty(
        $person['id']
    );


$pageTitle =
    $isEditing
        ? 'Editar pessoa'
        : 'Nova pessoa';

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

        <?= $pageTitle ?>

        | Carmelito's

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

        .person-page {

            width:
                min(
                    700px,
                    calc(100% - 30px)
                );

            margin:
                0 auto;

            padding:
                35px 0 60px;
        }


        .person-page-heading {

            display: flex;

            align-items: center;

            justify-content:
                space-between;

            gap: 20px;

            margin-bottom: 25px;
        }


        .person-page-heading h1 {

            margin: 0;

            color: #123d26;

            font-size: 30px;
        }


        .person-page-heading p {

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

        .person-form-card {

            background: white;

            border:
                1px solid #e1e7e3;

            border-radius: 18px;

            padding: 25px;

            box-shadow:
                0 3px 12px
                rgba(
                    16,
                    54,
                    30,
                    0.04
                );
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
                rgba(
                    8,
                    122,
                    61,
                    0.07
                );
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
                rgba(
                    0,
                    0,
                    0,
                    0.15
                );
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

            .person-page {

                width:
                    calc(100% - 20px);

                padding-top: 22px;
            }


            .person-page-heading {

                align-items:
                    flex-start;

                flex-direction:
                    column;
            }


            .person-page-heading h1 {

                font-size: 25px;
            }


            .person-form-card {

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


<main class="person-page">


    <!-- =====================================================
         TÍTULO
    ====================================================== -->

    <div class="person-page-heading">

        <div>

            <h1>

                <?= $isEditing
                    ? '✏️ Editar pessoa'
                    : '👤 Nova pessoa'
                ?>

            </h1>


            <p>

                <?= $isEditing
                    ? 'Atualize os dados da pessoa.'
                    : 'Cadastre uma nova pessoa no Carmelito\'s.'
                ?>

            </p>

        </div>


        <a
            href="people.php"
            class="back-link"
        >

            ← Voltar

        </a>

    </div>


    <!-- =====================================================
         FORMULÁRIO
    ====================================================== -->

    <section class="person-form-card">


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


            <?php if ($isEditing): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $person['id'] ?>"
                >

            <?php endif; ?>


            <!-- =================================================
                 NOME
            ================================================== -->

            <div class="form-group">

                <label for="name">

                    Nome da pessoa

                </label>


                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars(
                        $person['name']
                    ) ?>"
                    placeholder="Ex.: Anderson Teste"
                    maxlength="150"
                    required
                >


                <div class="field-help">

                    Informe o nome completo.

                </div>

            </div>


            <!-- =================================================
                 EQUIPE
            ================================================== -->

            <div class="form-group">

                <label for="team_id">

                    Equipe

                </label>


                <select
                    id="team_id"
                    name="team_id"
                    required
                >

                    <option value="">

                        Selecione uma equipe

                    </option>


                    <?php foreach (
                        $teams
                        as $team
                    ): ?>

                        <option
                            value="<?= (int) $team['id'] ?>"

                            <?= (string)
                                $person['team_id']
                                ===
                                (string)
                                $team['id']
                                ? 'selected'
                                : ''
                            ?>

                            <?= !$team['active']
                                ? 'disabled'
                                : ''
                            ?>
                        >

                            <?= htmlspecialchars(
                                $team['name']
                            ) ?>

                            <?= !$team['active']
                                ? ' (inativa)'
                                : ''
                            ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- =================================================
                 STATUS
            ================================================== -->

            <div class="active-box">


                <div class="active-info">

                    <strong>

                        Pessoa ativa

                    </strong>


                    <span>

                        Pessoas inativas não aparecem
                        nos cadastros de compras.

                    </span>

                </div>


                <label class="switch">

                    <input
                        type="checkbox"
                        name="active"
                        value="1"
                        <?= $person['active']
                            ? 'checked'
                            : ''
                        ?>
                    >


                    <span
                        class="slider"
                    ></span>

                </label>


            </div>


            <!-- =================================================
                 AÇÕES
            ================================================== -->

            <div class="form-actions">


                <a
                    href="people.php"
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
                        : '💾 Cadastrar pessoa'
                    ?>

                </button>


            </div>


        </form>


    </section>


</main>


<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>