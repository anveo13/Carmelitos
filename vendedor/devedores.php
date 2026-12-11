<?php

require_once __DIR__ . '/../config/auth.php';

require_login();

$marketId = market_id();

require_once __DIR__ . '/../config/security.php';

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
| COMPRAS PENDENTES
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT

        pu.id,
        pu.total,
        pu.created_at,

        pe.id AS person_id,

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

    WHERE pu.status = 'pending'
      AND pu.market_id = {$marketId}
      AND pe.active = 1

    ORDER BY
        pe.name ASC,
        pu.created_at ASC
");


/*
|--------------------------------------------------------------------------
| AGRUPAR POR PESSOA
|--------------------------------------------------------------------------
*/

$debtors = [];

$totalPending = 0;

foreach ($stmt as $row) {

    $personId = (int) $row['person_id'];

    if (!isset($debtors[$personId])) {

        $debtors[$personId] = [

            'id' => $personId,

            'name' => $row['person_name'],

            'team_name' => $row['team_name'],

            'total' => 0,

            'purchases' => []

        ];

    }

    $debtors[$personId]['total'] +=
        (float) $row['total'];

    $debtors[$personId]['purchases'][] = $row;

    $totalPending += (float) $row['total'];

}


$sellerNavActive = 'debts';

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
        Quem deve | Carmelito's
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
            💰 Quem deve
        </h1>

        <p>
            Receba tudo de uma vez ou só uma compra.
            A forma de pagamento é escolhida na hora.
        </p>

    </div>


    <?php if (isset($_GET['paid'])): ?>

        <div class="seller-flash">
            ✅ Pagamento registrado.
        </div>

    <?php endif; ?>


    <!-- =====================================================
         RESUMO
    ====================================================== -->

    <section class="seller-summary">

        <div class="seller-summary-card">

            <span>
                A receber
            </span>

            <strong>
                <?= money($totalPending) ?>
            </strong>

            <small>
                <?= count($debtors) ?>
                <?= count($debtors) === 1
                    ? 'pessoa devendo'
                    : 'pessoas devendo'
                ?>
            </small>

        </div>

    </section>


    <!-- =====================================================
         PESSOAS
    ====================================================== -->

    <?php if (count($debtors) === 0): ?>

        <div class="seller-empty">
            Ninguém está devendo. 🎉
        </div>

    <?php else: ?>

        <input
            type="search"
            id="debtorSearch"
            class="seller-search"
            placeholder="🔎 Buscar por nome ou equipe..."
            autocomplete="off"
        >


        <section class="seller-list">

            <?php foreach ($debtors as $debtor): ?>

                <?php $purchaseCount = count($debtor['purchases']); ?>

                <article
                    class="seller-card debtor-card"
                    data-search="<?= htmlspecialchars(
                        $debtor['name'] . ' ' .
                        $debtor['team_name']
                    ) ?>"
                >

                    <div class="seller-card-main">

                        <div class="seller-card-info">

                            <div class="seller-card-name">
                                <?= htmlspecialchars(
                                    $debtor['name']
                                ) ?>
                            </div>

                            <div class="seller-card-meta">

                                <?= htmlspecialchars(
                                    $debtor['team_name']
                                ) ?>

                                ·
                                <?= $purchaseCount ?>
                                <?= $purchaseCount === 1
                                    ? 'compra pendente'
                                    : 'compras pendentes'
                                ?>

                            </div>

                        </div>

                        <div class="seller-card-side">

                            <span class="seller-card-value">
                                <?= money($debtor['total']) ?>
                            </span>

                        </div>

                    </div>


                    <div class="debtor-actions">

                        <button
                            type="button"
                            class="debtor-button secondary js-toggle-purchases"
                        >
                            Ver compras
                        </button>

                        <button
                            type="button"
                            class="debtor-button js-pay-person"
                            data-person-id="<?= $debtor['id'] ?>"
                            data-person-name="<?= htmlspecialchars($debtor['name']) ?>"
                            data-count="<?= $purchaseCount ?>"
                            data-amount="<?= number_format($debtor['total'], 2, '.', '') ?>"
                        >
                            Receber tudo
                        </button>

                    </div>


                    <div class="debtor-purchases">

                        <?php foreach ($debtor['purchases'] as $purchase): ?>

                            <div class="debtor-purchase">

                                <div class="debtor-purchase-info">

                                    <?= htmlspecialchars(
                                        $purchase['items']
                                            ?: 'Valor lançado sem produtos'
                                    ) ?>

                                    <small>
                                        Compra #<?= (int) $purchase['id'] ?>
                                        ·
                                        <?= date(
                                            'd/m H:i',
                                            strtotime($purchase['created_at'])
                                        ) ?>
                                    </small>

                                </div>

                                <div class="debtor-purchase-side">

                                    <?= money((float) $purchase['total']) ?>

                                    <button
                                        type="button"
                                        class="debtor-purchase-pay js-pay-purchase"
                                        data-purchase-id="<?= (int) $purchase['id'] ?>"
                                        data-person-name="<?= htmlspecialchars($debtor['name']) ?>"
                                        data-amount="<?= number_format((float) $purchase['total'], 2, '.', '') ?>"
                                    >
                                        Receber
                                    </button>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>


