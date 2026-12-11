<?php

require_once __DIR__ . '/../config/auth.php';

$currentAccount = require_admin();

require_once __DIR__ . '/../config/security.php';


/*
|--------------------------------------------------------------------------
| MERCADOS DO ENCONTRO
|--------------------------------------------------------------------------
|
| Cada mercado é uma edição do encontro. Aqui o admin
| encerra o atual, cria o próximo (copiando categorias e
| produtos, se quiser) e consulta os anteriores.
|
| Esta tela olha para TODOS os mercados do encontro, então
| não filtra por market_id(): filtra pelo encontro, e todo
| ID vindo do navegador é conferido com ele.
|
*/

$gatheringId = (int) $currentAccount['gathering_id'];

$isOwner = (bool) $currentAccount['is_owner'];

// Mercado arquivado só existe para o dono da plataforma.
$visible =
    $isOwner
        ? ''
        : "AND status <> 'archived'";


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
| BUSCAR UM MERCADO DESTE ENCONTRO
|--------------------------------------------------------------------------
|
| Retorna null se o mercado não existe, é de outro
| encontro ou está arquivado e a conta não é o dono.
|
*/

function market_find(
    PDO $pdo,
    int $marketId,
    int $gatheringId,
    string $visible
): ?array {

    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            status
        FROM markets
        WHERE id = ?
          AND gathering_id = {$gatheringId}
          {$visible}
        LIMIT 1
    ");

    $stmt->execute([
        $marketId
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}


/*
|--------------------------------------------------------------------------
| EXISTE MERCADO ABERTO NO ENCONTRO?
|--------------------------------------------------------------------------
|
| Só pode haver um por vez: é ele que o endereço do
| encontro abre.
|
*/

function market_open_exists(
    PDO $pdo,
    int $gatheringId
): bool {

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM markets
        WHERE gathering_id = {$gatheringId}
          AND status = 'open'
    ");

    return (int) $stmt->fetchColumn() > 0;
}


/*
|--------------------------------------------------------------------------
| AÇÕES
|--------------------------------------------------------------------------
*/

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


    $action =
        (string) ($_POST['action'] ?? '');

    $name =
        trim(
            (string) ($_POST['name'] ?? '')
        );

    $name =
        function_exists('mb_substr')
            ? mb_substr($name, 0, 100)
            : substr($name, 0, 100);

    $market =
        market_find(
            $pdo,
            (int) ($_POST['market_id'] ?? 0),
            $gatheringId,
            $visible
        );

    $done = null;


    /*
    |--------------------------------------------------------------------------
    | VOLTAR AO MERCADO ATUAL
    |--------------------------------------------------------------------------
    */

    if ($action === 'current') {

        unset($_SESSION['view_market_id']);

        header('Location: markets.php');
        exit;

    }


    /*
    |--------------------------------------------------------------------------
    | CRIAR O PRÓXIMO MERCADO
    |--------------------------------------------------------------------------
    */

    if ($action === 'create') {

        $copyFrom =
            market_find(
                $pdo,
                (int) ($_POST['copy_from'] ?? 0),
                $gatheringId,
                $visible
            );

        if (!market_can('create')) {

            $error = 'Você não pode criar mercados neste encontro.';

        } elseif ($name === '') {

            $error = 'Dê um nome para o novo mercado (ex.: 2027).';

        } elseif (plan_expired()) {

            $error = 'O plano da paróquia venceu: não dá para criar mercados. Fale com o Carmelito\'s para renovar.';

        } elseif (market_open_exists($pdo, $gatheringId)) {

            $error = 'Encerre o mercado aberto antes de criar o próximo.';

        } else {

            $pdo->beginTransaction();


            $stmt = $pdo->prepare("
                INSERT INTO markets
                (
                    gathering_id,
                    name,
                    status
                )
                VALUES
                (
                    {$gatheringId},
                    ?,
                    'open'
                )
            ");

            $stmt->execute([
                $name
            ]);

            $newMarketId =
                (int) $pdo->lastInsertId();


            /*
            | Copia categorias, produtos (com estoque zerado) e
            | juros. Pessoas, equipes e vendas nunca são copiadas.
            */

            if ($copyFrom !== null) {

                $fromId = (int) $copyFrom['id'];


                $pdo->exec("
                    INSERT INTO categories
                    (
                        market_id,
                        name,
                        active
                    )
                    SELECT
                        {$newMarketId},
                        name,
                        active
                    FROM categories
                    WHERE market_id = {$fromId}
                ");


                // A categoria nova é a de mesmo nome no mercado novo.
                $pdo->exec("
                    INSERT INTO products
                    (
                        market_id,
                        name,
                        category_id,
                        price,
                        cost_price,
                        stock,
                        active
                    )
                    SELECT
                        {$newMarketId},
                        p.name,
                        nc.id,
                        p.price,
                        p.cost_price,
                        0,
                        p.active
                    FROM products p
                    INNER JOIN categories oc
                        ON oc.id = p.category_id
                    INNER JOIN categories nc
                        ON nc.market_id = {$newMarketId}
                        AND nc.name = oc.name
                    WHERE p.market_id = {$fromId}
                      AND p.deleted_at IS NULL
                ");


                $pdo->exec("
                    INSERT INTO payment_fees
                    (
                        market_id,
                        method,
                        percent
                    )
                    SELECT
                        {$newMarketId},
                        method,
                        percent
                    FROM payment_fees
                    WHERE market_id = {$fromId}
                ");

            }


            $pdo->commit();

            unset($_SESSION['view_market_id']);

            $done = 'created';

        }

    }


    /*
    |--------------------------------------------------------------------------
    | AÇÕES SOBRE UM MERCADO
    |--------------------------------------------------------------------------
    */

    elseif ($market === null) {

        $error = 'Mercado não encontrado.';

    } elseif ($action === 'view') {

        // Passa a olhar este mercado (consulta de um anterior).
        $_SESSION['view_market_id'] = (int) $market['id'];

        header('Location: index.php');
        exit;

    } elseif ($action === 'rename') {

        if (!market_can('rename')) {

            $error = 'Você não pode renomear mercados.';

        } elseif ($name === '') {

            $error = 'Informe o nome do mercado.';

        } else {

            $stmt = $pdo->prepare("
                UPDATE markets
                SET name = ?
                WHERE id = ?
                  AND gathering_id = {$gatheringId}
                LIMIT 1
            ");

            $stmt->execute([
                $name,
                $market['id']
            ]);

            $done = 'renamed';

        }

    } elseif ($action === 'close') {

        if (!market_can('close')) {

            $error = 'Você não pode encerrar mercados.';

        } elseif ($market['status'] !== 'open') {

            $error = 'Este mercado já está encerrado.';

        } else {

            $stmt = $pdo->prepare("
                UPDATE markets
                SET
                    status = 'closed',
                    closed_by = ?,
                    closed_at = NOW()
                WHERE id = ?
                  AND gathering_id = {$gatheringId}
                LIMIT 1
            ");

            $stmt->execute([
                $currentAccount['id'],
                $market['id']
            ]);

            $done = 'closed';

        }

    } elseif ($action === 'reopen') {

        if (!market_can('reopen')) {

            $error = 'Só o administrador da paróquia ou o dono da plataforma reabre um mercado.';

        } elseif (plan_expired()) {

            $error = 'O plano da paróquia venceu: não dá para reabrir mercados. Fale com o Carmelito\'s para renovar.';

        } elseif ($market['status'] !== 'closed') {

            $error = 'Só um mercado encerrado pode ser reaberto.';

        } elseif (market_open_exists($pdo, $gatheringId)) {

            $error = 'Já existe um mercado aberto neste encontro. Encerre-o antes de reabrir outro.';

        } else {

            $stmt = $pdo->prepare("
                UPDATE markets
                SET
                    status = 'open',
                    closed_by = NULL,
                    closed_at = NULL
                WHERE id = ?
                  AND gathering_id = {$gatheringId}
                LIMIT 1
            ");

            $stmt->execute([
                $market['id']
            ]);

            unset($_SESSION['view_market_id']);

            $done = 'reopened';

        }

    } elseif ($action === 'archive') {

        if (!market_can('archive')) {

            $error = 'Só o administrador da paróquia ou o dono da plataforma arquiva um mercado.';

        } elseif ($market['status'] !== 'closed') {

            $error = 'Encerre o mercado antes de arquivar.';

        } else {

            $stmt = $pdo->prepare("
                UPDATE markets
                SET status = 'archived'
                WHERE id = ?
                  AND gathering_id = {$gatheringId}
                LIMIT 1
            ");

            $stmt->execute([
                $market['id']
            ]);

            unset($_SESSION['view_market_id']);

            $done = 'archived';

        }

    } elseif ($action === 'restore') {

        if (!market_can('restore')) {

            $error = 'Só o dono da plataforma recupera um mercado arquivado.';

        } elseif ($market['status'] !== 'archived') {

            $error = 'Este mercado não está arquivado.';

        } else {

            // Volta como encerrado; reabrir é outro passo.
            $stmt = $pdo->prepare("
                UPDATE markets
                SET status = 'closed'
                WHERE id = ?
                  AND gathering_id = {$gatheringId}
                LIMIT 1
            ");

            $stmt->execute([
                $market['id']
            ]);

            $done = 'restored';

        }

    } else {

        $error = 'Ação inválida.';

    }


    if ($done !== null) {

        header('Location: markets.php?done=' . $done);
        exit;

    }

}


/*
|--------------------------------------------------------------------------
| LISTA DE MERCADOS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT

        m.id,
        m.name,
        m.status,
        m.created_at,
        m.closed_at,

        closer.name AS closed_by_name,

        (
            SELECT COUNT(*)
            FROM purchases p
            WHERE p.market_id = m.id
        ) AS purchases,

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
        ) AS pending,

        (
            SELECT COUNT(*)
            FROM products pr
            WHERE pr.market_id = m.id
              AND pr.deleted_at IS NULL
        ) AS products

    FROM markets m

    LEFT JOIN accounts closer
        ON closer.id = m.closed_by

    WHERE m.gathering_id = {$gatheringId}
      " . ($isOwner ? '' : "AND m.status <> 'archived'") . "

    ORDER BY
        FIELD(m.status, 'open', 'closed', 'archived'),
        m.id DESC
");

$markets =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


$hasOpen = false;

foreach ($markets as $market) {

    if ($market['status'] === 'open') {

        $hasOpen = true;

    }

}


$statusLabels = [
    'open' => '🟢 Aberto',
    'closed' => '🔒 Encerrado',
    'archived' => '📦 Arquivado'
];

$doneMessages = [
    'created' => '✅ Mercado criado. É ele que o endereço do encontro abre agora.',
    'renamed' => '✅ Nome alterado.',
    'closed' => '✅ Mercado encerrado. Os vendedores não entram mais; você ainda pode receber o que ficou pendente.',
    'reopened' => '✅ Mercado reaberto.',
    'archived' => '✅ Mercado arquivado. Os dados continuam guardados; o dono da plataforma pode recuperar.',
    'restored' => '✅ Mercado recuperado. Ele voltou como encerrado.'
];

$doneMessage =
    $doneMessages[$_GET['done'] ?? ''] ?? '';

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
        Mercados | Carmelito's
    </title>

    <link
        rel="stylesheet"
        href="admin.css"
    >

    <style>

        /* =====================================================
           PAGE
        ===================================================== */

        .markets-page {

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
           MERCADO
        ===================================================== */

        .market-card {

            margin-bottom: 16px;

            padding: 20px;

            border:
                1px solid #e1e7e3;

            border-radius: 16px;

            background: white;
        }


        .market-card.viewing {

            border:
                2px solid #02511F;
        }


        .market-card.archived {

            opacity: 0.7;
        }


        .market-top {

            display: flex;

            align-items: flex-start;

            justify-content:
                space-between;

            flex-wrap: wrap;

            gap: 10px;
        }


        .market-name {

            color: #123d26;

            font-size: 20px;

            font-weight: 800;
        }


        .market-meta {

            margin-top: 4px;

            color: #7a857f;

            font-size: 12px;
        }


        .market-status {

            padding:
                5px 10px;

            border-radius: 20px;

            background: #E7F6EA;

            color: #087331;

            font-size: 12px;

            font-weight: 800;

            white-space: nowrap;
        }


        .market-status.closed,
        .market-status.archived {

            background: #f0f1f1;

            color: #5d6761;
        }


        .market-numbers {

            display: grid;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(130px, 1fr)
                );

            gap: 10px;

            margin:
                16px 0;
        }


        .market-number {

            padding: 12px;

            border-radius: 12px;

            background: #f6f8f6;
        }


        .market-number span {

            display: block;

            margin-bottom: 4px;

            color: #7a857f;

            font-size: 12px;
        }


        .market-number strong {

            color: #123d26;

            font-size: 16px;

            white-space: nowrap;
        }


        .market-actions {

            display: flex;

            flex-wrap: wrap;

            gap: 8px;
        }


        .market-actions form {

            margin: 0;
        }


        .market-button {

            min-height: 40px;

            padding:
                0 14px;

            border: 0;

            border-radius: 9px;

            background: #eef5f0;

            color: #02511F;

            font-size: 13px;

            font-weight: 800;

            cursor: pointer;
        }


        .market-button:hover {

            background: #dcecdf;
        }


        .market-button.primary {

            background: #02511F;

            color: white;
        }


        .market-button.danger {

            background: #fff0f0;

            color: #a52222;
        }


        .market-rename {

            display: flex;

            gap: 8px;
        }


        .market-rename input,
        .new-market input[type="text"],
        .new-market select {

            height: 40px;

            box-sizing: border-box;

            padding:
                0 12px;

            border:
                1px solid #dce3df;

            border-radius: 9px;

            font-size: 14px;

            outline: none;
        }


        .market-rename input {

            width: 150px;
        }


        /* =====================================================
           NOVO MERCADO
        ===================================================== */

        .new-market {

            margin-bottom: 22px;

            padding: 20px;

            border:
                2px dashed #b9cbbf;

            border-radius: 16px;

            background: #fbfdfb;
        }


        .new-market h2 {

            margin:
                0 0 4px;

            font-size: 18px;

            color: #123d26;
        }


        .new-market p {

            margin:
                0 0 14px;

            color: #708078;

            font-size: 13px;
        }


        .new-market-fields {

            display: flex;

            flex-wrap: wrap;

            align-items: flex-end;

            gap: 12px;
        }


        .new-market label {

            display: block;

            margin-bottom: 6px;

            color: #183b28;

            font-size: 12px;

            font-weight: 800;
        }


        .new-market input[type="text"] {

            width: 200px;
        }

    </style>

</head>


<body>


<?php require_once __DIR__ . '/includes/header.php'; ?>


<main class="markets-page">


    <!-- =====================================================
         TÍTULO
    ====================================================== -->

    <div class="page-heading">

        <h1>
            🗓️ Mercados
        </h1>

        <p>
            Cada mercado é uma edição de
            <?= htmlspecialchars($currentAccount['gathering_name']) ?>.
            Só um fica aberto por vez; os anteriores ficam para consulta.
        </p>

    </div>


    <?php if ($doneMessage !== ''): ?>

        <div class="flash-message">
            <?= htmlspecialchars($doneMessage) ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ''): ?>

        <div class="flash-error">
            ⚠️
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         NOVO MERCADO
    ====================================================== -->

    <?php if (!$hasOpen && market_can('create')): ?>

        <section class="new-market">

            <h2>
                + Criar o próximo mercado
            </h2>

            <p>
                Começa do zero: sem pessoas, equipes nem vendas.
                Você pode trazer as categorias, os produtos (com estoque
                zerado) e os juros de um mercado anterior.
            </p>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="create"
                >

                <div class="new-market-fields">

                    <div>

                        <label for="newMarketName">
                            Nome
                        </label>

                        <input
                            type="text"
                            id="newMarketName"
                            name="name"
                            placeholder="Ex.: 2027"
                            maxlength="100"
                            required
                        >

                    </div>

                    <div>

                        <label for="copyFrom">
                            Copiar produtos de
                        </label>

                        <select
                            id="copyFrom"
                            name="copy_from"
                        >

                            <option value="0">
                                Não copiar (começar vazio)
                            </option>

                            <?php foreach ($markets as $index => $market): ?>

                                <?php if ($market['status'] !== 'archived'): ?>

                                    <option
                                        value="<?= (int) $market['id'] ?>"
                                        <?= $index === 0 ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($market['name']) ?>
                                        (<?= (int) $market['products'] ?> produtos)
                                    </option>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <button
                        type="submit"
                        class="market-button primary"
                    >
                        Criar mercado
                    </button>

                </div>

            </form>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         MERCADOS
    ====================================================== -->

    <?php foreach ($markets as $market): ?>

        <?php

        $viewing =
            (int) $market['id'] === (int) $currentAccount['market_id'];

        ?>

        <section
            class="
                market-card
                <?= $viewing ? 'viewing' : '' ?>
                <?= $market['status'] === 'archived' ? 'archived' : '' ?>
            "
        >

            <div class="market-top">

                <div>

                    <div class="market-name">
                        <?= htmlspecialchars($market['name']) ?>
                    </div>

                    <div class="market-meta">

                        Criado em
                        <?= date('d/m/Y', strtotime($market['created_at'])) ?>

                        <?php if ($market['closed_at']): ?>

                            · encerrado em
                            <?= date('d/m/Y', strtotime($market['closed_at'])) ?>

                            <?= $market['closed_by_name'] !== null
                                ? 'por ' . htmlspecialchars($market['closed_by_name'])
                                : ''
                            ?>

                        <?php endif; ?>

                        <?= $viewing ? '· <strong>você está vendo este</strong>' : '' ?>

                    </div>

                </div>

                <span class="market-status <?= htmlspecialchars($market['status']) ?>">
                    <?= $statusLabels[$market['status']] ?>
                </span>

            </div>


            <div class="market-numbers">

                <div class="market-number">
                    <span>Vendido</span>
                    <strong><?= money((float) $market['sold']) ?></strong>
                </div>

                <div class="market-number">
                    <span>A receber</span>
                    <strong><?= money((float) $market['pending']) ?></strong>
                </div>

                <div class="market-number">
                    <span>Compras</span>
                    <strong><?= (int) $market['purchases'] ?></strong>
                </div>

                <div class="market-number">
                    <span>Produtos</span>
                    <strong><?= (int) $market['products'] ?></strong>
                </div>

            </div>


            <div class="market-actions">

                <?php

                // [ação, texto, classe, confirmação]
                $buttons = [];

                if (!$viewing && $market['status'] !== 'archived') {

                    $buttons[] = ['view', '👁️ Ver este mercado', 'primary', ''];

                }

                if ($market['status'] === 'open' && market_can('close')) {

                    $buttons[] = [
                        'close',
                        '🔒 Encerrar',
                        'danger',
                        'Encerrar o mercado "' . $market['name'] . '"?' . "\n\n" .
                        'Ninguém mais vende nem altera cadastros nele, e os vendedores ' .
                        'perdem o acesso. Você ainda pode receber o que ficou pendente ' .
                        'e ver os relatórios.' .
                        (market_can('reopen')
                            ? ''
                            : "\n\n" . 'Atenção: você não consegue reabrir depois. Só o administrador da paróquia ou o dono da plataforma.')
                    ];

                }

                if ($market['status'] === 'closed' && market_can('reopen') && !$hasOpen) {

                    $buttons[] = ['reopen', '🔓 Reabrir', '', 'Reabrir o mercado "' . $market['name'] . '"?'];

                }

                if ($market['status'] === 'closed' && market_can('archive')) {

                    $buttons[] = [
                        'archive',
                        '📦 Arquivar',
                        'danger',
                        'Arquivar o mercado "' . $market['name'] . '"?' . "\n\n" .
                        'Ele some das listas. Os dados continuam guardados e o dono da plataforma pode recuperar.'
                    ];

                }

                if ($market['status'] === 'archived' && market_can('restore')) {

                    $buttons[] = ['restore', '♻️ Recuperar', '', ''];

                }

                ?>

                <?php foreach ($buttons as [$buttonAction, $buttonLabel, $buttonClass, $buttonConfirm]): ?>

                    <form
                        method="POST"
                        <?= $buttonConfirm !== ''
                            ? 'data-confirm="' . htmlspecialchars($buttonConfirm) . '"'
                            : ''
                        ?>
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="<?= $buttonAction ?>"
                        >

                        <input
                            type="hidden"
                            name="market_id"
                            value="<?= (int) $market['id'] ?>"
                        >

                        <button
                            type="submit"
                            class="market-button <?= $buttonClass ?>"
                        >
                            <?= $buttonLabel ?>
                        </button>

                    </form>

                <?php endforeach; ?>


                <?php if (market_can('rename') && $market['status'] !== 'archived'): ?>

                    <form
                        method="POST"
                        class="market-rename"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="rename"
                        >

                        <input
                            type="hidden"
                            name="market_id"
                            value="<?= (int) $market['id'] ?>"
                        >

                        <input
                            type="text"
                            name="name"
                            value="<?= htmlspecialchars($market['name']) ?>"
                            maxlength="100"
                            aria-label="Nome do mercado"
                            required
                        >

                        <button
                            type="submit"
                            class="market-button"
                        >
                            Renomear
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </section>

    <?php endforeach; ?>


</main>


<script>

/*
|--------------------------------------------------------------------------
| CONFIRMAR ENCERRAR / REABRIR / ARQUIVAR
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll('form[data-confirm]')
    .forEach(form => {

        form.addEventListener(
            'submit',
            event => {

                if (!confirm(form.dataset.confirm)) {

                    event.preventDefault();

                }

            }
        );

    });

</script>


<?php require_once __DIR__ . '/includes/footer.php'; ?>


</body>

</html>
