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
