<?php

require_once __DIR__ . '/../config/auth.php';

require_owner();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/includes/functions.php';


/*
|--------------------------------------------------------------------------
| PAINEL GERAL DO DONO DA PLATAFORMA
|--------------------------------------------------------------------------
|
| Todas as paróquias, todos os encontros e o mercado atual
| de cada um. Daqui o dono cria clientes novos e entra em
| qualquer encontro.
|
| Esta tela olha a plataforma inteira de propósito: não
| filtra por mercado. Só o dono chega aqui (require_owner).
|
*/


/*
|--------------------------------------------------------------------------
| RECUPERAR MERCADO ARQUIVADO
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !csrf_validate(
            $_POST['csrf_token'] ?? null
        )
    ) {

        http_response_code(403);

        exit('Solicitação inválida.');

    }


    if (($_POST['action'] ?? '') === 'restore') {

        // Volta como encerrado; reabrir é feito dentro do encontro.
        $stmt = $pdo->prepare("
            UPDATE markets
            SET status = 'closed'
            WHERE id = ?
              AND status = 'archived'
            LIMIT 1
        ");

        $stmt->execute([
            (int) ($_POST['market_id'] ?? 0)
        ]);

        header('Location: index.php?done=restored');
        exit;

    }


    /*
    | Tirar de alguém o acesso de dono da plataforma. A conta
    | continua existindo, com os vínculos que tiver nos
    | encontros. Ninguém tira o próprio acesso.
    */

    if (($_POST['action'] ?? '') === 'remove_owner') {

        $stmt = $pdo->prepare("
            UPDATE accounts
            SET is_owner = 0
            WHERE id = ?
              AND id != ?
            LIMIT 1
        ");

        $stmt->execute([
            (int) ($_POST['account_id'] ?? 0),
            (int) auth_account()['id']
        ]);

        header('Location: index.php?done=owner_removed');
        exit;

    }

}


/*
|--------------------------------------------------------------------------
| DONOS DA PLATAFORMA
|--------------------------------------------------------------------------
|
| Quem vê este painel e entra em tudo. Normalmente é uma
| pessoa só.
|
*/

