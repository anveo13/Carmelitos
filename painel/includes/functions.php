<?php

/*
|--------------------------------------------------------------------------
| PAINEL GERAL: FUNÇÕES
|--------------------------------------------------------------------------
|
| Usadas pelas telas de painel/ (só o dono da plataforma).
|
*/

/*
|--------------------------------------------------------------------------
| NOMES QUE NÃO PODEM SER ENDEREÇO
|--------------------------------------------------------------------------
|
| São pastas, arquivos ou telas do próprio sistema.
|
*/

const PANEL_RESERVED_SLUGS = [
    'login', 'logout', 'sair', 'painel', 'convite', 'perfil', 'termos',
    'admin', 'api', 'assets', 'config', 'database', 'docs', 'tests',
    'vendedor', 'paroquia', 'conta', 'site', 'index', 'index-php'
];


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
| TEXTO -> ENDEREÇO
|--------------------------------------------------------------------------
|
| "São José - Taguatinga" vira "sao-jose-taguatinga".
|
*/

function panel_slugify(
    string $text
): string {

    $text = strtr(
        function_exists('mb_strtolower')
            ? mb_strtolower($text, 'UTF-8')
            : strtolower($text),
        [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n'
        ]
    );

    $text =
        preg_replace(
            '/[^a-z0-9]+/',
            '-',
            $text
        );

    return trim($text, '-');
}


/*
|--------------------------------------------------------------------------
| VALIDAR ENDEREÇO
|--------------------------------------------------------------------------
|
| Retorna a mensagem de erro, ou '' se o endereço serve.
|
| O primeiro pedaço do endereço (/aqui/...) é disputado
| pelas igrejas e pelos encontros independentes: não pode
| repetir entre eles. O endereço de um encontro de paróquia
| só não pode repetir dentro da própria paróquia.
|
*/

function panel_slug_error(
    PDO $pdo,
    string $slug,
    string $kind,
    ?int $churchId = null,
    int $ignoreId = 0
): string {

    if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {

        return 'O endereço só pode ter letras minúsculas sem acento, números e hífen (ex.: sao-jose-taguatinga).';

    }

    if (strlen($slug) > 100) {

        return 'O endereço é longo demais.';

    }


    // Encontro dentro de uma paróquia: único só dentro dela.
    if (
        $kind === 'gathering' &&
        $churchId !== null
    ) {

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM gatherings
            WHERE church_id = ?
              AND slug = ?
              AND id != ?
        ");

        $stmt->execute([
            $churchId,
            $slug,
            $ignoreId
        ]);

        return (int) $stmt->fetchColumn() > 0
            ? 'Essa paróquia já tem um encontro com esse endereço.'
            : '';

    }


    if (in_array($slug, PANEL_RESERVED_SLUGS, true)) {

        return 'Esse endereço é usado pelo próprio sistema. Escolha outro.';

    }


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM churches
        WHERE slug = ?
          AND id != ?
    ");

    $stmt->execute([
        $slug,
        $kind === 'church' ? $ignoreId : 0
    ]);

    if ((int) $stmt->fetchColumn() > 0) {

        return 'Já existe uma paróquia com esse endereço.';

    }


    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM gatherings
        WHERE church_id IS NULL
          AND slug = ?
          AND id != ?
    ");

    $stmt->execute([
        $slug,
        $kind === 'gathering' ? $ignoreId : 0
    ]);

    if ((int) $stmt->fetchColumn() > 0) {

        return 'Já existe um encontro independente com esse endereço.';

    }


    return '';
}


/*
|--------------------------------------------------------------------------
| ADMINISTRADORES DE UMA IGREJA OU DE UM ENCONTRO
|--------------------------------------------------------------------------
|
| $scope = 'church' ou 'gathering'.
|
*/

