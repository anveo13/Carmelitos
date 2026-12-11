<?php

require_once __DIR__ . '/../config/auth.php';

[$account, $church] = require_church_admin();

require_once __DIR__ . '/../painel/includes/functions.php';


/*
|--------------------------------------------------------------------------
| PAINEL DA PARÓQUIA
|--------------------------------------------------------------------------
|
| Todos os encontros da paróquia num lugar só, com o
| mercado atual de cada um. Daqui o admin da paróquia
| cria encontros e entra em qualquer um deles.
|
| Tudo aqui é filtrado pela paróquia ($churchId), que vem
| do endereço e já foi conferida com a conta.
|
*/

$churchId = (int) $church['id'];


/*
|--------------------------------------------------------------------------
| ENCONTROS DA PARÓQUIA
|--------------------------------------------------------------------------
*/

$gatherings = $pdo->query("
    SELECT
        id,
        name,
        slug,
        active
    FROM gatherings
    WHERE church_id = {$churchId}
    ORDER BY
        active DESC,
        name ASC
")->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| MERCADOS (sem os arquivados, que só o dono vê)
|--------------------------------------------------------------------------
|
| Já na ordem em que o endereço do encontro escolhe:
| o aberto primeiro, depois o encerrado mais novo.
|
*/

$markets = $pdo->query("
    SELECT

        m.id,
        m.gathering_id,
        m.name,
        m.status,

        (
            SELECT COALESCE(SUM(p.total), 0)
            FROM purchases p
            WHERE p.market_id = m.id
        ) AS sold,

        (
            SELECT COALESCE(SUM(p.total), 0)
            FROM purchases p
            WHERE p.market_id = m.id
              AND p.status = 'pending'
        ) AS pending

    FROM markets m

    INNER JOIN gatherings g
        ON g.id = m.gathering_id

    WHERE g.church_id = {$churchId}
      AND m.status <> 'archived'

    ORDER BY
        FIELD(m.status, 'open', 'closed'),
        m.id DESC
")->fetchAll(PDO::FETCH_ASSOC);


$currentMarket = [];

$marketCount = [];

$totalSold = 0;

$totalPending = 0;

$openMarkets = 0;

foreach ($markets as $market) {

    $gatheringId = (int) $market['gathering_id'];

    $totalSold += (float) $market['sold'];

    $totalPending += (float) $market['pending'];

    if ($market['status'] === 'open') {

        $openMarkets++;

    }

    $marketCount[$gatheringId] =
        ($marketCount[$gatheringId] ?? 0) + 1;

    if (!isset($currentMarket[$gatheringId])) {

        $currentMarket[$gatheringId] = $market;

    }

}


/*
|--------------------------------------------------------------------------
| ADMINISTRADORES DA PARÓQUIA
|--------------------------------------------------------------------------
*/

$churchAdmins =
    panel_admins(
        $pdo,
        'church',
        $churchId
    );


$statusLabels = [
    'open' => ['🟢 Aberto', ''],
    'closed' => ['🔒 Encerrado', 'muted']
];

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
        <?= htmlspecialchars($church['name']) ?> | Carmelito's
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


    <!-- =====================================================
         TÍTULO
    ====================================================== -->

    <div class="panel-heading">

        <div>

            <h1>
                <?= htmlspecialchars($church['name']) ?>
            </h1>

            <p>
                <?= htmlspecialchars($church['city']) ?>
                · todos os encontros da paróquia num lugar só.
            </p>

        </div>

        <div class="panel-actions">

            <a
                href="identidade.php"
                class="panel-button"
            >
                🎨 Aparência
            </a>

            <a
                href="encontro.php"
                class="panel-button primary"
            >
                + Novo encontro
            </a>

        </div>

    </div>


    <!-- =====================================================
         RESUMO
    ====================================================== -->

    <section class="panel-summary">

        <div>
            <span>Encontros</span>
            <strong><?= count($gatherings) ?></strong>
        </div>

        <div>
            <span>Mercados abertos</span>
            <strong><?= $openMarkets ?></strong>
        </div>

        <div>
            <span>Vendido em todos</span>
            <strong><?= money($totalSold) ?></strong>
        </div>

        <div>
            <span>A receber</span>
            <strong><?= money($totalPending) ?></strong>
        </div>

    </section>



    <!-- =====================================================
         ENCONTROS
    ====================================================== -->

    <h2 class="panel-section-title">
        Encontros
    </h2>

    <?php if (count($gatherings) === 0): ?>

        <div class="panel-empty">
            Nenhum encontro ainda. Comece por "+ Novo encontro".
        </div>

    <?php endif; ?>

    <?php foreach ($gatherings as $gathering): ?>

        <?php

        $market =
            $currentMarket[(int) $gathering['id']] ?? null;

        $count =
            $marketCount[(int) $gathering['id']] ?? 0;

        ?>

        <section class="panel-card <?= $gathering['active'] ? '' : 'inactive' ?>">

            <div class="panel-card-top">

                <div>

                    <div class="panel-card-name">

                        <?= htmlspecialchars($gathering['name']) ?>

                        <?php if (!$gathering['active']): ?>

                            <span class="panel-badge muted">
                                Inativo
                            </span>

                        <?php endif; ?>

                    </div>

                    <div class="panel-card-meta">

                        <code>/<?= htmlspecialchars($church['slug'] . '/' . $gathering['slug']) ?>/</code>

                        <?php if ($market !== null): ?>

                            · mercado
                            "<?= htmlspecialchars($market['name']) ?>"

                            <span class="panel-badge <?= $statusLabels[$market['status']][1] ?>">
                                <?= $statusLabels[$market['status']][0] ?>
                            </span>

                            <?= $count > 1
                                ? '· ' . $count . ' mercados'
                                : ''
                            ?>

                        <?php else: ?>

                            · sem mercado

                        <?php endif; ?>

                    </div>

                </div>

                <div class="panel-actions">

                    <?php if ($market !== null && $gathering['active']): ?>

                        <a
                            href="<?= htmlspecialchars($gathering['slug']) ?>/admin/index.php"
                            class="panel-button primary"
                        >
                            Entrar
                        </a>

                        <a
                            href="<?= htmlspecialchars($gathering['slug']) ?>/admin/markets.php"
                            class="panel-button"
                        >
                            Mercados
                        </a>

                    <?php endif; ?>

                    <a
                        href="encontro.php?id=<?= (int) $gathering['id'] ?>"
                        class="panel-button"
                    >
                        Editar
                    </a>

                </div>

            </div>


            <?php if ($market !== null): ?>

                <section
                    class="panel-summary"
                    style="margin: 14px 0 0;"
                >

                    <div>
                        <span>Vendido</span>
                        <strong><?= money((float) $market['sold']) ?></strong>
                    </div>

                    <div>
                        <span>A receber</span>
                        <strong><?= money((float) $market['pending']) ?></strong>
                    </div>

                </section>

            <?php endif; ?>

        </section>

    <?php endforeach; ?>



    <!-- =====================================================
         ADMINISTRADORES DA PARÓQUIA
    ====================================================== -->

    <h2 class="panel-section-title">
        Administradores da paróquia
    </h2>

    <section class="panel-card">

        <p
            class="panel-card-meta"
            style="margin: 0 0 6px;"
        >
            Entram em todos os encontros e podem reabrir e arquivar mercados.
            Para incluir ou tirar alguém desta lista, fale com o Carmelito's.
        </p>

        <?php foreach ($churchAdmins as $admin): ?>

            <div class="panel-list-row">

                <div>

                    <strong>
                        <?= htmlspecialchars($admin['name']) ?>
                        <?= (int) $admin['id'] === (int) $account['id'] ? '(você)' : '' ?>
                    </strong>

                    <small>
                        <?= $admin['whatsapp']
                            ? '📱 ' . htmlspecialchars(auth_format_whatsapp($admin['whatsapp']))
                            : ''
                        ?>
                    </small>

                </div>

            </div>

        <?php endforeach; ?>

    </section>


</main>


</body>

</html>
