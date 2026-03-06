<?php

namespace app\services;

use app\models\AIChannel;
use app\services\Ai\ChannelBalanceClient;

/**
 * AI 渠道余额自动更新服务
 *
 * 用途：
 * - 从上游 API 获取渠道余额并自动更新到数据库
 * - 余额不足时触发告警（记录日志，可扩展为发送通知）
 * - 余额查询请求统一委托给 ai 目录下的客户端
 */
class AIChannelBalanceService
{
    /**
     * 余额不足告警阈值（美元）
     * 可通过环境变量 CHANNEL_BALANCE_ALERT_THRESHOLD 配置，默认 10
     */
    private static function getAlertThreshold(): float
    {
        $threshold = get_env('CHANNEL_BALANCE_ALERT_THRESHOLD', '10');
        return (float)$threshold;
    }

    /**
     * 批量更新所有启用渠道的余额
     *
     * @param int|null $channelId 只更新指定渠道（可选）
     * @return array 结果汇总
     */
    public static function updateAll(?int $channelId = null): array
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
            $result = self::updateBalance($id);
            $results[] = [
                'id' => $id,
                'name' => $ch['name'] ?? '',
                'success' => !empty($result['success']),
                'balance' => $result['balance'] ?? null,
                'message' => $result['message'] ?? '',
                'alert' => !empty($result['alert']),
            ];
        }

        return $results;
    }

    /**
     * 更新单个渠道的余额
     *
     * @param int $channelId 渠道ID
     * @return array 更新结果
     */
    public static function updateBalance(int $channelId): array
    {
        $channel = AIChannel::find($channelId);
        if (!$channel) {
            return ['success' => false, 'message' => '渠道不存在'];
        }

        $result = ChannelBalanceClient::fetchBalance($channel);
        if (($result['code'] ?? null) !== 0) {
            return [
                'success' => false,
                'message' => (string)($result['message'] ?? '无法获取余额信息'),
            ];
        }

        $balance = $result['data']['balance'] ?? null;
        if (!is_numeric($balance)) {
            return ['success' => false, 'message' => '余额接口未返回有效余额'];
        }
        $balance = (float)$balance;

        $updated = AIChannel::updateBalance($channelId, $balance);
        if (!$updated) {
            return ['success' => false, 'message' => '更新数据库失败'];
        }

        $alert = false;
        $alertThreshold = self::getAlertThreshold();
        if ($balance < $alertThreshold) {
            $alert = true;
            $alertMessage = sprintf(
                '渠道 #%d (%s) 余额不足：当前余额 $%.2f，低于告警阈值 $%.2f',
                $channelId,
                $channel['name'] ?? '未知',
                $balance,
                $alertThreshold
            );
            error_log('[AI Channel Balance Alert] ' . $alertMessage);
        }

        return [
            'success' => true,
            'balance' => $balance,
            'message' => (string)($result['message'] ?? '余额更新成功'),
            'alert' => $alert,
        ];
    }
}
