<?php

header('Content-Type: application/json; charset=utf-8');


/*
|--------------------------------------------------------------------------
| ADMINISTRADOR
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';

api_require_login();

$marketId = market_id();


/*
|--------------------------------------------------------------------------
| BANCO + SEGURANÇA
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../config/payments.php';


/*
|--------------------------------------------------------------------------
| APENAS POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Método não permitido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| RECEBER JSON
|--------------------------------------------------------------------------
*/

$input = json_decode(
    file_get_contents('php://input'),
    true
);


if (!is_array($input)) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Dados inválidos.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| CSRF
|--------------------------------------------------------------------------
*/

if (
    !csrf_validate(
        $input['csrf_token'] ?? null
    )
) {

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Solicitação inválida.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| DADOS
|--------------------------------------------------------------------------
*/

$personId = filter_var(
    $input['person_id'] ?? null,
    FILTER_VALIDATE_INT
);

$status = $input['status'] ?? 'pending';

$items = $input['items'] ?? [];

$manualAmount = $input['manual_amount'] ?? null;

$paymentMethod = $input['payment_method'] ?? null;

$discountAmount = $input['discount_amount'] ?? 0;


/*
|--------------------------------------------------------------------------
| VALOR RECEBIDO (opcional, só para compra já paga)
|--------------------------------------------------------------------------
|
| O que passar do total calculado vira gorjeta.
|
*/

$receivedTotal = $input['received_total'] ?? null;

if ($receivedTotal !== null) {

    if (
        !is_numeric($receivedTotal) ||
        (float) $receivedTotal < 0
    ) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Valor recebido inválido.'
        ], JSON_UNESCAPED_UNICODE);

        exit;

    }

    $receivedTotal = round((float) $receivedTotal, 2);

}


/*
|--------------------------------------------------------------------------
| OBSERVAÇÃO (opcional, até 255 caracteres)
|--------------------------------------------------------------------------
*/

$notes = $input['notes'] ?? '';

$notes =
    is_string($notes)
        ? trim($notes)
        : '';

$notes =
    function_exists('mb_substr')
        ? mb_substr($notes, 0, 255)
        : substr($notes, 0, 255);

if ($notes === '') {

    $notes = null;

}

$purchaseCourtesy =
    filter_var(
        $input['courtesy'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    );

if (
    !is_numeric($discountAmount) ||
    (float) $discountAmount < 0
) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Desconto inválido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;

}

$discountAmount = round((float) $discountAmount, 2);


/*
|--------------------------------------------------------------------------
| DESCONTO, CORTESIA E VALOR MANUAL: SÓ ADMINISTRADOR
|--------------------------------------------------------------------------
|
| O vendedor só lança produtos, pelo preço cadastrado.
|
*/

$hasItemCourtesy = false;

foreach ((is_array($items) ? $items : []) as $item) {

    if (
        is_array($item) &&
        filter_var(
            $item['courtesy'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        )
    ) {

        $hasItemCourtesy = true;

    }

}

if (
    !is_admin() &&
    (
        $discountAmount > 0 ||
        $purchaseCourtesy ||
        $hasItemCourtesy
    )
) {

    auth_api_deny(
        403,
        'Somente o administrador pode dar desconto ou cortesia.'
    );

}

if (
    !is_admin() &&
    $manualAmount !== null &&
    $manualAmount !== ''
) {

    auth_api_deny(
        403,
        'Somente o administrador pode lançar valor manual.'
    );

}


/*
|--------------------------------------------------------------------------
| VALIDAR VALOR MANUAL
|--------------------------------------------------------------------------
|
| Aceita tanto "47,36" quanto "47.36".
|
*/

if (
    $manualAmount !== null &&
    $manualAmount !== ''
) {

    $manualAmount = str_replace(
        ',',
        '.',
        trim((string) $manualAmount)
    );


    if (
        !is_numeric($manualAmount) ||
        (float) $manualAmount <= 0
    ) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Valor manual inválido.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }


    $manualAmount = round(
        (float) $manualAmount,
        2
    );

} else {

    $manualAmount = null;

}


