<?php

declare(strict_types=1);

require_once __DIR__ . '/signing.php';

function send_attempt(string $url, string $body, string $secret): array
{
    $timestamp = time();
    $signature = sign_payload($timestamp, $body, $secret);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            "X-Drimify-Timestamp: {$timestamp}",
            "X-Drimify-Signature: {$signature}",
        ],
    ]);

    $responseBody = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if (curl_errno($ch) !== 0) {
        $error = curl_error($ch);
    } elseif ($code < 200 || $code >= 300) {
        $error = (string) $responseBody;
    } else {
        $error = null;
    }

    return ['code' => $code, 'errno' => curl_errno($ch), 'error' => $error];
}