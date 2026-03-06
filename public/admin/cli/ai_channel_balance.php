#!/usr/bin/env php
<?php
/**
 * AI 渠道余额自动更新 CLI 脚本
 *
 * 用法：
 *   php public/admin/cli/ai_channel_balance.php          # 更新所有启用渠道
 *   php public/admin/cli/ai_channel_balance.php 3       # 只更新渠道 ID=3
 *
 * 建议添加到 crontab：
 *   # 每 6 小时更新一次余额
 *   0 */6 * * * cd /path/to/project && php public/admin/cli/ai_channel_balance.php >> /var/log/ai_channel_balance.log 2>&1
 */

require_once __DIR__ . '/../../../app/bootstrap.php';

use app\services\AIChannelBalanceService;

$channelId = isset($argv[1]) ? (int)$argv[1] : null;

echo "[" . date('Y-m-d H:i:s') . "] 开始更新 AI 渠道余额...\n";

$results = AIChannelBalanceService::updateAll($channelId);

$successCount = 0;
$failCount = 0;
$alertCount = 0;

foreach ($results as $r) {
    if ($r['success']) {
        $successCount++;
        $balance = $r['balance'] !== null ? sprintf('$%.2f', $r['balance']) : '未知';
        $alertMark = $r['alert'] ? ' [⚠️ 余额不足]' : '';
        echo sprintf(
            "[OK] #%d %s - 余额: %s%s\n",
            $r['id'],
            $r['name'],
            $balance,
            $alertMark
        );
        if ($r['alert']) {
            $alertCount++;
        }
    } else {
        $failCount++;
        echo sprintf(
            "[FAIL] #%d %s - %s\n",
            $r['id'],
            $r['name'],
            $r['message']
        );
    }
}

echo sprintf(
    "\n更新完成：成功 %d，失败 %d，余额不足告警 %d\n",
    $successCount,
    $failCount,
    $alertCount
);

exit($failCount > 0 ? 1 : 0);
