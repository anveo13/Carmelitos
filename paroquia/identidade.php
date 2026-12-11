<?php

require_once __DIR__ . '/../config/auth.php';

[$account, $church] = require_church_admin();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../config/branding.php';


/*
|--------------------------------------------------------------------------
| APARÊNCIA DA PARÓQUIA
|--------------------------------------------------------------------------
|
| Nome, logo e cor da paróquia. Os encontros dela usam essa
| logo e essa cor, a não ser os que tiverem as próprias.
|
| Mexe só na paróquia do endereço, já conferida com a conta.
|
*/

$churchId = (int) $church['id'];

$error = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !csrf_validate(
            $_POST['csrf_token'] ?? null
        )
    ) {

        http_response_code(403);

        exit('Solicitação inválida.');

    }

    $result =
        branding_handle_post(
            $pdo,
            'church',
            $churchId
        );

    if (isset($result['done'])) {

        header('Location: identidade.php?done=' . $result['done']);
        exit;

    }

    $error = $result['error'];

}


$stmt = $pdo->query("
    SELECT

        c.name,
        c.primary_color,

        (
            SELECT l.updated_at
            FROM logos l
            WHERE l.owner_type = 'church'
              AND l.owner_id = c.id
        ) AS logo_at

    FROM churches c

    WHERE c.id = {$churchId}

    LIMIT 1
");

$current =
    $stmt->fetch(PDO::FETCH_ASSOC);

// O cabeçalho mostra o nome que acabou de ser salvo.
$church['name'] = $current['name'];

$logoUrl =
    $current['logo_at'] !== null
        ? branding_logo_url('church', $churchId, $current['logo_at'])
        : BRANDING_DEFAULT_LOGO;

$pickerColor =
    $current['primary_color'] ?? '#e69c2f';

$doneMessage =
    BRANDING_DONE_MESSAGES[$_GET['done'] ?? ''] ?? '';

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
        Aparência da paróquia | Carmelito's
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
                Aparência da paróquia
            </h1>

            <p>
                Os encontros usam a logo e a cor da paróquia,
                a não ser os que tiverem as próprias.
            </p>

        </div>

    </div>


    <?php if ($doneMessage !== ''): ?>

        <div class="panel-flash">
            <?= htmlspecialchars($doneMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="panel-error">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         NOME E COR
    ====================================================== -->

    <form
        method="POST"
        class="panel-form"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrf_token()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save"
        >

        <h2>
            Nome e cor
        </h2>

        <p>
            A cor pinta a tela de venda e o menu dos vendedores dos encontros.
        </p>

        <div class="panel-fields">

            <div class="panel-field">

                <label for="name">
                    Nome da paróquia
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars($current['name']) ?>"
                    maxlength="150"
                    required
                >

                <small>
                    O endereço da paróquia não muda quando você troca o nome.
                </small>

            </div>

            <div class="panel-field">

                <label class="panel-check" style="margin-bottom: 8px; font-weight: 400;">

                    <input
                        type="checkbox"
                        id="useColor"
                        name="use_color"
                        value="1"
                        style="width: auto; height: auto;"
                        <?= $current['primary_color'] !== null ? 'checked' : '' ?>
                    >

                    Usar uma cor própria

                </label>

                <div style="display: flex; align-items: center; gap: 12px;">

                    <input
                        type="color"
                        id="color"
                        name="color"
                        value="<?= htmlspecialchars($pickerColor) ?>"
                        aria-label="Cor da paróquia"
                        style="width: 64px; padding: 2px; cursor: pointer;"
                    >

                    <span
                        id="colorPreview"
                        style="
                            display: inline-flex;
                            align-items: center;
                            min-height: 40px;
                            padding: 0 16px;
                            border-radius: 10px;
                            background: <?= htmlspecialchars($pickerColor) ?>;
                            color: #fff;
                            font-size: 13px;
                            font-weight: 800;
                        "
                    >
                        LANÇAR COMPRA
                    </span>

                </div>

                <small>
                    Escolha um tom escuro: os textos por cima da cor são brancos.
                    Sem cor própria, vale o laranja do Carmelito's.
                </small>

            </div>

        </div>

        <button
            type="submit"
            class="panel-button primary"
        >
            Salvar nome e cor
        </button>

    </form>



    <!-- =====================================================
         LOGO
    ====================================================== -->

    <section class="panel-form">

        <h2>
            Logo
        </h2>

        <p>
            Imagem PNG, JPG ou WEBP de até
            <?= (int) (BRANDING_LOGO_MAX_BYTES / 1024) ?> KB.
            Fica melhor quadrada e com fundo transparente.
        </p>

        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 18px; margin-bottom: 16px;">

            <img
                src="<?= htmlspecialchars($logoUrl) ?>"
                alt="Logo em uso"
                style="width: 110px; height: 110px; padding: 8px; border: 1px solid #e1e7e3; border-radius: 14px; object-fit: contain; background: #f6f8f6;"
            >

            <span class="panel-card-meta">
                <?= $current['logo_at'] !== null
                    ? 'Esta é a logo da paróquia.'
                    : 'A paróquia ainda não tem logo: está usando a do Carmelito\'s.'
                ?>
            </span>

        </div>

        <form
            method="POST"
            enctype="multipart/form-data"
            style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="logo"
            >

            <input
                type="file"
                name="logo"
                accept="image/png,image/jpeg,image/webp"
                required
            >

            <button
                type="submit"
                class="panel-button primary"
            >
                Enviar logo
            </button>

        </form>

        <?php if ($current['logo_at'] !== null): ?>

            <form
                method="POST"
                style="margin-top: 12px;"
                onsubmit="return confirm('Tirar a logo da paróquia?');"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="remove_logo"
                >

                <button
                    type="submit"
                    class="panel-button danger"
                >
                    Tirar a logo
                </button>

            </form>

        <?php endif; ?>

    </section>


</main>


<script>

/*
|--------------------------------------------------------------------------
| AMOSTRA DA COR
|--------------------------------------------------------------------------
*/

const colorInput =
    document.getElementById('color');

const useColor =
    document.getElementById('useColor');

const colorPreview =
    document.getElementById('colorPreview');


function updateColorPreview() {

    colorInput.disabled = !useColor.checked;

    colorPreview.style.background = colorInput.value;

    colorPreview.style.opacity =
        useColor.checked
            ? '1'
            : '0.35';

}


colorInput.addEventListener('input', updateColorPreview);

useColor.addEventListener('change', updateColorPreview);

updateColorPreview();

</script>


</body>

</html>
