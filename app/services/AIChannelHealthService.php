<?php

namespace app\services;

use app\models\AIChannel;

/**
 * AI 渠道健康检查服务
 *
 * 用途：
 * - 可被 CLI 脚本或后台定时任务调用，批量测试所有启用渠道的可用性
 * - 自动更新 ai_channels.test_status / test_response_time / last_test_at
 */
class AIChannelHealthService
{
    /**
     * 批量健康检查所有启用渠道
     *
     * @param int|null $channelId 只检查指定渠道（可选）
     * @return array 结果汇总
     */
    public static function run(?int $channelId = null): array
    {
        $channels = AIChannel::all();
        $results = [];

        foreach ($channels as $ch) {
            if (($ch['status'] ?? '') !== 'enabled') {
                continue;
            }
            if ($channelId !== null && (int)$ch['id'] !== $channelId) {
                continue;
            }

            $id = (int)$ch['id'];
            $res = AIChannel::testConnection($id, $ch['test_model'] ?? null);
            $results[] = [
                'id' => $id,
                'name' => $ch['name'] ?? '',
                'success' => !empty($res['success']),
                'message' => $res['message'] ?? '',
                'latency_ms' => $res['latency_ms'] ?? null,
            ];
        }

        return $results;
    }
}

