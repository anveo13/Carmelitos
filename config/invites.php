<?php

/*
|--------------------------------------------------------------------------
| CONVITES E REDEFINIÇÃO DE SENHA
|--------------------------------------------------------------------------
|
| Links de uso único, com validade, enviados pelo WhatsApp:
|
|   convite    a pessoa entra num lugar com um papel. Quem já
|              tem conta só aceita; quem não tem, cria.
|   redefinir  a pessoa cria uma senha nova para a conta dela.
|
| Quem pode gerar cada link é conferido pela tela que chama
| estas funções.
|
| Precisa do config/auth.php carregado.
|
*/

/*
|--------------------------------------------------------------------------
| VALIDADES
|--------------------------------------------------------------------------
*/

const INVITE_VALID_DAYS = 7;

const RESET_VALID_HOURS = 24;

const INVITE_ROLE_LABELS = [

    'church_admin' => 'administrador da paróquia',

    'gathering_admin' => 'administrador',

    'seller' => 'vendedor'

];


/*
|--------------------------------------------------------------------------
| RESUMO DO CÓDIGO
|--------------------------------------------------------------------------
|
| No banco fica só o resumo: quem ler a tabela não
| consegue montar o link.
|
*/

function invite_hash(
    string $code
): string {

    return hash('sha256', $code);
}


/*
|--------------------------------------------------------------------------
| ENDEREÇO COMPLETO DO LINK
|--------------------------------------------------------------------------
*/

