<?php
declare(strict_types=1);
require __DIR__ . '/../src/signing.php';

$secret = 'test_secret_example';
$timestamp = 1793614542;
$body = '{"event_id":"evt_7f3c2a91","event_type":"game.completed","occurred_at":"2026-11-02T10:15:42Z","game":{"id":"gm_4821","name":"Winter Spin the Wheel"},"player":{"id":"pl_93b1e0","opted_in":true},"result":{"score":1250,"won":true,"prize":"10% discount code"}}';
$expected = 'sha256=1a5c441f848fd37ef3032d3bfc66b2e5e5caff9820cbfb19b41ee3ad46acd390';

if (strlen($body) !== 256) {
    echo "FAIL: Expected body length 256, got " . strlen($body) . PHP_EOL;
    exit(1);
}

$actual = sign_payload($timestamp, $body, $secret);
if ($actual !== $expected) {
    echo "FAIL: Signature mismatch." . PHP_EOL;
    echo "Expected: {$expected}" . PHP_EOL;
    echo "Actual:   {$actual}" . PHP_EOL;
    exit(1);
}

$tamperedBody = $body;
$tamperedBody[0] = '['; 
$tamperedSignature = sign_payload($timestamp, $tamperedBody, $secret);

if ($tamperedSignature === $expected) {
    echo "FAIL: Tampered body produced the same signature." . PHP_EOL;
    exit(1);
}

echo "PASS\n";