<?php

require_once __DIR__ . '/../config/auth.php';

$owner = require_owner();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../config/invites.php';

require_once __DIR__ . '/includes/functions.php';


/*
|--------------------------------------------------------------------------
| CONTAS DA PLATAFORMA
|--------------------------------------------------------------------------
|
| Todas as contas, de todos os encontros. Só o dono chega
| aqui. Serve para:
|
| - gerar o link de senha nova para qualquer conta (inclusive
|   as que participam de mais de um encontro, que o admin de
|   um encontro só não pode redefinir);
| - desativar uma conta na plataforma inteira;
| - apagar conta que não tem vínculo nem histórico.
|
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


    $action =
        (string) ($_POST['action'] ?? '');

    $accountId =
        (int) ($_POST['account_id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            is_owner
        FROM accounts
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $accountId
    ]);

    $target =
        $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $isSelf =
        $target !== null &&
        (int) $target['id'] === (int) $owner['id'];

    $done = 'not_found';


    if ($target !== null && $action === 'reset_link') {

        invite_flash(
            invite_create_reset(
                $pdo,
                (int) $target['id']
            ),
            'Link para ' . $target['name'] . ' criar uma senha nova',
            'Olá! Aqui está o link para você criar uma senha nova no Carmelito\'s (vale por ' .
            RESET_VALID_HOURS . ' horas, uma vez só):'
        );

        $done = 'reset';

    }


    // Ninguém desativa nem apaga a própria conta.
    if ($target !== null && !$isSelf && $action === 'toggle') {

        $stmt = $pdo->prepare("
            UPDATE accounts
            SET active = 1 - active
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $target['id']
        ]);

        $done = 'toggled';

    }


    /*
    | Apagar: só conta sem vínculo e sem histórico (vendas,
    | pagamentos, estoque). Com histórico, desative: apagar
    | faria as vendas perderem o "vendido por".
    */

    if ($target !== null && !$isSelf && !$target['is_owner'] && $action === 'delete') {

        $stmt = $pdo->prepare("
            DELETE FROM accounts
            WHERE id = ?
              AND is_owner = 0
              AND NOT EXISTS (SELECT 1 FROM memberships ms WHERE ms.account_id = accounts.id)
              AND NOT EXISTS (SELECT 1 FROM purchases p WHERE p.created_by = accounts.id)
              AND NOT EXISTS (SELECT 1 FROM purchase_payments pp WHERE pp.created_by = accounts.id)
              AND NOT EXISTS (SELECT 1 FROM stock_movements sm WHERE sm.created_by = accounts.id)
            LIMIT 1
        ");

        $stmt->execute([
            $target['id']
        ]);

        $done =
            $stmt->rowCount() === 1
                ? 'deleted'
                : 'not_deleted';

    }


    header('Location: accounts.php?done=' . $done);
    exit;

}


/*
|--------------------------------------------------------------------------
| CONTAS
|--------------------------------------------------------------------------
*/

