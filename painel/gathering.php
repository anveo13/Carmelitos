<?php

require_once __DIR__ . '/../config/auth.php';

require_owner();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/includes/functions.php';


/*
|--------------------------------------------------------------------------
| ENCONTRO: CRIAR E EDITAR
|--------------------------------------------------------------------------
|
| gathering.php?id=5          editar
| gathering.php?church_id=2   novo encontro da paróquia 2
| gathering.php               novo encontro independente
|
| Ao criar, já nasce o primeiro mercado, aberto.
|
*/

$gatheringId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$error = '';

$gathering = [

    'id' => null,

    'church_id' =>
        filter_input(
            INPUT_GET,
            'church_id',
            FILTER_VALIDATE_INT
        ) ?: null,

    'name' => '',

    'slug' => '',

    'active' => 1

];


if ($gatheringId) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            church_id,
            name,
            slug,
            active
        FROM gatherings
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $gatheringId
    ]);

    $found =
        $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$found) {

        header('Location: index.php');
        exit;

    }

    $gathering = $found;

}

$isEditing =
    !empty($gathering['id']);


/*
|--------------------------------------------------------------------------
| PARÓQUIA DO ENCONTRO
|--------------------------------------------------------------------------
*/

$church = null;

if ($gathering['church_id'] !== null) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            city,
            slug,
            plan
        FROM churches
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $gathering['church_id']
    ]);

    $church =
        $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($church === null) {

        header('Location: index.php');
        exit;

    }

}

$churchId =
    $church !== null
        ? (int) $church['id']
        : null;

// Começo do endereço: "/" ou "/paroquia-cidade/".
$prefixBase =
    $church !== null
        ? '/' . $church['slug'] . '/'
        : '/';

