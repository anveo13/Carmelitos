<?php

require_once __DIR__ . '/../config/auth.php';

$currentAccount = require_admin();


/*
|--------------------------------------------------------------------------
| BUSCAR USUÁRIOS
|--------------------------------------------------------------------------
|
| Só os deste encontro: administradores do encontro e
| vendedores do mercado atual. O papel e a situação vêm
| do vínculo (memberships), não da conta.
|
*/

$marketId = market_id();

$gatheringId = (int) $currentAccount['gathering_id'];

$stmt = $pdo->query("
    SELECT
        a.id,
        a.name,
        a.whatsapp,
        a.username,
        a.is_owner,

        CASE
            WHEN ms.role = 'seller' THEN 'seller'
            ELSE 'admin'
        END AS role,

        (ms.active AND a.active) AS active

    FROM memberships ms

    INNER JOIN accounts a
        ON a.id = ms.account_id

    WHERE (ms.role = 'gathering_admin' AND ms.gathering_id = {$gatheringId})
       OR (ms.role = 'seller' AND ms.market_id = {$marketId})

    ORDER BY
        active DESC,
        role ASC,
        a.name ASC
");

$accounts =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| CONTADORES
|--------------------------------------------------------------------------
*/

$counts = [
    'admin' => 0,
    'seller' => 0,
    'inactive' => 0
];

foreach ($accounts as $account) {

    if (!$account['active']) {

        $counts['inactive']++;

    } else {

        $counts[$account['role']]++;

    }

}


$saved =
    isset($_GET['saved']);

// A pessoa já tinha conta na plataforma e só ganhou o acesso aqui.
$savedExisting =
    ($_GET['saved'] ?? '') === 'existing';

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
        Usuários | Carmelito's
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .accounts-page {

            width:
                min(
                    900px,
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
        }


        .new-account-button {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-height: 44px;

            padding:
                0 18px;

            border-radius: 10px;

            background: #02511F;

            color: white;

            text-decoration: none;

            font-size: 14px;

            font-weight: 800;
        }


        .new-account-button:hover {

            background: #036b29;
        }


        .flash-message {

            margin-bottom: 20px;

            padding:
                13px 15px;

            border-radius: 10px;

            background: #E7F6EA;

            color: #02511F;

            font-size: 13px;

            font-weight: 700;
        }


        /* =====================================================
           SUMMARY
        ===================================================== */

        .accounts-summary {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 15px;

            margin-bottom: 22px;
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

            font-size: 24px;

            color: #123d26;
        }


        /* =====================================================
           LIST
        ===================================================== */

        .accounts-list {

            background: white;

            border:
                1px solid #e1e7e3;

            border-radius: 16px;

            overflow: hidden;
        }


        .account-row {

            display: flex;

            align-items: center;

            justify-content:
                space-between;

            gap: 14px;

            padding:
                15px 18px;

            border-bottom:
                1px solid #edf0ee;
        }


        .account-row:last-child {

            border-bottom: 0;
        }


        .account-row.inactive {

            opacity: 0.55;
        }


        .account-info {

            min-width: 0;
        }


        .account-name {

            color: #123d26;

            font-size: 15px;

            font-weight: 800;
        }


        .account-contact {

            margin-top: 4px;

            color: #7a857f;

            font-size: 12px;
        }


        .account-badges {

            display: flex;

            flex-wrap: wrap;

            gap: 6px;

            margin-top: 7px;
        }


        .account-badge {

            padding:
                4px 9px;

            border-radius: 7px;

            background: #E8F0FA;

            color: #23527c;

            font-size: 11px;

            font-weight: 800;
        }


        .account-badge.admin {

            background: #E7F6EA;

            color: #02511F;
        }


        .account-badge.muted {

            background: #f0f1f1;

            color: #6d7771;
        }


        .account-edit {

            flex-shrink: 0;

            padding:
                9px 14px;

            border-radius: 8px;

            background: #eef5f0;

            color: #02511F;

            font-size: 12px;

            font-weight: 800;

            text-decoration: none;
        }


        .account-edit:hover {

            background: #dcecdf;
        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 550px) {

            .new-account-button {

                width: 100%;
            }


            .accounts-summary {

                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<main class="accounts-page">


    <!-- =====================================================
         TÍTULO
    ====================================================== -->

    <div class="page-heading">

        <div>

            <h1>
                👤 Usuários
            </h1>

            <p>
                Quem pode entrar em
                <?= htmlspecialchars(
                    $currentAccount['gathering_name'] . ' · ' .
                    $currentAccount['market_name']
                ) ?>:
                administradores e vendedores.
            </p>

        </div>


        <a
            href="account.php"
            class="new-account-button"
        >
            + Novo usuário
        </a>

    </div>


    <?php if ($saved): ?>

        <div class="flash-message">
            <?= $savedExisting
                ? '✅ Essa pessoa já tinha conta na plataforma: ganhou acesso aqui e entra com a senha que já usa.'
                : '✅ Usuário salvo.'
            ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         RESUMO
    ====================================================== -->

    <section class="accounts-summary">


        <div class="summary-card">

            <span>
                Administradores
            </span>

            <strong>
                <?= $counts['admin'] ?>
            </strong>

        </div>


        <div class="summary-card">

            <span>
                Vendedores
            </span>

            <strong>
                <?= $counts['seller'] ?>
            </strong>

        </div>


        <div class="summary-card">

            <span>
                Inativos
            </span>

            <strong>
                <?= $counts['inactive'] ?>
            </strong>

        </div>


    </section>



    <!-- =====================================================
         USUÁRIOS
    ====================================================== -->

    <section class="accounts-list">


        <?php foreach ($accounts as $account): ?>

            <div
                class="
                    account-row
                    <?= !$account['active']
                        ? 'inactive'
                        : ''
                    ?>
                "
            >

                <div class="account-info">

                    <div class="account-name">
                        <?= htmlspecialchars(
                            $account['name']
                        ) ?>
                    </div>


                    <div class="account-contact">

                        <?php if ($account['whatsapp']): ?>

                            📱
                            <?= htmlspecialchars(
                                auth_format_whatsapp(
                                    $account['whatsapp']
                                )
                            ) ?>

                        <?php else: ?>

                            Sem WhatsApp cadastrado

                        <?php endif; ?>

                        <?php if ($account['username']): ?>

                            · usuário
                            "<?= htmlspecialchars(
                                $account['username']
                            ) ?>"

                        <?php endif; ?>

                    </div>


                    <div class="account-badges">

                        <span
                            class="
                                account-badge
                                <?= htmlspecialchars($account['role']) ?>
                            "
                        >
                            <?= htmlspecialchars(
                                ACCOUNT_ROLES[$account['role']]
                            ) ?>
                        </span>

                        <?php if ((int) $account['id'] === (int) $currentAccount['id']): ?>

                            <span class="account-badge muted">
                                Você
                            </span>

                        <?php endif; ?>

                        <?php if (!$account['active']): ?>

                            <span class="account-badge muted">
                                Inativo
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <a
                    href="account.php?id=<?= (int) $account['id'] ?>"
                    class="account-edit"
                >
                    ✏️ Editar
                </a>

            </div>

        <?php endforeach; ?>


    </section>


</main>


<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>
