<?php

namespace app\models;

use app\services\Database;
use PDO;

class UserCustomModel
{
    /**
     * 获取用户的所有自定义模型
     */
    public static function getByUserId(int $userId): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("SELECT ucm.*, ac.name as channel_name, ac.type as channel_type 
                                   FROM `{$prefix}user_custom_models` ucm
                                   LEFT JOIN `{$prefix}ai_channels` ac ON ac.id = ucm.channel_id
                                   WHERE ucm.user_id = :user_id ORDER BY ucm.created_at DESC");
            $stmt->execute([':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('UserCustomModel::getByUserId error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * 根据ID查找
     */
    public static function find(int $id): ?array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("SELECT * FROM `{$prefix}user_custom_models` WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('UserCustomModel::find error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 创建用户自定义模型
     */
    public static function create(array $data): int
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $sql = "INSERT INTO `{$prefix}user_custom_models`
                    (user_id, channel_id, api_key, base_url, config, status)
                    VALUES
                    (:user_id, :channel_id, :api_key, :base_url, :config, :status)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $data['user_id'],
                ':channel_id' => $data['channel_id'],
                ':api_key' => $data['api_key'],
                ':base_url' => $data['base_url'] ?? null,
                ':config' => isset($data['config']) ? json_encode($data['config']) : null,
                ':status' => $data['status'] ?? 2, // 默认待审核
            ]);
            return (int)$pdo->lastInsertId();
        } catch (\Throwable $e) {
            error_log('UserCustomModel::create error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * 更新用户自定义模型
     */
    public static function update(int $id, array $data): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $updates = [];
            $params = [':id' => $id];

            $allowedFields = ['api_key', 'base_url', 'config', 'status'];

            foreach ($allowedFields as $field) {
                if (array_key_exists($field, $data)) {
                    if ($field === 'config') {
                        $updates[] = "`{$field}` = :{$field}";
                        $params[":{$field}"] = is_array($data[$field]) ? json_encode($data[$field]) : $data[$field];
                    } else {
                        $updates[] = "`{$field}` = :{$field}";
                        $params[":{$field}"] = $data[$field];
                    }
                }
            }

            if (empty($updates)) {
                return true;
            }

            $sql = "UPDATE `{$prefix}user_custom_models` SET " . implode(', ', $updates) . " WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (\Throwable $e) {
            error_log('UserCustomModel::update error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 删除用户自定义模型
     */
    public static function delete(int $id, int $userId): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("DELETE FROM `{$prefix}user_custom_models` WHERE id = :id AND user_id = :user_id");
            return $stmt->execute([':id' => $id, ':user_id' => $userId]);
        } catch (\Throwable $e) {
            error_log('UserCustomModel::delete error: ' . $e->getMessage());
            return false;
        }
    }
}
