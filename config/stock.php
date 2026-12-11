<?php

/*
|--------------------------------------------------------------------------
| ESTOQUE
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| LIMITE DE ESTOQUE BAIXO
|--------------------------------------------------------------------------
|
| Com esta quantidade ou menos, o produto aparece
| em vermelho como "acabando".
|
*/

const LOW_STOCK_LIMIT = 5;


/*
|--------------------------------------------------------------------------
| NÍVEL DO ESTOQUE
|--------------------------------------------------------------------------
|
| out = esgotado
| low = acabando
| ok  = normal
|
*/

function stock_level(
    int $stock
): string {

    if ($stock <= 0) {
        return 'out';
    }


    if ($stock <= LOW_STOCK_LIMIT) {
        return 'low';
    }


    return 'ok';
}


/*
|--------------------------------------------------------------------------
| TEXTO DO ESTOQUE
|--------------------------------------------------------------------------
*/

function stock_label(
    int $stock
): string {

    if ($stock <= 0) {
        return 'Esgotado';
    }


    return $stock . ' em estoque';
}


/*
|--------------------------------------------------------------------------
| TIPOS DE MOVIMENTO
|--------------------------------------------------------------------------
*/

const STOCK_MOVEMENT_LABELS = [

    'initial' => 'Estoque inicial',

    'restock' => 'Reabastecimento',

    'adjustment' => 'Correção'

];


/*
|--------------------------------------------------------------------------
| REGISTRAR MOVIMENTO
|--------------------------------------------------------------------------
|
| Deve ser chamado DEPOIS de atualizar products.stock,
| dentro da mesma transação: o estoque resultante é
| lido direto do produto.
|
*/

function stock_log_movement(
    PDO $pdo,
    int $productId,
    string $type,
    int $quantity
): void {

    $marketId = market_id();

    $stmt = $pdo->prepare("
        INSERT INTO stock_movements
        (
            market_id,
            product_id,
            type,
            quantity,
            stock_after,
            created_by
        )

        SELECT
            {$marketId},
            id,
            ?,
            ?,
            stock,
            ?

        FROM products

        WHERE id = ?
          AND market_id = {$marketId}
    ");

    $stmt->execute([
        $type,
        $quantity,

        // Quem mexeu no estoque.
        function_exists('current_account_id')
            ? current_account_id()
            : null,

        $productId
    ]);
}
