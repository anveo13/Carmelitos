<?php

require_once __DIR__ . '/../config/auth.php';

[$account, $church] = require_church_admin();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../painel/includes/functions.php';


/*
|--------------------------------------------------------------------------
| ENCONTRO DA PARÓQUIA: CRIAR E EDITAR
|--------------------------------------------------------------------------
|
| encontro.php          novo encontro
| encontro.php?id=5     editar (só encontro desta paróquia)
|
| Ao criar, já nasce o primeiro mercado, aberto.
|
*/

$churchId = (int) $church['id'];

$gatheringId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$error = '';

$marketName = '';

$gathering = [

    'id' => null,

    'name' => '',

    'slug' => '',

    'active' => 1

];


if ($gatheringId) {

    // Encontro de outra paróquia é tratado como inexistente.
    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            slug,
            active
        FROM gatherings
        WHERE id = ?
          AND church_id = {$churchId}
        LIMIT 1
    ");

    $stmt->execute([
        $gatheringId
    ]);

    $found =
        $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$found) {

        header('Location: ./');
        exit;

    }

    $gathering = $found;

}

$isEditing =
    !empty($gathering['id']);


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
                'Location: encontro.php?id=' . (int) $gathering['id'] .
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
            !$account['is_owner'] &&
            plan_state($church['plan'] ?? null, $church['valid_until'] ?? null)['state'] === 'expired'
        ) {

            $error = 'O plano da paróquia venceu: não dá para criar encontros. Fale com o Carmelito\'s para renovar.';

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
                      AND church_id = {$churchId}
                    LIMIT 1
                ");

                $stmt->execute([
                    $name,
                    $slug,
                    $active,
                    $gathering['id']
                ]);

                header(
                    'Location: encontro.php?id=' . (int) $gathering['id'] . '&done=saved'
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
                    {$churchId},
                    ?,
                    ?
                )
            ");

            $stmt->execute([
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
                'Location: encontro.php?id=' . $newId . '&done=created'
            );

            exit;

        }

    }

}


$doneMessage =
    PANEL_DONE_MESSAGES[$_GET['done'] ?? ''] ?? '';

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
        href="/assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="/painel/painel.css?v=<?= filemtime(__DIR__ . '/../painel/painel.css') ?>"
    >

</head>


<body>


<?php require __DIR__ . '/includes/header.php'; ?>


<main class="panel-page">


    <a
        href="./"
        class="panel-back"
    >
        ← Voltar à paróquia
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
                Encontro da <?= htmlspecialchars($church['name']) ?>.
            </p>

        </div>

        <?php if ($isEditing && $gathering['active']): ?>

            <a
                href="<?= htmlspecialchars($gathering['slug']) ?>/admin/index.php"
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

                    carmelitos.com.br/<?= htmlspecialchars($church['slug']) ?>/<strong id="slugPreview"><?= htmlspecialchars($gathering['slug'] ?: '...') ?></strong>/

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



    <!-- =====================================================
         ADMINISTRADORES
    ====================================================== -->

    <?php if ($isEditing): ?>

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
            'Encerram o mercado, mas não reabrem. Você, como administrador da paróquia, ' .
            'já entra em todos os encontros sem precisar estar nesta lista.';

        require __DIR__ . '/../painel/includes/admins.php';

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
