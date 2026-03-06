<?php

namespace app\services;

use app\models\AIChannel;
use app\models\MembershipPackage;
use app\models\Setting;
use app\models\UserLimit;
use app\models\UserAIDailyUsage;
use app\services\CacheService;
use Exception;

/**
 * 渠道选择服务类
 * 实现智能路由、负载均衡、故障转移等功能
 */
class ChannelSelectorService
{
    /**
     * 智能选择可用渠道
     * 
     * @param string|null $modelId 模型ID或模型名称
     * @param array|null $user 用户信息（包含id, free_quota等）
     * @param array|null $apiKey API密钥信息（如果通过API调用）
     * @param int|null $userCustomChannelId 用户指定的自定义渠道ID
     * @return array|null 返回选中的渠道，失败返回null
     */
    public static function selectChannel(
        ?string $modelId = null,
        ?array $user = null,
        ?array $apiKey = null,
        ?int $userCustomChannelId = null // 为兼容旧调用保留参数，但后端不再使用“用户自定义渠道”逻辑
    ): ?array {
        try {
            // 1. 免费渠道优先（无论是否有“免费额度”，只要存在可用免费渠道就直接使用）
            //    对于自建站场景，这样更符合预期：配置了免费渠道就能用，而不会因为额度计数卡住。
            $freeChannel = self::selectFreeChannel($modelId, $apiKey);
            if ($freeChannel) {
                return $freeChannel;
            }

            // 2. 选择平台提供的付费通道（使用星夜币）
            $paidChannel = self::selectPaidChannel($modelId, $apiKey);
            if ($paidChannel) {
                return $paidChannel;
            }

            return null;
        } catch (Exception $e) {
            error_log('ChannelSelectorService::selectChannel error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 检查用户是否有免费额度
     */
    public static function hasFreeQuota(array $user): bool
    {
        if (!isset($user['id'])) {
            return false;
        }

        $limits = UserLimit::getLimitsByUserId($user['id']);
        $dailyWordLimit = $limits['daily_word_limit'] ?? 0;

        if ($dailyWordLimit <= 0) {
            return false;
        }

        $today = AIFreeQuotaService::getQuotaDate();
        $usage = UserAIDailyUsage::getOrCreate((int)$user['id'], $today);
        $freeUsed = (int)($usage['free_used_chars'] ?? 0);

        return $freeUsed < (int)$dailyWordLimit;
    }

    /**
     * 获取缓存的渠道列表
     * 缓存时间：60秒（渠道配置变化不频繁）
     */
    private static function getCachedChannels(): array
    {
        return CacheService::remember('ai_channels:all', function() {
            return AIChannel::all();
        }, 60);
    }

    /**
     * 清除渠道缓存（当渠道配置更新时调用）
     */
    public static function clearChannelCache(): void
    {
        CacheService::delete('ai_channels:all');
        CacheService::deleteByPattern('ai_channel:select:*');
    }

    /**
     * 选择免费渠道
     */
    private static function selectFreeChannel(?string $modelId, ?array $apiKey): ?array
    {
        $channels = self::getCachedChannels();
        
        // 过滤：启用状态、免费渠道
        $freeChannels = array_filter($channels, function($ch) use ($modelId) {
            if (($ch['status'] ?? '') !== 'enabled') {
                return false;
            }
            if (!($ch['is_free'] ?? 0)) {
                return false;
            }
            if ($modelId && !self::channelSupportsModel($ch, $modelId)) {
                return false;
            }
            return true;
        });

        // API密钥渠道权限过滤
        if ($apiKey) {
            $freeChannels = self::filterByApiKeyPermissions($freeChannels, $apiKey);
        }

        if (empty($freeChannels)) {
            return null;
        }

        // 按优先级排序
        usort($freeChannels, function($a, $b) {
            $priorityA = (int)($a['priority'] ?? 0);
            $priorityB = (int)($b['priority'] ?? 0);
            if ($priorityA !== $priorityB) {
                return $priorityB - $priorityA; // 降序
            }
            $weightA = (int)($a['weight'] ?? 100);
            $weightB = (int)($b['weight'] ?? 100);
            return $weightB - $weightA; // 降序
        });

        // 使用加权随机选择
        return self::weightedRandom($freeChannels);
    }

    /**
     * 选择付费渠道
     */
    private static function selectPaidChannel(?string $modelId, ?array $apiKey): ?array
    {
        $channels = self::getCachedChannels();
        
        // 过滤：启用状态、付费渠道
        $paidChannels = array_filter($channels, function($ch) use ($modelId) {
            if (($ch['status'] ?? '') !== 'enabled') {
                return false;
            }
            if ($ch['is_free'] ?? 0) {
                return false;
            }
            if ($modelId && !self::channelSupportsModel($ch, $modelId)) {
                return false;
            }
            return true;
        });

        // API密钥渠道权限过滤
        if ($apiKey) {
            $paidChannels = self::filterByApiKeyPermissions($paidChannels, $apiKey);
        }

        if (empty($paidChannels)) {
            return null;
        }

        // 按优先级排序
        usort($paidChannels, function($a, $b) {
            $priorityA = (int)($a['priority'] ?? 0);
            $priorityB = (int)($b['priority'] ?? 0);
            if ($priorityA !== $priorityB) {
                return $priorityB - $priorityA; // 降序
            }
            $weightA = (int)($a['weight'] ?? 100);
            $weightB = (int)($b['weight'] ?? 100);
            return $weightB - $weightA; // 降序
        });

        // 使用加权随机选择
        return self::weightedRandom($paidChannels);
    }

    /**
     * 根据API密钥权限过滤渠道
     */
    private static function filterByApiKeyPermissions(array $channels, array $apiKey): array
    {
        $allowChannels = $apiKey['allow_channels'] ?? null;
        $denyChannels = $apiKey['deny_channels'] ?? null;

        // 如果设置了禁止列表，先过滤
        if ($denyChannels && is_array($denyChannels) && count($denyChannels) > 0) {
            $channels = array_filter($channels, function($ch) use ($denyChannels) {
                return !in_array($ch['id'], $denyChannels);
            });
        }

        // 如果设置了允许列表，只保留允许的渠道
        if ($allowChannels && is_array($allowChannels) && count($allowChannels) > 0) {
            $channels = array_filter($channels, function($ch) use ($allowChannels) {
                return in_array($ch['id'], $allowChannels);
            });
        }

        return array_values($channels);
    }

    /**
     * 检查渠道是否支持指定模型
     */
    private static function channelSupportsModel(array $channel, string $modelId): bool
    {
        $modelsText = $channel['models_text'] ?? '';
        if (empty($modelsText)) {
            // 如果没有配置模型列表，默认支持所有模型
            return true;
        }

        $models = array_filter(array_map('trim', explode("\n", $modelsText)));
        if (empty($models)) {
            return true;
        }

        // 检查模型ID是否在列表中（支持精确匹配和部分匹配）
        foreach ($models as $model) {
            if ($model === $modelId || strpos($modelId, $model) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * 加权随机选择
     * 根据渠道的权重进行随机选择，权重越大被选中的概率越高
     */
    private static function weightedRandom(array $channels): ?array
    {
        if (empty($channels)) {
            return null;
        }

        // 计算总权重
        $totalWeight = 0;
        foreach ($channels as $channel) {
            $weight = (int)($channel['weight'] ?? 100);
            $totalWeight += max(1, $weight); // 确保权重至少为1
        }

        if ($totalWeight <= 0) {
            return $channels[0]; // 如果总权重为0，返回第一个
        }

        // 生成随机数
        $random = mt_rand(1, $totalWeight);

        // 根据权重选择
        $cumulative = 0;
        foreach ($channels as $channel) {
            $weight = max(1, (int)($channel['weight'] ?? 100));
            $cumulative += $weight;
            if ($random <= $cumulative) {
                return $channel;
            }
        }

        // 如果循环结束还没返回，返回最后一个
        return $channels[count($channels) - 1];
    }

    /**
     * 故障转移
     * 当某个渠道失败时，自动切换到备用渠道
     * 
     * @param int $failedChannelId 失败的渠道ID
     * @param string|null $modelId 模型ID
     * @param array|null $user 用户信息
     * @param array|null $apiKey API密钥信息
     * @return array|null 返回备用渠道，失败返回null
     */
    public static function failover(
        int $failedChannelId,
        ?string $modelId = null,
        ?array $user = null,
        ?array $apiKey = null
    ): ?array {
        try {
            // 记录失败次数
            self::recordFailure($failedChannelId);

            // 选择备用渠道（排除失败的渠道）
            $channels = self::getCachedChannels();
            $availableChannels = array_filter($channels, function($ch) use ($failedChannelId, $modelId) {
                if ($ch['id'] == $failedChannelId) {
                    return false; // 排除失败的渠道
                }
                if (($ch['status'] ?? '') !== 'enabled') {
                    return false;
                }
                if ($modelId && !self::channelSupportsModel($ch, $modelId)) {
                    return false;
                }
                return true;
            });

            if (empty($availableChannels)) {
                return null;
            }

            // 使用加权随机选择备用渠道
            return self::weightedRandom(array_values($availableChannels));
        } catch (Exception $e) {
            error_log('ChannelSelectorService::failover error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 记录渠道失败
     */
    private static function recordFailure(int $channelId): void
    {
        try {
            AIChannel::recordFailure($channelId);
        } catch (Exception $e) {
            error_log('ChannelSelectorService::recordFailure error: ' . $e->getMessage());
        }
    }

    /**
     * 记录渠道调用成功
     */
    public static function recordSuccess(int $channelId, int $latencyMs = 0): void
    {
        try {
            AIChannel::recordSuccess($channelId, $latencyMs);
        } catch (Exception $e) {
            error_log('ChannelSelectorService::recordSuccess error: ' . $e->getMessage());
        }
    }
}
