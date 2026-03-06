<?php

namespace app\services;

use app\services\ai\BillingService;

/**
 * AI 计费与免费额度统一服务
 *
 * 目标：
 * - 把“免费额度 + 星夜币扣费”的规则集中到一个地方，便于复用与调整
 * - 提供预估与结算两个阶段的接口
 */
class AIBillingService
{
    /**
     * 预估本次调用的免费/付费字符与星夜币消耗（旧入口，内部转发到 ai\BillingService）
     */
    public static function estimateUserCost(
        int $userId,
        int $channelId,
        string $modelName,
        int $inputChars,
        int $expectedOutputChars,
        bool $isFreeChannel
    ): array {
        return BillingService::estimateUserCost(
            $userId,
            $channelId,
            $modelName,
            $inputChars,
            $expectedOutputChars,
            $isFreeChannel
        );
    }

    /**
     * 应用每日免费额度，返回 [freeChars, paidChars]
     * （旧入口，内部转发到 ai\BillingService）
     */
    public static function applyFreeQuota(int $userId, int $totalChars): array
    {
        return BillingService::applyFreeQuota($userId, $totalChars);
    }

    /**
     * 记录本次实际用量（免费 + 付费）（旧入口，内部转发）
     */
    public static function addUsage(int $userId, int $freeChars, int $paidChars): void
    {
        BillingService::addUsage($userId, $freeChars, $paidChars);
    }
}

