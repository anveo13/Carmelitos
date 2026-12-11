<?php

require_once __DIR__ . '/../config/auth.php';

require_owner();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/includes/functions.php';


/*
|--------------------------------------------------------------------------
| PARÓQUIA: CRIAR E EDITAR
|--------------------------------------------------------------------------
*/

$churchId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$error = '';

$church = [

    'id' => null,

    'name' => '',

    'city' => '',

    'slug' => '',

    'plan' => 'none',

    'billing' => null,

    'valid_until' => null,

    'active' => 1

];


if ($churchId) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            city,
            slug,
            plan,
            billing,
            valid_until,
            active
        FROM churches
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $churchId
    ]);

    $found =
        $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$found) {

        header('Location: index.php');
        exit;

    }

    $church = $found;

}

$isEditing =
    !empty($church['id']);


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
    | RENOVAR O PLANO
    |--------------------------------------------------------------------------
    |
    | Soma 1 mês ou 1 ano à validade. Conta a partir da
    | validade atual, ou de hoje se ela já venceu, e deixa a
    | paróquia no plano paróquia.
    |
    */

    if (
        $isEditing &&
        ($_POST['action'] ?? '') === 'extend'
    ) {

        $months =
            ($_POST['months'] ?? '') === '12'
                ? 12
                : 1;

        $base =
            $church['valid_until'] !== null &&
            $church['valid_until'] > date('Y-m-d')
                ? $church['valid_until']
                : date('Y-m-d');

        $stmt = $pdo->prepare("
            UPDATE churches
            SET
                plan = 'parish',
                billing = ?,
                valid_until = ?
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $months === 12 ? 'annual' : 'monthly',
            date('Y-m-d', strtotime($base . ' +' . $months . ' months')),
            $church['id']
        ]);

        header(
            'Location: church.php?id=' . (int) $church['id'] . '&done=extended'
        );

        exit;

    }


    // Administradores da paróquia.
    $adminsResult =
        $isEditing
            ? panel_handle_admins(
                $pdo,
                'church',
                (int) $church['id']
            )
            : null;

    if ($adminsResult !== null) {

        if (isset($adminsResult['done'])) {

            header(
                'Location: church.php?id=' . (int) $church['id'] .
                '&done=' . $adminsResult['done']
            );

            exit;

        }

        $error = $adminsResult['error'];

    } else {

        $name =
            trim((string) ($_POST['name'] ?? ''));

        $city =
            trim((string) ($_POST['city'] ?? ''));

        $slug =
            trim((string) ($_POST['slug'] ?? ''));

        // Endereço em branco: nome da paróquia + cidade.
        if ($slug === '') {

            $slug =
                panel_slugify($name . ' ' . $city);

        }

        $plan =
            ($_POST['plan'] ?? '') === 'parish'
                ? 'parish'
                : 'none';

        $billing =
            in_array(
                $_POST['billing'] ?? '',
                ['annual', 'monthly'],
                true
            )
                ? $_POST['billing']
                : null;

        $validUntil =
            trim((string) ($_POST['valid_until'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $validUntil)) {

            $validUntil = null;

        }

        $active =
            !$isEditing || isset($_POST['active'])
                ? 1
                : 0;


        $church = [
            'name' => $name,
            'city' => $city,
            'slug' => $slug,
            'plan' => $plan,
            'billing' => $billing,
            'valid_until' => $validUntil,
            'active' => $active
        ] + $church;


        if ($name === '') {

            $error = 'Informe o nome da paróquia.';

        } elseif ($city === '') {

            $error = 'Informe a cidade.';

        } else {

            $error =
                panel_slug_error(
                    $pdo,
                    $slug,
                    'church',
                    null,
                    (int) $church['id']
                );

        }


        if ($error === '') {

            if ($isEditing) {

                $stmt = $pdo->prepare("
                    UPDATE churches
                    SET
                        name = ?,
                        city = ?,
                        slug = ?,
                        plan = ?,
                        billing = ?,
                        valid_until = ?,
                        active = ?
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->execute([
                    $name,
                    $city,
                    $slug,
                    $plan,
                    $billing,
                    $validUntil,
                    $active,
                    $church['id']
                ]);

                header(
                    'Location: church.php?id=' . (int) $church['id'] . '&done=saved'
                );

                exit;

            }


            $stmt = $pdo->prepare("
                INSERT INTO churches
                (
                    name,
                    city,
                    slug,
                    plan,
                    billing,
                    valid_until
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ");

            $stmt->execute([
                $name,
                $city,
                $slug,
                $plan,
                $billing,
                $validUntil
            ]);

            header(
                'Location: church.php?id=' . (int) $pdo->lastInsertId() . '&done=created'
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
        <?= $isEditing ? 'Editar paróquia' : 'Nova paróquia' ?> | Carmelito's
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
                    ? htmlspecialchars($church['name'])
                    : 'Nova paróquia'
                ?>
            </h1>

            <p>
                A paróquia reúne os encontros dela. O endereço é
                o nome da paróquia com a cidade.
            </p>

        </div>

        <?php if ($isEditing): ?>

            <a
                href="gathering.php?church_id=<?= (int) $church['id'] ?>"
                class="panel-button primary"
            >
                + Encontro desta paróquia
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
            Dados da paróquia
        </h2>

        <p>
            O plano e a validade ficam só anotados por enquanto:
            ainda não bloqueiam nada.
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
                    value="<?= htmlspecialchars($church['name']) ?>"
                    placeholder="Ex.: Paróquia Santo Antônio"
                    maxlength="150"
                    required
                >

            </div>

            <div class="panel-field">

                <label for="city">
                    Cidade
                </label>

                <input
                    type="text"
                    id="city"
                    name="city"
                    value="<?= htmlspecialchars($church['city']) ?>"
                    placeholder="Ex.: Cidade Ocidental"
                    maxlength="100"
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
                    value="<?= htmlspecialchars($church['slug']) ?>"
                    placeholder="santo-antonio-cidade-ocidental"
                    maxlength="100"
                >

                <small>

                    carmelitos.com.br/<strong id="slugPreview"><?= htmlspecialchars($church['slug'] ?: '...') ?></strong>/encontro

                    <?= $isEditing
                        ? '· Mudar o endereço quebra os links e favoritos que as pessoas já têm.'
                        : '· Em branco, uso o nome e a cidade.'
                    ?>

                </small>

            </div>

        </div>

        <div class="panel-fields">

            <div class="panel-field">

                <label for="plan">
                    Plano
                </label>

                <select
                    id="plan"
                    name="plan"
                >

                    <option value="none" <?= $church['plan'] === 'none' ? 'selected' : '' ?>>
                        Sem plano (encontros avulsos)
                    </option>

                    <option value="parish" <?= $church['plan'] === 'parish' ? 'selected' : '' ?>>
                        Plano paróquia
                    </option>

                </select>

            </div>

            <div class="panel-field">

                <label for="billing">
                    Cobrança
                </label>

                <select
                    id="billing"
                    name="billing"
                >

                    <option value="">
                        Não definida
                    </option>

                    <option value="annual" <?= $church['billing'] === 'annual' ? 'selected' : '' ?>>
                        Anual
                    </option>

                    <option value="monthly" <?= $church['billing'] === 'monthly' ? 'selected' : '' ?>>
                        Mensal
                    </option>

                </select>

            </div>

            <div class="panel-field">

                <label for="validUntil">
                    Válido até
                </label>

                <input
                    type="date"
                    id="validUntil"
                    name="valid_until"
                    value="<?= htmlspecialchars((string) $church['valid_until']) ?>"
                >

            </div>

        </div>

        <?php if ($isEditing): ?>

            <label class="panel-check">

                <input
                    type="checkbox"
                    name="active"
                    value="1"
                    <?= $church['active'] ? 'checked' : '' ?>
                >

                Paróquia ativa (desmarcada, os endereços dos encontros dela param de abrir)

            </label>

        <?php endif; ?>

        <button
            type="submit"
            class="panel-button primary"
        >
            <?= $isEditing
                ? 'Salvar alterações'
                : 'Criar paróquia'
            ?>
        </button>

    </form>


<?php if ($isEditing): ?>

    <!-- =====================================================
         RENOVAR
    ====================================================== -->

    <?php $planNow = plan_state($church['plan'], $church['valid_until']); ?>

    <section class="panel-form">

        <h2>
            Renovar o plano
        </h2>

        <p>

            <?php if ($planNow['state'] === 'none'): ?>

                Esta paróquia não tem plano: os encontros dela são avulsos
                (pagam por mercado).

            <?php elseif ($church['valid_until'] === null): ?>

                Plano paróquia sem data de validade: não vence.

            <?php else: ?>

                Válido até
                <strong><?= date('d/m/Y', strtotime($church['valid_until'])) ?></strong>.

                <?= htmlspecialchars(plan_notice($planNow)) ?>

            <?php endif; ?>

            Recebeu o pagamento? Some o período à validade:

        </p>

        <div class="panel-actions">

            <?php foreach (['1' => '+ 1 mês', '12' => '+ 1 ano'] as $months => $label): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(csrf_token()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="extend"
                    >

                    <input
                        type="hidden"
                        name="months"
                        value="<?= $months ?>"
                    >

                    <button
                        type="submit"
                        class="panel-button primary"
                    >
                        <?= $label ?>
                    </button>

                </form>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>



    <!-- =====================================================
         ADMINISTRADORES
    ====================================================== -->

    <?php if ($isEditing): ?>

        <?php

        $adminsList =
            panel_admins(
                $pdo,
                'church',
                (int) $church['id']
            );

        $adminsTitle = 'Administradores da paróquia';

        $adminsHelp =
            'Entram em todos os encontros desta paróquia como administradores, ' .
            'e podem reabrir e arquivar mercados.';

        require __DIR__ . '/includes/admins.php';

        ?>

    <?php endif; ?>


</main>


<script>

/*
|--------------------------------------------------------------------------
| PRÉVIA DO ENDEREÇO
|--------------------------------------------------------------------------
|
| Paróquia nova: sugere o endereço a partir do nome e da
| cidade, até a pessoa mexer no campo.
|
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
                document.getElementById('name').value + ' ' +
                document.getElementById('city').value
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

document.getElementById('city').addEventListener('input', suggestSlug);

</script>


</body>

</html>
