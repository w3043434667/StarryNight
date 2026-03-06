<?php

namespace app\models;

use app\services\Database;
use PDO;

class AIModel
{
    /**
     * 按类型获取已启用的模型ID列表（用于前端下拉选择）
     *
     * @param string $type text/image/embedding/multimodal/video
     */
    public static function enabledModelIdsByType(string $type = 'text'): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        $type = trim($type) !== '' ? trim($type) : 'text';

        try {
            $stmt = $pdo->prepare(
                "SELECT model_id
                 FROM `{$prefix}ai_models`
                 WHERE status = 'enabled' AND type = :type
                 ORDER BY model_id ASC"
            );
            $stmt->execute([':type' => $type]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $out = [];
            foreach ($rows as $row) {
                $mid = trim((string)($row['model_id'] ?? ''));
                if ($mid !== '') {
                    $out[] = $mid;
                }
            }
            return $out;
        } catch (\Throwable $e) {
            // 兼容未执行 029_ai_models.sql 或字段不一致
            error_log('AIModel::enabledModelIdsByType error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * 从现有渠道 / 定价表自动同步真实模型ID到 ai_models 表
     * - 只为“当前不存在”的 model_id 生成记录，不覆盖已有 display_name 等手动配置
     */
    public static function syncFromExistingSources(): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        $createdFromChannels = 0;
        $createdFromPrices = 0;

        // 1. 读取已存在的模型ID，避免重复插入
        $existing = [];
        try {
            $stmt = $pdo->query("SELECT model_id FROM `{$prefix}ai_models`");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $mid = trim((string)($row['model_id'] ?? ''));
                if ($mid !== '') {
                    $existing[$mid] = true;
                }
            }
        } catch (\Throwable $e) {
            // 如果表不存在或出错，直接返回
            return ['from_channels' => 0, 'from_prices' => 0];
        }

        // 小工具：根据模型ID与渠道信息粗略判断类型
        $detectType = static function (string $modelId, string $channelType, string $baseUrl): string {
            $id = strtolower($modelId);
            $ct = strtolower($channelType);
            $url = strtolower($baseUrl);

            if (str_contains($id, 'embedding')) {
                return 'embedding';
            }
            if (str_contains($id, 'image') || str_contains($id, 'dall-e') || str_contains($id, 'sd') || str_contains($id, 'flux')) {
                return 'image';
            }
            if (str_contains($id, 'video') || str_contains($id, 'vision')) {
                return 'video';
            }
            if (str_contains($ct, 'image') || str_contains($ct, 'vision')) {
                return 'image';
            }
            // 默认按文本模型处理
            return 'text';
        };

        // 小工具：根据渠道信息猜测供应商
        $detectProvider = static function (string $channelType, string $baseUrl): string {
            $ct = strtolower($channelType);
            $url = strtolower($baseUrl);

            if (str_contains($ct, 'openai') || str_contains($url, 'openai.com')) {
                return 'openai';
            }
            if (str_contains($ct, 'azure') || str_contains($url, 'azure.com')) {
                return 'azure';
            }
            if (str_contains($ct, 'google') || str_contains($url, 'googleapis.com') || str_contains($url, 'gemini')) {
                return 'google';
            }
            if (str_contains($ct, 'anthropic') || str_contains($url, 'anthropic.com') || str_contains($url, 'claude')) {
                return 'anthropic';
            }
            if (str_contains($ct, 'ali') || str_contains($url, 'aliyun') || str_contains($url, 'dashscope')) {
                return 'ali';
            }
            if (str_contains($ct, 'baidu') || str_contains($url, 'baidu.com')) {
                return 'baidu';
            }
            return 'custom';
        };

        // 2. 从渠道表同步
        try {
            $sql = "SELECT id, type, base_url, models_text FROM `{$prefix}ai_channels`";
            $stmt = $pdo->query($sql);
            $channels = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $insertSql = "INSERT IGNORE INTO `{$prefix}ai_models`
                          (model_id, display_name, description, type, provider, default_channel_id, status)
                          VALUES
                          (:model_id, NULL, NULL, :type, :provider, :default_channel_id, 'enabled')";
            $insertStmt = $pdo->prepare($insertSql);

            foreach ($channels as $ch) {
                $channelId = (int)($ch['id'] ?? 0);
                $channelType = (string)($ch['type'] ?? '');
                $baseUrl = (string)($ch['base_url'] ?? '');
                $modelsText = (string)($ch['models_text'] ?? '');
                if (trim($modelsText) === '' || $channelId <= 0) {
                    continue;
                }
                $lines = preg_split('/\R/u', $modelsText);
                foreach ($lines as $line) {
                    $modelId = trim((string)$line);
                    if ($modelId === '' || isset($existing[$modelId])) {
                        continue;
                    }
                    $type = $detectType($modelId, $channelType, $baseUrl);
                    $provider = $detectProvider($channelType, $baseUrl);
                    $insertStmt->execute([
                        ':model_id' => $modelId,
                        ':type' => $type,
                        ':provider' => $provider,
                        ':default_channel_id' => $channelId,
                    ]);
                    // INSERT IGNORE 插入成功时 rowCount 可能是 1，也可能实现相关；这里简单记录一次
                    $existing[$modelId] = true;
                    $createdFromChannels++;
                }
            }
        } catch (\Throwable $e) {
            // 出错时不中断整个流程，只记录到日志
            error_log('AIModel::syncFromExistingSources channels error: ' . $e->getMessage());
        }

        // 3. 从价格表补充（避免有些模型只出现在定价表中）
        try {
            $sql = "SELECT DISTINCT p.model_name, p.channel_id, c.type AS channel_type, c.base_url
                    FROM `{$prefix}ai_model_prices` p
                    LEFT JOIN `{$prefix}ai_channels` c ON c.id = p.channel_id";
            $stmt = $pdo->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $insertSql = "INSERT IGNORE INTO `{$prefix}ai_models`
                          (model_id, display_name, description, type, provider, default_channel_id, status)
                          VALUES
                          (:model_id, NULL, NULL, :type, :provider, :default_channel_id, 'enabled')";
            $insertStmt = $pdo->prepare($insertSql);

            foreach ($rows as $row) {
                $modelId = trim((string)($row['model_name'] ?? ''));
                if ($modelId === '' || isset($existing[$modelId])) {
                    continue;
                }
                $channelId = (int)($row['channel_id'] ?? 0);
                $channelType = (string)($row['channel_type'] ?? '');
                $baseUrl = (string)($row['base_url'] ?? '');

                $type = $detectType($modelId, $channelType, $baseUrl);
                $provider = $detectProvider($channelType, $baseUrl);
                $insertStmt->execute([
                    ':model_id' => $modelId,
                    ':type' => $type,
                    ':provider' => $provider,
                    ':default_channel_id' => $channelId > 0 ? $channelId : null,
                ]);
                $existing[$modelId] = true;
                $createdFromPrices++;
            }
        } catch (\Throwable $e) {
            error_log('AIModel::syncFromExistingSources prices error: ' . $e->getMessage());
        }

        return [
            'from_channels' => $createdFromChannels,
            'from_prices' => $createdFromPrices,
        ];
    }
    public static function allWithChannel(): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        $sql = "SELECT m.*, c.name AS channel_name
                FROM `{$prefix}ai_models` m
                LEFT JOIN `{$prefix}ai_channels` c ON c.id = m.default_channel_id
                ORDER BY m.id DESC";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $stmt = $pdo->prepare("SELECT * FROM `{$prefix}ai_models` WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function save(int $id, array $data): int
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        $modelId = trim((string)($data['model_id'] ?? ''));
        if ($modelId === '') {
            // 模型ID必填，避免脏数据
            return $id;
        }

        $displayName = trim((string)($data['display_name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $type = trim((string)($data['type'] ?? 'text'));
        $provider = trim((string)($data['provider'] ?? 'custom'));
        $defaultChannelId = (int)($data['default_channel_id'] ?? 0);
        if ($defaultChannelId <= 0) {
            $defaultChannelId = null;
        }
        $status = ($data['status'] ?? 'enabled') === 'disabled' ? 'disabled' : 'enabled';

        if ($id > 0) {
            $sql = "UPDATE `{$prefix}ai_models`
                    SET model_id = :model_id,
                        display_name = :display_name,
                        description = :description,
                        type = :type,
                        provider = :provider,
                        default_channel_id = :default_channel_id,
                        status = :status
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':model_id' => $modelId,
                ':display_name' => $displayName !== '' ? $displayName : null,
                ':description' => $description !== '' ? $description : null,
                ':type' => $type,
                ':provider' => $provider,
                ':default_channel_id' => $defaultChannelId,
                ':status' => $status,
                ':id' => $id,
            ]);
            return $id;
        }

        $sql = "INSERT INTO `{$prefix}ai_models`
                (model_id, display_name, description, type, provider, default_channel_id, status)
                VALUES
                (:model_id, :display_name, :description, :type, :provider, :default_channel_id, :status)
                ON DUPLICATE KEY UPDATE
                    display_name = VALUES(display_name),
                    description = VALUES(description),
                    type = VALUES(type),
                    provider = VALUES(provider),
                    default_channel_id = VALUES(default_channel_id),
                    status = VALUES(status)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':model_id' => $modelId,
            ':display_name' => $displayName !== '' ? $displayName : null,
            ':description' => $description !== '' ? $description : null,
            ':type' => $type,
            ':provider' => $provider,
            ':default_channel_id' => $defaultChannelId,
            ':status' => $status,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $stmt = $pdo->prepare("DELETE FROM `{$prefix}ai_models` WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}

