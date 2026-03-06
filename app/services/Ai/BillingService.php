<?php

namespace app\services\ai;

use app\models\UserLimit;
use app\models\UserAIDailyUsage;
use app\models\UserTokenBalance;
use app\services\AIFreeQuotaService;
use app\services\NovelAIService;

/**
 * AI 计费与免费额度统一服务（新位置）
 *
 * - 负责免费额度分配 / 付费部分计价 / 余额检查
 * - 提供“预估 + 结算 + 统一错误码”能力，供各业务复用
 */
class BillingService
{
    /**
     * 预估本次调用的免费/付费字符与星夜币消耗
     *
     * @return array{
     *   total_chars:int,
     *   free_chars:int,
     *   paid_chars:int,
     *   coins_cost:float,
     *   has_free_quota:bool,
     *   has_enough_tokens:bool|null
     * }
     */
    public static function estimateUserCost(
        int $userId,
        int $channelId,
        string $modelName,
        int $inputChars,
        int $expectedOutputChars,
        bool $isFreeChannel
    ): array {
        $total = max(0, $inputChars + $expectedOutputChars);

        // 1. 计算免费额度还能覆盖多少字符
        [$free, $paid] = self::applyFreeQuota($userId, $total);
        $hasFreeQuota = $free > 0;

        // 2. 计算需要的星夜币
        $coins = 0.0;
        if ($paid > 0) {
            if ($isFreeChannel) {
                $coins = NovelAIService::calculateCoinsCostWithFreeQuota(
                    $channelId,
                    $modelName,
                    $inputChars,
                    $expectedOutputChars,
                    $paid,
                    $total
                );
            } else {
                $coins = NovelAIService::calculateCoinsCost(
                    $channelId,
                    $modelName,
                    $inputChars,
                    $expectedOutputChars
                );
            }
        }

        // 3. 判断余额是否足够（仅在确实需要扣费时检查）
        $hasEnoughTokens = null;
        if ($coins > 0) {
            $hasEnoughTokens = UserTokenBalance::hasEnoughTokens($userId, (int)ceil($coins));
        }

        return [
            'total_chars' => $total,
            'free_chars' => $free,
            'paid_chars' => $paid,
            'coins_cost' => $coins,
            'has_free_quota' => $hasFreeQuota,
            'has_enough_tokens' => $hasEnoughTokens,
        ];
    }

    /**
     * 简单预检：返回 ok + reason_code + 面向用户的 message
     *
     * @return array{ok:bool, reason_code:string|null, message:string, detail:array}
     */
    public static function precheckAndEstimate(
        int $userId,
        int $channelId,
        string $modelName,
        int $inputChars,
        int $expectedOutputChars,
        bool $isFreeChannel
    ): array {
        $est = self::estimateUserCost(
            $userId,
            $channelId,
            $modelName,
            $inputChars,
            $expectedOutputChars,
            $isFreeChannel
        );

        $reason = null;
        $message = '本次调用预计消耗 ' . ($est['total_chars'] ?? 0) . ' 个字符';

        if ($est['paid_chars'] > 0 && !$est['has_enough_tokens']) {
            $reason = 'token_not_enough';
            $message = '本次生成预计需要约 ' . (int)ceil($est['coins_cost']) . ' 星夜币，当前余额不足，请先充值后再试。';
        }

        return [
            'ok' => $reason === null,
            'reason_code' => $reason,
            'message' => $message,
            'detail' => $est,
        ];
    }

    /**
     * 应用每日免费额度，返回 [freeChars, paidChars]
     */
    public static function applyFreeQuota(int $userId, int $totalChars): array
    {
        $limits = UserLimit::getLimitsByUserId($userId);
        $dailyLimit = (int)($limits['daily_word_limit'] ?? 0);

        if ($dailyLimit <= 0) {
            return [0, $totalChars];
        }

        $today = AIFreeQuotaService::getQuotaDate();
        $usage = UserAIDailyUsage::getOrCreate($userId, $today);
        $used = (int)($usage['free_used_chars'] ?? 0);
        $remaining = max(0, $dailyLimit - $used);

        $free = min($remaining, $totalChars);
        $paid = max(0, $totalChars - $free);

        return [$free, $paid];
    }

    /**
     * 记录本次实际用量（免费 + 付费）
     */
    public static function addUsage(int $userId, int $freeChars, int $paidChars): void
    {
        $today = AIFreeQuotaService::getQuotaDate();
        UserAIDailyUsage::addUsage($userId, $today, $freeChars, $paidChars);
    }
}

