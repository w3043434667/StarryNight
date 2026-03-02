<?php

namespace app\models;

use app\services\Database;
use PDO;

/**
 * 用户关注关系（社区关注）
 * - follower_id 关注者
 * - followee_id 被关注者
 */
class UserFollow
{
    private static function ensureTable(): void
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("SHOW TABLES LIKE :t");
            $stmt->execute([':t' => $prefix . 'user_follows']);
            if ($stmt->rowCount() > 0) {
                return;
            }
            $pdo->exec("
                CREATE TABLE `{$prefix}user_follows` (
                    `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                    `follower_id` int(11) unsigned NOT NULL,
                    `followee_id` int(11) unsigned NOT NULL,
                    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_follower_followee` (`follower_id`,`followee_id`),
                    KEY `idx_followee` (`followee_id`),
                    KEY `idx_follower` (`follower_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户关注关系';
            ");
        } catch (\Throwable $e) {
            // ignore
        }
    }

    public static function follow(int $followerId, int $followeeId): bool
    {
        self::ensureTable();
        if ($followerId <= 0 || $followeeId <= 0 || $followerId === $followeeId) {
            return false;
        }
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $sql = "INSERT INTO `{$prefix}user_follows` (follower_id, followee_id, created_at)
                    VALUES (:fid, :eid, NOW())
                    ON DUPLICATE KEY UPDATE created_at = created_at";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([':fid' => $followerId, ':eid' => $followeeId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function unfollow(int $followerId, int $followeeId): bool
    {
        self::ensureTable();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $sql = "DELETE FROM `{$prefix}user_follows` WHERE follower_id = :fid AND followee_id = :eid";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([':fid' => $followerId, ':eid' => $followeeId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function getFollowers(int $userId, int $limit = 50): array
    {
        self::ensureTable();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $limit = max(1, min(200, $limit));
        try {
            $sql = "SELECT f.follower_id AS user_id, u.username, u.nickname, f.created_at
                    FROM `{$prefix}user_follows` f
                    INNER JOIN `{$prefix}users` u ON u.id = f.follower_id
                    WHERE f.followee_id = :uid
                    ORDER BY f.created_at DESC
                    LIMIT {$limit}";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}

