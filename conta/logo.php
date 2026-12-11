<?php

/*
|--------------------------------------------------------------------------
| ENTREGAR A LOGO DE UMA PARÓQUIA OU DE UM ENCONTRO
|--------------------------------------------------------------------------
|
| /conta/logo.php?t=gathering&id=5&v=1700000000
|
| A logo não é segredo (aparece na tela de convite, antes
| do login), então não exige estar logado. O "v" muda a
| cada troca, por isso o navegador pode guardar por muito
| tempo.
|
*/

require_once __DIR__ . '/../config/database.php';

$ownerType =
    ($_GET['t'] ?? '') === 'church'
        ? 'church'
        : 'gathering';

$stmt = $pdo->prepare("
    SELECT
        mime,
        data
    FROM logos
    WHERE owner_type = ?
      AND owner_id = ?
    LIMIT 1
");

$stmt->execute([
    $ownerType,
    (int) ($_GET['id'] ?? 0)
]);

$logo =
    $stmt->fetch(PDO::FETCH_ASSOC);


// Sem logo guardada: a do Carmelito's.
if (!$logo) {

    header('Location: /assets/images/logo.png');
    exit;

}


// Só os tipos que o sistema aceita guardar.
if (
    !in_array(
        $logo['mime'],
        ['image/png', 'image/jpeg', 'image/webp'],
        true
    )
) {

    http_response_code(404);
    exit;

}

header('Content-Type: ' . $logo['mime']);

header('Content-Length: ' . strlen($logo['data']));

header('Cache-Control: public, max-age=31536000, immutable');

// O navegador nunca trata a imagem como outra coisa.
header('X-Content-Type-Options: nosniff');

echo $logo['data'];
