<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/payments.php';

$stats = require __DIR__ . '/data.php';


/*
|--------------------------------------------------------------------------
| EQUIPES
|--------------------------------------------------------------------------
|
| Criamos a lista de equipes a partir dos próprios registros.
|
*/

$teams = [];

$allLists = [
    $stats['pagos'],
    $stats['devendo'],
    $stats['nao_utilizados']
];

foreach ($allLists as $list) {

    foreach ($list as $item) {

        if (!empty($item['team_name'])) {

            $teams[$item['team_name']] =
                $item['team_name'];

        }

    }

}

ksort($teams);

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
        Dashboard | Carmelito's
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >


    <style>

        /* =========================================================
           PAGAMENTOS POR FORMA
        ========================================================= */

        .payment-methods {

            margin-bottom: 35px;
        }


        .payment-methods h2 {

            margin-bottom: 12px;

            font-size: 16px;

            color: #123b25;
        }


        .payment-methods-list {

            display: grid;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(140px, 1fr)
                );

            gap: 12px;
        }


        .payment-method-card {

            display: block;

            padding: 15px;

            border:
                1px solid #e6ebe8;

            border-radius: 14px;

            background: #fff;

            text-decoration: none;

            transition:
                transform 0.15s ease,
                box-shadow 0.15s ease;
        }


        .payment-method-card:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 6px 18px
                rgba(0, 0, 0, 0.07);
        }


        .payment-method-card span {

            display: block;

            margin-bottom: 5px;

            color: #7a857f;

            font-size: 13px;
        }


        .payment-method-card strong {

            display: block;

            color: #123b25;

            font-size: 18px;

            white-space: nowrap;
        }


        /* =========================================================
           CONTROLES
        ========================================================= */

        .status-tools {

            display: flex;

            gap: 12px;

            margin-top: 22px;

            flex-wrap: wrap;
        }


        .status-search {

            flex: 1;

            min-width: 220px;

            padding: 12px 15px;

            border:
                1px solid #dfe5e1;

            border-radius: 10px;

            font-size: 14px;

            outline: none;

            background: #fff;
        }


        .status-search:focus {

            border-color: #006b2d;

            box-shadow:
                0 0 0 3px
                rgba(0, 107, 45, 0.08);
        }


        .team-filter {

            min-width: 190px;

            padding: 12px 15px;

            border:
                1px solid #dfe5e1;

            border-radius: 10px;

            font-size: 14px;

            background: #fff;

            color: #173b28;

            outline: none;

            cursor: pointer;
        }


        .team-filter:focus {

            border-color: #006b2d;
        }



        /* =========================================================
           LISTA
        ========================================================= */

        .records-list {

            padding: 22px;

            display: grid;

            grid-template-columns:
                repeat(
                    4,
                    minmax(0, 1fr)
                );

            gap: 16px;
        }


        .record-card {

            display: flex;

            flex-direction: column;

            align-items: flex-start;

            justify-content: space-between;

            min-height: 150px;

            padding: 18px;

            border:
                1px solid #e6ebe8;

            border-radius: 14px;

            background: #fff;

            text-decoration: none;

            color: inherit;

            transition:
                transform 0.15s ease,
                box-shadow 0.15s ease;
        }


        .record-card:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 6px 18px
                rgba(0, 0, 0, 0.07);
        }


        .record-card {
            cursor: pointer;
        }


        .record-card.is-open {
            box-shadow:
                0 8px 24px
                rgba(0, 0, 0, 0.09);
        }


        .record-value {
            font-size: 20px;
        }


        .record-count {
            margin-top: 5px;
            color: #7a857f;
            font-size: 12px;
        }


        .record-details {
            display: none;
            width: 100%;
            margin-top: 15px;
            padding-top: 14px;
            border-top: 1px solid #edf0ee;
        }


        .record-card.is-open .record-details {
            display: block;
        }


        .purchase-detail {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f0f2f1;
        }


        .purchase-detail:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }


        .purchase-detail-info {
            min-width: 0;
        }


        .purchase-detail-number {
            font-weight: 800;
            font-size: 13px;
            color: #4a4033;
        }


        .purchase-detail-date {
            margin-top: 3px;
            color: #9aa49e;
            font-size: 11px;
        }


        .purchase-detail-value {
            flex-shrink: 0;
            font-weight: 800;
            color: #e69c2f;
            font-size: 13px;
        }


        .purchase-detail-link {
            flex-shrink: 0;
            color: #e69c2f;
            font-size: 11px;
            font-weight: 800;
            text-decoration: none;
        }


        .purchase-detail-link:hover {
            color: #b97816;
        }


        .record-info {

            min-width: 0;
        }


        .record-name {

            margin: 0;

            font-size: 16px;

            font-weight: 700;

            color: #123b25;
        }


        .record-team {

            margin-top: 5px;

            color: #718078;

            font-size: 13px;
        }


        .record-date {

            margin-top: 5px;

            color: #9aa49e;

            font-size: 12px;
        }


        .record-right {

            width: 100%;

            margin-top: auto;

            padding-top: 15px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 10px;

            text-align: left;
        }


        .record-value {

            display: block;

            font-size: 17px;

            font-weight: 700;

            color: #123b25;
        }


        .record-status {

            display: inline-block;

            margin-top: 6px;

            padding: 5px 9px;

            border-radius: 20px;

            font-size: 11px;

            font-weight: 600;
        }


        .record-status.paid {

            background: #e5f6eb;

            color: #087331;
        }


        .record-status.debt {

            background: #fff0e7;

            color: #b34b00;
        }


        .record-status.unused {

            background: #f0f1f1;

            color: #6c7470;
        }



        /* =========================================================
           CONTADOR
        ========================================================= */

        .records-header {

            padding: 18px 22px 0;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;
        }


        .records-count {

            color: #7a857f;

            font-size: 13px;
        }



        /* =========================================================
           ESTADO VAZIO
        ========================================================= */

        .empty-state {

            padding: 60px 20px;
        }



        /* =========================================================
           MOBILE
        ========================================================= */

        @media (max-width: 700px) {

            .status-tools {

                flex-direction: column;
            }


            .records-list {

                grid-template-columns:
                    repeat(
                        2,
                        minmax(0, 1fr)
                    );

                padding: 15px;
            }


            .status-search,
            .team-filter {

                width: 100%;

                min-width: 0;
            }


            .record-card {

                padding: 15px;

                align-items:
                    flex-start;
            }


            .record-name {

                font-size: 15px;
            }


            .record-value {

                font-size: 15px;
            }


            .record-team {

                font-size: 12px;
            }

        }



        /* =========================================================
           MODAL DE RESUMO DA COMPRA
        ========================================================= */
        .purchase-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(13, 31, 20, .55);
            backdrop-filter: blur(3px);
        }
        .purchase-modal-backdrop.is-visible { display: flex; }
        .purchase-modal {
            position: relative;
            width: min(100%, 440px);
            box-sizing: border-box;
            padding: 26px;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 22px 70px rgba(0, 0, 0, .22);
            animation: purchaseModalIn .18s ease-out;
        }
        @keyframes purchaseModalIn {
            from { opacity: 0; transform: translateY(8px) scale(.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .purchase-modal-close {
            position: absolute;
            top: 12px;
            right: 12px;
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 10px;
            background: #f1f5f2;
            color: #405247;
            font-size: 24px;
            cursor: pointer;
        }
        .purchase-modal-close:hover { background: #e4ece6; }
        .purchase-modal-eyebrow {
            margin: 0 40px 7px 0;
            color: #7a857f;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .purchase-modal h2 {
            margin: 0 36px 20px 0;
            color: #123d26;
            font-size: 23px;
        }
        .purchase-modal-person {
            margin-bottom: 18px;
            padding: 14px;
            border-radius: 12px;
            background: #f6f8f6;
        }
        .purchase-modal-person strong { display: block; color: #123d26; font-size: 15px; }
        .purchase-modal-person span { display: block; margin-top: 4px; color: #77837b; font-size: 12px; }
        .purchase-modal-data {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 20px;
        }
        .purchase-modal-data > div { padding: 12px; border: 1px solid #e7ece8; border-radius: 11px; }
        .purchase-modal-data small { display: block; margin-bottom: 5px; color: #7a857f; font-size: 11px; }
        .purchase-modal-data strong { color: #183b28; font-size: 14px; }
        .purchase-modal-total {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
            padding-top: 16px;
            border-top: 1px solid #edf0ee;
        }
        .purchase-modal-total span { color: #68736d; font-size: 13px; }
        .purchase-modal-total strong { color: #02511F; font-size: 24px; }
        
.purchase-modal-items {
            margin: 0 0 20px;
            padding: 14px;
            border: 1px solid #e7ece8;
            border-radius: 12px;
            background: #fbfcfb;
        }
        .purchase-modal-items h3 {
            margin: 0 0 10px;
            color: #183b28;
            font-size: 14px;
        }
        .purchase-modal-items-list {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        .purchase-modal-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 9px;
            border-bottom: 1px solid #edf0ee;
            font-size: 12px;
        }
        .purchase-modal-item:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }
        .purchase-modal-item-name {
            color: #183b28;
            font-weight: 700;
        }
        .purchase-modal-item-meta {
            display: block;
            margin-top: 3px;
            color: #77837b;
            font-size: 11px;
        }
        .purchase-modal-item-price {
            color: #183b28;
            font-weight: 800;
            white-space: nowrap;
        }
        .purchase-modal-items-message {
            margin: 0;
            color: #77837b;
            font-size: 12px;
        }

.purchase-modal-delete {
    border: 0;
    border-radius: 10px;
    padding: 12px 14px;
    background: #fff0f0;
    color: #a52222;
    font-weight: 800;
    cursor: pointer;
}

.purchase-modal-delete:hover {
    background: #ffe0e0;
}

.purchase-modal-actions { display: flex; gap: 10px; }
        .purchase-modal-actions button,
        .purchase-modal-actions a {
            display: inline-flex;
            flex: 1;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            box-sizing: border-box;
            padding: 10px 14px;
            border: 0;
            border-radius: 10px;
            font: inherit;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }
        .purchase-modal-cancel { background: #eef2ef; color: #526158; }
        .purchase-modal-full { background: #02511F; color: #fff; }
        .purchase-modal-full:hover { background: #036b29; }
        button.purchase-detail-link { border: 0; cursor: pointer; font-family: inherit; background: transparent; }
        @media (max-width: 480px) {
            .purchase-modal { padding: 22px 18px; }
            .purchase-modal-actions { flex-direction: column-reverse; }
        }

    </style>

</head>


<body>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<main class="dashboard">


    <!-- =========================================================
         TÍTULO
    ========================================================== -->

    <div class="welcome">

        <div>

            <h1>
                Dashboard
            </h1>

            <p>
                Controle das compras e pagamentos.
            </p>

        </div>


        <a
            href="report.php"
            class="report-button"
        >
            📄 Gerar relatório
        </a>

    </div>



    <!-- =========================================================
         CARDS
    ========================================================== -->

    <section class="stats">


        <!-- VALOR PAGO -->

        <div class="stat-card">

            <div class="stat-icon paid">
                💰
            </div>

            <div>

                <span>
                    Valor Pago
                </span>

                <strong>

                    R$

                    <?= number_format(
                        $stats['valor_pago'],
                        2,
                        ',',
                        '.'
                    ) ?>

                </strong>

            </div>

        </div>



        <!-- VALOR PENDENTE -->

        <div class="stat-card">

            <div class="stat-icon pending">
                ⏳
            </div>

            <div>

                <span>
                    Valor Pendente
                </span>

                <strong>

                    R$

                    <?= number_format(
                        $stats['valor_pendente'],
                        2,
                        ',',
                        '.'
                    ) ?>

                </strong>

            </div>

        </div>



        <!-- PESSOAS -->

        <div class="stat-card">

            <div class="stat-icon people">
                👥
            </div>

            <div>

                <span>
                    Pessoas
                </span>

                <strong>
                    <?= $stats['total_pessoas'] ?>
                </strong>

            </div>

        </div>



        <!-- COMPRAS -->

        <div class="stat-card">

            <div class="stat-icon purchases">
                🛒
            </div>

            <div>

                <span>
                    Compras
                </span>

                <strong>
                    <?= $stats['total_compras'] ?>
                </strong>

            </div>

        </div>


    </section>



    <!-- =========================================================
         PAGAMENTOS POR FORMA
    ========================================================== -->

    <section class="payment-methods">

        <h2>
            Pago em cada forma de pagamento
        </h2>

        <div class="payment-methods-list">

            <?php foreach (PAYMENT_METHODS as $method => $label): ?>

                <a
                    href="payments.php?method=<?= $method ?>"
                    class="payment-method-card"
                    title="Ver quem pagou"
                >

                    <span>
                        <?= htmlspecialchars($label) ?>
                    </span>

                    <strong>

                        R$

                        <?= number_format(
                            (float) (
                                $stats['pagamentos_por_forma'][$method]
                                ?? 0
                            ),
                            2,
                            ',',
                            '.'
                        ) ?>

                    </strong>

                </a>

            <?php endforeach; ?>


            <?php if ($stats['pago_sem_forma'] > 0): ?>

                <a
                    href="payments.php?method=none"
                    class="payment-method-card"
                    title="Ver quem pagou"
                >

                    <span>
                        Não informada
                    </span>

                    <strong>

                        R$

                        <?= number_format(
                            $stats['pago_sem_forma'],
                            2,
                            ',',
                            '.'
                        ) ?>

                    </strong>

                </a>

            <?php endif; ?>

        </div>

    </section>



    <!-- =========================================================
         SITUAÇÃO
    ========================================================== -->

    <section class="status-section">


        <h2>
            Situação
        </h2>



        <!-- =====================================================
             ABAS
        ====================================================== -->

        <div class="status-tabs">


            <button
                class="status-tab active"
                data-status="paid"
            >
                ✅ Pago
            </button>


            <button
                class="status-tab"
                data-status="debt"
            >
                ⚠️ Devendo
            </button>


            <button
                class="status-tab"
                data-status="unused"
            >
                🚫 Não utilizado
            </button>


        </div>



        <!-- =====================================================
             BUSCA / EQUIPE
        ====================================================== -->

        <div class="status-tools">


            <input
                type="search"
                id="searchInput"
                class="status-search"
                placeholder="🔎 Buscar por nome..."
                autocomplete="off"
            >


            <select
                id="teamFilter"
                class="team-filter"
            >

                <option value="">
                    Todas as equipes
                </option>


                <?php foreach ($teams as $team): ?>

                    <option
                        value="<?= htmlspecialchars($team) ?>"
                    >

                        <?= htmlspecialchars($team) ?>

                    </option>

                <?php endforeach; ?>


            </select>


        </div>



        <!-- =====================================================
             CABEÇALHO DA LISTA
        ====================================================== -->

        <div class="records-header">

            <span>
                Registros
            </span>


            <span
                class="records-count"
                id="recordsCount"
            >
                0 registros
            </span>

        </div>



        <!-- =====================================================
             CONTEÚDO
        ====================================================== -->

        <div
            class="status-content"
            id="statusContent"
        >

        </div>


    </section>


</main>



<script>

/*
|--------------------------------------------------------------------------
| DADOS DO PHP
|--------------------------------------------------------------------------
|
| Transformamos os arrays PHP em objetos JavaScript.
|
*/

const records = {

    paid:

        <?= json_encode(
            $stats['pagos'],
            JSON_UNESCAPED_UNICODE
        ) ?>,


    debt:

        <?= json_encode(
            $stats['devendo'],
            JSON_UNESCAPED_UNICODE
        ) ?>,


    unused:

        <?= json_encode(
            $stats['nao_utilizados'],
            JSON_UNESCAPED_UNICODE
        ) ?>

};



/*
|--------------------------------------------------------------------------
| ELEMENTOS
|--------------------------------------------------------------------------
*/

const tabs =
    document.querySelectorAll(
        '.status-tab'
    );


const content =
    document.getElementById(
        'statusContent'
    );


const searchInput =
    document.getElementById(
        'searchInput'
    );


const teamFilter =
    document.getElementById(
        'teamFilter'
    );


const recordsCount =
    document.getElementById(
        'recordsCount'
    );



/*
|--------------------------------------------------------------------------
| ESTADO ATUAL
|--------------------------------------------------------------------------
*/

let currentStatus =
    'paid';



/*
|--------------------------------------------------------------------------
| FORMATAR MOEDA
|--------------------------------------------------------------------------
*/

function formatMoney(value) {

    return Number(value || 0)
        .toLocaleString(
            'pt-BR',
            {
                style: 'currency',
                currency: 'BRL'
            }
        );

}



/*
|--------------------------------------------------------------------------
| FORMATAR DATA
|--------------------------------------------------------------------------
*/

function formatDate(date) {

    if (!date) {

        return '';

    }


    const parsed =
        new Date(
            date.replace(
                ' ',
                'T'
            )
        );


    if (isNaN(parsed)) {

        return date;

    }


    // Data e horário da venda: 15/08/2026 14:30
    return parsed.toLocaleDateString(
        'pt-BR'
    ) + ' ' + parsed.toLocaleTimeString(
        'pt-BR',
        {
            hour: '2-digit',
            minute: '2-digit'
        }
    );

}



/*
|--------------------------------------------------------------------------
| NOME DO STATUS
|--------------------------------------------------------------------------
*/

function getStatusLabel(status) {

    const labels = {

        paid:
            'Pago',

        debt:
            'Devendo',

        unused:
            'Não utilizado'

    };


    return labels[status] || '';

}



/*
|--------------------------------------------------------------------------
| LINK DO REGISTRO
|--------------------------------------------------------------------------
*/

function getRecordLink(item) {

    /*
    |----------------------------------------------------------
    | PAGO / DEVENDO
    |----------------------------------------------------------
    |
    | Agora o ID recebido é o ID da compra.
    |
    */

    if (
        (
            currentStatus === 'paid' ||
            currentStatus === 'debt'
        )
        &&
        item.id
    ) {

        return `purchase-view.php?id=${item.id}`;

    }


    /*
    |----------------------------------------------------------
    | NÃO UTILIZADO
    |----------------------------------------------------------
    |
    | Nesse caso o ID continua sendo o ID da pessoa.
    |
    */

    if (
        currentStatus === 'unused' &&
        item.id
    ) {

        return `person.php?id=${item.id}`;

    }


    return '#';

}



/*
|--------------------------------------------------------------------------
| RENDERIZAR
|--------------------------------------------------------------------------
*/

function renderRecords() {


    let list =
        records[currentStatus] || [];


    // Minúsculas e sem acentos: "joao" encontra "João".
    const normalizeSearch = text =>
        String(text || '')
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '')
            .toLowerCase()
            .trim();


    const search =
        normalizeSearch(
            searchInput.value
        );


    const team =
        teamFilter.value;


    /*
    |--------------------------------------------------------------------------
    | FILTROS
    |--------------------------------------------------------------------------
    */

    list = list.filter(
        item => {

            const name =
                normalizeSearch(
                    item.name
                );


            const itemTeam =
                String(
                    item.team_name || ''
                );


            const matchesName =
                !search ||
                name.includes(search);


            const matchesTeam =
                !team ||
                itemTeam === team;


            return (
                matchesName &&
                matchesTeam
            );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | AGRUPAR POR PESSOA
    |--------------------------------------------------------------------------
    |
    | Em vez de mostrar cada compra separadamente, agrupamos todas as
    | compras da mesma pessoa em um único card.
    |
    */

    const grouped = {};


    list.forEach(
        item => {

            /*
            | Pessoa + equipe formam a chave do agrupamento.
            */

            const key =
                `${item.person_id ?? item.id}::${item.team_name || ''}`;


            if (!grouped[key]) {

                grouped[key] = {

                    id:
                        item.person_id ?? item.id,

                    name:
                        item.name || '',

                    team_name:
                        item.team_name || 'Sem equipe',

                    total: 0,

                    count: 0,

                    purchases: []

                };

            }


            const value =
                Number(item.total || 0);


            /*
            | "Não utilizado" não possui compras.
            */

            if (currentStatus !== 'unused') {

                grouped[key].total += value;

                grouped[key].count++;

                grouped[key].purchases.push(item);

            }

        }
    );


    const groupedList =
        Object.values(grouped);


    /*
    |--------------------------------------------------------------------------
    | ORDENAÇÃO
    |--------------------------------------------------------------------------
    |
    | Pessoas com maior valor primeiro.
    |
    */

    groupedList.sort(
        (a, b) =>
            b.total - a.total
    );


    /*
    |--------------------------------------------------------------------------
    | CONTADOR
    |--------------------------------------------------------------------------
    */

    recordsCount.textContent =

        `${groupedList.length} ${
            groupedList.length === 1
                ? 'pessoa'
                : 'pessoas'
        }`;


    /*
    |--------------------------------------------------------------------------
    | NENHUM REGISTRO
    |--------------------------------------------------------------------------
    */

    if (groupedList.length === 0) {

        content.innerHTML = `

            <div class="empty-state">

                <div class="empty-icon">
                    📋
                </div>


                <h3>
                    Nenhum registro
                </h3>


                <p>
                    Nenhum registro encontrado
                    para este filtro.
                </p>

            </div>

        `;


        return;

    }


    /*
    |--------------------------------------------------------------------------
    | CARDS
    |--------------------------------------------------------------------------
    */

    const listHTML =

        groupedList.map(
            person => {

                const purchasesHTML =

                    person.purchases
                        .sort(
                            (a, b) =>
                                new Date(
                                    b.created_at || b.paid_at || 0
                                ) -
                                new Date(
                                    a.created_at || a.paid_at || 0
                                )
                        )
                        .map(
                            purchase => {

                                const purchaseDate =
                                    purchase.paid_at ||
                                    purchase.created_at ||
                                    '';


                                return `

                                    <div class="purchase-detail">

                                        <div class="purchase-detail-info">

                                            <div class="purchase-detail-number">

                                                Compra #${Number(
                                                    purchase.id || 0
                                                )}

                                            </div>


                                            ${
                                                purchaseDate
                                                    ? `
                                                        <div class="purchase-detail-date">

                                                            📅
                                                            ${formatDate(
                                                                purchaseDate
                                                            )}

                                                        </div>
                                                      `
                                                    : ''
                                            }

                                        </div>


                                        <span class="purchase-detail-value">

                                            ${formatMoney(
                                                purchase.total
                                            )}

                                        </span>


                                        <button
                                            type="button"
                                            class="purchase-detail-link js-open-purchase-modal"
                                            data-purchase-id="${Number(purchase.id || 0)}"
                                            data-person-name="${escapeHTML(person.name)}"
                                            data-team-name="${escapeHTML(person.team_name)}"
                                            data-purchase-date="${escapeHTML(formatDate(purchase.created_at || purchase.paid_at || ''))}"
                                            data-purchase-status="${escapeHTML(getStatusLabel(currentStatus))}"
                                            data-purchase-total="${escapeHTML(Number(purchase.total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2}))}"
                                        >
                                            Ver
                                        </button>

                                    </div>

                                `;

                            }
                        )
                        .join('');


                const isUnused =
                    currentStatus === 'unused';


                return `

                    <div
                        class="record-card"
                        data-person-id="${Number(
                            person.id || 0
                        )}"
                    >

                        <div
                            class="record-info"
                            style="width: 100%;"
                        >

                            <h3 class="record-name">

                                ${escapeHTML(
                                    person.name
                                )}

                            </h3>


                            <div class="record-team">

                                👥

                                ${escapeHTML(
                                    person.team_name
                                )}

                            </div>


                            ${
                                isUnused
                                    ? `
                                        <div class="record-count">

                                            Ainda não realizou nenhuma compra

                                        </div>
                                      `
                                    : `
                                        <div class="record-count">

                                            ${person.count}
                                            ${
                                                person.count === 1
                                                    ? 'compra'
                                                    : 'compras'
                                            }

                                        </div>
                                      `
                            }

                        </div>


                        <div
                            class="record-right"
                            style="width: 100%;"
                        >

                            ${
                                !isUnused
                                    ? `
                                        <span class="record-value">

                                            ${formatMoney(
                                                person.total
                                            )}

                                        </span>
                                      `
                                    : ''
                            }


                            <span
                                class="
                                    record-status
                                    ${currentStatus}
                                "
                            >

                                ${getStatusLabel(
                                    currentStatus
                                )}

                            </span>

                        </div>


                        ${
                            !isUnused
                                ? `
                                    <div class="record-details">

                                        ${purchasesHTML}

                                    </div>
                                  `
                                : ''
                        }

                    </div>

                `;

            }
        )
        .join('');


    content.innerHTML = `

        <div class="records-list">

            ${listHTML}

        </div>

    `;


    /*
    |--------------------------------------------------------------------------
    | ABRIR / FECHAR DETALHES
    |--------------------------------------------------------------------------
    */

    content
        .querySelectorAll('.record-card')
        .forEach(
            card => {

                card.addEventListener(
                    'click',
                    event => {

                        if (
                            event.target.closest(
                                '.purchase-detail-link'
                            )
                        ) {

                            return;

                        }


                        card.classList.toggle(
                            'is-open'
                        );

                    }
                );

            }
        );

}



/*
|--------------------------------------------------------------------------
| SEGURANÇA
|--------------------------------------------------------------------------
|
| Evita colocar nomes vindos do banco diretamente
| como HTML.
|
*/

function escapeHTML(value) {

    return String(
        value ?? ''
    )

        .replace(
            /&/g,
            '&amp;'
        )

        .replace(
            /</g,
            '&lt;'
        )

        .replace(
            />/g,
            '&gt;'
        )

        .replace(
            /"/g,
            '&quot;'
        )

        .replace(
            /'/g,
            '&#039;'
        );

}



/*
|--------------------------------------------------------------------------
| CLICAR NAS ABAS
|--------------------------------------------------------------------------
*/

tabs.forEach(
    tab => {

        tab.addEventListener(
            'click',
            () => {


                tabs.forEach(
                    item => {

                        item.classList.remove(
                            'active'
                        );

                    }
                );


                tab.classList.add(
                    'active'
                );


                currentStatus =
                    tab.dataset.status;


                renderRecords();

            }
        );

    }
);



/*
|--------------------------------------------------------------------------
| BUSCA
|--------------------------------------------------------------------------
*/

searchInput.addEventListener(
    'input',
    renderRecords
);



/*
|--------------------------------------------------------------------------
| EQUIPE
|--------------------------------------------------------------------------
*/

teamFilter.addEventListener(
    'change',
    renderRecords
);



/*
|--------------------------------------------------------------------------
| PRIMEIRO CARREGAMENTO
|--------------------------------------------------------------------------
*/

renderRecords();

</script>




<div class="purchase-modal-backdrop" id="purchase-modal-backdrop" aria-hidden="true">
    <section class="purchase-modal" role="dialog" aria-modal="true" aria-labelledby="purchase-modal-title">
        <button type="button" class="purchase-modal-close" id="purchase-modal-close" aria-label="Fechar janela">&times;</button>
        <p class="purchase-modal-eyebrow">Resumo da compra</p>
        <h2 id="purchase-modal-title">Compra #<span id="modal-purchase-id"></span></h2>
        <div class="purchase-modal-person">
            <strong id="modal-person-name"></strong>
            <span id="modal-team-name"></span>
        </div>
        <div class="purchase-modal-data">
            <div><small>Data da compra</small><strong id="modal-purchase-date"></strong></div>
            <div><small>Situação</small><strong id="modal-purchase-status"></strong></div>
        </div>
        <section class="purchase-modal-items" aria-labelledby="modal-items-title">
            <h3 id="modal-items-title">🛒 Itens comprados</h3>
            <div class="purchase-modal-items-list" id="modal-purchase-items-list">
                <p class="purchase-modal-items-message">Carregando itens...</p>
            </div>
        </section>
        <div class="purchase-modal-total">
            <span>Valor da compra</span>
            <strong>R$ <span id="modal-purchase-total"></span></strong>
        </div>
        <div class="purchase-modal-actions">
            <button type="button" class="purchase-modal-cancel" id="purchase-modal-cancel">Fechar</button>
            <a href="#" class="purchase-modal-full" id="purchase-modal-full">Ver compra completa →</a>
            <form method="POST" id="purchase-modal-delete-form" action="">
                <input type="hidden" name="action" value="delete_purchase">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="purchase-modal-delete">🗑️ Excluir</button>
            </form>
        </div>
    </section>
</div>

<script>
(function () {
    const backdrop = document.getElementById('purchase-modal-backdrop');
    if (!backdrop) return;

    const closeButton = document.getElementById('purchase-modal-close');
    const cancelButton = document.getElementById('purchase-modal-cancel');
    const fullLink = document.getElementById('purchase-modal-full');
    const deleteForm = document.getElementById('purchase-modal-delete-form');
    const itemsList = document.getElementById('modal-purchase-items-list');
    let previousFocus = null;

    function formatItemMoney(value) {
        return Number(value || 0).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    async function loadPurchaseItems(purchaseId) {
        itemsList.innerHTML = '<p class="purchase-modal-items-message">Carregando itens...</p>';
        try {
            const response = await fetch('purchase-items.php?id=' + encodeURIComponent(purchaseId), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Não foi possível carregar os itens.');
            }
            if (!Array.isArray(data.items) || data.items.length === 0) {
                itemsList.innerHTML = '<p class="purchase-modal-items-message">Nenhum item encontrado nesta compra.</p>';
                return;
            }
            itemsList.innerHTML = data.items.map(item => `
                <div class="purchase-modal-item">
                    <div>
                        <span class="purchase-modal-item-name">${escapeModalHTML(item.product_name)}</span>
                        <span class="purchase-modal-item-meta">${Number(item.quantity)} × R$ ${formatItemMoney(item.unit_price)}${item.category_name ? ' · ' + escapeModalHTML(item.category_name) : ''}</span>
                    </div>
                    <span class="purchase-modal-item-price">R$ ${formatItemMoney(item.subtotal)}</span>
                </div>
            `).join('');
        } catch (error) {
            itemsList.innerHTML = '<p class="purchase-modal-items-message">Erro ao carregar os itens. Use “Ver compra completa” para consultar os detalhes.</p>';
        }
    }

    function escapeModalHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[char]);
    }

    function closePurchaseModal() {
        backdrop.classList.remove('is-visible');
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (previousFocus) previousFocus.focus();
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('.js-open-purchase-modal');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        previousFocus = button;

        document.getElementById('modal-purchase-id').textContent = button.dataset.purchaseId || '';
        document.getElementById('modal-person-name').textContent = button.dataset.personName || '';
        document.getElementById('modal-team-name').textContent = 'Equipe: ' + (button.dataset.teamName || 'Não informada');
        document.getElementById('modal-purchase-date').textContent = button.dataset.purchaseDate || '—';
        document.getElementById('modal-purchase-status').textContent = button.dataset.purchaseStatus || '—';
        document.getElementById('modal-purchase-total').textContent = button.dataset.purchaseTotal || '0,00';
        fullLink.href = 'purchase-view.php?id=' + encodeURIComponent(button.dataset.purchaseId || '');
        deleteForm.action = 'purchase-view.php?id=' + encodeURIComponent(button.dataset.purchaseId || '');
        loadPurchaseItems(button.dataset.purchaseId || '');

        backdrop.classList.add('is-visible');
        backdrop.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        closeButton.focus();
    });

    deleteForm.addEventListener('submit', event => {
        const confirmed = confirm(
            'Tem certeza que deseja excluir esta compra?\\n\\n' +
            'A compra e todos os produtos associados serão removidos definitivamente. ' +
            'Esta ação não pode ser desfeita.'
        );
        if (!confirmed) event.preventDefault();
    });

    closeButton.addEventListener('click', closePurchaseModal);
    cancelButton.addEventListener('click', closePurchaseModal);
    backdrop.addEventListener('click', event => {
        if (event.target === backdrop) closePurchaseModal();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && backdrop.classList.contains('is-visible')) {
            closePurchaseModal();
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>