<?php

namespace app\models;

use app\services\Database;
use app\services\AIFreeQuotaService;
use PDO;
use app\models\User;
use app\models\MembershipLevel;

class UserLimit
{
    // Default limits for free users.
    private static $defaultFreeLimits = [
        'max_novels' => 5,
        'max_chapters_per_novel' => 100,
        'max_prompts' => 20,
        'max_agents' => 5,
        'max_workflows' => 3,
        'max_folders' => 10,
        'daily_word_limit' => 10000,
        // 是否固定使用 user_limits.daily_word_limit（VIP 默认随会员等级 quota_json，不固定）
        'daily_word_limit_override' => 0,
        'monthly_word_limit' => 300000,
        'max_ai_generations_per_day' => 50,
        'max_file_upload_size' => 10, // MB
        'max_storage_space' => 100, // MB
    ];

    // Default limits for VIP users.
    private static $defaultVipLimits = [
        'max_novels' => 50,
        'max_chapters_per_novel' => -1, // Unlimited
        'max_prompts' => 200,
        'max_agents' => 50,
        'max_workflows' => 30,
        'max_folders' => 100,
        'daily_word_limit' => 100000,
        'daily_word_limit_override' => 0,
        'monthly_word_limit' => 3000000,
        'max_ai_generations_per_day' => 500,
        'max_file_upload_size' => 100, // MB
        'max_storage_space' => 10240, // 10GB in MB
    ];

    public static function getFreeDefaultLimits(): array
    {
        $limits = self::$defaultFreeLimits;
        // 允许通过后台系统配置覆盖默认每日免费额度，并应用“最大免费额度”封顶
        $limits['daily_word_limit'] = AIFreeQuotaService::getFreeDailyDefault();
        return $limits;
    }

    public static function getVipDefaultLimits(): array
    {
        // VIP 默认限制使用内置值；每日免费额度会在 getLimitsByUserId() 中按会员等级 quota_json 覆盖
        $limits = self::$defaultVipLimits;
        if (isset($limits['daily_word_limit'])) {
            $limits['daily_word_limit'] = AIFreeQuotaService::normalizeDailyQuota((int)$limits['daily_word_limit']);
        }
        return $limits;
    }

    /**
     * Get the limits for a user, falling back to defaults.
     *
     * @param int $userId
     * @return array
     */
    public static function getLimitsByUserId(int $userId): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        $sql = "SELECT * FROM `{$prefix}user_limits` WHERE user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $userLimits = $stmt->fetch(PDO::FETCH_ASSOC);

        $membership = MembershipPackage::getUserMembership($userId);
        $isVip = (bool)($membership && empty($membership['is_expired']));
        $defaultLimits = $isVip ? self::getVipDefaultLimits() : self::getFreeDefaultLimits();

        // 如果是会员，优先从会员等级 quota_json 获取“每日免费额度”（字符）
        // quota_json 约定字段：
        // - ai_daily: 每日AI免费额度（字符）【推荐】
        // - daily_word_limit: 兼容字段名（同 user_limits.daily_word_limit）
        $membershipDaily = null;
        if ($isVip) {
            try {
                $user = User::find($userId);
                $levelId = (int)($user['membership_level_id'] ?? 0);
                if ($levelId > 0) {
                    $level = MembershipLevel::find($levelId);
                    $quotaJson = $level['quota_json'] ?? null;
                    $quotaArr = null;
                    if (is_string($quotaJson) && trim($quotaJson) !== '') {
                        $quotaArr = json_decode($quotaJson, true);
                    } elseif (is_array($quotaJson)) {
                        $quotaArr = $quotaJson;
                    }
                    if (is_array($quotaArr)) {
                        $v = null;
                        if (isset($quotaArr['ai_daily'])) {
                            $v = (int)$quotaArr['ai_daily'];
                        } elseif (isset($quotaArr['daily_word_limit'])) {
                            $v = (int)$quotaArr['daily_word_limit'];
                        }
                        if ($v !== null) {
                            $membershipDaily = AIFreeQuotaService::normalizeDailyQuota($v);
                            $defaultLimits['daily_word_limit'] = $membershipDaily;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // 忽略：回退到默认 VIP 限制
            }
        }

        if (!$userLimits) {
            return $defaultLimits;
        }

        // Merge user-specific limits with defaults
        $merged = array_merge($defaultLimits, $userLimits);

        // VIP：若会员等级配置了额度，且用户未勾选“固定免费额度”，则以会员等级额度为准（覆盖 user_limits.daily_word_limit）
        $override = (int)($merged['daily_word_limit_override'] ?? 0);
        if ($isVip && $membershipDaily !== null && $override !== 1) {
            $merged['daily_word_limit'] = $membershipDaily;
        }

        // 对每日免费额度做一次封顶（避免历史数据或手工写入超出最大值）
        if (isset($merged['daily_word_limit'])) {
            $merged['daily_word_limit'] = AIFreeQuotaService::normalizeDailyQuota((int)$merged['daily_word_limit']);
        }
        return $merged;
    }

    /**
     * Creates or updates the limits for a user.
     *
     * @param int $userId
     * @param array $limits
     * @return bool
     */
    public static function save(int $userId, array $limits): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        // Check if user limits already exist
        $existingLimits = self::getLimitsByUserId($userId);

        $columns = array_keys(self::$defaultFreeLimits);
        $updateData = [];

        foreach ($columns as $column) {
            if (isset($limits[$column])) {
                if ($column === 'daily_word_limit') {
                    $updateData[$column] = AIFreeQuotaService::normalizeDailyQuota((int)$limits[$column]);
                } else {
                    $updateData[$column] = $limits[$column];
                }
            }
        }

        if (empty($updateData)) {
            return true; // Nothing to update
        }

        try {
            if ($existingLimits && isset($existingLimits['id'])) {
                // Update existing record
                $setClauses = [];
                foreach ($updateData as $key => $value) {
                    $setClauses[] = "`$key` = :$key";
                }
                $sql = "UPDATE `{$prefix}user_limits` SET " . implode(', ', $setClauses) . " WHERE user_id = :user_id";
                $updateData['user_id'] = $userId;
                
                $stmt = $pdo->prepare($sql);
                return $stmt->execute($updateData);
            } else {
                // Insert new record
                $updateData['user_id'] = $userId;
                $cols = implode(', ', array_keys($updateData));
                $placeholders = ':' . implode(', :', array_keys($updateData));

                $sql = "INSERT INTO `{$prefix}user_limits` ($cols) VALUES ($placeholders)";
                $stmt = $pdo->prepare($sql);
                return $stmt->execute($updateData);
            }
        } catch (\Exception $e) {
            error_log('Error saving user limits: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if a user has access for a specific limit type.
     * Note: This is a simplified check. Real implementation needs to count actual usage.
     *
     * @param int $userId
     * @param string $limitType
     * @param int $currentUsage
     * @return bool
     */
    public static function hasAccess(int $userId, string $limitType, int $currentUsage): bool
    {
        $limits = self::getLimitsByUserId($userId);
        
        if (!isset($limits[$limitType])) {
            return false; // Limit type not defined
        }

        $limitValue = $limits[$limitType];

        if ($limitValue == -1) {
            return true; // Unlimited
        }

        return $currentUsage < $limitValue;
    }
}