$marketName = '';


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


        /*
        |--------------------------------------------------------------------------
        | PAGAMENTO DO MERCADO (encontro avulso)
        |--------------------------------------------------------------------------
        |
        | O dono marca quando recebeu. É só um registro: o
        | mercado avulso nasce liberado e não bloqueia sozinho.
        |
        */

        if (
            $isEditing &&
            ($_POST['action'] ?? '') === 'toggle_paid'
        ) {

            $stmt = $pdo->prepare("
                UPDATE markets
                SET paid = 1 - paid
                WHERE id = ?
                  AND gathering_id = ?
                LIMIT 1
            ");

            $stmt->execute([
                (int) ($_POST['market_id'] ?? 0),
                $gathering['id']
            ]);

            header(
                'Location: gathering.php?id=' . (int) $gathering['id'] . '&done=saved'
            );

            exit;

        }


        /*
        |--------------------------------------------------------------------------
        | MOVER O ENCONTRO PARA UMA PARÓQUIA (ou tirar dela)
        |--------------------------------------------------------------------------
        |
        | Para quando a paróquia contrata depois. Muda o endereço
        | do encontro: /encontro vira /paroquia-cidade/encontro.
        | Os mercados, as vendas e as pessoas vão junto.
        |
        */

        if (
            $isEditing &&
            ($_POST['action'] ?? '') === 'move'
        ) {

            $targetChurchId =
                (int) ($_POST['church_id'] ?? 0) ?: null;

            $targetExists = true;

            if ($targetChurchId !== null) {

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM churches
                    WHERE id = ?
                ");

                $stmt->execute([
                    $targetChurchId
                ]);

                $targetExists =
                    (int) $stmt->fetchColumn() === 1;

            }

            // O endereço do encontro não pode repetir no lugar de destino.
            $moveError =
                !$targetExists
                    ? 'Paróquia não encontrada.'
                    : panel_slug_error(
                        $pdo,
                        $gathering['slug'],
                        'gathering',
                        $targetChurchId,
                        (int) $gathering['id']
                    );

            if ($moveError === '') {

                $stmt = $pdo->prepare("
                    UPDATE gatherings
                    SET church_id = ?
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->execute([
                    $targetChurchId,
                    $gathering['id']
                ]);

                header(
                    'Location: gathering.php?id=' . (int) $gathering['id'] . '&done=moved'
                );

                exit;

            }

            // O destino já tem um encontro com esse endereço (ou não existe).
        header(
            'Location: gathering.php?id=' . (int) $gathering['id'] . '&done=move_refused'
        );

        exit;

        }


    // Administradores do encontro.
    $adminsResult =
        $isEditing
            ? panel_handle_admins(
                $pdo,
                'gathering',
                (int) $gathering['id']
            )
            : null;

    if ($adminsResult !== null) {

        if (isset($adminsResult['done'])) {

            header(
                'Location: gathering.php?id=' . (int) $gathering['id'] .
                '&done=' . $adminsResult['done']
            );

            exit;

        }

        $error = $adminsResult['error'];

    } else {

        $name =
            trim((string) ($_POST['name'] ?? ''));

        $slug =
            trim((string) ($_POST['slug'] ?? ''));

        if ($slug === '') {

            $slug = panel_slugify($name);

        }

        $marketName =
            trim((string) ($_POST['market_name'] ?? ''));

        $active =
            !$isEditing || isset($_POST['active'])
                ? 1
                : 0;


        $gathering = [
            'name' => $name,
            'slug' => $slug,
            'active' => $active
        ] + $gathering;


        if ($name === '') {

            $error = 'Informe o nome do encontro.';

        } elseif (
            !$isEditing &&
            $marketName === ''
        ) {

            $error = 'Dê um nome para o primeiro mercado (ex.: 2026).';

        } else {

            $error =
                panel_slug_error(
                    $pdo,
                    $slug,
                    'gathering',
                    $churchId,
                    (int) $gathering['id']
                );

        }


        if ($error === '') {

            if ($isEditing) {

                $stmt = $pdo->prepare("
                    UPDATE gatherings
                    SET
                        name = ?,
                        slug = ?,
                        active = ?
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->execute([
                    $name,
                    $slug,
                    $active,
                    $gathering['id']
                ]);

                header(
                    'Location: gathering.php?id=' . (int) $gathering['id'] . '&done=saved'
                );

                exit;

            }


            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO gatherings
                (
                    church_id,
                    name,
                    slug
                )
                VALUES
                (
                    ?,
                    ?,
                    ?
                )
            ");

            $stmt->execute([
                $churchId,
                $name,
                $slug
            ]);

            $newId =
                (int) $pdo->lastInsertId();


            // O primeiro mercado, já aberto.
            $stmt = $pdo->prepare("
                INSERT INTO markets
                (
                    gathering_id,
                    name,
                    status
                )
                VALUES
                (
                    ?,
                    ?,
                    'open'
                )
            ");

            $stmt->execute([
                $newId,
                function_exists('mb_substr')
                    ? mb_substr($marketName, 0, 100)
                    : substr($marketName, 0, 100)
            ]);

            $pdo->commit();

            header(
                'Location: gathering.php?id=' . $newId . '&done=created'
            );

            exit;

        }

    }

}


/*
|--------------------------------------------------------------------------
| MERCADOS DO ENCONTRO
|--------------------------------------------------------------------------
*/

$markets = [];

if ($isEditing) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            status,
            paid
        FROM markets
        WHERE gathering_id = ?
        ORDER BY
            FIELD(status, 'open', 'closed', 'archived'),
            id DESC
    ");

    $stmt->execute([
        $gathering['id']
    ]);

    $markets =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

}

$statusLabels = [
    'open' => '🟢 Aberto',
    'closed' => '🔒 Encerrado',
    'archived' => '📦 Arquivado'
];

$doneMessage =
    PANEL_DONE_MESSAGES[$_GET['done'] ?? ''] ?? '';


    // Avulso = sem paróquia, ou paróquia sem plano: paga por mercado.
    $isAvulso =
        $church === null ||
        $church['plan'] !== 'parish';

    // Paróquias para onde o encontro pode ser movido.
    $allChurches =
        $pdo->query("
            SELECT
                id,
                name,
                city
            FROM churches
            ORDER BY name
        ")->fetchAll(PDO::FETCH_ASSOC);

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
        <?= $isEditing ? 'Editar encontro' : 'Novo encontro' ?> | Carmelito's
    </title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="painel.css?v=<?= filemtime(__DIR__ . '/painel.css') ?>"
    >

</head>


<body>


<?php require __DIR__ . '/includes/header.php'; ?>


<main class="panel-page">


    <a
        href="index.php"
        class="panel-back"
    >
        ← Voltar ao painel
    </a>


    <div class="panel-heading">

        <div>

            <h1>
                <?= $isEditing
                    ? htmlspecialchars($gathering['name'])
                    : 'Novo encontro'
                ?>
            </h1>

            <p>

                <?php if ($church !== null): ?>

                    Encontro da
                    <a href="church.php?id=<?= (int) $church['id'] ?>"><?= htmlspecialchars($church['name']) ?></a>
                    (<?= htmlspecialchars($church['city']) ?>).

                <?php else: ?>

                    Encontro independente, sem paróquia.

                <?php endif; ?>

            </p>

        </div>

        <?php if ($isEditing && $gathering['active'] && count($markets) > 0): ?>

            <a
                href="<?= htmlspecialchars($prefixBase . $gathering['slug']) ?>/admin/index.php"
                class="panel-button primary"
            >
                Entrar neste encontro
            </a>

        <?php endif; ?>

    </div>


    <?php if ($doneMessage !== ''): ?>

        <div class="panel-flash">
            <?= htmlspecialchars($doneMessage) ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ''): ?>

        <div class="panel-error">
            ⚠️
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         DADOS
    ====================================================== -->

    <form
        method="POST"
        class="panel-form"
        autocomplete="off"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrf_token()) ?>"
        >

        <h2>
            Dados do encontro
        </h2>

        <p>
            <?= $isEditing
                ? 'Os mercados (edições) são criados e encerrados dentro do encontro, no menu Mercados.'
                : 'O primeiro mercado já nasce aberto. Os próximos são criados dentro do encontro, no menu Mercados.'
            ?>
        </p>

        <div class="panel-fields">

            <div class="panel-field">

                <label for="name">
                    Nome
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars($gathering['name']) ?>"
                    placeholder="Ex.: Segue-me"
                    maxlength="150"
                    required
                >

            </div>

            <div class="panel-field">

                <label for="slug">
                    Endereço
                </label>

                <input
                    type="text"
                    id="slug"
                    name="slug"
                    value="<?= htmlspecialchars($gathering['slug']) ?>"
                    placeholder="segue-me"
                    maxlength="100"
                >

                <small>

                    carmelitos.com.br<?= htmlspecialchars($prefixBase) ?><strong id="slugPreview"><?= htmlspecialchars($gathering['slug'] ?: '...') ?></strong>/

                    <?= $isEditing
                        ? '· Mudar o endereço quebra os links e favoritos que as pessoas já têm.'
                        : '· Em branco, uso o nome.'
                    ?>

                </small>

            </div>

            <?php if (!$isEditing): ?>

                <div class="panel-field">

                    <label for="marketName">
                        Nome do primeiro mercado
                    </label>

                    <input
                        type="text"
                        id="marketName"
                        name="market_name"
                        value="<?= htmlspecialchars($marketName !== '' ? $marketName : date('Y')) ?>"
                        placeholder="Ex.: 2026"
                        maxlength="100"
                        required
                    >

                    <small>
                        A edição do encontro. Dá para renomear depois.
                    </small>

                </div>

            <?php endif; ?>

        </div>

        <?php if ($isEditing): ?>

            <label class="panel-check">

                <input
                    type="checkbox"
                    name="active"
                    value="1"
                    <?= $gathering['active'] ? 'checked' : '' ?>
                >

                Encontro ativo (desmarcado, o endereço dele para de abrir)

            </label>

        <?php endif; ?>

        <button
            type="submit"
            class="panel-button primary"
        >
            <?= $isEditing
                ? 'Salvar alterações'
                : 'Criar encontro'
            ?>
        </button>

    </form>



    <?php if ($isEditing): ?>

        <!-- =================================================
             MERCADOS
        ================================================== -->

        <section class="panel-form">

            <h2>
                Mercados
            </h2>

            <p>
                O endereço do encontro abre o primeiro da lista.
            </p>

            <?php foreach ($markets as $market): ?>

                <div class="panel-list-row">

                    <div>

                        <strong>
                            <?= htmlspecialchars($market['name']) ?>
                        </strong>

                        <span class="panel-badge <?= $market['status'] === 'open' ? '' : 'muted' ?>">
                            <?= $statusLabels[$market['status']] ?>
                        </span>

                        <?php if ($isAvulso): ?>

                            <span class="panel-badge <?= $market['paid'] ? '' : 'warning' ?>">
                                <?= $market['paid'] ? '💰 Pago' : '⏳ Aguardando pagamento' ?>
                            </span>

                        <?php endif; ?>

                    </div>

                    <?php if ($isAvulso): ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="toggle_paid"
                            >

                            <input
                                type="hidden"
                                name="market_id"
                                value="<?= (int) $market['id'] ?>"
                            >

                            <button
                                type="submit"
                                class="panel-button"
                            >
                                <?= $market['paid'] ? 'Desmarcar pagamento' : 'Marcar como pago' ?>
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </section>


        <!-- =================================================
             MOVER PARA UMA PARÓQUIA
        ================================================== -->

        <form
            method="POST"
            class="panel-form"
            onsubmit="return confirm('Mover o encontro? O endereço dele muda, e os links e favoritos antigos param de funcionar.');"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="move"
            >

            <h2>
                Paróquia do encontro
            </h2>

            <p>
                Para quando a paróquia contrata depois: o encontro passa a aparecer
                no painel dela e a seguir o plano dela. Os mercados, as vendas e as
                pessoas vão junto. <strong>O endereço muda.</strong>
            </p>

            <div class="panel-fields">

                <div class="panel-field">

                    <label for="moveChurch">
                        Paróquia
                    </label>

                    <select
                        id="moveChurch"
                        name="church_id"
                    >

                        <option value="0">
                            Nenhuma (encontro independente)
                        </option>

                        <?php foreach ($allChurches as $option): ?>

                            <option
                                value="<?= (int) $option['id'] ?>"
                                <?= (int) $option['id'] === (int) $gathering['church_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($option['name'] . ' · ' . $option['city']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>

            <button
                type="submit"
                class="panel-button"
            >
                Mover encontro
            </button>

        </form>


        <!-- =================================================
             ADMINISTRADORES
        ================================================== -->

        <?php

        $adminsList =
            panel_admins(
                $pdo,
                'gathering',
                (int) $gathering['id']
            );

        $adminsTitle = 'Administradores do encontro';

        $adminsHelp =
            'Cuidam de tudo dentro do encontro: produtos, estoque, vendedores, relatórios. ' .
            'Encerram o mercado, mas não reabrem.';

        require __DIR__ . '/includes/admins.php';

        ?>

    <?php endif; ?>


</main>


<script>

/*
|--------------------------------------------------------------------------
| PRÉVIA DO ENDEREÇO
|--------------------------------------------------------------------------
*/

const slugInput =
    document.getElementById('slug');

const slugPreview =
    document.getElementById('slugPreview');

const slugIsNew =
    <?= json_encode(!$isEditing) ?>;

let slugTouched =
    slugInput.value !== '';


function slugify(text) {

    return String(text || '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

}


function suggestSlug() {

    if (slugIsNew && !slugTouched) {

        slugInput.value =
            slugify(
                document.getElementById('name').value
            );

    }

    slugPreview.textContent =
        slugInput.value || '...';

}


slugInput.addEventListener(
    'input',
    () => {

        slugTouched = true;

        suggestSlug();

    }
);

document.getElementById('name').addEventListener('input', suggestSlug);

</script>


</body>

</html>
