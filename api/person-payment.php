<?php

header('Content-Type: application/json; charset=utf-8');


/*
|--------------------------------------------------------------------------
| RECEBER TUDO O QUE A PESSOA DEVE
|--------------------------------------------------------------------------
|
| Gera um pagamento só para todas as compras pendentes
| da pessoa. O juros é calculado uma vez, sobre o total.
|
| Administrador e vendedor podem receber.
|
*/

require_once __DIR__ . '/../config/auth.php';

api_require_login();

require_once __DIR__ . '/../config/security.php';

require_once __DIR__ . '/../config/payments.php';


/*
|--------------------------------------------------------------------------
| APENAS POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    auth_api_deny(
        405,
        'Método não permitido.'
    );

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

    auth_api_deny(
        400,
        'Dados inválidos.'
    );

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

    auth_api_deny(
        403,
        'Solicitação inválida.'
    );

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

if (!$personId) {

    auth_api_deny(
        400,
        'Pessoa não informada.'
    );

}


$paymentMethod = $input['payment_method'] ?? null;

if (!payment_method_valid($paymentMethod)) {

    auth_api_deny(
        400,
        'Selecione a forma de pagamento.'
    );

}


$receivedTotal = $input['received_total'] ?? null;

if ($receivedTotal !== null) {

    if (
        !is_numeric($receivedTotal) ||
        (float) $receivedTotal < 0
    ) {

        auth_api_deny(
            400,
            'Valor recebido inválido.'
        );

    }

    $receivedTotal = round((float) $receivedTotal, 2);

}


/*
|--------------------------------------------------------------------------
| REGISTRAR PAGAMENTO
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();


    $payment =
        payment_pay_person(
            $pdo,
            $personId,
            $paymentMethod,
            $receivedTotal
        );


    if (!$payment) {

        throw new Exception(
            'Esta pessoa não tem compras pendentes.'
        );

    }


    $pdo->commit();


    echo json_encode([

        'success' => true,

        'message' =>
            'Pagamento registrado com sucesso.',

        'payment' =>
            $payment

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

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
