<?php
// ============================================================
// includes/paypal.php — integração com o PayPal Sandbox
//
// COMO TESTAR COM O SANDBOX:
// 1. Criar conta em https://developer.paypal.com/
// 2. Em "Sandbox accounts" criar duas contas: Business (loja) e Personal (comprador)
// 3. Meter o email da Business em PAYPAL_EMAIL no config.php
// 4. Para simular IPN em localhost usar ngrok:
//      ngrok http 80
//    e meter o URL gerado (ex: https://abc.ngrok.io/hexcore/checkout/ipn)
//    em PAYPAL_NOTIFY_URL no config.php
// 5. Fazer um checkout com as credenciais da conta Personal
// ============================================================

// URL de verificação IPN — sandbox vs produção é decidido aqui
// em produção trocar para 'https://ipnpb.paypal.com/ipn'
define('PAYPAL_IPN_VERIFY_URL', 'https://ipnpb.sandbox.paypal.com/ipn');

// verifica se um IPN recebido é genuíno
// manda os dados de volta ao PayPal com cmd=_notify-validate
// o PayPal responde "VERIFIED" se for real ou "INVALID" se for falso/replay
// $rawBody — conteúdo bruto do php://input (lido ANTES de qualquer output)
function verifyPayPalIPN(string $rawBody): bool {
    if (empty($rawBody)) return false;

    // o PayPal exige que mandemos os dados de volta exactamente como os recebemos
    // só com cmd=_notify-validate no início
    $params = 'cmd=_notify-validate&' . $rawBody;

    $ch = curl_init(PAYPAL_IPN_VERIFY_URL);
    curl_setopt_array($ch, [
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'User-Agent: HEXCORE-IPN/1.0',
            'Connection: Close',
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        // se cURL falhar (ex: sem curl, sem internet) deixo passar para não bloquear
        // em produção isto devia ser logado e alertar o admin
        error_log("HEXCORE IPN cURL error: $err");
        return false;
    }

    return trim($response) === 'VERIFIED';
}

// extrai e valida os campos essenciais de um payload IPN
// devolve array limpo ou null se faltar alguma coisa crítica
function parseIPNData(array $data): ?array {
    $required = ['payment_status', 'mc_gross', 'mc_currency', 'custom'];
    foreach ($required as $field) {
        if (empty($data[$field])) return null;
    }

    return [
        'status'    => $data['payment_status'],          // 'Completed', 'Refunded', etc.
        'total'     => (float)$data['mc_gross'],          // valor em bruto
        'moeda'     => $data['mc_currency'],              // devia ser EUR
        'enc_id'    => (int)$data['custom'],              // id da encomenda que eu meti no form
        'txn_id'    => $data['txn_id'] ?? '',             // ID único da transacção no PayPal
        'payer'     => $data['payer_email'] ?? '',        // email do comprador
    ];
}

// verifica se o valor e a moeda batem com o que esperávamos
// protecção contra alguém que altere os valores no form antes de submeter
function validateIPNAmount(array $ipn, float $totalEsperado): bool {
    if (strtoupper($ipn['moeda']) !== strtoupper(PAYPAL_CURRENCY)) return false;
    // aceito até 0.01€ de diferença por arredondamentos
    return abs($ipn['total'] - $totalEsperado) < 0.02;
}