$owners = $pdo->query("
    SELECT
        id,
        name,
        whatsapp,
        username
    FROM accounts
    WHERE is_owner = 1
      AND active = 1
    ORDER BY id
")->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| PARÓQUIAS
|--------------------------------------------------------------------------
*/

$churches = $pdo->query("
    SELECT
        id,
        name,
        city,
        slug,
        plan,
        billing,
        valid_until,
        active
    FROM churches
    ORDER BY
        active DESC,
        name ASC
")->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| ENCONTROS
|--------------------------------------------------------------------------
*/

$gatherings = $pdo->query("
    SELECT
        g.id,
        g.church_id,
        g.name,
        g.slug,
        g.active,

        c.slug AS church_slug
        ,

        c.plan AS church_plan

    FROM gatherings g

    LEFT JOIN churches c
        ON c.id = g.church_id

    ORDER BY
        g.active DESC,
        g.name ASC
")->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| MERCADOS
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
        m.paid,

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

    ORDER BY
        FIELD(m.status, 'open', 'closed', 'archived'),
        m.id DESC
")->fetchAll(PDO::FETCH_ASSOC);


$currentMarket = [];

$marketCount = [];

$archived = [];

$totalSold = 0;

$openMarkets = 0;

foreach ($markets as $market) {

    $gatheringId = (int) $market['gathering_id'];

    $totalSold += (float) $market['sold'];

    if ($market['status'] === 'open') {

        $openMarkets++;

    }

    if ($market['status'] === 'archived') {

        $archived[] = $market;

        continue;

    }

    $marketCount[$gatheringId] =
        ($marketCount[$gatheringId] ?? 0) + 1;

    if (!isset($currentMarket[$gatheringId])) {

        $currentMarket[$gatheringId] = $market;

    }

}


/*
|--------------------------------------------------------------------------
| AGRUPAR ENCONTROS POR PARÓQUIA
|--------------------------------------------------------------------------
*/

$byChurch = [];

$independent = [];

$gatheringNames = [];

foreach ($gatherings as $gathering) {

    $gathering['prefix'] =
        (
            $gathering['church_slug'] !== null
                ? '/' . $gathering['church_slug']
                : ''
        ) .
        '/' . $gathering['slug'];

    $gatheringNames[(int) $gathering['id']] = $gathering;

    if ($gathering['church_id'] === null) {

        $independent[] = $gathering;

    } else {

        $byChurch[(int) $gathering['church_id']][] = $gathering;

    }

}


$statusLabels = [
    'open' => ['🟢 Aberto', ''],
    'closed' => ['🔒 Encerrado', 'muted']
];

$planLabels = [
    'none' => 'Sem plano',
    'parish' => 'Plano paróquia'
];

$billingLabels = [
    'annual' => 'anual',
    'monthly' => 'mensal'
];

$doneMessages = [
    'restored' => '✅ Mercado recuperado. Ele voltou como encerrado.',
    'owner_removed' => '✅ Essa conta não é mais dona da plataforma. Ela continua entrando nos encontros em que tem vínculo.'
];

$doneMessage =
    $doneMessages[$_GET['done'] ?? ''] ?? '';


/*
|--------------------------------------------------------------------------
| LINHA DE UM ENCONTRO
|--------------------------------------------------------------------------
*/

function panel_gathering_row(
    array $gathering,
    ?array $market,
    int $marketCount,
    array $statusLabels
): void {

    ?>

    <div class="panel-gathering">

        <div>

            <div class="panel-gathering-name">

                <?= htmlspecialchars($gathering['name']) ?>

                <?php if (!$gathering['active']): ?>

                    <span class="panel-badge muted">
                        Inativo
                    </span>

                <?php endif; ?>

            </div>

            <div class="panel-card-meta">

                <code><?= htmlspecialchars($gathering['prefix']) ?>/</code>

                <?php if ($market !== null): ?>

                    · mercado
                    "<?= htmlspecialchars($market['name']) ?>"

                    <span class="panel-badge <?= $statusLabels[$market['status']][1] ?>">
                        <?= $statusLabels[$market['status']][0] ?>
                    </span>

                    · vendido <?= money((float) $market['sold']) ?>

                    <?php if (
                        $gathering['church_plan'] !== 'parish' &&
                        !$market['paid']
                    ): ?>

                        <span class="panel-badge warning">
                            ⏳ Aguardando pagamento
                        </span>

                    <?php endif; ?>
                    · a receber <?= money((float) $market['pending']) ?>

                    <?= $marketCount > 1
                        ? '· ' . $marketCount . ' mercados'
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
                    href="<?= htmlspecialchars($gathering['prefix']) ?>/admin/index.php"
                    class="panel-button primary"
                >
                    Entrar
                </a>

            <?php endif; ?>

            <a
                href="gathering.php?id=<?= (int) $gathering['id'] ?>"
                class="panel-button"
            >
                Editar
            </a>

        </div>

    </div>

    <?php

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
        Painel da plataforma | Carmelito's
    </title>

    <link
        rel="icon"
        type="image/png"
        href="../assets/images/logo.png"
    >

    <link
        rel="stylesheet"
        href="painel.css?v=<?= filemtime(__DIR__ . '/painel.css') ?>"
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
                Painel da plataforma
            </h1>

            <p>
                Todas as paróquias e encontros que usam o Carmelito's.
            </p>

        </div>

        <div class="panel-actions">

            <a
                href="church.php"
                class="panel-button primary"
            >
                + Nova paróquia
            </a>

            <a
                href="gathering.php"
                class="panel-button"
            >
                + Encontro independente
            </a>

        </div>

    </div>


    <?php if ($doneMessage !== ''): ?>

        <div class="panel-flash">
            <?= htmlspecialchars($doneMessage) ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         RESUMO
    ====================================================== -->

    <section class="panel-summary">

        <div>
            <span>Paróquias</span>
            <strong><?= count($churches) ?></strong>
        </div>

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

    </section>



    <!-- =====================================================
         PARÓQUIAS
    ====================================================== -->

    <h2 class="panel-section-title">
        Paróquias
    </h2>

    <?php if (count($churches) === 0): ?>

        <div class="panel-empty">
            Nenhuma paróquia cadastrada ainda.
        </div>

    <?php endif; ?>

    <?php foreach ($churches as $church): ?>

        <section class="panel-card <?= $church['active'] ? '' : 'inactive' ?>">

            <div class="panel-card-top">

                <div>

                    <div class="panel-card-name">
                        <?= htmlspecialchars($church['name']) ?>
                    </div>

                    <div class="panel-card-meta">

                        <?= htmlspecialchars($church['city']) ?>

                        · <code>/<?= htmlspecialchars($church['slug']) ?></code>

                        · <?= $planLabels[$church['plan']] ?>

                        <?= $church['billing'] !== null
                            ? '(' . $billingLabels[$church['billing']] . ')'
                            : ''
                        ?>

                        <?php if ($church['valid_until'] !== null): ?>

                            · válido até
                            <?= date('d/m/Y', strtotime($church['valid_until'])) ?>

                            <?php

                            $planBadges = [
                                'warning' => 'Vence em breve',
                                'grace' => 'Vencido (na tolerância)',
                                'expired' => 'Vencido: só consulta'
                            ];

                            $planState =
                                plan_state(
                                    $church['plan'],
                                    $church['valid_until']
                                )['state'];

                            ?>

                            <?php if (isset($planBadges[$planState])): ?>

                                <span class="panel-badge warning">
                                    <?= $planBadges[$planState] ?>
                                </span>

                            <?php endif; ?>

                        <?php endif; ?>

                        <?php if (!$church['active']): ?>

                            <span class="panel-badge muted">
                                Inativa
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

                <div class="panel-actions">

                    <a
                        href="gathering.php?church_id=<?= (int) $church['id'] ?>"
                        class="panel-button"
                    >
                        + Encontro
                    </a>

                    <a
                        href="church.php?id=<?= (int) $church['id'] ?>"
                        class="panel-button"
                    >
                        Editar
                    </a>

                </div>

            </div>


            <div class="panel-gatherings">

                <?php if (empty($byChurch[(int) $church['id']])): ?>

                    <div class="panel-gathering">
                        <span class="panel-card-meta">
                            Nenhum encontro nesta paróquia ainda.
                        </span>
                    </div>

                <?php endif; ?>

                <?php foreach ($byChurch[(int) $church['id']] ?? [] as $gathering): ?>

                    <?php panel_gathering_row(
                        $gathering,
                        $currentMarket[(int) $gathering['id']] ?? null,
                        $marketCount[(int) $gathering['id']] ?? 0,
                        $statusLabels
                    ); ?>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endforeach; ?>



    <!-- =====================================================
         ENCONTROS INDEPENDENTES
    ====================================================== -->

    <h2 class="panel-section-title">
        Encontros independentes
    </h2>

    <?php if (count($independent) === 0): ?>

        <div class="panel-empty">
            Nenhum encontro independente.
        </div>

    <?php else: ?>

        <section class="panel-card">

            <div class="panel-gatherings" style="margin-top: 0; border-top: 0;">

                <?php foreach ($independent as $gathering): ?>

                    <?php panel_gathering_row(
                        $gathering,
                        $currentMarket[(int) $gathering['id']] ?? null,
                        $marketCount[(int) $gathering['id']] ?? 0,
                        $statusLabels
                    ); ?>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         MERCADOS ARQUIVADOS
    ====================================================== -->

    <?php if (count($archived) > 0): ?>

        <h2 class="panel-section-title">
            Mercados arquivados
        </h2>

        <section class="panel-card">

            <?php foreach ($archived as $market): ?>

                <?php $gathering = $gatheringNames[(int) $market['gathering_id']] ?? null; ?>

                <div class="panel-list-row">

                    <div>

                        <strong>
                            <?= htmlspecialchars(
                                ($gathering['name'] ?? '?') . ' · ' . $market['name']
                            ) ?>
                        </strong>

                        <small>
                            Vendido <?= money((float) $market['sold']) ?>
                            · a receber <?= money((float) $market['pending']) ?>
                        </small>

                    </div>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="restore"
                        >

                        <input
                            type="hidden"
                            name="market_id"
                            value="<?= (int) $market['id'] ?>"
                        >

                        <button
                            type="submit"
                            class="panel-button"
                        >
                            ♻️ Recuperar
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         DONOS DA PLATAFORMA
    ====================================================== -->

    <h2 class="panel-section-title">
        Quem é dono da plataforma
    </h2>

    <section class="panel-card">

        <?php if (count($owners) > 1): ?>

            <div class="panel-error">
                ⚠️ Há mais de uma conta com acesso de dono. Todas veem este painel
                e entram em qualquer encontro. Tire o acesso de quem não deveria ter.
            </div>

        <?php endif; ?>

        <?php foreach ($owners as $owner): ?>

            <?php $isMe = (int) $owner['id'] === (int) auth_account()['id']; ?>

            <div class="panel-list-row">

                <div>

                    <strong>
                        <?= htmlspecialchars($owner['name']) ?>
                        <?= $isMe ? '(você)' : '' ?>
                    </strong>

                    <small>
                        <?= $owner['whatsapp']
                            ? '📱 ' . htmlspecialchars(auth_format_whatsapp($owner['whatsapp']))
                            : 'usuário "' . htmlspecialchars((string) $owner['username']) . '"'
                        ?>
                    </small>

                </div>

                <?php if (!$isMe): ?>

                    <form
                        method="POST"
                        onsubmit="return confirm('Tirar o acesso de dono desta conta? Ela continua entrando nos encontros em que tem vínculo.');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="remove_owner"
                        >

                        <input
                            type="hidden"
                            name="account_id"
                            value="<?= (int) $owner['id'] ?>"
                        >

                        <button
                            type="submit"
                            class="panel-button danger"
                        >
                            Tirar acesso de dono
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </section>


</main>


</body>

</html>
