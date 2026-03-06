<?php

namespace app\models;

use app\services\Ai\OpenAIChannelClient;
use app\services\ChannelSelectorService;
use app\services\Database;
use PDO;

class AIChannel
{
    public static function find(int $id): ?array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("SELECT * FROM `{$prefix}ai_channels` WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('AIChannel::find error: ' . $e->getMessage());
            return null;
        }
    }

    public static function all(): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $sql = "SELECT * FROM `{$prefix}ai_channels` ORDER BY priority DESC, weight DESC, id DESC";
            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log('AIChannel::all error: ' . $e->getMessage());
            return [];
        }
    }

    public static function save(int $id, array $data): int
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        $data['model_group'] = trim((string)($data['model_group'] ?? ''));
        if ($data['model_group'] === '') {
            $data['model_group'] = null;
        }

        $data['config_json'] = self::normalizeJson($data['config_json'] ?? '');
        $data['base_url'] = $data['base_url'] !== '' ? $data['base_url'] : null;
        $data['api_key'] = $data['api_key'] !== '' ? $data['api_key'] : null;
        $data['proxy'] = trim((string)($data['proxy'] ?? ''));
        if ($data['proxy'] === '') {
            $data['proxy'] = null;
        }
        $data['max_retries'] = (int)($data['max_retries'] ?? 3);
        $data['auto_disable'] = (int)($data['auto_disable'] ?? 0);
        $data['models_text'] = trim((string)($data['models_text'] ?? ''));
        if ($data['models_text'] === '') {
            $data['models_text'] = null;
        }

        if ($id > 0) {
            // 优先尝试包含新字段的更新；如果数据库未升级导致列不存在，则回退到旧 SQL
            $sqlNew = "UPDATE `{$prefix}ai_channels`
                    SET name = :name,
                        type = :type,
                        model_group = :model_group,
                        status = :status,
                        priority = :priority,
                        weight = :weight,
                        base_url = :base_url,
                        api_key = :api_key,
                        proxy = :proxy,
                        models_text = :models_text,
                        config_json = :config_json,
                        concurrency_limit = :concurrency_limit,
                        is_free = :is_free,
                        is_user_custom = :is_user_custom,
                        max_retries = :max_retries,
                        auto_disable = :auto_disable
                    WHERE id = :id";
            try {
                $stmt = $pdo->prepare($sqlNew);
                $stmt->execute([
                ':name' => $data['name'],
                ':type' => $data['type'],
                ':model_group' => $data['model_group'],
                ':status' => $data['status'],
                ':priority' => (int)$data['priority'],
                ':weight' => (int)$data['weight'],
                ':base_url' => $data['base_url'],
                ':api_key' => $data['api_key'],
                ':proxy' => $data['proxy'],
                ':models_text' => $data['models_text'],
                ':config_json' => $data['config_json'],
                ':concurrency_limit' => (int)$data['concurrency_limit'],
                ':is_free' => (int)$data['is_free'],
                ':is_user_custom' => (int)$data['is_user_custom'],
                ':max_retries' => (int)$data['max_retries'],
                ':auto_disable' => (int)$data['auto_disable'],
                ':id' => $id,
            ]);
                // 清除渠道缓存
                ChannelSelectorService::clearChannelCache();
                return $id;
            } catch (\Throwable $e) {
                // 回退：旧库可能没有 proxy/max_retries/auto_disable 列
                $msg = $e->getMessage();
                error_log('AIChannel::save(update) error: ' . $msg);
                try {
                    $sqlOld = "UPDATE `{$prefix}ai_channels`
                            SET name = :name,
                                type = :type,
                                model_group = :model_group,
                                status = :status,
                                priority = :priority,
                                weight = :weight,
                                base_url = :base_url,
                                api_key = :api_key,
                                models_text = :models_text,
                                config_json = :config_json,
                                concurrency_limit = :concurrency_limit,
                                is_free = :is_free,
                                is_user_custom = :is_user_custom
                            WHERE id = :id";
                    $stmt = $pdo->prepare($sqlOld);
                    $stmt->execute([
                        ':name' => $data['name'],
                        ':type' => $data['type'],
                        ':model_group' => $data['model_group'],
                        ':status' => $data['status'],
                        ':priority' => (int)$data['priority'],
                        ':weight' => (int)$data['weight'],
                        ':base_url' => $data['base_url'],
                        ':api_key' => $data['api_key'],
                        ':models_text' => $data['models_text'],
                        ':config_json' => $data['config_json'],
                        ':concurrency_limit' => (int)$data['concurrency_limit'],
                        ':is_free' => (int)$data['is_free'],
                        ':is_user_custom' => (int)$data['is_user_custom'],
                        ':id' => $id,
                    ]);
                    // 清除渠道缓存
                    ChannelSelectorService::clearChannelCache();
                } catch (\Throwable $e2) {
                    error_log('AIChannel::save(update fallback) error: ' . $e2->getMessage());
                }
                return $id;
            }
        }

        // 同上：优先尝试包含新字段的插入，失败回退
        $sqlNew = "INSERT INTO `{$prefix}ai_channels`
                (name, type, model_group, status, priority, weight, base_url, api_key, proxy, models_text, config_json, concurrency_limit, is_free, is_user_custom, max_retries, auto_disable)
                VALUES
                (:name, :type, :model_group, :status, :priority, :weight, :base_url, :api_key, :proxy, :models_text, :config_json, :concurrency_limit, :is_free, :is_user_custom, :max_retries, :auto_disable)";
        try {
            $stmt = $pdo->prepare($sqlNew);
            $stmt->execute([
            ':name' => $data['name'],
            ':type' => $data['type'],
            ':model_group' => $data['model_group'],
            ':status' => $data['status'],
            ':priority' => (int)$data['priority'],
            ':weight' => (int)$data['weight'],
            ':base_url' => $data['base_url'],
            ':api_key' => $data['api_key'],
            ':proxy' => $data['proxy'],
            ':models_text' => $data['models_text'],
            ':config_json' => $data['config_json'],
            ':concurrency_limit' => (int)$data['concurrency_limit'],
            ':is_free' => (int)$data['is_free'],
            ':is_user_custom' => (int)$data['is_user_custom'],
            ':max_retries' => (int)$data['max_retries'],
            ':auto_disable' => (int)$data['auto_disable'],
        ]);
            $newId = (int)$pdo->lastInsertId();
            // 清除渠道缓存
            ChannelSelectorService::clearChannelCache();
            return $newId;
        } catch (\Throwable $e) {
            error_log('AIChannel::save(insert) error: ' . $e->getMessage());
            try {
                $sqlOld = "INSERT INTO `{$prefix}ai_channels`
                        (name, type, model_group, status, priority, weight, base_url, api_key, models_text, config_json, concurrency_limit, is_free, is_user_custom)
                        VALUES
                        (:name, :type, :model_group, :status, :priority, :weight, :base_url, :api_key, :models_text, :config_json, :concurrency_limit, :is_free, :is_user_custom)";
                $stmt = $pdo->prepare($sqlOld);
                $stmt->execute([
                    ':name' => $data['name'],
                    ':type' => $data['type'],
                    ':model_group' => $data['model_group'],
                    ':status' => $data['status'],
                    ':priority' => (int)$data['priority'],
                    ':weight' => (int)$data['weight'],
                    ':base_url' => $data['base_url'],
                    ':api_key' => $data['api_key'],
                    ':models_text' => $data['models_text'],
                    ':config_json' => $data['config_json'],
                    ':concurrency_limit' => (int)$data['concurrency_limit'],
                    ':is_free' => (int)$data['is_free'],
                    ':is_user_custom' => (int)$data['is_user_custom'],
                ]);
                $newId = (int)$pdo->lastInsertId();
                // 清除渠道缓存
                ChannelSelectorService::clearChannelCache();
                return $newId;
            } catch (\Throwable $e2) {
                error_log('AIChannel::save(insert fallback) error: ' . $e2->getMessage());
            }
            return 0;
        }
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("DELETE FROM `{$prefix}ai_channels` WHERE id = :id");
            $result = $stmt->execute([':id' => $id]);
            if ($result) {
                // 清除渠道缓存
                ChannelSelectorService::clearChannelCache();
            }
            return $result;
        } catch (\Throwable $e) {
            error_log('AIChannel::delete error: ' . $e->getMessage());
            return false;
        }
    }

    public static function maskKey(?string $apiKey): string
    {
        if (!$apiKey) {
            return '';
        }
        $len = strlen($apiKey);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($apiKey, 0, 4) . str_repeat('*', max(0, $len - 8)) . substr($apiKey, -4);
    }

    public static function stats(int $channelId = 0, int $hours = 24): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            $where = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL :hours HOUR)";
            $params = [':hours' => $hours];
            if ($channelId > 0) {
                $where .= " AND channel_id = :channel_id";
                $params[':channel_id'] = $channelId;
            }

            $sql = "SELECT
                        COUNT(*) AS total_calls,
                        SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) AS success_calls,
                        ROUND(AVG(CASE WHEN latency_ms IS NULL THEN NULL ELSE latency_ms END), 2) AS avg_latency_ms,
                        MAX(latency_ms) AS max_latency_ms
                    FROM `{$prefix}ai_channel_call_logs`
                    {$where}";
            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v, PDO::PARAM_INT);
            }
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $total = (int)($row['total_calls'] ?? 0);
            $success = (int)($row['success_calls'] ?? 0);
            $row['success_rate'] = $total > 0 ? round(($success / $total) * 100, 2) : 0;

            return $row;
        } catch (\Throwable $e) {
            error_log('AIChannel::stats error: ' . $e->getMessage());
            return [
                'total_calls' => 0,
                'success_calls' => 0,
                'avg_latency_ms' => null,
                'max_latency_ms' => null,
                'success_rate' => 0,
            ];
        }
    }

    public static function recentErrors(int $channelId = 0, int $limit = 50): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            $where = "WHERE success = 0";
            $params = [];
            if ($channelId > 0) {
                $where .= " AND channel_id = :channel_id";
                $params[':channel_id'] = $channelId;
            }

            $sql = "SELECT l.*, c.name AS channel_name
                    FROM `{$prefix}ai_channel_call_logs` l
                    LEFT JOIN `{$prefix}ai_channels` c ON c.id = l.channel_id
                    {$where}
                    ORDER BY l.id DESC
                    LIMIT :limit";
            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v, PDO::PARAM_INT);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log('AIChannel::recentErrors error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * 记录渠道失败
     */
    public static function recordFailure(int $id): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            // 增加失败计数
            $stmt = $pdo->prepare("UPDATE `{$prefix}ai_channels` 
                                    SET fail_count = fail_count + 1,
                                        updated_at = NOW()
                                    WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            // 检查是否需要自动禁用
            $channel = self::find($id);
            if ($channel && ($channel['auto_disable'] ?? 0)) {
                $failCount = (int)($channel['fail_count'] ?? 0);
                $maxRetries = (int)($channel['max_retries'] ?? 3);
                
                if ($failCount >= $maxRetries) {
                    // 自动禁用渠道
                    $stmt = $pdo->prepare("UPDATE `{$prefix}ai_channels` 
                                            SET status = 'disabled',
                                                updated_at = NOW()
                                            WHERE id = :id");
                    $stmt->execute([':id' => $id]);
                    error_log("Channel {$id} auto-disabled after {$failCount} failures");
                }
            }
            
            return true;
        } catch (\Throwable $e) {
            error_log('AIChannel::recordFailure error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 记录渠道成功调用
     */
    public static function recordSuccess(int $id, int $latencyMs = 0): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            // 重置失败计数，增加成功计数和请求计数
            $stmt = $pdo->prepare("UPDATE `{$prefix}ai_channels` 
                                    SET fail_count = 0,
                                        success_count = success_count + 1,
                                        request_count = request_count + 1,
                                        last_used_at = NOW(),
                                        updated_at = NOW()
                                    WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (\Throwable $e) {
            error_log('AIChannel::recordSuccess error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 更新渠道余额
     */
    public static function updateBalance(int $id, float $balance): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("UPDATE `{$prefix}ai_channels` 
                                    SET balance = :balance,
                                        balance_updated_at = NOW(),
                                        updated_at = NOW()
                                    WHERE id = :id");
            return $stmt->execute([
                ':id' => $id,
                ':balance' => $balance
            ]);
        } catch (\Throwable $e) {
            error_log('AIChannel::updateBalance error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 更新渠道使用配额
     */
    public static function updateUsedQuota(int $id, int $quota): bool
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        try {
            $stmt = $pdo->prepare("UPDATE `{$prefix}ai_channels` 
                                    SET used_quota = used_quota + :quota,
                                        updated_at = NOW()
                                    WHERE id = :id");
            return $stmt->execute([
                ':id' => $id,
                ':quota' => $quota
            ]);
        } catch (\Throwable $e) {
            error_log('AIChannel::updateUsedQuota error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 测试渠道连接
     */
    public static function testConnection(int $id, ?string $testModel = null): array
    {
        $channel = self::find($id);
        if (!$channel) {
            return ['success' => false, 'message' => '渠道不存在'];
        }

        $baseUrl = trim((string)($channel['base_url'] ?? ''));
        $apiKey = trim((string)($channel['api_key'] ?? ''));
        if ($baseUrl === '' || $apiKey === '') {
            return ['success' => false, 'message' => '渠道配置不完整，请检查接口地址和密钥'];
        }

        if (!$testModel) {
            $modelsText = $channel['models_text'] ?? '';
            if ($modelsText) {
                $models = array_filter(array_map('trim', explode("\n", $modelsText)));
                $testModel = $models[0] ?? 'gpt-3.5-turbo';
            } else {
                $testModel = 'gpt-3.5-turbo';
            }
        }

        try {
            $result = OpenAIChannelClient::testChannelConnection($channel, $testModel, [
                'timeout' => 10,
                'max_tokens' => 5,
                'temperature' => 0,
            ]);
            $success = !empty($result['success']);
            $latencyMs = (int)($result['latency_ms'] ?? 0);
            $resolvedModel = (string)($result['model'] ?? $testModel);

            $pdo = Database::pdo();
            $prefix = Database::prefix();
            $stmt = $pdo->prepare("UPDATE `{$prefix}ai_channels`
                                    SET test_model = :test_model,
                                        last_test_at = NOW(),
                                        test_status = :test_status,
                                        test_response_time = :test_response_time,
                                        updated_at = NOW()
                                    WHERE id = :id");
            $stmt->execute([
                ':id' => $id,
                ':test_model' => $resolvedModel,
                ':test_status' => $success ? 1 : 0,
                ':test_response_time' => $latencyMs
            ]);

            return [
                'success' => $success,
                'message' => (string)($result['message'] ?? ($success ? '连接测试成功' : '渠道连接测试失败，请稍后重试')),
                'latency_ms' => $latencyMs,
            ];
        } catch (\Throwable $e) {
            error_log('AIChannel::testConnection error: ' . $e->getMessage());
            return ['success' => false, 'message' => '渠道连接测试失败，请稍后重试'];
        }
    }

    private static function normalizeJson(string $maybeJson): ?string
    {
        $maybeJson = trim($maybeJson);
        if ($maybeJson === '') {
            return null;
        }
        $decoded = json_decode($maybeJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // 允许用户暂时填入非JSON，避免保存失败
            return $maybeJson;
        }
        return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