/*
|--------------------------------------------------------------------------
| TIPO DA COMPRA
|--------------------------------------------------------------------------
*/

$isManual = $manualAmount !== null;


/*
|--------------------------------------------------------------------------
| VALIDAÇÕES
|--------------------------------------------------------------------------
*/

if (!$personId) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Pessoa não informada.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


if (!in_array(
    $status,
    ['pending', 'paid'],
    true
)) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Status inválido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| COMPRA JÁ PAGA PRECISA DA FORMA DE PAGAMENTO
|--------------------------------------------------------------------------
*/

if (
    $isManual &&
    !payment_method_valid($paymentMethod)
) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Selecione a forma de pagamento.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| VALIDAR PRODUTOS QUANDO NÃO FOR MANUAL
|--------------------------------------------------------------------------
*/

if (
    !$isManual &&
    (
        !is_array($items) ||
        count($items) === 0
    )
) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Nenhum produto informado.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| INICIAR TRANSAÇÃO
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | VALIDAR PESSOA
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT id
        FROM people
        WHERE id = ?
          AND market_id = {$marketId}
          AND active = 1
        LIMIT 1
    ");

    $stmt->execute([
        $personId
    ]);


    if (!$stmt->fetch()) {

        throw new Exception(
            'Pessoa não encontrada.'
        );

    }


    /*
    |--------------------------------------------------------------------------
    | PREPARAR PRODUTOS
    |--------------------------------------------------------------------------
    */

    $validatedItems = [];

    $total = 0;


    /*
    |--------------------------------------------------------------------------
    | COMPRA MANUAL
    |--------------------------------------------------------------------------
    */

    if ($isManual) {

        $total = $manualAmount;

    }


    /*
    |--------------------------------------------------------------------------
    | COMPRA NORMAL
    |--------------------------------------------------------------------------
    */

    else {

        $productStmt = $pdo->prepare("
            SELECT
                id,
                price,
                cost_price,
                stock
            FROM products
            WHERE id = ?
              AND market_id = {$marketId}
              AND active = 1
            LIMIT 1
            FOR UPDATE
        ");

        $requestedQuantities = [];


        foreach ($items as $item) {

            $productId = filter_var(
                $item['product_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $quantity = filter_var(
                $item['quantity'] ?? null,
                FILTER_VALIDATE_INT
            );


            if (!$productId || !$quantity) {

                throw new Exception(
                    'Produto ou quantidade inválida.'
                );

            }


            if ($quantity < 1) {

                throw new Exception(
                    'Quantidade inválida.'
                );

            }

            $requestedQuantities[$productId] =
                ($requestedQuantities[$productId] ?? 0) +
                $quantity;


            /*
            |--------------------------------------------------------------------------
            | BUSCAR PREÇO NO BANCO
            |--------------------------------------------------------------------------
            |
            | Nunca confiamos no preço enviado pelo navegador.
            |
            */

            $productStmt->execute([
                $productId
            ]);


            $product =
                $productStmt->fetch(
                    PDO::FETCH_ASSOC
                );


            if (!$product) {

                throw new Exception(
                    'Produto não encontrado.'
                );

            }

            if ($requestedQuantities[$productId] > (int) $product['stock']) {

                throw new Exception(
                    'Estoque insuficiente para este produto.'
                );

            }


            $unitPrice =
                (float) $product['price'];

            $unitCost =
                (float) $product['cost_price'];

            $itemCourtesy =
                $purchaseCourtesy ||
                filter_var(
                    $item['courtesy'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );


            $subtotal =
                $itemCourtesy
                    ? 0
                    : $unitPrice * $quantity;


            $total += $subtotal;


            $validatedItems[] = [

                'product_id' =>
                    $productId,

                'quantity' =>
                    $quantity,

                'unit_price' =>
                    $unitPrice,

                'unit_cost' =>
                    $unitCost,

                'subtotal' =>
                    $subtotal,

                'courtesy' =>
                    $itemCourtesy

            ];

        }

    }


    $discountApplied = min(
        $discountAmount,
        $total
    );

    $total = round(
        $total - $discountApplied,
        2
    );

    $autoPaid = $total === 0.0;

    if (
        $status === 'paid' &&
        !$autoPaid &&
        !payment_method_valid($paymentMethod)
    ) {
        throw new Exception('Selecione a forma de pagamento.');
    }


    /*
    |--------------------------------------------------------------------------
    | CRIAR PURCHASE
    |--------------------------------------------------------------------------
    |
    | Toda compra nasce pendente. Se já foi paga,
    | o pagamento é registrado logo abaixo, com a
    | forma de pagamento e o juros.
    |
    */

    $stmt = $pdo->prepare("
        INSERT INTO purchases
        (
            market_id,
            person_id,
            total,
            status,
            paid_at,
            discount_amount,
            is_courtesy,
            notes,
            created_by
        )
        VALUES
        (
            {$marketId},
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?
        )
    ");


    $stmt->execute([

        $personId,

        number_format(
            $total,
            2,
            '.',
            ''
        ),

        $autoPaid ? 'paid' : 'pending',

        $autoPaid ? date('Y-m-d H:i:s') : null,

        number_format($discountApplied, 2, '.', ''),

        $purchaseCourtesy ? 1 : 0,

        $notes,

        // Quem lançou a venda.
        current_account_id()

    ]);


    $purchaseId =
        (int) $pdo->lastInsertId();


    /*
    |--------------------------------------------------------------------------
    | CRIAR ITENS
    |--------------------------------------------------------------------------
    |
    | Compra manual não possui produtos.
    |
    */

    if (!$isManual) {

        $itemStmt = $pdo->prepare("
            INSERT INTO purchase_items
            (
                market_id,
                purchase_id,
                product_id,
                quantity,
                unit_price,
                unit_cost,
                subtotal,
                is_courtesy
            )
            VALUES
            (
                {$marketId},
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?
            )
        ");


        /*
        |--------------------------------------------------------------------------
        | BAIXA NO ESTOQUE
        |--------------------------------------------------------------------------
        |
        | A venda é bloqueada se a quantidade solicitada
        | não estiver disponível em estoque.
        |
        */

        $stockStmt = $pdo->prepare("
            UPDATE products
            SET stock = stock - ?
            WHERE id = ?
              AND market_id = {$marketId}
            LIMIT 1
        ");


        foreach ($validatedItems as $item) {

            $itemStmt->execute([

                $purchaseId,

                $item['product_id'],

                $item['quantity'],

                $item['unit_price'],

                $item['unit_cost'],

                $item['subtotal']

                ,

                $item['courtesy'] ? 1 : 0

            ]);


            $stockStmt->execute([

                $item['quantity'],

                $item['product_id']

            ]);

        }

    }


    /*
    |--------------------------------------------------------------------------
    | PAGAMENTO
    |--------------------------------------------------------------------------
    */

    $payment = null;

    if ($status === 'paid' && !$autoPaid) {

        $payment =
            payment_pay_purchase(
                $pdo,
                $purchaseId,
                $paymentMethod,
                $receivedTotal
            );

    }


    /*
    |--------------------------------------------------------------------------
    | CONFIRMAR
    |--------------------------------------------------------------------------
    */

    $pdo->commit();


    /*
    |--------------------------------------------------------------------------
    | RESPOSTA
    |--------------------------------------------------------------------------
    */

    echo json_encode([

        'success' => true,

        'message' =>
            'Compra registrada com sucesso!',

        'purchase_id' =>
            $purchaseId,

        'total' =>
            $total,

        'discount_amount' =>
            $discountApplied,

        'courtesy' =>
            $purchaseCourtesy,

        'manual' =>
            $isManual,

        'payment' =>
            $payment

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {


    /*
    |--------------------------------------------------------------------------
    | DESFAZER TUDO
    |--------------------------------------------------------------------------
    */

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }


    http_response_code(500);


    echo json_encode([

        'success' => false,

        'message' =>
            $e->getMessage()

    ], JSON_UNESCAPED_UNICODE);

}
