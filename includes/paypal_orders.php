<?php
// ============================================================
// paypal_orders.php — PayPal Orders API v2 (JS SDK popup)
// ============================================================

function paypalGetAccessToken(): string {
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
    $res = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($res, true);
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
    $res = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($res, true);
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
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true) ?? [];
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
