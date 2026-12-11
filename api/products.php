<?php

require_once __DIR__ . '/../config/auth.php';

api_require_login();

$marketId = market_id();

require_once __DIR__ . '/../config/stock.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $stmt = $pdo->query("
        SELECT
            p.id,
            p.name,
            p.price,
            p.stock,
            p.category_id,
            c.name AS category_name
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE p.active = 1
          AND p.market_id = {$marketId}
        ORDER BY c.name ASC, p.name ASC
    ");

    $products = $stmt->fetchAll();

    foreach ($products as &$product) {

        $product['stock'] = (int) $product['stock'];

        $product['stock_level'] = stock_level($product['stock']);

    }

    unset($product);

    echo json_encode([
        'success' => true,
        'products' => $products
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar produtos.'
    ], JSON_UNESCAPED_UNICODE);
}