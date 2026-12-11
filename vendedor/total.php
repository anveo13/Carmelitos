<?php

require_once __DIR__ . '/../config/auth.php';

$account = require_login();

$marketId = market_id();


/*
|--------------------------------------------------------------------------
| FORMATAR DINHEIRO
|--------------------------------------------------------------------------
*/

function money(
    float $value
): string {

    return 'R$ ' . number_format(
        $value,
        2,
        ',',
        '.'
    );
}


/*
|--------------------------------------------------------------------------
| TOTAL DO MERCADO
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT

        COUNT(*) AS purchases,

        COALESCE(SUM(total), 0) AS total,

        COALESCE(SUM(
            CASE WHEN status = 'paid' THEN total END
        ), 0) AS paid,

        COALESCE(SUM(
            CASE WHEN status = 'pending' THEN total END
        ), 0) AS pending,

        COUNT(DISTINCT
            CASE WHEN status = 'pending' THEN person_id END
        ) AS debtors

    FROM purchases

    WHERE market_id = {$marketId}
");

$market =
    $stmt->fetch(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| MINHAS VENDAS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT

        COUNT(*) AS purchases,

        COALESCE(SUM(total), 0) AS total

    FROM purchases

    WHERE created_by = ?
      AND market_id = {$marketId}
");

$stmt->execute([
    $account['id']
]);

$mine =
    $stmt->fetch(PDO::FETCH_ASSOC);


$sellerNavActive = 'total';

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
        Total do mercado | Carmelito's
    </title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="../assets/css/seller.css?v=<?= filemtime(__DIR__ . '/../assets/css/seller.css') ?>"
    >

</head>


<body>


<?php require __DIR__ . '/includes/nav.php'; ?>


<main class="seller-page">


    <div class="seller-heading">

        <h1>
            📊 Total do mercado
        </h1>

        <p>
            Como o mercado está agora, somando as vendas de todo mundo.
        </p>

    </div>


    <!-- =====================================================
         MERCADO
    ====================================================== -->

    <section class="seller-summary">

        <div class="seller-summary-card">

            <span>
                Total vendido
            </span>

            <strong>
                <?= money((float) $market['total']) ?>
            </strong>

            <small>
                <?= (int) $market['purchases'] ?>
                <?= (int) $market['purchases'] === 1
                    ? 'compra'
                    : 'compras'
                ?>
            </small>

        </div>

        <div class="seller-summary-card">

            <span>
                Já pago
            </span>

            <strong>
                <?= money((float) $market['paid']) ?>
            </strong>

        </div>

        <div class="seller-summary-card">

            <span>
                A receber
            </span>

            <strong>
                <?= money((float) $market['pending']) ?>
            </strong>

            <small>
                <?= (int) $market['debtors'] ?>
                <?= (int) $market['debtors'] === 1
                    ? 'pessoa devendo'
                    : 'pessoas devendo'
                ?>
            </small>

        </div>

    </section>


    <!-- =====================================================
         MINHA PARTE
    ====================================================== -->

    <h2 class="seller-section-title">
        Minha parte
    </h2>

    <section class="seller-summary">

        <div class="seller-summary-card">

            <span>
                Eu vendi
            </span>

            <strong>
                <?= money((float) $mine['total']) ?>
            </strong>

            <small>
                <?= (int) $mine['purchases'] ?>
                <?= (int) $mine['purchases'] === 1
                    ? 'compra'
                    : 'compras'
                ?>
            </small>

        </div>

    </section>


</main>


</body>

</html>
