<?php

require_once __DIR__ . '/../config/auth.php';

require_admin();

$marketId = market_id();

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../config/stock.php';

require_once __DIR__ . '/../config/payments.php';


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
| RESUMO DAS VENDAS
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

        COALESCE(SUM(status = 'paid'), 0) AS paid_count,

        COALESCE(SUM(status = 'pending'), 0) AS pending_count,

        MIN(created_at) AS first_sale,

        MAX(created_at) AS last_sale

    FROM purchases

    WHERE market_id = {$marketId}
");

$summary =
    $stmt->fetch(PDO::FETCH_ASSOC);


$totalPurchases =
    (int) $summary['purchases'];

$totalSold =
    (float) $summary['total'];

$averageTicket =
    $totalPurchases > 0
        ? $totalSold / $totalPurchases
        : 0;


/*
|--------------------------------------------------------------------------
| VALORES MANUAIS
|--------------------------------------------------------------------------
|
| Compras lançadas só com valor, sem produtos.
| Entram nos valores, mas não nos produtos vendidos
| nem no estoque.
|
*/

$stmt = $pdo->query("
    SELECT

        COUNT(*) AS purchases,

        COALESCE(SUM(p.total), 0) AS total

    FROM purchases p

    WHERE NOT EXISTS (
        SELECT 1
        FROM purchase_items pi
        WHERE pi.purchase_id = p.id
    )
      AND p.market_id = {$marketId}
");

$manual =
    $stmt->fetch(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| PAGAMENTOS POR FORMA
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT

        method,

        COUNT(*) AS payments,

        SUM(amount) AS amount,

        SUM(fee_amount) AS fee_amount,

        SUM(tip_amount) AS tip_amount,

        SUM(total) AS total

    FROM purchase_payments

    WHERE market_id = {$marketId}

    GROUP BY method
");

$paymentsByMethod = [];

foreach ($stmt as $row) {

    $paymentsByMethod[$row['method']] = $row;

}


$paymentTotals = [
    'payments' => 0,
    'amount' => 0,
    'fee_amount' => 0,
    'tip_amount' => 0,
    'total' => 0
];

foreach ($paymentsByMethod as $row) {

    $paymentTotals['payments'] += (int) $row['payments'];

    $paymentTotals['amount'] += (float) $row['amount'];

    $paymentTotals['fee_amount'] += (float) $row['fee_amount'];

    $paymentTotals['tip_amount'] += (float) $row['tip_amount'];

    $paymentTotals['total'] += (float) $row['total'];

}


/*
|--------------------------------------------------------------------------
| PAGAS SEM FORMA DE PAGAMENTO
|--------------------------------------------------------------------------
|
| Compras pagas antes de existir o registro da
| forma de pagamento.
|
*/

$stmt = $pdo->query("
    SELECT

        COUNT(*) AS purchases,

        COALESCE(SUM(total), 0) AS total

    FROM purchases

    WHERE status = 'paid'
      AND market_id = {$marketId}
      AND payment_id IS NULL
");

$paidWithoutMethod =
    $stmt->fetch(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| VENDAS POR VENDEDOR
|--------------------------------------------------------------------------
|
| Quem lançou as compras e quem recebeu os pagamentos.
| Registros antigos, de antes das contas, ficam como
| "Não informado".
|
*/

$sellers = [];

$sellerRow = function (?string $name) {

    return [
        'name' => $name ?? 'Não informado',
        'purchases' => 0,
        'sold' => 0,
        'payments' => 0,
        'received' => 0
    ];

};


$stmt = $pdo->query("
    SELECT

        a.id,

        a.name,

        COUNT(*) AS purchases,

        SUM(p.total) AS sold

    FROM purchases p

    LEFT JOIN accounts a
        ON a.id = p.created_by

    WHERE p.market_id = {$marketId}

    GROUP BY
        a.id,
        a.name
");

foreach ($stmt as $row) {

    $key = (int) $row['id'];

    $sellers[$key] = $sellerRow($row['name']);

    $sellers[$key]['purchases'] = (int) $row['purchases'];

    $sellers[$key]['sold'] = (float) $row['sold'];

}


$stmt = $pdo->query("
    SELECT

        a.id,

        a.name,

        COUNT(*) AS payments,

        SUM(pp.total) AS received

    FROM purchase_payments pp

    LEFT JOIN accounts a
        ON a.id = pp.created_by

    WHERE pp.market_id = {$marketId}

    GROUP BY
        a.id,
        a.name
");

foreach ($stmt as $row) {

    $key = (int) $row['id'];

    if (!isset($sellers[$key])) {

        $sellers[$key] = $sellerRow($row['name']);

    }

    $sellers[$key]['payments'] = (int) $row['payments'];

    $sellers[$key]['received'] = (float) $row['received'];

}


// Quem vendeu mais primeiro; "Não informado" (chave 0) por último.
uksort(
    $sellers,
    function ($a, $b) use ($sellers) {

        if ($a === 0 || $b === 0) {

            return $a === 0 ? 1 : -1;

        }

        return $sellers[$b]['sold'] <=> $sellers[$a]['sold'];

    }
);


// Só mostra o bloco quando já existe algum registro com vendedor.
$hasSellers =
    count(
        array_diff(
            array_keys($sellers),
            [0]
        )
    ) > 0;


/*
|--------------------------------------------------------------------------
| VENDAS POR DIA
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT

        DATE(created_at) AS day,

        COUNT(*) AS purchases,

        SUM(total) AS total

    FROM purchases

    WHERE market_id = {$marketId}

    GROUP BY DATE(created_at)

    ORDER BY day ASC
");

$days =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| PRODUTOS
|--------------------------------------------------------------------------
|
| Todos os produtos, com o que foi vendido de cada um
| e o que restou no estoque.
|
*/

$stmt = $pdo->query("
    SELECT

        p.id,
        p.name,
        p.price,
        p.cost_price,
        p.stock,
        p.active,
        p.deleted_at,

        c.name AS category_name,

        COALESCE(s.quantity, 0) AS sold_quantity,

        COALESCE(s.revenue, 0) AS sold_revenue,

        COALESCE(s.cost, 0) AS sold_cost,

        COALESCE(r.quantity, 0) AS restocked,

        COALESCE(r.restocks, 0) AS restocks

    FROM products p

    INNER JOIN categories c
        ON c.id = p.category_id

    LEFT JOIN (
        SELECT
            product_id,
            SUM(quantity) AS quantity,
            COUNT(*) AS restocks
        FROM stock_movements
        WHERE type = 'restock'
        GROUP BY product_id
    ) r
        ON r.product_id = p.id

    LEFT JOIN (
        SELECT
            product_id,
            SUM(quantity) AS quantity,
            SUM(subtotal) AS revenue,
            SUM(
                pi.quantity *
                COALESCE(NULLIF(pi.unit_cost, 0), pr.cost_price)
            ) AS cost
        FROM purchase_items pi
        INNER JOIN products pr
            ON pr.id = pi.product_id
        GROUP BY product_id
    ) s
        ON s.product_id = p.id

    WHERE p.market_id = {$marketId}

    ORDER BY
        sold_quantity DESC,
        sold_revenue DESC,
        p.name ASC
");

$products =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| MAIS VENDIDOS / CATEGORIAS / ESTOQUE
|--------------------------------------------------------------------------
*/

$bestSellers = [];

$categories = [];

$stockProducts = [];

$itemsSold = 0;

$itemsRevenue = 0;

$itemsCost = 0;

$itemsProfit = 0;

$restockedUnits = 0;

$restockCount = 0;

$stockUnits = 0;

$stockValue = 0;


foreach ($products as $product) {

    $quantity =
        (int) $product['sold_quantity'];

    $revenue =
        (float) $product['sold_revenue'];

    $cost =
        (float) $product['sold_cost'];

    $stock =
        (int) $product['stock'];


    $itemsSold += $quantity;

    $itemsRevenue += $revenue;

    $itemsCost += $cost;

    $itemsProfit += $revenue - $cost;

    $restockedUnits += (int) $product['restocked'];

    $restockCount += (int) $product['restocks'];


    if ($quantity > 0) {

        $bestSellers[] = $product;


        $categoryName =
            $product['category_name'];

        if (!isset($categories[$categoryName])) {

            $categories[$categoryName] = [
                'quantity' => 0,
                'revenue' => 0,
                'cost' => 0
            ];

        }

        $categories[$categoryName]['quantity'] +=
            $quantity;

        $categories[$categoryName]['revenue'] +=
            $revenue;

        $categories[$categoryName]['cost'] +=
            $cost;

    }


    /*
    | Produto inativo só aparece no estoque
    | se ainda tiver unidades ou vendas.
    */

    if (
        $product['active'] ||
        $stock !== 0 ||
        $quantity > 0
    ) {

        $stockProducts[] = $product;

    }


    if ($stock > 0) {

        $stockUnits += $stock;

        $stockValue +=
            $stock * (float) $product['cost_price'];

    }

}


$maxQuantity =
    $bestSellers
        ? (int) $bestSellers[0]['sold_quantity']
        : 0;


uasort(
    $categories,
    function ($a, $b) {

        return $b['revenue'] <=> $a['revenue'];

    }
);


usort(
    $stockProducts,
    function ($a, $b) {

        return
            [$a['category_name'], $a['name']]
            <=>
            [$b['category_name'], $b['name']];

    }
);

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
        Relatório de vendas | Carmelito's
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .report-page {

            width:
                min(
                    1000px,
                    calc(100% - 30px)
                );

            margin: 0 auto;

            padding:
                35px 0 60px;
        }


        .page-heading {

            display: flex;

            align-items: flex-end;

            justify-content:
                space-between;

            flex-wrap: wrap;

            gap: 20px;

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

            font-size: 14px;
        }


        .print-button {

            min-height: 44px;

            padding:
                0 18px;

            border: 0;

            border-radius: 10px;

            background: #02511F;

            color: white;

            font-size: 14px;

            font-weight: 800;

            cursor: pointer;
        }


        .print-button:hover {

            background: #036b29;
        }


        /* =====================================================
           SUMMARY
        ===================================================== */

        .report-summary {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 15px;

            margin-bottom: 28px;
        }


        .summary-card {

            background: white;

            border:
                1px solid #e1e7e3;

            border-radius: 15px;

            padding: 18px;
        }


        .summary-card span {

            display: block;

            color: #7a857f;

            font-size: 13px;

            margin-bottom: 5px;
        }


        .summary-card strong {

            display: block;

            font-size: 24px;

            color: #123d26;
        }


        .summary-card small {

            display: block;

            margin-top: 4px;

            color: #7a857f;

            font-size: 12px;
        }


        /* =====================================================
           SECTIONS
        ===================================================== */

        .report-section {

            background: white;

            border:
                1px solid #e1e7e3;

            border-radius: 16px;

            padding: 22px;

            margin-bottom: 22px;
        }


        .report-section h2 {

            margin-bottom: 4px;

            font-size: 18px;

            color: #123d26;
        }


        .report-section > p {

            margin-bottom: 14px;

            color: #7a857f;

            font-size: 13px;
        }


        .table-wrapper {

            overflow-x: auto;
        }


        .report-table {

            width: 100%;

            border-collapse: collapse;

            font-size: 14px;
        }


        .report-table th {

            padding:
                9px 10px;

            border-bottom:
                2px solid #e1e7e3;

            color: #68766e;

            font-size: 11px;

            text-align: left;

            text-transform: uppercase;

            letter-spacing: 0.4px;

            white-space: nowrap;
        }


        .report-table td {

            padding:
                10px;

            border-bottom:
                1px solid #edf0ee;

            color: #183b28;
        }


        .report-table tr:last-child td {

            border-bottom: 0;
        }


        .report-table .number {

            text-align: right;

            white-space: nowrap;

            font-variant-numeric: tabular-nums;
        }


        .report-table tfoot td {

            border-top:
                2px solid #e1e7e3;

            font-weight: 800;
        }


        .report-table .muted {

            color: #8a948e;

            font-size: 12px;
        }


        /* Nome do produto: abre quem comprou */

        .buyers-link {

            color: inherit;

            text-decoration: underline;

            text-decoration-color: #c9d3cc;

            text-underline-offset: 3px;
        }


        @media print {

            .buyers-link {

                text-decoration: none;
            }

        }


        /* Barra de quantidade vendida */

        .bar-cell {

            width: 30%;

            min-width: 90px;
        }


        .bar {

            height: 10px;

            border-radius: 5px;

            background: #02511F;
        }


        /* Estoque acabando ou esgotado */

        .stock-low,
        .stock-out {

            color: #D94B4B !important;

            font-weight: 800;
        }


        .empty-report {

            padding:
                18px 0 4px;

            color: #708078;

            font-size: 14px;
        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 700px) {

            .report-summary {

                grid-template-columns:
                    repeat(2, 1fr);
            }


            .bar-cell {

                display: none;
            }

        }


        /* =====================================================
           IMPRESSÃO
        ===================================================== */

        @media print {

            .admin-header,
            .admin-footer,
            .print-button {

                display: none !important;
            }


            body {

                background: white;

                -webkit-print-color-adjust: exact;

                print-color-adjust: exact;
            }


            .report-page {

                width: 100%;

                padding: 0;
            }


            .report-summary {

                grid-template-columns:
                    repeat(3, 1fr);
            }


            .summary-card,
            .report-table tr {

                break-inside: avoid;
            }


            .report-section {

                border: 0;

                padding:
                    0;

                margin-bottom: 26px;
            }


            .table-wrapper {

                overflow: visible;
            }

        }

    </style>

</head>


<body>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<main class="report-page">


    <!-- =====================================================
         TÍTULO
    ====================================================== -->

    <div class="page-heading">

        <div>

            <h1>
                📄 Relatório de vendas
            </h1>

            <p>

                Carmelito's Minimercado ·
                gerado em <?= date('d/m/Y \à\s H:i') ?>

                <?php if ($summary['first_sale']): ?>

                    <br>

                    Vendas de
                    <?= date(
                        'd/m/Y',
                        strtotime($summary['first_sale'])
                    ) ?>
                    até
                    <?= date(
                        'd/m/Y',
                        strtotime($summary['last_sale'])
                    ) ?>

                <?php endif; ?>

            </p>

        </div>


        <button
            type="button"
            class="print-button"
            onclick="window.print()"
        >
            🖨️ Imprimir / Salvar PDF
        </button>

    </div>



    <!-- =====================================================
         RESUMO
    ====================================================== -->

    <section class="report-summary">


        <div class="summary-card">

            <span>
                Total vendido
            </span>

            <strong>
                <?= money($totalSold) ?>
            </strong>

            <small>
                <?= $totalPurchases ?> compras
            </small>

        </div>


        <div class="summary-card">

            <span>
                Recebido
            </span>

            <strong>
                <?= money((float) $summary['paid']) ?>
            </strong>

            <small>

                <?= (int) $summary['paid_count'] ?> compras pagas

                <?php if ($paymentTotals['fee_amount'] > 0): ?>

                    · mais
                    <?= money($paymentTotals['fee_amount']) ?>
                    de juros

                <?php endif; ?>

                <?php if ($paymentTotals['tip_amount'] > 0): ?>

                    ·
                    <?= money($paymentTotals['tip_amount']) ?>
                    de gorjetas

                <?php endif; ?>

            </small>

        </div>


        <div class="summary-card">

            <span>
                A receber
            </span>

            <strong>
                <?= money((float) $summary['pending']) ?>
            </strong>

            <small>
                <?= (int) $summary['pending_count'] ?> compras pendentes
            </small>

        </div>


        <div class="summary-card">

            <span>
                Itens vendidos
            </span>

            <strong>
                <?= $itemsSold ?>
            </strong>

            <small>
                unidades de produtos
            </small>

        </div>


        <div class="summary-card">

            <span>
                Valor médio por compra
            </span>

            <strong>
                <?= money($averageTicket) ?>
            </strong>

        </div>


        <div class="summary-card">

            <span>
                Custo dos produtos vendidos
            </span>

            <strong>
                <?= money($itemsCost) ?>
            </strong>

            <small>
                sem custo nos valores manuais
            </small>

        </div>


        <div class="summary-card">

            <span>
                Lucro bruto dos produtos
            </span>

            <strong>
                <?= money($itemsProfit) ?>
            </strong>

            <small>
                valor vendido menos custo
            </small>

        </div>


        <div class="summary-card">

            <span>
                Sobrou no estoque
            </span>

            <strong>
                <?= $stockUnits ?> un.
            </strong>

            <small>
                <?= money($stockValue) ?> em produtos
            </small>

        </div>


    </section>



    <!-- =====================================================
         PAGAMENTOS
    ====================================================== -->

    <?php if (
        $paymentsByMethod ||
        (int) $paidWithoutMethod['purchases'] > 0
    ): ?>

        <section class="report-section">

            <h2>
                Pagamentos por forma
            </h2>

            <p>
                Quanto entrou em cada forma de pagamento
                e quanto foi cobrado de juros.
                Clique na forma para ver quem pagou.
            </p>


            <div class="table-wrapper">

                <table class="report-table">

                    <thead>

                        <tr>
                            <th>Forma</th>
                            <th class="number">Pagamentos</th>
                            <th class="number">Compras</th>
                            <th class="number">Juros</th>
                            <th class="number">Gorjetas</th>
                            <th class="number">Total recebido</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (PAYMENT_METHODS as $method => $label): ?>

                            <?php

                            if (!isset($paymentsByMethod[$method])) {
                                continue;
                            }

                            $row = $paymentsByMethod[$method];

                            ?>

                            <tr>

                                <td>
                                    <a
                                        href="payments.php?method=<?= $method ?>"
                                        class="buyers-link"
                                        title="Ver quem pagou"
                                    ><?= htmlspecialchars($label) ?></a>
                                </td>

                                <td class="number">
                                    <?= (int) $row['payments'] ?>
                                </td>

                                <td class="number">
                                    <?= money((float) $row['amount']) ?>
                                </td>

                                <td class="number">
                                    <?= money((float) $row['fee_amount']) ?>
                                </td>

                                <td class="number">
                                    <?= money((float) $row['tip_amount']) ?>
                                </td>

                                <td class="number">
                                    <?= money((float) $row['total']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if ((int) $paidWithoutMethod['purchases'] > 0): ?>

                            <tr>

                                <td>

                                    <a
                                        href="payments.php?method=none"
                                        class="buyers-link"
                                        title="Ver quem pagou"
                                    >Não informada</a>

                                    <div class="muted">
                                        <?= (int) $paidWithoutMethod['purchases'] ?>
                                        compra(s) pagas antes do
                                        registro da forma de pagamento
                                    </div>

                                </td>

                                <td class="number">—</td>

                                <td class="number">
                                    <?= money((float) $paidWithoutMethod['total']) ?>
                                </td>

                                <td class="number">—</td>

                                <td class="number">—</td>

                                <td class="number">
                                    <?= money((float) $paidWithoutMethod['total']) ?>
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                    <tfoot>

                        <tr>

                            <td>Total</td>

                            <td class="number">
                                <?= $paymentTotals['payments'] ?>
                            </td>

                            <td class="number">
                                <?= money(
                                    $paymentTotals['amount'] +
                                    (float) $paidWithoutMethod['total']
                                ) ?>
                            </td>

                            <td class="number">
                                <?= money($paymentTotals['fee_amount']) ?>
                            </td>

                            <td class="number">
                                <?= money($paymentTotals['tip_amount']) ?>
                            </td>

                            <td class="number">
                                <?= money(
                                    $paymentTotals['total'] +
                                    (float) $paidWithoutMethod['total']
                                ) ?>
                            </td>

                        </tr>

                    </tfoot>

                </table>

            </div>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         VENDEDORES
    ====================================================== -->

    <?php if ($hasSellers): ?>

        <section class="report-section">

            <h2>
                Vendas por vendedor
            </h2>

            <p>
                Quem lançou as compras e quem recebeu os pagamentos.
                O recebido inclui juros e gorjetas.
            </p>


            <div class="table-wrapper">

                <table class="report-table">

                    <thead>

                        <tr>
                            <th>Vendedor</th>
                            <th class="number">Compras lançadas</th>
                            <th class="number">Valor vendido</th>
                            <th class="number">Pagamentos recebidos</th>
                            <th class="number">Valor recebido</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($sellers as $seller): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars(
                                        $seller['name']
                                    ) ?>
                                </td>

                                <td class="number">
                                    <?= $seller['purchases'] ?>
                                </td>

                                <td class="number">
                                    <?= money($seller['sold']) ?>
                                </td>

                                <td class="number">
                                    <?= $seller['payments'] ?>
                                </td>

                                <td class="number">
                                    <?= money($seller['received']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         MAIS VENDIDOS
    ====================================================== -->

    <section class="report-section">

        <h2>
            Produtos mais vendidos
        </h2>

        <p>
            Ordenados pela quantidade vendida.
        </p>


        <?php if ($bestSellers): ?>

            <div class="table-wrapper">

                <table class="report-table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Produto</th>
                            <th class="bar-cell"></th>
                            <th class="number">Qtd.</th>
                            <th class="number">Valor</th>
                            <th class="number">Custo</th>
                            <th class="number">Lucro</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($bestSellers as $index => $product): ?>

                            <tr>

                                <td class="muted">
                                    <?= $index + 1 ?>
                                </td>

                                <td>

                                    <a
                                        href="product-buyers.php?id=<?= (int) $product['id'] ?>"
                                        class="buyers-link"
                                        title="Ver quem comprou"
                                    ><?= htmlspecialchars(
                                        $product['name']
                                    ) ?></a>

                                    <div class="muted">
                                        <?= htmlspecialchars(
                                            $product['category_name']
                                        ) ?>
                                    </div>

                                </td>

                                <td class="bar-cell">

                                    <div
                                        class="bar"
                                        style="width: <?= round(
                                            $product['sold_quantity'] /
                                            $maxQuantity * 100
                                        ) ?>%"
                                    ></div>

                                </td>

                                <td class="number">
                                    <?= (int) $product['sold_quantity'] ?>
                                </td>

                                <td class="number">
                                    <?= money(
                                        (float) $product['sold_revenue']
                                    ) ?>
                                </td>

                                <td class="number">
                                    <?= money(
                                        (float) $product['sold_cost']
                                    ) ?>
                                </td>

                                <td class="number">
                                    <?= money(
                                        (float) $product['sold_revenue'] -
                                        (float) $product['sold_cost']
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>

                        <tr>
                            <td></td>
                            <td>Total em produtos</td>
                            <td class="bar-cell"></td>
                            <td class="number">
                                <?= $itemsSold ?>
                            </td>
                            <td class="number">
                                <?= money($itemsRevenue) ?>
                            </td>
                            <td class="number">
                                <?= money($itemsCost) ?>
                            </td>
                            <td class="number">
                                <?= money($itemsProfit) ?>
                            </td>
                        </tr>

                    </tfoot>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-report">
                Nenhum produto vendido ainda.
            </div>

        <?php endif; ?>


        <?php if ((int) $manual['purchases'] > 0): ?>

            <p style="margin: 14px 0 0;">

                Além dos produtos, houve
                <?= (int) $manual['purchases'] ?>
                lançamento(s) de valor manual, somando
                <?= money((float) $manual['total']) ?>.
                Eles entram no total vendido, mas não
                têm produtos nem mexem no estoque.

            </p>

        <?php endif; ?>

    </section>



    <!-- =====================================================
         CATEGORIAS
    ====================================================== -->

    <?php if ($categories): ?>

        <section class="report-section">

            <h2>
                Vendas por categoria
            </h2>

            <p>
                Ordenadas pelo valor vendido.
            </p>


            <div class="table-wrapper">

                <table class="report-table">

                    <thead>

                        <tr>
                            <th>Categoria</th>
                            <th class="number">Qtd.</th>
                            <th class="number">Valor</th>
                            <th class="number">Custo</th>
                            <th class="number">Lucro</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($categories as $categoryName => $category): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars(
                                        $categoryName
                                    ) ?>
                                </td>

                                <td class="number">
                                    <?= $category['quantity'] ?>
                                </td>

                                <td class="number">
                                    <?= money(
                                        $category['revenue']
                                    ) ?>
                                </td>

                                <td class="number">
                                    <?= money(
                                        $category['cost']
                                    ) ?>
                                </td>

                                <td class="number">
                                    <?= money(
                                        $category['revenue'] -
                                        $category['cost']
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         VENDAS POR DIA
    ====================================================== -->

    <?php if ($days): ?>

        <section class="report-section">

            <h2>
                Vendas por dia
            </h2>

            <p>
                Pela data em que a compra foi lançada.
            </p>


            <div class="table-wrapper">

                <table class="report-table">

                    <thead>

                        <tr>
                            <th>Dia</th>
                            <th class="number">Compras</th>
                            <th class="number">Valor</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($days as $day): ?>

                            <tr>

                                <td>
                                    <?= date(
                                        'd/m/Y',
                                        strtotime($day['day'])
                                    ) ?>
                                </td>

                                <td class="number">
                                    <?= (int) $day['purchases'] ?>
                                </td>

                                <td class="number">
                                    <?= money(
                                        (float) $day['total']
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         ESTOQUE
    ====================================================== -->

    <section class="report-section">

        <h2>
            O que sobrou no estoque
        </h2>

        <p>

            Em vermelho: produtos esgotados ou com
            <?= LOW_STOCK_LIMIT ?> unidades ou menos.

            <?php if ($restockCount > 0): ?>

                Houve <?= $restockCount ?> reabastecimento(s),
                somando <?= $restockedUnits ?> unidades repostas.

            <?php endif; ?>

        </p>


        <?php if ($stockProducts): ?>

            <div class="table-wrapper">

                <table class="report-table">

                    <thead>

                        <tr>
                            <th>Produto</th>
                            <th class="number">Reposto</th>
                            <th class="number">Vendido</th>
                            <th class="number">Sobrou</th>
                            <th class="number">Valor ao custo</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($stockProducts as $product): ?>

                            <?php

                            $stock =
                                (int) $product['stock'];

                            $level =
                                stock_level($stock);

                            // Produto excluído: o que sobrou foi retirado do estoque.
                            $deleted =
                                $product['deleted_at'] !== null;

                            if ($deleted) {

                                $level = 'ok';

                            }

                            ?>

                            <tr>

                                <td>

                                    <?= htmlspecialchars(
                                        $product['name']
                                    ) ?>

                                    <div class="muted">

                                        <?= htmlspecialchars(
                                            $product['category_name']
                                        ) ?>

                                        <?php if ($deleted): ?>

                                            · Excluído (retirado do estoque)

                                        <?php elseif (!$product['active']): ?>

                                            · Inativo

                                        <?php endif; ?>

                                    </div>

                                </td>

                                <td class="number">
                                    <?= (int) $product['restocked'] ?>
                                </td>

                                <td class="number">
                                    <?= (int) $product['sold_quantity'] ?>
                                </td>

                                <td
                                    class="
                                        number
                                        <?= $level !== 'ok'
                                            ? 'stock-' . $level
                                            : ''
                                        ?>
                                    "
                                >

                                    <?= $stock ?>

                                    <?= $level === 'out'
                                        ? '(esgotado)'
                                        : ''
                                    ?>

                                </td>

                                <td class="number">
                                    <?= money(
                                        max(0, $stock) *
                                        (float) $product['cost_price']
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>

                        <tr>
                            <td>Total</td>
                            <td class="number">
                                <?= $restockedUnits ?>
                            </td>
                            <td class="number">
                                <?= $itemsSold ?>
                            </td>
                            <td class="number">
                                <?= $stockUnits ?>
                            </td>
                            <td class="number">
                                <?= money($stockValue) ?>
                            </td>
                        </tr>

                    </tfoot>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-report">
                Nenhum produto cadastrado.
            </div>

        <?php endif; ?>

    </section>


</main>


<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>
