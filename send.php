<?php

declare(strict_types=1);

require_once __DIR__ . '/src/config.php';
require_once __DIR__ . '/src/event.php';
require_once __DIR__ . '/src/sender.php';
require_once __DIR__ . '/src/db.php';

$config = load_config(__DIR__ . '/.env');
$db = open_db(__DIR__ . '/webhooks.db');

$mode = $argv[1] ?? '';
if (!in_array($mode, ['', 'fail', 'slow', 'flaky'], true)) {
    echo "Usage: php send.php [fail|slow|flaky]\n";
    exit(1);
}

$url = rtrim($config['DRIMIFY_BASE_URL'], '/') . '/hooks/' . $config['DRIMIFY_ENDPOINT_ID'];
if ($mode !== '') {
    $url .= '/' . $mode;
}

$event = make_event();
$body = json_encode($event, JSON_THROW_ON_ERROR);
save_event($db, $event['event_id'], $url, $body);

echo "Event: {$event['event_id']}\n";
echo "URL:   {$url}\n";

$delays = [2, 4];
$maxAttempts = count($delays) + 1;

for ($n = 1; $n <= $maxAttempts; $n++) {
    $result = send_attempt($url, $body, $config['DRIMIFY_SECRET']);
    $code = $result['code'];
    record_attempt($db, $event['event_id'], $n, $code, $result['error']);
    echo "Attempt {$n}: code {$code}, error: " . ($result['error'] ?? 'none') . "\n";

    if ($code >= 200 && $code < 300) {
        set_event_status($db, $event['event_id'], 'delivered', null);
        echo "Status: delivered\n";
        break;
    }

    if ($code >= 400 && $code < 500 && $code !== 429) {
        $reason = "HTTP {$code}, not retried: {$result['error']}";
        set_event_status($db, $event['event_id'], 'failed', $reason);
        echo "Status: failed ({$reason})\n";
        break;
    }

    if ($n === $maxAttempts) {
        $reason = "Gave up after {$maxAttempts} attempts. Last error: {$result['error']}";
        set_event_status($db, $event['event_id'], 'failed', $reason);
        echo "Status: failed ({$reason})\n";
        break;
    }

    $wait = $delays[$n - 1];
    echo "Retrying in {$wait}s\n";
    sleep($wait);
}