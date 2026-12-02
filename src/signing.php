<?php
declare(strict_types=1);

function sign_payload(int $timestamp, string $body, string $secret): string {
    $message = "{$timestamp}.{$body}";
    $signature = hash_hmac('sha256', $message, $secret);
    return 'sha256=' . $signature;
}