function panel_admins(
    PDO $pdo,
    string $scope,
    int $id
): array {

    $role =
        $scope === 'church'
            ? 'church_admin'
            : 'gathering_admin';

    $column =
        $scope === 'church'
            ? 'church_id'
            : 'gathering_id';

    $stmt = $pdo->prepare("
        SELECT
            ms.id AS membership_id,
            a.id,
            a.name,
            a.whatsapp,
            a.username
        FROM memberships ms
        INNER JOIN accounts a
            ON a.id = ms.account_id
        WHERE ms.role = '{$role}'
          AND ms.{$column} = ?
          AND ms.active = 1
        ORDER BY a.name
    ");

    $stmt->execute([
        $id
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/*
|--------------------------------------------------------------------------
| ADICIONAR ADMINISTRADOR
|--------------------------------------------------------------------------
|
| Se o WhatsApp já tem conta na plataforma, a pessoa só
| ganha o vínculo e continua com o nome e a senha dela.
|
| Retorna ['error' => '...'] ou ['existing' => true|false].
|
*/

function panel_add_admin(
    PDO $pdo,
    string $scope,
    int $id,
    string $name,
    string $whatsappInput,
    string $password
): array {

    $role =
        $scope === 'church'
            ? 'church_admin'
            : 'gathering_admin';

    $column =
        $scope === 'church'
            ? 'church_id'
            : 'gathering_id';

    $whatsapp =
        auth_normalize_whatsapp($whatsappInput);

    if ($whatsapp === null) {

        return ['error' => 'WhatsApp inválido. Informe o DDD e o número, ex.: (61) 99999-8888.'];

    }


    $stmt = $pdo->prepare("
        SELECT id
        FROM accounts
        WHERE whatsapp = ?
        LIMIT 1
    ");

    $stmt->execute([
        $whatsapp
    ]);

    $accountId =
        $stmt->fetchColumn() ?: null;

    $existing = $accountId !== null;


    if (!$existing) {

        if (trim($name) === '') {

            return ['error' => 'Informe o nome do administrador.'];

        }

        if (strlen($password) < 6) {

            return ['error' => 'A senha precisa ter pelo menos 6 caracteres.'];

        }

    }


    $pdo->beginTransaction();


    if (!$existing) {

        $stmt = $pdo->prepare("
            INSERT INTO accounts
            (
                name,
                whatsapp,
                password_hash
            )
            VALUES
            (
                ?,
                ?,
                ?
            )
        ");

        $stmt->execute([
            trim($name),
            $whatsapp,
            password_hash(
                $password,
                PASSWORD_DEFAULT
            )
        ]);

        $accountId =
            (int) $pdo->lastInsertId();

    }


    $stmt = $pdo->prepare("
        SELECT id
        FROM memberships
        WHERE account_id = ?
          AND role = '{$role}'
          AND {$column} = ?
        LIMIT 1
    ");

    $stmt->execute([
        $accountId,
        $id
    ]);

    $membershipId =
        $stmt->fetchColumn() ?: null;


    if ($membershipId !== null) {

        // Já tinha o vínculo (talvez desativado): reativa.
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
                '{$role}',
                ?
            )
        ");

        $stmt->execute([
            $accountId,
            $id
        ]);

    }


    $pdo->commit();

    return ['existing' => $existing];
}


/*
|--------------------------------------------------------------------------
| REMOVER ADMINISTRADOR
|--------------------------------------------------------------------------
|
| Tira só o vínculo. A conta continua existindo (pode
| estar em outros encontros) e as vendas dela também.
|
*/

function panel_remove_admin(
    PDO $pdo,
    string $scope,
    int $id,
    int $membershipId
): void {

    $role =
        $scope === 'church'
            ? 'church_admin'
            : 'gathering_admin';

    $column =
        $scope === 'church'
            ? 'church_id'
            : 'gathering_id';

    $stmt = $pdo->prepare("
        DELETE FROM memberships
        WHERE id = ?
          AND role = '{$role}'
          AND {$column} = ?
        LIMIT 1
    ");

    $stmt->execute([
        $membershipId,
        $id
    ]);
}


/*
|--------------------------------------------------------------------------
| TRATAR O FORMULÁRIO DE ADMINISTRADORES
|--------------------------------------------------------------------------
|
| Para as ações add_admin e remove_admin do bloco
| painel/includes/admins.php.
|
| Retorna null se a ação não é dele; senão
| ['done' => '...'] ou ['error' => '...'].
|
*/

function panel_handle_admins(
    PDO $pdo,
    string $scope,
    int $id
): ?array {

    $action =
        (string) ($_POST['action'] ?? '');


    if ($action === 'remove_admin') {

        panel_remove_admin(
            $pdo,
            $scope,
            $id,
            (int) ($_POST['membership_id'] ?? 0)
        );

        return ['done' => 'admin_removed'];

    }


    /*
    | Convite por link: a própria pessoa cria a senha (ou
    | entra com a conta que já tem).
    */

    if ($action === 'invite_admin') {

        require_once __DIR__ . '/../../config/invites.php';

        $role =
            $scope === 'church'
                ? 'church_admin'
                : 'gathering_admin';

        $table =
            $scope === 'church'
                ? 'churches'
                : 'gatherings';

        $stmt = $pdo->prepare("
            SELECT name
            FROM {$table}
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $id
        ]);

        $placeName =
            (string) $stmt->fetchColumn();

        invite_flash(
            invite_create(
                $pdo,
                $role,
                [$scope . '_id' => $id]
            ),
            'Convite de administrador criado',
            'Olá! Você foi convidado para ser ' .
            ($scope === 'church' ? 'administrador da ' : 'administrador do encontro ') .
            $placeName . ' no Carmelito\'s. Abra este link para entrar (vale por ' .
            INVITE_VALID_DAYS . ' dias, uma vez só):'
        );

        return ['done' => 'invited'];

    }


    if ($action === 'add_admin') {

        $result =
            panel_add_admin(
                $pdo,
                $scope,
                $id,
                (string) ($_POST['admin_name'] ?? ''),
                (string) ($_POST['admin_whatsapp'] ?? ''),
                (string) ($_POST['admin_password'] ?? '')
            );

        if (isset($result['error'])) {

            return ['error' => $result['error']];

        }

        return [
            'done' =>
                $result['existing']
                    ? 'admin_existing'
                    : 'admin_added'
        ];

    }


    return null;
}


/*
|--------------------------------------------------------------------------
| MENSAGENS DE "FEITO"
|--------------------------------------------------------------------------
*/

const PANEL_DONE_MESSAGES = [

    'created' => '✅ Criado. Agora adicione quem vai administrar.',

    'saved' => '✅ Alterações salvas.',

    'moved' => '✅ Encontro movido. O endereço dele mudou: avise quem usa.',

    'move_refused' => '⚠️ Não foi possível mover: no destino já existe um encontro (ou uma paróquia) com esse endereço. Mude o endereço do encontro e tente de novo.',

    'extended' => '✅ Validade do plano renovada.',

    'admin_added' => '✅ Administrador criado. Passe o WhatsApp e a senha para a pessoa.',

    'admin_existing' => '✅ Essa pessoa já tinha conta na plataforma: ganhou o acesso e entra com a senha que já usa.',

    'admin_removed' => '✅ Acesso removido.',

    'invited' => '✅ Convite criado. Mande o link abaixo para a pessoa.'

];
