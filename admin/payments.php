<?php

require_once __DIR__ . '/../config/auth.php';

require_admin();

$marketId = market_id();

require_once __DIR__ . '/../config/database.php';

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
| FILTRO
|--------------------------------------------------------------------------
|
| Vazio = todas as formas.
| "none" = compras pagas antes do registro da
| forma de pagamento.
|
*/

$method =
    (string) ($_GET['method'] ?? '');

if (
    $method !== 'none' &&
    !payment_method_valid($method)
) {

    $method = '';

}


/*
|--------------------------------------------------------------------------
| TOTAIS POR FORMA
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT

        method,

        COUNT(*) AS payments,

        SUM(total) AS total

    FROM purchase_payments

    WHERE market_id = {$marketId}

    GROUP BY method
");

$totals = [];

foreach ($stmt as $row) {

    $totals[$row['method']] = $row;

}


$stmt = $pdo->query("
    SELECT

        COUNT(DISTINCT person_id) AS payments,

        COALESCE(SUM(total), 0) AS total

    FROM purchases

    WHERE status = 'paid'
      AND market_id = {$marketId}
      AND payment_id IS NULL
");

$withoutMethod =
    $stmt->fetch(PDO::FETCH_ASSOC);


$allPayments =
    (int) $withoutMethod['payments'];

$allTotal =
    (float) $withoutMethod['total'];

foreach ($totals as $row) {

    $allPayments += (int) $row['payments'];

    $allTotal += (float) $row['total'];

}


/*
|--------------------------------------------------------------------------
| CARDS DO FILTRO
|--------------------------------------------------------------------------
*/

$cards = [

    '' => [
        'label' => 'Todas',
        'payments' => $allPayments,
        'total' => $allTotal
    ]

];

foreach (PAYMENT_METHODS as $key => $label) {

    $cards[$key] = [

        'label' => $label,

        'payments' =>
            (int) ($totals[$key]['payments'] ?? 0),

        'total' =>
            (float) ($totals[$key]['total'] ?? 0)

    ];

}

if ((int) $withoutMethod['payments'] > 0) {

    $cards['none'] = [

        'label' => 'Não informada',

        'payments' =>
            (int) $withoutMethod['payments'],

        'total' =>
            (float) $withoutMethod['total']

    ];

}


/*
|--------------------------------------------------------------------------
| QUEM PAGOU
|--------------------------------------------------------------------------
|
| Uma linha por pagamento. Um pagamento pode
| quitar várias compras da mesma pessoa.
|
*/

$payments = [];

if ($method !== 'none') {

    $sql = "
        SELECT

            pp.method,
            pp.amount,
            pp.fee_amount,
            pp.tip_amount,
            pp.total,
            pp.created_at,

            pe.id AS person_id,

            pe.name AS person_name,

            t.name AS team_name,

            (
                SELECT COUNT(*)
                FROM purchases pu
                WHERE pu.payment_id = pp.id
            ) AS purchases

        FROM purchase_payments pp

        INNER JOIN people pe
            ON pe.id = pp.person_id

        INNER JOIN teams t
            ON t.id = pe.team_id

        WHERE pp.market_id = {$marketId}
    ";

    $params = [];

    if ($method !== '') {

        $sql .= " AND pp.method = ? ";

        $params[] = $method;

    }

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $payments =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

}


/*
| Pagas sem forma de pagamento: uma linha por pessoa.
*/

