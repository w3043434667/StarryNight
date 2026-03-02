<?php

namespace app\models;

use app\services\Database;
use PDO;

class Friend
{
    public static function getFriends(int $userId): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        // friends 表可能未迁移：捕获异常，返回空列表，避免前台 500
        try {
            $sql = "SELECT f.friend_id AS id,
                           u.username,
                           u.nickname
                    FROM `{$prefix}friends` f
                    INNER JOIN `{$prefix}users` u ON u.id = f.friend_id
                    WHERE f.user_id = :uid
                    ORDER BY COALESCE(u.nickname, u.username) ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('Friend::getFriends error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * 获取好友列表（带分组、头像、个性签名、在线状态、最后消息）
     */
    public static function getFriendsWithDetails(int $userId, ?string $group = null, ?string $search = null): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            // 构建查询条件
            $where = ["f.user_id = :uid"];
            $params = [':uid' => $userId];

            // 分组筛选（如果friends表有group字段）
            if ($group !== null && $group !== '') {
                // 检查是否有group字段
                try {
                    $checkSql = "SHOW COLUMNS FROM `{$prefix}friends` LIKE 'group'";
                    $checkStmt = $pdo->query($checkSql);
                    if ($checkStmt->rowCount() > 0) {
                        $where[] = "COALESCE(f.`group`, 'my_friends') = :group";
                        $params[':group'] = $group;
                    }
                } catch (\Throwable $e) {
                    // group字段不存在，忽略
                }
            }

            // 搜索筛选
            if ($search !== null && $search !== '') {
                $where[] = "(u.username LIKE :search OR u.nickname LIKE :search OR p.bio LIKE :search)";
                $params[':search'] = "%{$search}%";
            }

            $whereClause = implode(' AND ', $where);

            $sql = "SELECT 
                        f.friend_id AS id,
                        u.username,
                        u.nickname,
                        p.avatar,
                        p.bio AS signature,
                        u.last_login_at,
                        CASE 
                            WHEN u.last_login_at IS NULL THEN 'offline'
                            WHEN TIMESTAMPDIFF(MINUTE, u.last_login_at, NOW()) <= 5 THEN 'online'
                            ELSE 'offline'
                        END AS online_status,
                        COALESCE(f.`group`, 'my_friends') AS friend_group,
                        last_msg.last_content,
                        last_msg.last_time,
                        COALESCE(unread.unread_count, 0) AS unread_count
                    FROM `{$prefix}friends` f
                    INNER JOIN `{$prefix}users` u ON u.id = f.friend_id
                    LEFT JOIN `{$prefix}user_profiles` p ON u.id = p.user_id
                    LEFT JOIN (
                        SELECT 
                            CASE WHEN sender_id = :uid THEN receiver_id ELSE sender_id END AS friend_id,
                            SUBSTRING_INDEX(GROUP_CONCAT(content ORDER BY created_at DESC SEPARATOR '\\n'), '\\n', 1) AS last_content,
                            MAX(created_at) AS last_time
                        FROM `{$prefix}friend_messages`
                        WHERE sender_id = :uid OR receiver_id = :uid
                        GROUP BY friend_id
                    ) last_msg ON last_msg.friend_id = f.friend_id
                    LEFT JOIN (
                        SELECT sender_id AS friend_id, COUNT(*) AS unread_count
                        FROM `{$prefix}friend_messages`
                        WHERE receiver_id = :uid AND is_read = 0
                        GROUP BY sender_id
                    ) unread ON unread.friend_id = f.friend_id
                    WHERE {$whereClause}
                    ORDER BY 
                        CASE WHEN last_msg.last_time IS NULL THEN 0 ELSE 1 END DESC,
                        last_msg.last_time DESC,
                        COALESCE(u.nickname, u.username) ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('Friend::getFriendsWithDetails error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * 设置好友分组
     */
    public static function setGroup(int $userId, int $friendId, string $group): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        // 验证分组值
        $allowedGroups = ['my_friends', 'special_focus', 'strangers'];
        if (!in_array($group, $allowedGroups)) {
            return false;
        }

        try {
            // 检查是否有group字段，如果没有则先添加
            $checkSql = "SHOW COLUMNS FROM `{$prefix}friends` LIKE 'group'";
            $checkStmt = $pdo->query($checkSql);
            if ($checkStmt->rowCount() == 0) {
                // 添加group字段
                $alterSql = "ALTER TABLE `{$prefix}friends` ADD COLUMN `group` VARCHAR(50) DEFAULT 'my_friends' COMMENT '分组：my_friends-我的好友, special_focus-特别关注, strangers-陌生人'";
                $pdo->exec($alterSql);
            }

            $sql = "UPDATE `{$prefix}friends` 
                    SET `group` = :group 
                    WHERE user_id = :uid AND friend_id = :fid";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':group' => $group,
                ':uid' => $userId,
                ':fid' => $friendId
            ]);
            return true;
        } catch (\Throwable $e) {
            error_log('Friend::setGroup error: ' . $e->getMessage());
            return false;
        }
    }

    public static function areFriends(int $userId, int $friendId): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $sql = "SELECT 1 FROM `{$prefix}friends` WHERE user_id = :uid AND friend_id = :fid LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId, ':fid' => $friendId]);
            return (bool)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function addMutual(int $userId, int $friendId): bool
    {
        if ($userId <= 0 || $friendId <= 0 || $userId === $friendId) {
            return false;
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $pdo->beginTransaction();
            $sql = "INSERT IGNORE INTO `{$prefix}friends` (user_id, friend_id, created_at) VALUES (:u1, :u2, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':u1' => $userId, ':u2' => $friendId]);
            $stmt->execute([':u1' => $friendId, ':u2' => $userId]);
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Friend::addMutual error: ' . $e->getMessage());
            return false;
        }
    }
}

