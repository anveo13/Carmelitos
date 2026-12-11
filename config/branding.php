<?php

/*
|--------------------------------------------------------------------------
| APARÊNCIA: LOGO E COR DE CADA PARÓQUIA E ENCONTRO
|--------------------------------------------------------------------------
|
| O encontro usa a logo e a cor dele; se não tiver, as da
| paróquia; se a paróquia também não tiver, as do Carmelito's.
|
| A logo fica no banco (tabela logos) e é entregue pelo
| conta/logo.php. A cor fica em primary_color.
|
| Precisa do config/auth.php carregado.
|
*/

const BRANDING_DEFAULT_LOGO = '/assets/images/logo.png';

// Tamanho máximo do arquivo da logo.
const BRANDING_LOGO_MAX_BYTES = 500 * 1024;

// Lado máximo da imagem, em pixels.
const BRANDING_LOGO_MAX_SIDE = 2000;

const BRANDING_LOGO_TYPES = [

    IMAGETYPE_PNG => 'image/png',

    IMAGETYPE_JPEG => 'image/jpeg',

    IMAGETYPE_WEBP => 'image/webp'

];


/*
|--------------------------------------------------------------------------
| COR VÁLIDA?
|--------------------------------------------------------------------------
|
| Formato #RRGGBB e escura o bastante: os textos por cima
| dela são brancos.
|
| Retorna a mensagem de erro, ou '' se a cor serve.
|
*/

function branding_color_error(
    string $color
): string {

    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {

        return 'Cor inválida. Escolha a cor no seletor.';

    }

    [$r, $g, $b] = sscanf($color, '#%02x%02x%02x');

    // Luminância percebida, de 0 (preto) a 255 (branco).
    $brightness =
        0.299 * $r +
        0.587 * $g +
        0.114 * $b;

    if ($brightness > 170) {

        return 'Essa cor é clara demais: os textos brancos por cima dela não iam aparecer. Escolha um tom mais escuro.';

    }

    return '';
}


/*
|--------------------------------------------------------------------------
| MISTURAR UMA COR COM BRANCO OU PRETO
|--------------------------------------------------------------------------
|
| $amount de 0 a 1: quanto de branco (ou preto) entra.
|
*/

function branding_mix(
    string $color,
    string $with,
    float $amount
): string {

    [$r, $g, $b] = sscanf($color, '#%02x%02x%02x');

    $target =
        $with === 'white'
            ? 255
            : 0;

    return sprintf(
        '#%02x%02x%02x',
        (int) round($r + ($target - $r) * $amount),
        (int) round($g + ($target - $g) * $amount),
        (int) round($b + ($target - $b) * $amount)
    );
}


/*
|--------------------------------------------------------------------------
| ENDEREÇO DA LOGO GUARDADA
|--------------------------------------------------------------------------
|
| O "v" muda quando a logo é trocada: o navegador não
| mostra a antiga que estava guardada.
|
*/

function branding_logo_url(
    string $ownerType,
    int $ownerId,
    string $updatedAt
): string {

    return
        '/conta/logo.php?t=' . $ownerType .
        '&id=' . $ownerId .
        '&v=' . strtotime($updatedAt);
}


/*
|--------------------------------------------------------------------------
| APARÊNCIA DE UM ENCONTRO
|--------------------------------------------------------------------------
|
| Retorna:
|   name       nome do encontro
|   color      cor em uso (#RRGGBB) ou null (padrão do sistema)
|   logo_url   endereço da logo em uso
|   own_color, own_logo   o que é do próprio encontro
|   church_color, church_logo, church_name   o que vem da paróquia
|
*/

