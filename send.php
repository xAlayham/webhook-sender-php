<?php

declare(strict_types=1);

require_once __DIR__ . '/src/config.php';
require_once __DIR__ . '/src/event.php';
require_once __DIR__ . '/src/sender.php';

$config = load_config(__DIR__ . '/.env');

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

$result = send_attempt($url, $body, $config['DRIMIFY_SECRET']);

echo "Event: {$event['event_id']}\n";
echo "URL:   {$url}\n";
echo "Code:  {$result['code']}\n";
echo 'Error: ' . ($result['error'] ?? 'none') . "\n";