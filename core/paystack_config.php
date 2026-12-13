/*

AI Contribution: 100%
Individual Contribution: 0% 

AI-Assisted Sections: all functions ; paystack_request() ; paystack payment initiation and verification logic ; error handling and response parsing ; cURL request setup and execution ; JSON encoding/decoding ; HTTP status code checking ; exception throwing for error cases ; configuration constants for Paystack integration.




*/


<?php
require_once __DIR__ . '/core.php';

//
define('PAYSTACK_PUBLIC_KEY', 'pk_test_ab99259c7e116c0d25d1ea820f3c90cbc41e3805');
define('PAYSTACK_SECRET_KEY', 'sk_test_17f2af91f18db852b0f58a2ebdb827883b9d36f5');
define('PAYSTACK_CURRENCY', 'GHS');
define('PAYSTACK_CALLBACK_URL', BASE_URL . '/actions/paystack_callback_action.php');

function paystack_request($method, $endpoint, array $payload = null)
{
    $url = 'https://api.paystack.co' . $endpoint;
    $ch = curl_init($url);

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? []));
    }

    $rawResponse = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($rawResponse === false || $curlErr !== '') {
        throw new RuntimeException('Paystack connection error: ' . $curlErr);
    }

    $decoded = json_decode($rawResponse, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Invalid response from Paystack.');
    }

    if ($httpCode < 200 || $httpCode >= 300 || empty($decoded['status'])) {
        $msg = $decoded['message'] ?? ('Paystack HTTP ' . $httpCode);
        throw new RuntimeException('Paystack error: ' . $msg);
    }

    return $decoded;
}