$accounts = $pdo->query("
    SELECT

        a.id,
        a.name,
        a.whatsapp,
        a.username,
        a.is_owner,
        a.active,

        (
            SELECT COUNT(*)
            FROM memberships ms
            WHERE ms.account_id = a.id
        ) AS memberships,

        (
            (SELECT COUNT(*) FROM purchases p WHERE p.created_by = a.id) +
            (SELECT COUNT(*) FROM purchase_payments pp WHERE pp.created_by = a.id) +
            (SELECT COUNT(*) FROM stock_movements sm WHERE sm.created_by = a.id)
        ) AS history

    FROM accounts a

    ORDER BY
        a.active DESC,
        a.name ASC
")->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| ONDE CADA CONTA PARTICIPA
|--------------------------------------------------------------------------
*/

$memberships = [];

$rows = $pdo->query("
    SELECT

        ms.account_id,
        ms.role,
        ms.active,

        c.name AS church_name,

        g.name AS gathering_name,

        mg.name AS market_gathering_name,

        m.name AS market_name,

        m.status AS market_status

    FROM memberships ms

    LEFT JOIN churches c
        ON c.id = ms.church_id

    LEFT JOIN gatherings g
        ON g.id = ms.gathering_id

    LEFT JOIN markets m
        ON m.id = ms.market_id

    LEFT JOIN gatherings mg
        ON mg.id = m.gathering_id

    ORDER BY ms.id
");

foreach ($rows as $row) {

    if ($row['role'] === 'church_admin') {

        $text = 'admin da paróquia ' . $row['church_name'];

    } elseif ($row['role'] === 'gathering_admin') {

        $text = 'admin de ' . $row['gathering_name'];

    } else {

        $text =
            'vendedor de ' . $row['market_gathering_name'] .
            ' · ' . $row['market_name'] .
            ($row['market_status'] !== 'open' ? ' (encerrado)' : '');

    }

    $memberships[(int) $row['account_id']][] =
        $text . ($row['active'] ? '' : ' [desativado]');

}


$doneMessages = [
    'reset' => '✅ Link criado. Mande para a pessoa.',
    'toggled' => '✅ Situação da conta alterada.',
    'deleted' => '✅ Conta apagada.',
    'not_deleted' => '⚠️ Essa conta tem vínculo ou histórico de vendas: não pode ser apagada. Desative se quiser bloquear.',
    'not_found' => '⚠️ Nada foi alterado.'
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
        Contas | Carmelito's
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


    <a
        href="index.php"
        class="panel-back"
    >
        ← Voltar ao painel
    </a>


    <div class="panel-heading">

        <div>

            <h1>
                Contas
            </h1>

            <p>
                Todas as pessoas que entram no Carmelito's, em qualquer encontro.
            </p>

        </div>

    </div>


    <?php if ($doneMessage !== ''): ?>

        <div class="panel-flash">
            <?= htmlspecialchars($doneMessage) ?>
        </div>

    <?php endif; ?>


    <?php require __DIR__ . '/../conta/includes/invite-box.php'; ?>


    <input
        type="search"
        id="accountSearch"
        placeholder="🔎 Buscar por nome ou WhatsApp..."
        autocomplete="off"
        style="
            width: 100%;
            height: 46px;
            margin-bottom: 14px;
            padding: 0 14px;
            border: 1px solid #dce3df;
            border-radius: 10px;
            font-size: 15px;
        "
    >


    <section class="panel-card">

        <?php foreach ($accounts as $account): ?>

            <?php

            $isSelf =
                (int) $account['id'] === (int) $owner['id'];

            $canDelete =
                !$isSelf &&
                !$account['is_owner'] &&
                (int) $account['memberships'] === 0 &&
                (int) $account['history'] === 0;

            ?>

            <div
                class="panel-list-row account-row"
                data-search="<?= htmlspecialchars($account['name'] . ' ' . $account['whatsapp'] . ' ' . $account['username']) ?>"
                style="<?= $account['active'] ? '' : 'opacity: 0.55;' ?>"
            >

                <div>

                    <strong>

                        <?= htmlspecialchars($account['name']) ?>

                        <?= $isSelf ? '(você)' : '' ?>

                        <?php if ($account['is_owner']): ?>

                            <span class="panel-badge">
                                Dono
                            </span>

                        <?php endif; ?>

                        <?php if (!$account['active']): ?>

                            <span class="panel-badge muted">
                                Desativada
                            </span>

                        <?php endif; ?>

                    </strong>

                    <small>

                        <?= $account['whatsapp']
                            ? '📱 ' . htmlspecialchars(auth_format_whatsapp($account['whatsapp']))
                            : 'sem WhatsApp'
                        ?>

                        <?= $account['username']
                            ? '· usuário "' . htmlspecialchars($account['username']) . '"'
                            : ''
                        ?>

                    </small>

                    <small>
                        <?= isset($memberships[(int) $account['id']])
                            ? htmlspecialchars(implode(' · ', $memberships[(int) $account['id']]))
                            : 'Sem vínculo com nenhum encontro'
                        ?>
                    </small>

                </div>

                <div class="panel-actions">

                    <?php

                    // [ação, texto, classe, confirmação]
                    $buttons = [
                        ['reset_link', '🔑 Link de senha', '', '']
                    ];

                    if (!$isSelf) {

                        $buttons[] = $account['active']
                            ? ['toggle', 'Desativar', 'danger', 'Desativar a conta de ' . $account['name'] . '? Ela deixa de entrar em qualquer encontro.']
                            : ['toggle', 'Reativar', '', ''];

                    }

                    if ($canDelete) {

                        $buttons[] = ['delete', 'Apagar', 'danger', 'Apagar de vez a conta de ' . $account['name'] . '? Não dá para desfazer.'];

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
                                name="account_id"
                                value="<?= (int) $account['id'] ?>"
                            >

                            <button
                                type="submit"
                                class="panel-button <?= $buttonClass ?>"
                            >
                                <?= $buttonLabel ?>
                            </button>

                        </form>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </section>


</main>


<script>

// Confirmação antes de desativar ou apagar.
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


// Busca: minúsculas e sem acentos.
const normalizeSearch = text =>
    String(text || '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .trim();

document
    .getElementById('accountSearch')
    .addEventListener(
        'input',
        event => {

            const search =
                normalizeSearch(event.target.value);

            document
                .querySelectorAll('.account-row')
                .forEach(row => {

                    row.style.display =
                        normalizeSearch(row.dataset.search).includes(search)
                            ? ''
                            : 'none';

                });

        }
    );

</script>


</body>

</html>