if (
    $method === '' ||
    $method === 'none'
) {

    $stmt = $pdo->query("
        SELECT

            NULL AS method,

            SUM(pu.total) AS amount,

            0 AS fee_amount,

            0 AS tip_amount,

            SUM(pu.total) AS total,

            MAX(pu.paid_at) AS created_at,

            pe.id AS person_id,

            pe.name AS person_name,

            t.name AS team_name,

            COUNT(*) AS purchases

        FROM purchases pu

        INNER JOIN people pe
            ON pe.id = pu.person_id

        INNER JOIN teams t
            ON t.id = pe.team_id

        WHERE pu.status = 'paid'
          AND pu.market_id = {$marketId}
          AND pu.payment_id IS NULL

        GROUP BY
            pe.id,
            pe.name,
            t.name
    ");

    $payments = array_merge(
        $payments,
        $stmt->fetchAll(PDO::FETCH_ASSOC)
    );

}


// Mais recentes primeiro.
usort(
    $payments,
    function ($a, $b) {

        return
            strcmp(
                (string) $b['created_at'],
                (string) $a['created_at']
            );

    }
);


/*
|--------------------------------------------------------------------------
| TOTAIS DA LISTA
|--------------------------------------------------------------------------
*/

$listTotals = [
    'amount' => 0,
    'fee_amount' => 0,
    'tip_amount' => 0,
    'total' => 0
];

foreach ($payments as $payment) {

    foreach ($listTotals as $key => $value) {

        $listTotals[$key] +=
            (float) $payment[$key];

    }

}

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
        Pagamentos | Carmelito's
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .payments-page {

            width:
                min(
                    1000px,
                    calc(100% - 30px)
                );

            margin: 0 auto;

            padding:
                35px 0 60px;
        }


        .back-link {

            display: inline-block;

            margin-bottom: 14px;

            color: #02511F;

            text-decoration: none;

            font-size: 13px;

            font-weight: 800;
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


        /* =====================================================
           FILTRO POR FORMA
        ===================================================== */

        .method-cards {

            display: grid;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(140px, 1fr)
                );

            gap: 12px;

            margin-bottom: 22px;
        }


        .method-card {

            display: block;

            background: white;

            border:
                2px solid #e1e7e3;

            border-radius: 15px;

            padding: 15px;

            text-decoration: none;

            transition:
                border-color 0.15s ease;
        }


        .method-card:hover {

            border-color: #9fc4ad;
        }


        .method-card.is-active {

            border-color: #02511F;

            background: #f1f8f3;
        }


        .method-card span {

            display: block;

            color: #7a857f;

            font-size: 13px;

            margin-bottom: 5px;
        }


        .method-card strong {

            display: block;

            font-size: 19px;

            color: #123d26;

            white-space: nowrap;
        }


        .method-card small {

            display: block;

            margin-top: 4px;

            color: #7a857f;

            font-size: 12px;
        }


        /* =====================================================
           BUSCA
        ===================================================== */

        .payments-search {

            width: 100%;

            box-sizing: border-box;

            margin-bottom: 14px;

            padding: 12px 15px;

            border:
                1px solid #dfe5e1;

            border-radius: 10px;

            font-size: 14px;

            outline: none;

            background: #fff;
        }


        .payments-search:focus {

            border-color: #006b2d;
        }


        /* =====================================================
           TABLE
        ===================================================== */

        .payments-list {

            background: white;

            border:
                1px solid #e1e7e3;

            border-radius: 16px;

            overflow-x: auto;

            box-shadow:
                0 3px 12px
                rgba(16, 54, 30, 0.04);
        }


        .payments-table {

            width: 100%;

            border-collapse: collapse;

            font-size: 14px;
        }


        .payments-table th {

            padding:
                12px 16px;

            border-bottom:
                2px solid #e1e7e3;

            color: #68766e;

            font-size: 11px;

            text-align: left;

            text-transform: uppercase;

            letter-spacing: 0.4px;

            white-space: nowrap;
        }


        .payments-table td {

            padding:
                12px 16px;

            border-bottom:
                1px solid #edf0ee;

            color: #183b28;
        }


        .payments-table tbody tr:last-child td {

            border-bottom: 0;
        }


        .payments-table tfoot td {

            border-top:
                2px solid #e1e7e3;

            border-bottom: 0;

            font-weight: 800;
        }


        .payments-table .number {

            text-align: right;

            white-space: nowrap;

            font-variant-numeric: tabular-nums;
        }


        .payments-table .muted {

            color: #8a948e;

            font-size: 12px;
        }


        .payments-table a {

            color: #02511F;

            font-weight: 800;

            text-decoration: none;
        }


        .payments-table a:hover {

            text-decoration: underline;
        }


        .method-badge {

            display: inline-block;

            padding:
                4px 9px;

            border-radius: 7px;

            background: #E7F6EA;

            color: #02511F;

            font-size: 11px;

            font-weight: 800;

            white-space: nowrap;
        }


        .method-badge.none {

            background: #f0f1f1;

            color: #6c7470;
        }


        .empty-payments {

            padding:
                45px 20px;

            text-align: center;

            color: #708078;
        }

    </style>

</head>


<body>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<main class="payments-page">


    <a
        href="index.php"
        class="back-link"
    >
        ← Voltar para o dashboard
    </a>


    <!-- =====================================================
         TÍTULO
    ====================================================== -->

    <div class="page-heading">

        <h1>
            💳 Pagamentos
        </h1>

        <p>
            Quanto foi pago em cada forma de pagamento
            e quem pagou. Os valores incluem juros e gorjetas.
        </p>

    </div>



    <!-- =====================================================
         FORMAS DE PAGAMENTO
    ====================================================== -->

    <section class="method-cards">

        <?php foreach ($cards as $key => $card): ?>

            <a
                href="payments.php<?= $key !== '' ? '?method=' . $key : '' ?>"
                class="method-card <?= $method === (string) $key ? 'is-active' : '' ?>"
            >

                <span>
                    <?= htmlspecialchars($card['label']) ?>
                </span>

                <strong>
                    <?= money($card['total']) ?>
                </strong>

                <small>
                    <?= $card['payments'] ?>
                    <?= $card['payments'] === 1
                        ? 'pagamento'
                        : 'pagamentos'
                    ?>
                </small>

            </a>

        <?php endforeach; ?>

    </section>



    <!-- =====================================================
         QUEM PAGOU
    ====================================================== -->

    <?php if (count($payments) > 0): ?>

        <input
            type="search"
            id="paymentsSearch"
            class="payments-search"
            placeholder="🔎 Buscar por nome ou equipe..."
            autocomplete="off"
        >

    <?php endif; ?>


    <section class="payments-list">


        <?php if (count($payments) === 0): ?>

            <div class="empty-payments">
                Nenhum pagamento nesta forma ainda.
            </div>

        <?php else: ?>

            <table class="payments-table">

                <thead>

                    <tr>
                        <th>Pessoa</th>
                        <th>Forma</th>
                        <th>Pago em</th>
                        <th class="number">Compras</th>
                        <th class="number">Juros</th>
                        <th class="number">Gorjeta</th>
                        <th class="number">Total pago</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($payments as $payment): ?>

                        <tr
                            class="payment-row"
                            data-search="<?= htmlspecialchars(
                                $payment['person_name'] . ' ' .
                                $payment['team_name']
                            ) ?>"
                        >

                            <td>

                                <a href="person-purchases.php?id=<?= (int) $payment['person_id'] ?>">
                                    <?= htmlspecialchars(
                                        $payment['person_name']
                                    ) ?>
                                </a>

                                <div class="muted">

                                    <?= htmlspecialchars(
                                        $payment['team_name']
                                    ) ?>

                                    ·
                                    <?= (int) $payment['purchases'] ?>
                                    <?= (int) $payment['purchases'] === 1
                                        ? 'compra'
                                        : 'compras'
                                    ?>

                                </div>

                            </td>

                            <td>

                                <?php if ($payment['method'] === null): ?>

                                    <span class="method-badge none">
                                        Não informada
                                    </span>

                                <?php else: ?>

                                    <span class="method-badge">
                                        <?= htmlspecialchars(
                                            PAYMENT_METHODS[$payment['method']]
                                        ) ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= $payment['created_at']
                                    ? date(
                                        'd/m/Y H:i',
                                        strtotime(
                                            $payment['created_at']
                                        )
                                    )
                                    : '—'
                                ?>
                            </td>

                            <td class="number">
                                <?= money(
                                    (float) $payment['amount']
                                ) ?>
                            </td>

                            <td class="number">
                                <?= (float) $payment['fee_amount'] > 0
                                    ? money((float) $payment['fee_amount'])
                                    : '—'
                                ?>
                            </td>

                            <td class="number">
                                <?= (float) $payment['tip_amount'] > 0
                                    ? money((float) $payment['tip_amount'])
                                    : '—'
                                ?>
                            </td>

                            <td class="number">
                                <strong>
                                    <?= money(
                                        (float) $payment['total']
                                    ) ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

                <tfoot>

                    <tr>

                        <td colspan="3">
                            Total ·
                            <?= count($payments) ?>
                            <?= count($payments) === 1
                                ? 'pagamento'
                                : 'pagamentos'
                            ?>
                        </td>

                        <td class="number">
                            <?= money($listTotals['amount']) ?>
                        </td>

                        <td class="number">
                            <?= money($listTotals['fee_amount']) ?>
                        </td>

                        <td class="number">
                            <?= money($listTotals['tip_amount']) ?>
                        </td>

                        <td class="number">
                            <?= money($listTotals['total']) ?>
                        </td>

                    </tr>

                </tfoot>

            </table>

        <?php endif; ?>


    </section>


</main>


<script>

/*
|--------------------------------------------------------------------------
| BUSCA
|--------------------------------------------------------------------------
*/

const paymentsSearch =
    document.getElementById(
        'paymentsSearch'
    );


// Minúsculas e sem acentos: "joao" encontra "João".
const normalizeSearch = text =>
    String(text || '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .trim();


if (paymentsSearch) {

    paymentsSearch.addEventListener(
        'input',
        () => {

            const search =
                normalizeSearch(
                    paymentsSearch.value
                );

            document
                .querySelectorAll('.payment-row')
                .forEach(
                    row => {

                        row.style.display =
                            normalizeSearch(
                                row.dataset.search
                            ).includes(search)
                                ? ''
                                : 'none';

                    }
                );

        }
    );

}

</script>


<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>
