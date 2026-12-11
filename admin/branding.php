<?php

require_once __DIR__ . '/../config/auth.php';

$currentAccount = require_admin();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../config/branding.php';


/*
|--------------------------------------------------------------------------
| APARÊNCIA DO ENCONTRO
|--------------------------------------------------------------------------
|
| Nome, logo e cor do encontro. Vale para todos os mercados
| dele. Sem logo ou cor própria, o encontro usa os da
| paróquia; sem os da paróquia, os do Carmelito's.
|
| Mexe só no encontro da conta ($gatheringId vem do
| contexto, nunca do navegador).
|
*/

$gatheringId = (int) $currentAccount['gathering_id'];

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
            'gathering',
            $gatheringId
        );

    if (isset($result['done'])) {

        header('Location: branding.php?done=' . $result['done']);
        exit;

    }

    $error = $result['error'];

}


$branding =
    branding_gathering(
        $pdo,
        $gatheringId
    );

$doneMessage =
    BRANDING_DONE_MESSAGES[$_GET['done'] ?? ''] ?? '';

// Cor mostrada no seletor quando o encontro ainda não tem a dele.
$pickerColor =
    $branding['own_color']
    ?? $branding['church_color']
    ?? '#e69c2f';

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
        Aparência | Carmelito's
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .branding-page {

            width:
                min(
                    700px,
                    calc(100% - 30px)
                );

            margin: 0 auto;

            padding:
                35px 0 60px;
        }


        .page-heading {

            margin-bottom: 25px;
        }


        .page-heading h1 {

            margin: 0;

            font-size: 30px;

            color: #123d26;
        }


        .page-heading p {

            margin:
                6px 0 0;

            color: #708078;
        }


        .flash-message,
        .flash-error {

            margin-bottom: 20px;

            padding:
                13px 15px;

            border-radius: 10px;

            background: #E7F6EA;

            color: #02511F;

            font-size: 13px;

            font-weight: 700;
        }


        .flash-error {

            background: #fff0ed;

            color: #a63f22;
        }


        /* =====================================================
           CARD
        ===================================================== */

        .branding-card {

            margin-bottom: 18px;

            padding: 22px;

            border:
                1px solid #e1e7e3;

            border-radius: 16px;

            background: white;
        }


        .branding-card h2 {

            margin:
                0 0 4px;

            font-size: 18px;

            color: #123d26;
        }


        .branding-card > p {

            margin:
                0 0 16px;

            color: #708078;

            font-size: 13px;
        }


        .form-group {

            margin-bottom: 18px;
        }


        .form-group label {

            display: block;

            margin-bottom: 8px;

            color: #183b28;

            font-size: 13px;

            font-weight: 800;
        }


        .form-group input[type="text"] {

            width: 100%;

            height: 50px;

            box-sizing: border-box;

            padding:
                0 14px;

            border:
                1px solid #dce3df;

            border-radius: 10px;

            font-size: 14px;

            outline: none;
        }


        .color-row {

            display: flex;

            align-items: center;

            flex-wrap: wrap;

            gap: 12px;
        }


        .color-row input[type="color"] {

            width: 64px;

            height: 46px;

            padding: 2px;

            border:
                1px solid #dce3df;

            border-radius: 10px;

            background: white;

            cursor: pointer;
        }


        .color-check {

            display: flex;

            align-items: center;

            gap: 8px;

            font-size: 14px;

            font-weight: 400 !important;
        }


        .field-help {

            margin-top: 6px;

            color: #8a948e;

            font-size: 12px;
        }


        /* Amostra de como a cor fica na tela de venda */

        .color-preview {

            display: inline-flex;

            align-items: center;

            min-height: 40px;

            padding:
                0 16px;

            border-radius: 10px;

            color: white;

            font-size: 13px;

            font-weight: 800;
        }


        .logo-row {

            display: flex;

            align-items: center;

            flex-wrap: wrap;

            gap: 18px;

            margin-bottom: 16px;
        }


        .logo-preview {

            width: 110px;

            height: 110px;

            padding: 8px;

            border:
                1px solid #e1e7e3;

            border-radius: 14px;

            object-fit: contain;

            background: #f6f8f6;
        }


        .save-button,
        .plain-button {

            min-height: 46px;

            padding:
                0 18px;

            border: 0;

            border-radius: 11px;

            background: #49C83B;

            color: white;

            font-size: 14px;

            font-weight: 800;

            cursor: pointer;
        }


        .plain-button {

            background: #fff0f0;

            color: #a52222;
        }

    </style>

