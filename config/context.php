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
| Encontro ou paróquia inativos também só para o dono.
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
    ,
    (
        SELECT c.plan
        FROM churches c
        WHERE c.id = g.church_id
    ) AS church_plan,
    (
        SELECT c.valid_until
        FROM churches c
        WHERE c.id = g.church_id
    ) AS church_valid_until,
    m.paid AS market_paid
    ";


    if ($isOwner) {

        $stmt = $pdo->query("
            SELECT
                {$columns},
                'admin' AS role,
                'owner' AS admin_level
            FROM markets m
            INNER JOIN gatherings g
                ON g.id = m.gathering_id
            ORDER BY
                FIELD(m.status, 'open', 'closed', 'archived'),
                m.id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }


    $stmt = $pdo->prepare("
        SELECT
            {$columns},
            'admin' AS role,
            CASE
                WHEN ms.role = 'church_admin' THEN 'church'
                ELSE 'gathering'
            END AS admin_level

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
          AND g.active = 1
          AND (
              g.church_id IS NULL
              OR EXISTS (
                  SELECT 1
                  FROM churches c
                  WHERE c.id = g.church_id
                    AND c.active = 1
              )
          )

        UNION

        SELECT
            {$columns},
            'seller' AS role,
            NULL AS admin_level

        FROM memberships ms

        INNER JOIN markets m
            ON m.id = ms.market_id

        INNER JOIN gatherings g
            ON g.id = m.gathering_id

        WHERE ms.account_id = ?
          AND ms.active = 1
          AND ms.role = 'seller'
          AND m.status = 'open'
          AND g.active = 1
          AND (
              g.church_id IS NULL
              OR EXISTS (
                  SELECT 1
                  FROM churches c
                  WHERE c.id = g.church_id
                    AND c.active = 1
              )
          )

        ORDER BY
            role = 'admin' DESC,
            FIELD(market_status, 'open', 'closed', 'archived'),
            market_id DESC,
            admin_level = 'church' DESC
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

    /*
    | O admin pode ter escolhido ver um mercado anterior do
    | encontro (tela Mercados). Vale enquanto durar a sessão,
    | ou até ele voltar ao mercado atual.
    */

    $viewMarket =
        (int) ($_SESSION['view_market_id'] ?? 0);

    $current = null;

    foreach ($markets as $market) {

        if ($wantedGathering !== null) {

            if ((int) $market['gathering_id'] !== $wantedGathering) {
                continue;
            }

            // A lista já vem com o mercado atual de cada encontro primeiro.
            if ($current === null) {

                $current = $market;

                $current['is_current_market'] = true;

            }

            if (
                (int) $market['market_id'] === $viewMarket &&
                $market['role'] === 'admin'
            ) {

                $isCurrent =
                    (int) $current['market_id'] === $viewMarket;

                $current = $market;

                $current['is_current_market'] = $isCurrent;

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

    $current['is_current_market'] =
        $current['is_current_market'] ?? true;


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


/*
|--------------------------------------------------------------------------
| CICLO DO MERCADO: QUEM PODE O QUÊ
|--------------------------------------------------------------------------
|
| admin_level da conta no encontro:
|   'owner'     dono da plataforma
|   'church'    admin da paróquia
|   'gathering' admin do encontro
|
| Encerrar e criar o próximo: qualquer admin.
| Reabrir e arquivar: admin da paróquia ou dono (no encontro
|   independente não há paróquia, então só o dono).
| Recuperar arquivado: só o dono.
|
*/

function market_can(
    string $action
): bool {

    $level =
        auth_account()['admin_level'] ?? null;

    $allowed = [
        'close' => ['owner', 'church', 'gathering'],
        'create' => ['owner', 'church', 'gathering'],
        'rename' => ['owner', 'church', 'gathering'],
        'reopen' => ['owner', 'church'],
        'archive' => ['owner', 'church'],
        'restore' => ['owner']
    ];

    return in_array(
        $level,
        $allowed[$action] ?? [],
        true
    );
}


/*
|--------------------------------------------------------------------------
| TELAS QUE GRAVAM COM O MERCADO ENCERRADO
|--------------------------------------------------------------------------
|
| Mercado encerrado é só consulta, mais o recebimento das
| pendências e a própria gestão dos mercados. Todo o resto
| que grava (POST) é barrado no config/auth.php.
|
*/

const MARKET_CLOSED_WRITES = [

    'api/purchase-payment.php',

    'api/person-payment.php',

    'admin/purchases.php',

    'admin/mark-person-paid.php',

    'admin/markets.php'

];


function market_write_blocked(): bool
{
    $account = auth_account();

    if (
        $account === null ||
        ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
    ) {
        return false;
    }

    // Mercado encerrado ou plano da paróquia vencido: só consulta.
    if (
        $account['market_status'] === 'open' &&
        !plan_expired()
    ) {
        return false;
    }

    $script =
        ltrim(
            str_replace(
                '\\',
                '/',
                $_SERVER['SCRIPT_NAME'] ?? ''
            ),
            '/'
        );

    return !in_array(
        $script,
        MARKET_CLOSED_WRITES,
        true
    );
}


/*
|--------------------------------------------------------------------------
| PARÓQUIAS QUE A CONTA ADMINISTRA
|--------------------------------------------------------------------------
|
| Quem é admin de paróquia tem o painel dela
| (/paroquia-cidade/), mesmo que ainda não exista nenhum
| encontro.
|
*/

function context_churches(
    int $accountId
): array {

    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            c.id,
            c.name,
            c.city,
            c.slug,
            c.plan,
            c.valid_until

        FROM memberships ms

        INNER JOIN churches c
            ON c.id = ms.church_id

        WHERE ms.account_id = ?
          AND ms.role = 'church_admin'
          AND ms.active = 1
          AND c.active = 1

        ORDER BY c.name
    ");

    $stmt->execute([
        $accountId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/*
|--------------------------------------------------------------------------
| PARÓQUIA DO ENDEREÇO
|--------------------------------------------------------------------------
|
| Guardada pelo index.php da raiz. null = a página foi
| aberta direto pelo arquivo.
|
*/

function route_church_id(): ?int
{
    return isset($GLOBALS['routeChurchId'])
        ? (int) $GLOBALS['routeChurchId']
        : null;
}


/*
|--------------------------------------------------------------------------
| PLANO DA PARÓQUIA
|--------------------------------------------------------------------------
|
| A paróquia com "plano paróquia" tem uma validade. Depois
| dela ainda há alguns dias de tolerância; passada a
| tolerância, os encontros dela ficam só para consulta e
| recebimento de pendências, como um mercado encerrado.
|
| Encontro independente, ou de paróquia sem plano, é
| "avulso": paga por mercado, nasce liberado e o dono
| marca quando recebeu (markets.paid). Não bloqueia sozinho.
|
| Paróquia com plano e SEM data de validade não vence.
|
*/

// Dias em que tudo continua funcionando depois do vencimento.
const PLAN_GRACE_DAYS = 7;

// Com quantos dias de antecedência o aviso aparece.
const PLAN_WARNING_DAYS = 15;


/*
|--------------------------------------------------------------------------
| SITUAÇÃO DE UM PLANO
|--------------------------------------------------------------------------
|
| state:
|   'none'     não tem plano paróquia (avulso)
|   'ok'       em dia
|   'warning'  vence nos próximos PLAN_WARNING_DAYS dias
|   'grace'    venceu, mas ainda na tolerância
|   'expired'  venceu e a tolerância acabou: só consulta
|
| days       dias até o vencimento (negativo se já venceu)
| blocks_on  dia em que passa a ser só consulta
|
*/

function plan_state(
    ?string $plan,
    ?string $validUntil
): array {

    $state = [
        'state' => $plan === 'parish' ? 'ok' : 'none',
        'valid_until' => $validUntil,
        'days' => null,
        'blocks_on' => null
    ];

    if (
        $plan !== 'parish' ||
        $validUntil === null
    ) {
        return $state;
    }


    $today =
        new DateTimeImmutable('today');

    $expires =
        new DateTimeImmutable($validUntil);

    $days =
        (int) $today->diff($expires)->format('%r%a');

    $state['days'] = $days;

    $state['blocks_on'] =
        $expires
            ->modify('+' . (PLAN_GRACE_DAYS + 1) . ' days')
            ->format('Y-m-d');


    if ($days < -PLAN_GRACE_DAYS) {

        $state['state'] = 'expired';

    } elseif ($days < 0) {

        $state['state'] = 'grace';

    } elseif ($days <= PLAN_WARNING_DAYS) {

        $state['state'] = 'warning';

    }

    return $state;
}


/*
|--------------------------------------------------------------------------
| PLANO DO ENCONTRO EM QUE A CONTA ESTÁ
|--------------------------------------------------------------------------
*/

function plan_current(): array
{
    $account = auth_account();

    return plan_state(
        $account['church_plan'] ?? null,
        $account['church_valid_until'] ?? null
    );
}


/*
|--------------------------------------------------------------------------
| PLANO VENCIDO BLOQUEIA ESTA CONTA?
|--------------------------------------------------------------------------
|
| O dono da plataforma nunca é bloqueado: é ele quem
| acerta a situação.
|
*/

function plan_expired(): bool
{
    $account = auth_account();

    return
        $account !== null &&
        !$account['is_owner'] &&
        plan_current()['state'] === 'expired';
}


/*
|--------------------------------------------------------------------------
| AVISO SOBRE O PLANO
|--------------------------------------------------------------------------
|
| Texto para a faixa de aviso, ou '' se não há o que avisar.
|
*/

function plan_notice(
    array $plan
): string {

    $date = fn (?string $day) =>
        $day !== null
            ? date('d/m/Y', strtotime($day))
            : '';

    if ($plan['state'] === 'warning') {

        return
            (
                $plan['days'] === 0
                    ? 'O plano da paróquia vence hoje'
                    : 'O plano da paróquia vence em ' . $plan['days'] .
                      ($plan['days'] === 1 ? ' dia' : ' dias')
            ) .
            ' (' . $date($plan['valid_until']) . '). Fale com o Carmelito\'s para renovar.';

    }

    if ($plan['state'] === 'grace') {

        return
            'O plano da paróquia venceu em ' . $date($plan['valid_until']) .
            '. Tudo continua funcionando até ' .
            $date(date('Y-m-d', strtotime($plan['blocks_on'] . ' -1 day'))) .
            '; depois fica só para consulta e recebimento de pendências.';

    }

    if ($plan['state'] === 'expired') {

        return
            'O plano da paróquia venceu em ' . $date($plan['valid_until']) .
            ': só consulta e recebimento de pendências. Fale com o Carmelito\'s para renovar.';

    }

    return '';
}