function invite_url(
    string $code
): string {

    $https =
        (
            !empty($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off'
        ) ||
        ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

    return
        ($https ? 'https' : 'http') . '://' .
        ($_SERVER['HTTP_HOST'] ?? 'carmelitos.com.br') .
        '/convite/' . $code;
}


/*
|--------------------------------------------------------------------------
| CRIAR CONVITE
|--------------------------------------------------------------------------
|
| $role e o lugar:
|   church_admin     ['church_id' => ...]
|   gathering_admin  ['gathering_id' => ...]
|   seller           ['market_id' => ...]
|
| Retorna o código (só existe agora: mostre o link na hora).
|
*/

function invite_create(
    PDO $pdo,
    string $role,
    array $target
): string {

    $code =
        bin2hex(random_bytes(20));

    $stmt = $pdo->prepare("
        INSERT INTO invites
        (
            code_hash,
            type,
            role,
            church_id,
            gathering_id,
            market_id,
            created_by,
            expires_at
        )
        VALUES
        (
            ?,
            'invite',
            ?,
            ?,
            ?,
            ?,
            ?,
            DATE_ADD(NOW(), INTERVAL " . INVITE_VALID_DAYS . " DAY)
        )
    ");

    $stmt->execute([
        invite_hash($code),
        $role,
        $target['church_id'] ?? null,
        $target['gathering_id'] ?? null,
        $target['market_id'] ?? null,
        current_account_id()
    ]);

    return $code;
}


/*
|--------------------------------------------------------------------------
| CRIAR LINK DE REDEFINIÇÃO DE SENHA
|--------------------------------------------------------------------------
|
| Links anteriores da mesma conta deixam de valer.
|
*/

function invite_create_reset(
    PDO $pdo,
    int $accountId
): string {

    $stmt = $pdo->prepare("
        DELETE FROM invites
        WHERE type = 'reset'
          AND account_id = ?
          AND used_at IS NULL
    ");

    $stmt->execute([
        $accountId
    ]);


    $code =
        bin2hex(random_bytes(20));

    $stmt = $pdo->prepare("
        INSERT INTO invites
        (
            code_hash,
            type,
            account_id,
            created_by,
            expires_at
        )
        VALUES
        (
            ?,
            'reset',
            ?,
            ?,
            DATE_ADD(NOW(), INTERVAL " . RESET_VALID_HOURS . " HOUR)
        )
    ");

    $stmt->execute([
        invite_hash($code),
        $accountId,
        current_account_id()
    ]);

    return $code;
}


/*
|--------------------------------------------------------------------------
| BUSCAR PELO CÓDIGO
|--------------------------------------------------------------------------
|
| Só devolve link que ainda vale: não usado e não vencido.
| Vem com os nomes do lugar, para mostrar na tela.
|
*/

function invite_find(
    PDO $pdo,
    string $code
): ?array {

    if (!preg_match('/^[a-f0-9]{40}$/', $code)) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT

            i.id,
            i.type,
            i.role,
            i.church_id,
            i.gathering_id,
            i.market_id,
            i.account_id,

            c.name AS church_name,
            c.slug AS church_slug,

            g.name AS gathering_name,
            g.slug AS gathering_slug,
            gc.slug AS gathering_church_slug,

            m.name AS market_name,
            m.status AS market_status,
            mg.name AS market_gathering_name,
            mg.slug AS market_gathering_slug,
            mgc.slug AS market_church_slug,

            a.name AS account_name

        FROM invites i

        LEFT JOIN churches c
            ON c.id = i.church_id

        LEFT JOIN gatherings g
            ON g.id = i.gathering_id

        LEFT JOIN churches gc
            ON gc.id = g.church_id

        LEFT JOIN markets m
            ON m.id = i.market_id

        LEFT JOIN gatherings mg
            ON mg.id = m.gathering_id

        LEFT JOIN churches mgc
            ON mgc.id = mg.church_id

        LEFT JOIN accounts a
            ON a.id = i.account_id

        WHERE i.code_hash = ?
          AND i.used_at IS NULL
          AND i.expires_at > NOW()

        LIMIT 1
    ");

    $stmt->execute([
        invite_hash($code)
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}


/*
|--------------------------------------------------------------------------
| DESCRIÇÃO DO CONVITE
|--------------------------------------------------------------------------
|
| "vendedor do Acamps (mercado 2026)"
|
*/

function invite_describe(
    array $invite
): string {

    if ($invite['role'] === 'church_admin') {

        return 'administrador da ' . $invite['church_name'];

    }

    if ($invite['role'] === 'gathering_admin') {

        return 'administrador do encontro ' . $invite['gathering_name'];

    }

    return
        'vendedor do encontro ' . $invite['market_gathering_name'] .
        ' (mercado ' . $invite['market_name'] . ')';
}


/*
|--------------------------------------------------------------------------
| PARA ONDE A PESSOA VAI DEPOIS DE ACEITAR
|--------------------------------------------------------------------------
*/

function invite_destination(
    array $invite
): string {

    if ($invite['role'] === 'church_admin') {

        return '/' . $invite['church_slug'] . '/';

    }

    if ($invite['role'] === 'gathering_admin') {

        return
            (
                $invite['gathering_church_slug'] !== null
                    ? '/' . $invite['gathering_church_slug']
                    : ''
            ) .
            '/' . $invite['gathering_slug'] . '/admin/index.php';

    }

    return
        (
            $invite['market_church_slug'] !== null
                ? '/' . $invite['market_church_slug']
                : ''
        ) .
        '/' . $invite['market_gathering_slug'] . '/';
}


/*
|--------------------------------------------------------------------------
| ACEITAR CONVITE
|--------------------------------------------------------------------------
|
| Dá o vínculo à conta e inutiliza o link. Se a conta já
| tinha esse vínculo (talvez desativado), ele é reativado.
|
| Deve ser chamado dentro de uma transação.
|
*/

function invite_accept(
    PDO $pdo,
    array $invite,
    int $accountId
): void {

    $column = [
        'church_admin' => 'church_id',
        'gathering_admin' => 'gathering_id',
        'seller' => 'market_id'
    ][$invite['role']];

    $targetId = (int) $invite[$column];


    $stmt = $pdo->prepare("
        SELECT id
        FROM memberships
        WHERE account_id = ?
          AND role = ?
          AND {$column} = ?
        LIMIT 1
    ");

    $stmt->execute([
        $accountId,
        $invite['role'],
        $targetId
    ]);

    $membershipId =
        $stmt->fetchColumn() ?: null;


    if ($membershipId !== null) {

        $stmt = $pdo->prepare("
            UPDATE memberships
            SET active = 1
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $membershipId
        ]);

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO memberships
            (
                account_id,
                role,
                {$column}
            )
            VALUES
            (
                ?,
                ?,
                ?
            )
        ");

        $stmt->execute([
            $accountId,
            $invite['role'],
            $targetId
        ]);

    }


    invite_mark_used(
        $pdo,
        (int) $invite['id'],
        $accountId
    );
}


/*
|--------------------------------------------------------------------------
| INUTILIZAR O LINK
|--------------------------------------------------------------------------
*/

function invite_mark_used(
    PDO $pdo,
    int $inviteId,
    int $accountId
): void {

    $stmt = $pdo->prepare("
        UPDATE invites
        SET
            used_at = NOW(),
            used_by = ?
        WHERE id = ?
          AND used_at IS NULL
        LIMIT 1
    ");

    $stmt->execute([
        $accountId,
        $inviteId
    ]);
}


/*
|--------------------------------------------------------------------------
| GUARDAR O LINK PARA MOSTRAR NA PRÓXIMA TELA
|--------------------------------------------------------------------------
|
| O link só existe no momento em que é criado. Ele fica na
| sessão e é mostrado uma vez só (conta/includes/invite-box.php).
|
*/

function invite_flash(
    string $code,
    string $title,
    string $message
): void {

    $_SESSION['flash_invite'] = [

        'url' => invite_url($code),

        'title' => $title,

        // Texto pronto para mandar pelo WhatsApp.
        'message' => $message . ' ' . invite_url($code)

    ];
}