</head>


<body>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<main class="branding-page">


    <div class="page-heading">

        <h1>
            🎨 Aparência
        </h1>

        <p>
            O nome, a logo e a cor que aparecem para quem usa
            <?= htmlspecialchars($branding['name']) ?>.
            Vale para todos os mercados do encontro.
        </p>

    </div>


    <?php if ($doneMessage !== ''): ?>

        <div class="flash-message">
            <?= htmlspecialchars($doneMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="flash-error">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         NOME E COR
    ====================================================== -->

    <form
        method="POST"
        class="branding-card"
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
            A cor pinta a tela de venda e o menu dos vendedores, e marca o topo do painel.
        </p>

        <div class="form-group">

            <label for="name">
                Nome do encontro
            </label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= htmlspecialchars($branding['name']) ?>"
                maxlength="150"
                required
            >

            <div class="field-help">
                O endereço do encontro não muda quando você troca o nome.
            </div>

        </div>

        <div class="form-group">

            <label class="color-check">

                <input
                    type="checkbox"
                    id="useColor"
                    name="use_color"
                    value="1"
                    <?= $branding['own_color'] !== null ? 'checked' : '' ?>
                >

                Usar uma cor própria

            </label>

            <div class="color-row">

                <input
                    type="color"
                    id="color"
                    name="color"
                    value="<?= htmlspecialchars($pickerColor) ?>"
                    aria-label="Cor do encontro"
                >

                <span
                    class="color-preview"
                    id="colorPreview"
                    style="background: <?= htmlspecialchars($pickerColor) ?>;"
                >
                    LANÇAR COMPRA
                </span>

            </div>

            <div class="field-help">

                Escolha um tom escuro: os textos por cima da cor são brancos.

                <?php if ($branding['church_color'] !== null): ?>

                    Sem cor própria, o encontro usa a cor da
                    <?= htmlspecialchars((string) $branding['church_name']) ?>.

                <?php else: ?>

                    Sem cor própria, vale o laranja do Carmelito's.

                <?php endif; ?>

            </div>

        </div>

        <button
            type="submit"
            class="save-button"
        >
            💾 Salvar nome e cor
        </button>

    </form>



    <!-- =====================================================
         LOGO
    ====================================================== -->

    <section class="branding-card">

        <h2>
            Logo
        </h2>

        <p>
            Aparece na tela de venda, no topo do painel e no convite.
            Imagem PNG, JPG ou WEBP de até
            <?= (int) (BRANDING_LOGO_MAX_BYTES / 1024) ?> KB.
            Fica melhor quadrada e com fundo transparente.
        </p>

        <div class="logo-row">

            <img
                src="<?= htmlspecialchars($branding['logo_url']) ?>"
                alt="Logo em uso"
                class="logo-preview"
            >

            <div class="field-help" style="margin: 0;">

                <?php if ($branding['own_logo'] !== null): ?>

                    Esta é a logo do encontro.

                <?php elseif ($branding['church_logo'] !== null): ?>

                    O encontro ainda não tem logo: está usando a da
                    <?= htmlspecialchars((string) $branding['church_name']) ?>.

                <?php else: ?>

                    O encontro ainda não tem logo: está usando a do Carmelito's.

                <?php endif; ?>

            </div>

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
                class="save-button"
            >
                Enviar logo
            </button>

        </form>

        <?php if ($branding['own_logo'] !== null): ?>

            <form
                method="POST"
                style="margin-top: 12px;"
                onsubmit="return confirm('Tirar a logo do encontro?');"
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
                    class="plain-button"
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


<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>
