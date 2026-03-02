<?php

namespace app\models;

use app\services\Database;
use PDO;

class SiteMessage
{
    private static function ensureSchema(): void
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            // category
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$prefix}site_messages` LIKE 'category'");
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `{$prefix}site_messages` ADD COLUMN `category` VARCHAR(50) NOT NULL DEFAULT 'system' AFTER `user_id`");
            }
        } catch (\Throwable $e) {
            // ignore - keep backwards compatible if no permission
        }
    }

    public static function create(?int $userId, string $category, string $title, string $content): bool
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $title = trim($title);
        $content = trim($content);
        if ($title === '' || $content === '') {
            return false;
        }
        $category = trim($category) ?: 'system';

        try {
            $sql = "INSERT INTO `{$prefix}site_messages` (user_id, category, title, content, status, created_at)
                    VALUES (:uid, :cat, :t, :c, 'unread', NOW())";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([
                ':uid' => $userId,
                ':cat' => $category,
                ':t' => $title,
                ':c' => $content,
            ]);
        } catch (\Throwable $e) {
            // If category column wasn't added (no permission), fall back to legacy schema
            try {
                $sql2 = "INSERT INTO `{$prefix}site_messages` (user_id, title, content, status, created_at)
                         VALUES (:uid, :t, :c, 'unread', NOW())";
                $stmt2 = $pdo->prepare($sql2);
                return $stmt2->execute([
                    ':uid' => $userId,
                    ':t' => '[' . $category . '] ' . $title,
                    ':c' => $content,
                ]);
            } catch (\Throwable $e2) {
                return false;
            }
        }
    }

    /**
     * 获取站内信（支持 user_id=NULL 作为“系统广播”）
     */
    public static function getUserMessages(int $userId, int $page = 1, int $perPage = 20, array $keywords = []): array
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ["(user_id = :uid OR user_id IS NULL)"];
        $params = [':uid' => $userId];

        $kwParts = [];
        foreach ($keywords as $i => $kw) {
            $kw = trim((string)$kw);
            if ($kw === '') continue;
            $p = ":kw{$i}";
            $kwParts[] = "(title LIKE {$p} OR content LIKE {$p})";
            $params[$p] = '%' . $kw . '%';
        }
        if (!empty($kwParts)) {
            $where[] = '(' . implode(' OR ', $kwParts) . ')';
        }

        $whereSql = implode(' AND ', $where);

        try {
            $countSql = "SELECT COUNT(*) FROM `{$prefix}site_messages` WHERE {$whereSql}";
            $countStmt = $pdo->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT id, user_id, title, content, status, created_at
                    FROM `{$prefix}site_messages`
                    WHERE {$whereSql}
                    ORDER BY id DESC
                    LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'perPage' => $perPage,
                'totalPages' => (int)ceil($total / $perPage),
            ];
        } catch (\Throwable $e) {
            error_log('SiteMessage::getUserMessages error: ' . $e->getMessage());
            return [
                'items' => [],
                'total' => 0,
                'page' => $page,
                'perPage' => $perPage,
                'totalPages' => 0,
            ];
        }
    }

    public static function getUserMessagesByCategory(int $userId, string $category, int $page = 1, int $perPage = 20): array
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;
        $category = trim($category) ?: 'system';

        // If category column doesn't exist, fall back to keyword prefix filtering
        try {
            $countSql = "SELECT COUNT(*) FROM `{$prefix}site_messages`
                         WHERE (user_id = :uid OR user_id IS NULL) AND category = :cat";
            $stmt = $pdo->prepare($countSql);
            $stmt->execute([':uid' => $userId, ':cat' => $category]);
            $total = (int)$stmt->fetchColumn();

            $sql = "SELECT id, user_id, category, title, content, status, created_at
                    FROM `{$prefix}site_messages`
                    WHERE (user_id = :uid OR user_id IS NULL) AND category = :cat
                    ORDER BY id DESC
                    LIMIT :limit OFFSET :offset";
            $q = $pdo->prepare($sql);
            $q->bindValue(':uid', $userId, PDO::PARAM_INT);
            $q->bindValue(':cat', $category);
            $q->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $q->bindValue(':offset', $offset, PDO::PARAM_INT);
            $q->execute();
            $items = $q->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'perPage' => $perPage,
                'totalPages' => (int)ceil($total / $perPage),
            ];
        } catch (\Throwable $e) {
            // legacy fallback
            return self::getUserMessages($userId, $page, $perPage, ['[' . $category . ']']);
        }
    }

    public static function markAsRead(int $userId, int $messageId): bool
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $sql = "UPDATE `{$prefix}site_messages`
                    SET status = 'read'
                    WHERE id = :id AND (user_id = :uid OR user_id IS NULL)";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([':id' => $messageId, ':uid' => $userId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function getUnreadCount(int $userId, array $keywords = []): int
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $where = ["(user_id = :uid OR user_id IS NULL)", "status = 'unread'"];
        $params = [':uid' => $userId];

        $kwParts = [];
        foreach ($keywords as $i => $kw) {
            $kw = trim((string)$kw);
            if ($kw === '') continue;
            $p = ":kw{$i}";
            $kwParts[] = "(title LIKE {$p} OR content LIKE {$p})";
            $params[$p] = '%' . $kw . '%';
        }
        if (!empty($kwParts)) {
            $where[] = '(' . implode(' OR ', $kwParts) . ')';
        }

        $whereSql = implode(' AND ', $where);

        try {
            $sql = "SELECT COUNT(*) FROM `{$prefix}site_messages` WHERE {$whereSql}";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function getUnreadCountByCategory(int $userId, string $category): int
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $category = trim($category) ?: 'system';
        try {
            $sql = "SELECT COUNT(*) FROM `{$prefix}site_messages`
                    WHERE (user_id = :uid OR user_id IS NULL)
                      AND status = 'unread'
                      AND category = :cat";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId, ':cat' => $category]);
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            // legacy fallback
            return self::getUnreadCount($userId, ['[' . $category . ']']);
        }
    }
}