function branding_gathering(
    PDO $pdo,
    int $gatheringId
): array {

    static $cache = [];

    if (isset($cache[$gatheringId])) {
        return $cache[$gatheringId];
    }

    $stmt = $pdo->prepare("
        SELECT

            g.name,
            g.primary_color AS own_color,
            g.church_id,

            c.name AS church_name,
            c.primary_color AS church_color,

            (
                SELECT l.updated_at
                FROM logos l
                WHERE l.owner_type = 'gathering'
                  AND l.owner_id = g.id
            ) AS own_logo_at,

            (
                SELECT l.updated_at
                FROM logos l
                WHERE l.owner_type = 'church'
                  AND l.owner_id = g.church_id
            ) AS church_logo_at

        FROM gatherings g

        LEFT JOIN churches c
            ON c.id = g.church_id

        WHERE g.id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $gatheringId
    ]);

    $row =
        $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'name' => '',
            'own_color' => null,
            'church_id' => null,
            'church_name' => null,
            'church_color' => null,
            'own_logo_at' => null,
            'church_logo_at' => null
        ];


    $ownLogo =
        $row['own_logo_at'] !== null
            ? branding_logo_url('gathering', $gatheringId, $row['own_logo_at'])
            : null;

    $churchLogo =
        $row['church_logo_at'] !== null
            ? branding_logo_url('church', (int) $row['church_id'], $row['church_logo_at'])
            : null;


    return $cache[$gatheringId] = [

        'name' => $row['name'],

        'color' =>
            $row['own_color'] ?? $row['church_color'],

        'logo_url' =>
            $ownLogo ?? $churchLogo ?? BRANDING_DEFAULT_LOGO,

        'has_logo' =>
            ($ownLogo ?? $churchLogo) !== null,

        'own_color' => $row['own_color'],

        'own_logo' => $ownLogo,

        'church_name' => $row['church_name'],

        'church_color' => $row['church_color'],

        'church_logo' => $churchLogo

    ];
}


/*
|--------------------------------------------------------------------------
| APARÊNCIA DO ENCONTRO EM QUE A CONTA ESTÁ
|--------------------------------------------------------------------------
*/

function branding_current(): array
{
    global $pdo;

    $account = auth_account();

    return branding_gathering(
        $pdo,
        (int) ($account['gathering_id'] ?? 0)
    );
}


/*
|--------------------------------------------------------------------------
| CORES PARA O CSS
|--------------------------------------------------------------------------
|
| A partir da cor escolhida, as três variações que as telas
| usam. Sem cor, não devolve nada: vale o padrão do CSS.
|
*/

function branding_css(
    ?string $color
): string {

    if (
        $color === null ||
        branding_color_error($color) !== ''
    ) {
        return '';
    }

    return
        '<style>:root{' .
        '--primary:' . $color . ';' .
        '--primary-dark:' . branding_mix($color, 'black', 0.12) . ';' .
        '--primary-light:' . branding_mix($color, 'white', 0.88) . ';' .
        '--primary-deep:' . branding_mix($color, 'black', 0.2) . ';' .
        '}</style>';
}


/*
|--------------------------------------------------------------------------
| GUARDAR A LOGO ENVIADA
|--------------------------------------------------------------------------
|
| $file é o item de $_FILES. O tipo é conferido pelo
| conteúdo do arquivo, não pelo nome: só PNG, JPG e WEBP
| (SVG não entra, porque pode carregar código).
|
| Retorna a mensagem de erro, ou '' se guardou.
|
*/

