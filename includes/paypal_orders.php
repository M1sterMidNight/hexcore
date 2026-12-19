<?php
// ============================================================
// paypal_orders.php — PayPal Orders API v2 (JS SDK popup)
// ============================================================

// escreve no log do PHP porque é que um pedido ao PayPal falhou
// (para o cliente só aparece "Erro ao contactar PayPal"; o motivo verdadeiro fica aqui)
function paypalLogFalha(string $onde, int $http, string $erroCurl, $resposta): void {
    error_log('[PayPal] falhou ao ' . $onde . ' — HTTP ' . $http
        . ($erroCurl !== '' ? ' — cURL: ' . $erroCurl : '')
        . ' — resposta: ' . substr(is_string($resposta) ? $resposta : '', 0, 500));
}

function paypalGetAccessToken(): string {
    if (PAYPAL_CLIENT_ID === '' || PAYPAL_CLIENT_SECRET === '') {
        error_log('[PayPal] faltam as chaves PAYPAL_CLIENT_ID e PAYPAL_CLIENT_SECRET em config/secrets.php');
        return '';
    }
    $ch = curl_init(PAYPAL_API_BASE . '/v1/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET,
        CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $res  = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    $data = json_decode((string)$res, true);
    if (empty($data['access_token'])) paypalLogFalha('pedir o token', $http, $erro, $res);
    return $data['access_token'] ?? '';
}

function paypalCreateOrder(float $total, int $encId, string $token): string {
    $body = json_encode([
        'intent'         => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => 'HX-' . $encId,
            'amount'       => [
                'currency_code' => PAYPAL_CURRENCY,
                'value'         => number_format($total, 2, '.', ''),
            ],
        ]],
        'application_context' => [
            'brand_name'          => 'HEXCORE',
            'landing_page'        => 'LOGIN',
            'user_action'         => 'PAY_NOW',
            'return_url'          => PAYPAL_RETURN_URL,
            'cancel_url'          => PAYPAL_CANCEL_URL,
        ],
    ]);

    $ch = curl_init(PAYPAL_API_BASE . '/v2/checkout/orders');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $res  = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    $data = json_decode((string)$res, true);
    if (empty($data['id'])) paypalLogFalha('criar a ordem da encomenda ' . $encId, $http, $erro, $res);
    return $data['id'] ?? '';
}

function paypalCaptureOrder(string $orderId, string $token): array {
    $ch = curl_init(PAYPAL_API_BASE . '/v2/checkout/orders/' . $orderId . '/capture');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS     => '{}',
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $res  = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    $data = json_decode((string)$res, true);
    if (!is_array($data)) $data = [];
    if (($data['status'] ?? '') !== 'COMPLETED') paypalLogFalha('capturar a ordem ' . $orderId, $http, $erro, $res);
    return $data;
}

// lê uma ordem do PayPal (referência, valor e estado) — usado para a confirmar antes de cobrar
function paypalGetOrder(string $orderId, string $token): array {
    [$http, $data] = paypalPaymentsRequest('/v2/checkout/orders/' . rawurlencode($orderId), $token);
    if ($http !== 200) paypalLogFalha('ler a ordem ' . $orderId, $http, '', json_encode($data));
    return $data;
}

// ---------- reembolsos (Payments API v2) ----------

// devolve dinheiro de uma captura; $valor no formato "12.50"
// $requestId é a chave de idempotência: repetir o pedido com a mesma chave nunca devolve duas vezes
// devolve [código HTTP, resposta] — código 0 = sem ligação
function paypalRefundCapture(string $captureId, string $valor, string $requestId, string $token, string $nota = ''): array {
    return paypalPaymentsRequest('/v2/payments/captures/' . rawurlencode($captureId) . '/refund', $token, [
        'amount'        => ['currency_code' => PAYPAL_CURRENCY, 'value' => $valor],
        'note_to_payer' => $nota,
    ], $requestId);
}

// consulta o estado de um reembolso que o PayPal deixou pendente
function paypalGetRefund(string $refundId, string $token): array {
    return paypalPaymentsRequest('/v2/payments/refunds/' . rawurlencode($refundId), $token);
}

// GET quando não há corpo, POST quando há
function paypalPaymentsRequest(string $path, string $token, ?array $body = null, string $requestId = ''): array {
    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $token];
    $ch      = curl_init(PAYPAL_API_BASE . $path);
    if ($body !== null) {
        $headers[] = 'PayPal-Request-Id: ' . $requestId;
        $headers[] = 'Prefer: return=representation';
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body)]);
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $res  = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = is_string($res) ? json_decode($res, true) : null;
    return [$http, is_array($data) ? $data : []];
}