</main>


<?php require __DIR__ . '/../admin/includes/payment-modal.php'; ?>


<script>

const csrfToken =
    <?= json_encode(csrf_token()) ?>;


/*
|--------------------------------------------------------------------------
| BUSCA
|--------------------------------------------------------------------------
*/

// Minúsculas e sem acentos: "joao" encontra "João".
const normalizeSearch = text =>
    String(text || '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .trim();


document
    .getElementById('debtorSearch')
    ?.addEventListener(
        'input',
        event => {

            const search =
                normalizeSearch(event.target.value);

            document
                .querySelectorAll('.debtor-card')
                .forEach(card => {

                    card.style.display =
                        normalizeSearch(card.dataset.search)
                            .includes(search)
                            ? ''
                            : 'none';

                });

        }
    );


/*
|--------------------------------------------------------------------------
| VER COMPRAS
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll('.js-toggle-purchases')
    .forEach(button => {

        button.addEventListener(
            'click',
            () => {

                const open =
                    button
                        .closest('.debtor-card')
                        .classList.toggle('is-open');

                button.textContent =
                    open
                        ? 'Ocultar compras'
                        : 'Ver compras';

            }
        );

    });


/*
|--------------------------------------------------------------------------
| REGISTRAR PAGAMENTO
|--------------------------------------------------------------------------
*/

async function sendPayment(url, body) {

    try {

        const response =
            await fetch(
                url,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        csrf_token: csrfToken,
                        ...body
                    })
                }
            );

        const data =
            await response.json();

        if (!response.ok || !data.success) {

            throw new Error(
                data.message ||
                'Não foi possível registrar o pagamento.'
            );

        }

        // Recarrega a lista já sem o que foi pago.
        window.location.href = 'devedores.php?paid=1';

    } catch (error) {

        alert(error.message);

    }

}


/*
|--------------------------------------------------------------------------
| RECEBER TUDO
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll('.js-pay-person')
    .forEach(button => {

        button.addEventListener(
            'click',
            () => {

                const count =
                    Number(button.dataset.count);

                openPaymentModal({

                    person:
                        button.dataset.personName,

                    description:
                        count === 1
                            ? '1 compra pendente'
                            : count + ' compras pendentes',

                    amount:
                        Number(button.dataset.amount),

                    onConfirm: (method, receivedTotal) =>
                        sendPayment(
                            '../api/person-payment.php',
                            {
                                person_id:
                                    Number(button.dataset.personId),
                                payment_method: method,
                                received_total: receivedTotal
                            }
                        )

                });

            }
        );

    });


/*
|--------------------------------------------------------------------------
| RECEBER UMA COMPRA
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll('.js-pay-purchase')
    .forEach(button => {

        button.addEventListener(
            'click',
            () => {

                openPaymentModal({

                    person:
                        button.dataset.personName,

                    description:
                        'Compra #' + button.dataset.purchaseId,

                    amount:
                        Number(button.dataset.amount),

                    onConfirm: (method, receivedTotal) =>
                        sendPayment(
                            '../api/purchase-payment.php',
                            {
                                purchase_id:
                                    Number(button.dataset.purchaseId),
                                payment_method: method,
                                received_total: receivedTotal
                            }
                        )

                });

            }
        );

    });

</script>


</body>

</html>
