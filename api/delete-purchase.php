<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/auth.php';

api_require_admin();

$marketId = market_id();

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../config/payments.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Método não permitido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$input = json_decode(
    file_get_contents('php://input'),
    true
);

require_once __DIR__ . '/../config/security.php';

if (
    !csrf_validate(
        $input['csrf_token'] ?? null
    )
) {

    auth_api_deny(
        403,
        'Solicitação inválida.'
    );

}

$purchaseId = filter_var(
    $input['purchase_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$purchaseId) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Compra inválida.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    $pdo->beginTransaction();

    /*
    |--------------------------------------------------------------------------
    | VERIFICAR COMPRA
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT id
        FROM purchases
        WHERE id = ?
          AND market_id = {$marketId}
        LIMIT 1
    ");

    $stmt->execute([
        $purchaseId
    ]);

    if (!$stmt->fetch()) {

        throw new Exception(
            'Compra não encontrada.'
        );
    }


    // Pagamento da compra, para recalcular depois da exclusão.
    $paymentId =
        payment_id_of_purchase(
            $pdo,
            $purchaseId
        );


    /*
    |--------------------------------------------------------------------------
    | DEVOLVER AO ESTOQUE
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        UPDATE products p

        INNER JOIN (
            SELECT
                product_id,
                SUM(quantity) AS quantity
            FROM purchase_items
            WHERE purchase_id = ?
            GROUP BY product_id
        ) pi
            ON pi.product_id = p.id

        SET p.stock = p.stock + pi.quantity

        WHERE p.deleted_at IS NULL
          AND p.market_id = {$marketId}
    ");

    $stmt->execute([
        $purchaseId
    ]);


    /*
    |--------------------------------------------------------------------------
    | REMOVER ITENS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        DELETE FROM purchase_items
        WHERE purchase_id = ?
          AND market_id = {$marketId}
    ");

    $stmt->execute([
        $purchaseId
    ]);


    /*
    |--------------------------------------------------------------------------
    | REMOVER COMPRA
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        DELETE FROM purchases
        WHERE id = ?
          AND market_id = {$marketId}
        LIMIT 1
    ");

    $stmt->execute([
        $purchaseId
    ]);


    /*
    |--------------------------------------------------------------------------
    | RECALCULAR PAGAMENTO
    |--------------------------------------------------------------------------
    */

    if ($paymentId) {

        payment_recalculate(
            $pdo,
            $paymentId
        );

    }


    /*
    |--------------------------------------------------------------------------
    | CONFIRMAR
    |--------------------------------------------------------------------------
    */

    $pdo->commit();


    echo json_encode([
        'success' => true,
        'message' => 'Compra excluída com sucesso.'
    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}