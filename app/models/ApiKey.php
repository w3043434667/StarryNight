<?php

namespace app\models;

use app\services\Database;
use PDO;

/**
 * API Key 模型
 *
 * 说明：
 * - 表结构见 database/migrations/001_core_system.sql 的 sn_api_keys
 * - 某些环境可能执行了 database/migrations/999_remove_api_keys.sql 删除相关表
 *   因此所有查询/更新都需要可容错（表不存在时返回空/false，避免 500）
 */
class ApiKey
{
    /**
     * 获取用户的 API Keys
     */
    public static function getByUserId(int $userId): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            $stmt = $pdo->prepare("SELECT * FROM `{$prefix}api_keys` WHERE user_id = :uid ORDER BY id DESC");
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            // 表不存在/字段不一致等，避免页面 500
            error_log('ApiKey::getByUserId error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * 掩码显示密钥（只保留前4后4）
     */
    public static function maskKey(?string $apiKey): string
    {
        if (!$apiKey) {
            return '';
        }
        $apiKey = (string)$apiKey;
        $len = strlen($apiKey);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($apiKey, 0, 4) . str_repeat('*', max(0, $len - 8)) . substr($apiKey, -4);
    }

    /**
     * 判断是否有足够配额
     */
    public static function hasEnoughQuota(int $id, int $quota): bool
    {
        if ($quota <= 0) {
            return true;
        }
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            $stmt = $pdo->prepare("SELECT unlimited_quota, remain_quota FROM `{$prefix}api_keys` WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return false;
            }
            if ((int)($row['unlimited_quota'] ?? 0) === 1) {
                return true;
            }
            return (int)($row['remain_quota'] ?? 0) >= $quota;
        } catch (\Throwable $e) {
            error_log('ApiKey::hasEnoughQuota error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 扣减 API Key 配额（原子更新）
     */
    public static function consumeQuota(int $id, int $quota): bool
    {
        if ($quota <= 0) {
            return true;
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            // 先尝试有限配额扣减：unlimited_quota=0 且 remain_quota 足够
            $stmt = $pdo->prepare(
                "UPDATE `{$prefix}api_keys`
                 SET remain_quota = remain_quota - :q,
                     used_quota = used_quota + :q,
                     request_count = request_count + 1,
                     last_used_at = NOW(),
                     updated_at = NOW()
                 WHERE id = :id
                   AND (unlimited_quota IS NULL OR unlimited_quota = 0)
                   AND remain_quota >= :q2"
            );
            $stmt->execute([
                ':q' => $quota,
                ':q2' => $quota,
                ':id' => $id,
            ]);

            if ($stmt->rowCount() > 0) {
                return true;
            }

            // 再尝试无限配额：只记录使用数据
            $stmt2 = $pdo->prepare(
                "UPDATE `{$prefix}api_keys`
                 SET used_quota = used_quota + :q,
                     request_count = request_count + 1,
                     last_used_at = NOW(),
                     updated_at = NOW()
                 WHERE id = :id
                   AND unlimited_quota = 1"
            );
            $stmt2->execute([
                ':q' => $quota,
                ':id' => $id,
            ]);

            return $stmt2->rowCount() > 0;
        } catch (\Throwable $e) {
            error_log('ApiKey::consumeQuota error: ' . $e->getMessage());
            return false;
        }
    }
}