function branding_save_logo(
    PDO $pdo,
    string $ownerType,
    int $ownerId,
    array $file
): string {

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {

        return 'Escolha o arquivo da logo.';

    }

    if (
        in_array(
            $file['error'],
            [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE],
            true
        ) ||
        ($file['size'] ?? 0) > BRANDING_LOGO_MAX_BYTES
    ) {

        return
            'A logo é grande demais. O limite é ' .
            (int) (BRANDING_LOGO_MAX_BYTES / 1024) . ' KB.';

    }

    if (
        $file['error'] !== UPLOAD_ERR_OK ||
        !is_uploaded_file($file['tmp_name'])
    ) {

        return 'Não foi possível receber o arquivo. Tente de novo.';

    }


    $info =
        @getimagesize($file['tmp_name']);

    if (
        $info === false ||
        !isset(BRANDING_LOGO_TYPES[$info[2]])
    ) {

        return 'A logo precisa ser uma imagem PNG, JPG ou WEBP.';

    }

    if (
        $info[0] > BRANDING_LOGO_MAX_SIDE ||
        $info[1] > BRANDING_LOGO_MAX_SIDE
    ) {

        return
            'A imagem é grande demais. O limite é ' .
            BRANDING_LOGO_MAX_SIDE . ' pixels de lado.';

    }


    $stmt = $pdo->prepare("
        INSERT INTO logos
        (
            owner_type,
            owner_id,
            mime,
            data
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?
        )
        ON DUPLICATE KEY UPDATE
            mime = VALUES(mime),
            data = VALUES(data),
            updated_at = NOW()
    ");

    $stmt->bindValue(1, $ownerType);

    $stmt->bindValue(2, $ownerId, PDO::PARAM_INT);

    $stmt->bindValue(3, BRANDING_LOGO_TYPES[$info[2]]);

    $stmt->bindValue(
        4,
        file_get_contents($file['tmp_name']),
        PDO::PARAM_LOB
    );

    $stmt->execute();

    return '';
}


/*
|--------------------------------------------------------------------------
| TIRAR A LOGO
|--------------------------------------------------------------------------
*/

function branding_remove_logo(
    PDO $pdo,
    string $ownerType,
    int $ownerId
): void {

    $stmt = $pdo->prepare("
        DELETE FROM logos
        WHERE owner_type = ?
          AND owner_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $ownerType,
        $ownerId
    ]);
}


/*
|--------------------------------------------------------------------------
| TRATAR O FORMULÁRIO DE APARÊNCIA
|--------------------------------------------------------------------------
|
| Para as telas admin/branding.php (encontro) e
| paroquia/identidade.php (paróquia). A tela já conferiu que
| a conta pode mexer naquele encontro ou paróquia.
|
| Ações (campo "action"):
|   save         nome e cor (cor em branco = usar o padrão)
|   logo         enviar a logo (campo de arquivo "logo")
|   remove_logo  tirar a logo
|
| Retorna ['done' => '...'] ou ['error' => '...'].
|
*/

function branding_handle_post(
    PDO $pdo,
    string $ownerType,
    int $ownerId
): array {

    $table =
        $ownerType === 'church'
            ? 'churches'
            : 'gatherings';

    $action =
        (string) ($_POST['action'] ?? '');


    if ($action === 'logo') {

        $error =
            branding_save_logo(
                $pdo,
                $ownerType,
                $ownerId,
                $_FILES['logo'] ?? []
            );

        return $error !== ''
            ? ['error' => $error]
            : ['done' => 'logo'];

    }


    if ($action === 'remove_logo') {

        branding_remove_logo(
            $pdo,
            $ownerType,
            $ownerId
        );

        return ['done' => 'logo_removed'];

    }


    if ($action === 'save') {

        $name =
            trim((string) ($_POST['name'] ?? ''));

        $name =
            function_exists('mb_substr')
                ? mb_substr($name, 0, 150)
                : substr($name, 0, 150);

        // Sem marcar "usar cor própria", volta para o padrão.
        $color =
            isset($_POST['use_color'])
                ? strtolower(trim((string) ($_POST['color'] ?? '')))
                : null;

        if ($name === '') {

            return ['error' => 'Informe o nome.'];

        }

        if (
            $color !== null &&
            branding_color_error($color) !== ''
        ) {

            return ['error' => branding_color_error($color)];

        }

        $stmt = $pdo->prepare("
            UPDATE {$table}
            SET
                name = ?,
                primary_color = ?
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $name,
            $color,
            $ownerId
        ]);

        return ['done' => 'saved'];

    }


    return ['error' => 'Ação inválida.'];
}


const BRANDING_DONE_MESSAGES = [

    'saved' => '✅ Nome e cor salvos.',

    'logo' => '✅ Logo trocada.',

    'logo_removed' => '✅ Logo removida.'

];
