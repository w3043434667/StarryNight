<?php

// 简单 CLI 入口：php public/admin/cli/ai_channel_health.php [channel_id]

use app\services\AIChannelHealthService;

require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/../../../app/bootstrap.php';

$channelId = null;
if (isset($argv[1]) && ctype_digit($argv[1])) {
    $channelId = (int)$argv[1];
}

$results = AIChannelHealthService::run($channelId);

foreach ($results as $r) {
    $status = $r['success'] ? 'OK' : 'FAIL';
    $latency = $r['latency_ms'] !== null ? $r['latency_ms'] . 'ms' : '-';
    echo sprintf(
        "[%s] #%d %s - %s (latency: %s)\n",
        $status,
        $r['id'],
        $r['name'],
        $r['message'],
        $latency
    );
}

if (empty($results)) {
    echo "No enabled AI channels to check.\n";
}

