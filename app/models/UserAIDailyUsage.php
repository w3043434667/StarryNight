<?php

namespace app\models;

use app\services\Database;
use PDO;

/**
 * 用户 AI 每日用量汇总
 * - free_used_chars: 计入“每日免费额度”的字符数
 * - paid_used_chars: 计入“付费/扣费”的字符数
 */
class UserAIDailyUsage
{
    public static function getByUserAndDate(int $userId, string $dateYmd): ?array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $stmt = $pdo->prepare("SELECT * FROM `{$prefix}user_ai_daily_usage` WHERE user_id = :user_id AND usage_date = :usage_date LIMIT 1");
        $stmt->execute([
            ':user_id' => $userId,
            ':usage_date' => $dateYmd,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function getOrCreate(int $userId, string $dateYmd): array
    {
        $row = self::getByUserAndDate($userId, $dateYmd);
        if ($row) {
            return $row;
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $stmt = $pdo->prepare("INSERT INTO `{$prefix}user_ai_daily_usage` (user_id, usage_date, free_used_chars, paid_used_chars, created_at, updated_at) VALUES (:user_id, :usage_date, 0, 0, NOW(), NOW())");
        $stmt->execute([
            ':user_id' => $userId,
            ':usage_date' => $dateYmd,
        ]);

        return self::getByUserAndDate($userId, $dateYmd) ?: [
            'user_id' => $userId,
            'usage_date' => $dateYmd,
            'free_used_chars' => 0,
            'paid_used_chars' => 0,
        ];
    }

    public static function addUsage(int $userId, string $dateYmd, int $freeChars, int $paidChars): bool
    {
        $freeChars = max(0, (int)$freeChars);
        $paidChars = max(0, (int)$paidChars);

        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $stmt = $pdo->prepare("
            INSERT INTO `{$prefix}user_ai_daily_usage` (user_id, usage_date, free_used_chars, paid_used_chars, created_at, updated_at)
            VALUES (:user_id, :usage_date, :free_used_chars, :paid_used_chars, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                free_used_chars = free_used_chars + VALUES(free_used_chars),
                paid_used_chars = paid_used_chars + VALUES(paid_used_chars),
                updated_at = NOW()
        ");

        return $stmt->execute([
            ':user_id' => $userId,
            ':usage_date' => $dateYmd,
            ':free_used_chars' => $freeChars,
            ':paid_used_chars' => $paidChars,
        ]);
    }

    /**
     * 增加当日图片使用量（按张计）
     * 需要表中具备 free_used_images / paid_used_images 字段
     */
    public static function addImageUsage(int $userId, string $dateYmd, int $freeImages, int $paidImages): bool
    {
        $freeImages = max(0, (int)$freeImages);
        $paidImages = max(0, (int)$paidImages);

        if ($freeImages === 0 && $paidImages === 0) {
            return true;
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            $stmt = $pdo->prepare("
                INSERT INTO `{$prefix}user_ai_daily_usage` (user_id, usage_date, free_used_images, paid_used_images, created_at, updated_at)
                VALUES (:user_id, :usage_date, :free_used_images, :paid_used_images, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    free_used_images = free_used_images + VALUES(free_used_images),
                    paid_used_images = paid_used_images + VALUES(paid_used_images),
                    updated_at = NOW()
            ");

            return $stmt->execute([
                ':user_id' => $userId,
                ':usage_date' => $dateYmd,
                ':free_used_images' => $freeImages,
                ':paid_used_images' => $paidImages,
            ]);
        } catch (\Throwable $e) {
            // 如果列不存在，则忽略图片用量统计，避免影响主流程
            error_log('UserAIDailyUsage::addImageUsage error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 增加当日视频渲染用量（按秒计）
     * 需要表中具备 free_used_video_seconds / paid_used_video_seconds 字段
     */
    public static function addVideoUsage(int $userId, string $dateYmd, int $freeSeconds, int $paidSeconds): bool
    {
        $freeSeconds = max(0, (int)$freeSeconds);
        $paidSeconds = max(0, (int)$paidSeconds);

        if ($freeSeconds === 0 && $paidSeconds === 0) {
            return true;
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            $stmt = $pdo->prepare("
                INSERT INTO `{$prefix}user_ai_daily_usage` (user_id, usage_date, free_used_video_seconds, paid_used_video_seconds, created_at, updated_at)
                VALUES (:user_id, :usage_date, :free_used_video_seconds, :paid_used_video_seconds, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    free_used_video_seconds = free_used_video_seconds + VALUES(free_used_video_seconds),
                    paid_used_video_seconds = paid_used_video_seconds + VALUES(paid_used_video_seconds),
                    updated_at = NOW()
            ");

            return $stmt->execute([
                ':user_id' => $userId,
                ':usage_date' => $dateYmd,
                ':free_used_video_seconds' => $freeSeconds,
                ':paid_used_video_seconds' => $paidSeconds,
            ]);
        } catch (\Throwable $e) {
            // 如果列不存在，则忽略视频用量统计，避免影响主流程
            error_log('UserAIDailyUsage::addVideoUsage error: ' . $e->getMessage());
            return false;
        }
    }
}

