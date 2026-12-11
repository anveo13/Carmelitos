<?php

/*
|--------------------------------------------------------------------------
| CONTEXTO: EM QUAL MERCADO A CONTA ESTÁ
|--------------------------------------------------------------------------
|
| A partir da conta logada e dos vínculos dela
| (memberships), descobre o mercado, o encontro, a igreja
| e o papel (admin ou vendedor) NAQUELE mercado.
|
| Toda consulta do sistema filtra por market_id().
|
| Carregado pelo config/auth.php.
|
*/

/*
|--------------------------------------------------------------------------
| MERCADOS QUE A CONTA PODE ABRIR
|--------------------------------------------------------------------------
|
| Dono da plataforma: todos, como admin.
| Admin da paróquia:  os mercados dos encontros da igreja dele.
| Admin do encontro:  os mercados do encontro dele.
| Vendedor:           o mercado dele, enquanto estiver aberto.
|
| Mercado arquivado só aparece para o dono.
|
| Vêm primeiro os mercados em que a conta é admin, os
| abertos e os mais novos.
|
*/

function context_markets(
    int $accountId,
    bool $isOwner
): array {

    global $pdo;

    $columns = "
        m.id AS market_id,
        m.name AS market_name,
        m.status AS market_status,
        g.id AS gathering_id,
        g.name AS gathering_name,
        g.slug AS gathering_slug,
        g.church_id AS church_id,
        (
            SELECT c.slug
            FROM churches c
            WHERE c.id = g.church_id
        ) AS church_slug
    ";


    if ($isOwner) {

        $stmt = $pdo->query("
            SELECT
                {$columns},
                'admin' AS role
            FROM markets m
            INNER JOIN gatherings g
                ON g.id = m.gathering_id
            ORDER BY
                m.status = 'open' DESC,
                m.id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }


    $stmt = $pdo->prepare("
        SELECT
            {$columns},
            'admin' AS role

        FROM memberships ms

        INNER JOIN gatherings g
            ON (
                ms.role = 'church_admin'
                AND g.church_id = ms.church_id
            )
            OR (
                ms.role = 'gathering_admin'
                AND g.id = ms.gathering_id
            )

        INNER JOIN markets m
            ON m.gathering_id = g.id

        WHERE ms.account_id = ?
          AND ms.active = 1
          AND m.status <> 'archived'

        UNION

        SELECT
            {$columns},
            'seller' AS role

        FROM memberships ms

        INNER JOIN markets m
            ON m.id = ms.market_id

        INNER JOIN gatherings g
            ON g.id = m.gathering_id

        WHERE ms.account_id = ?
          AND ms.active = 1
          AND ms.role = 'seller'
          AND m.status = 'open'

        ORDER BY
            role = 'admin' DESC,
            market_status = 'open' DESC,
            market_id DESC
    ");

    $stmt->execute([
        $accountId,
        $accountId
    ]);


    // A mesma conta pode ser admin e vendedora do mesmo mercado: vale admin.
    $markets = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

        if (!isset($markets[$row['market_id']])) {

            $markets[$row['market_id']] = $row;

        }

    }

    return array_values($markets);
}


/*
|--------------------------------------------------------------------------
| MERCADO ATUAL DA CONTA
|--------------------------------------------------------------------------
|
| Quem manda é o endereço: /acamps/... abre o mercado atual
| do Acamps (o aberto; se não houver, o último).
|
| Se a conta não pode abrir o encontro do endereço, o
| resultado vem com 'route_denied' => true e o mercado
| passa a ser o dela mesma, para onde ela é mandada.
|
| Sem encontro no endereço (acesso direto a um arquivo),
| vale o mercado guardado na sessão, se a conta ainda
| puder abrir; senão, o primeiro da lista.
|
| Retorna null se a conta não tem nenhum mercado.
|
*/

function context_resolve(
    int $accountId,
    bool $isOwner
): ?array {

    $markets =
        context_markets(
            $accountId,
            $isOwner
        );

    if (count($markets) === 0) {

        unset($_SESSION['market_id']);

        return null;

    }


    $wantedMarket =
        (int) ($_SESSION['market_id'] ?? 0);

    $wantedGathering =
        route_gathering_id();

    $current = null;

    foreach ($markets as $market) {

        if ($wantedGathering !== null) {

            // A lista já vem com o mercado atual de cada encontro primeiro.
            if ((int) $market['gathering_id'] === $wantedGathering) {

                $current = $market;

                break;

            }

        } elseif ((int) $market['market_id'] === $wantedMarket) {

            $current = $market;

            break;

        }

    }


    $denied =
        $wantedGathering !== null &&
        $current === null;

    $current = $current ?? $markets[0];

    $current['route_denied'] = $denied;


    $_SESSION['market_id'] =
        (int) $current['market_id'];

    return $current;
}


/*
|--------------------------------------------------------------------------
| ENCONTRO DO ENDEREÇO
|--------------------------------------------------------------------------
|
| O index.php da raiz lê o endereço (/acamps/... ou
| /paroquia-cidade/encontro/...) e guarda aqui o encontro.
| null = a página foi aberta direto pelo arquivo.
|
*/

function route_gathering_id(): ?int
{
    return isset($GLOBALS['routeGatheringId'])
        ? (int) $GLOBALS['routeGatheringId']
        : null;
}


/*
|--------------------------------------------------------------------------
| ENDEREÇO DO ENCONTRO
|--------------------------------------------------------------------------
|
| "/acamps" ou "/sao-jose-taguatinga/segueme".
|
*/

function market_prefix(
    array $context
): string {

    if (empty($context['gathering_slug'])) {
        return '';
    }

    return
        (
            !empty($context['church_slug'])
                ? '/' . $context['church_slug']
                : ''
        ) .
        '/' . $context['gathering_slug'];
}


/*
|--------------------------------------------------------------------------
| ID DO MERCADO ATUAL
|--------------------------------------------------------------------------
|
| Sempre um número inteiro vindo do servidor: pode ir
| direto dentro do SQL ({$marketId}).
|
*/

function market_id(): int
{
    $account = auth_account();

    if (
        $account === null ||
        empty($account['market_id'])
    ) {

        throw new RuntimeException(
            'Nenhum mercado selecionado.'
        );

    }

    return (int) $account['market_id'];
}
