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
| MINHAS VENDAS
|--------------------------------------------------------------------------
|
| Só as compras lançadas pela conta logada.
|
*/

$stmt = $pdo->prepare("
    SELECT

        pu.id,
        pu.total,
        pu.status,
        pu.notes,
        pu.created_at,

        pe.name AS person_name,

        t.name AS team_name,

        (
            SELECT GROUP_CONCAT(
                CONCAT(pi.quantity, '× ', pr.name)
                ORDER BY pr.name
                SEPARATOR ', '
            )
            FROM purchase_items pi
            INNER JOIN products pr
                ON pr.id = pi.product_id
            WHERE pi.purchase_id = pu.id
        ) AS items

    FROM purchases pu

    INNER JOIN people pe
        ON pe.id = pu.person_id

    INNER JOIN teams t
        ON t.id = pe.team_id

    WHERE pu.created_by = ?
      AND pu.market_id = {$marketId}

    ORDER BY
        pu.created_at DESC,
        pu.id DESC
");

$stmt->execute([
    $account['id']
]);

$sales =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| TOTAIS
|--------------------------------------------------------------------------
*/

$totals = [
    'total' => 0,
    'paid' => 0,
    'pending' => 0
];

foreach ($sales as $sale) {

    $totals['total'] += (float) $sale['total'];

    $totals[$sale['status']] += (float) $sale['total'];

}


$sellerNavActive = 'sales';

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
        Minhas vendas | Carmelito's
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
            🧾 Minhas vendas
        </h1>

        <p>
            As compras que você lançou, das mais recentes para as mais antigas.
        </p>

    </div>


    <!-- =====================================================
         RESUMO
    ====================================================== -->

    <section class="seller-summary">

        <div class="seller-summary-card">

            <span>
                Vendi
            </span>

            <strong>
                <?= money($totals['total']) ?>
            </strong>

            <small>
                <?= count($sales) ?>
                <?= count($sales) === 1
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
                <?= money($totals['paid']) ?>
            </strong>

        </div>

        <div class="seller-summary-card">

            <span>
                Ainda pendente
            </span>

            <strong>
                <?= money($totals['pending']) ?>
            </strong>

        </div>

    </section>


    <!-- =====================================================
         VENDAS
    ====================================================== -->

    <?php if (count($sales) === 0): ?>

        <div class="seller-empty">
            Você ainda não lançou nenhuma compra.
        </div>

    <?php else: ?>

        <section class="seller-list">

            <?php foreach ($sales as $sale): ?>

                <article class="seller-card">

                    <div class="seller-card-main">

                        <div class="seller-card-info">

                            <div class="seller-card-name">
                                <?= htmlspecialchars(
                                    $sale['person_name']
                                ) ?>
                            </div>

                            <div class="seller-card-meta">

                                <?= htmlspecialchars(
                                    $sale['team_name']
                                ) ?>

                                ·
                                <?= date(
                                    'd/m H:i',
                                    strtotime($sale['created_at'])
                                ) ?>

                            </div>

                            <?php if ($sale['items']): ?>

                                <div class="seller-card-items">
                                    <?= htmlspecialchars(
                                        $sale['items']
                                    ) ?>
                                </div>

                            <?php endif; ?>

                            <?php if ($sale['notes']): ?>

                                <div class="seller-card-notes">
                                    "<?= htmlspecialchars(
                                        $sale['notes']
                                    ) ?>"
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="seller-card-side">

                            <span class="seller-card-value">
                                <?= money((float) $sale['total']) ?>
                            </span>

                            <?php if ($sale['status'] === 'paid'): ?>

                                <span class="seller-status">
                                    Pago
                                </span>

                            <?php else: ?>

                                <span class="seller-status pending">
                                    Pendente
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>


</main>


</body>

</html>
