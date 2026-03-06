<?php

namespace app\services;

use app\models\ApiKey;
use app\services\Database;
use PDO;

/**
 * API Key 认证服务
 * 
 * 提供 API Key 的提取、验证、权限检查等功能
 */
class ApiKeyAuthService
{
    /**
     * 从请求中提取 API Key
     * 支持多种方式：
     * - Authorization: Bearer sk-xingye-xxx
     * - X-API-Key: sk-xingye-xxx
     * - GET/POST api_key=sk-xingye-xxx
     * - JSON body: {"api_key": "sk-xingye-xxx"}
     * 
     * @return string|null
     */
    public static function extractApiKeyFromRequest(): ?string
    {
        // 1. 从 Authorization Header 提取
        $headers = getallheaders();
        if (!empty($headers)) {
            // 检查 Authorization header
            foreach ($headers as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    if (preg_match('/Bearer\s+(.+)/i', $value, $matches)) {
                        return trim($matches[1]);
                    }
                }
                // 检查 X-API-Key header
                if (strtolower($key) === 'x-api-key') {
                    return trim($value);
                }
            }
        }

        // 2. 从 GET/POST 参数提取
        if (isset($_GET['api_key']) && !empty($_GET['api_key'])) {
            return trim($_GET['api_key']);
        }
        if (isset($_POST['api_key']) && !empty($_POST['api_key'])) {
            return trim($_POST['api_key']);
        }

        // 3. 从 JSON body 提取
        $rawInput = file_get_contents('php://input');
        if (!empty($rawInput)) {
            $data = json_decode($rawInput, true);
            if (is_array($data) && isset($data['api_key']) && !empty($data['api_key'])) {
                return trim($data['api_key']);
            }
        }

        return null;
    }

    /**
     * 获取客户端 IP 地址
     * 
     * @return string
     */
    public static function getClientIp(): string
    {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * 验证 API Key
     * 
     * @param string $apiKey API Key 字符串
     * @param string|null $clientIp 客户端 IP（可选，自动获取）
     * @return array ['valid' => bool, 'message' => string, 'api_key' => array|null]
     */
    public static function validateApiKey(string $apiKey, ?string $clientIp = null): array
    {
        if (empty($apiKey)) {
            return ['valid' => false, 'message' => 'API Key 不能为空', 'api_key' => null];
        }

        // 验证格式（应该以 sk-xingye- 开头）
        if (!preg_match('/^sk-xingye-[a-zA-Z0-9]{32,}$/', $apiKey)) {
            return ['valid' => false, 'message' => 'API Key 格式不正确', 'api_key' => null];
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            // 查询 API Key
            $stmt = $pdo->prepare("SELECT * FROM `{$prefix}api_keys` WHERE api_key = :key LIMIT 1");
            $stmt->execute([':key' => $apiKey]);
            $apiKeyData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$apiKeyData) {
                return ['valid' => false, 'message' => 'API Key 不存在', 'api_key' => null];
            }

            // 检查状态
            if (($apiKeyData['status'] ?? 'active') !== 'active') {
                return ['valid' => false, 'message' => 'API Key 已被禁用', 'api_key' => null];
            }

            // 检查过期时间
            if (!empty($apiKeyData['expires_at'])) {
                $expiresAt = strtotime($apiKeyData['expires_at']);
                if ($expiresAt !== false && $expiresAt < time()) {
                    return ['valid' => false, 'message' => 'API Key 已过期', 'api_key' => null];
                }
            }

            // 检查 IP 白名单
            if (!empty($apiKeyData['ip_whitelist'])) {
                $ipWhitelist = json_decode($apiKeyData['ip_whitelist'], true);
                if (is_array($ipWhitelist) && !empty($ipWhitelist)) {
                    $clientIp = $clientIp ?? self::getClientIp();
                    if (!in_array($clientIp, $ipWhitelist)) {
                        return ['valid' => false, 'message' => 'IP 地址不在白名单中', 'api_key' => null];
                    }
                }
            }

            // 检查配额
            if (!ApiKey::hasEnoughQuota((int)$apiKeyData['id'], 1)) {
                return ['valid' => false, 'message' => 'API Key 配额不足', 'api_key' => null];
            }

            return [
                'valid' => true,
                'message' => '验证成功',
                'api_key' => $apiKeyData
            ];
        } catch (\Throwable $e) {
            error_log('ApiKeyAuthService::validateApiKey error: ' . $e->getMessage());
            return ['valid' => false, 'message' => '验证失败：' . $e->getMessage(), 'api_key' => null];
        }
    }

    /**
     * 检查频率限制
     * 
     * @param int $apiKeyId API Key ID
     * @param int $maxRequests 最大请求数（默认 100）
     * @param int $timeWindow 时间窗口（秒，默认 60）
     * @return array ['allowed' => bool, 'message' => string]
     */
    public static function checkRateLimit(int $apiKeyId, int $maxRequests = 100, int $timeWindow = 60): array
    {
        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            // 查询 API Key 的 rate_limit 配置
            $stmt = $pdo->prepare("SELECT rate_limit, rate_limit_window FROM `{$prefix}api_keys` WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $apiKeyId]);
            $apiKey = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($apiKey) {
                if (!empty($apiKey['rate_limit'])) {
                    $maxRequests = (int)$apiKey['rate_limit'];
                }
                if (!empty($apiKey['rate_limit_window'])) {
                    $timeWindow = (int)$apiKey['rate_limit_window'];
                }
            }

            // 检查最近时间窗口内的请求数
            $since = time() - $timeWindow;
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) as count FROM `{$prefix}api_key_usage_logs`
                 WHERE api_key_id = :id AND created_at >= FROM_UNIXTIME(:since)"
            );
            $stmt->execute([':id' => $apiKeyId, ':since' => $since]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $currentRequests = (int)($result['count'] ?? 0);

            if ($currentRequests >= $maxRequests) {
                return [
                    'allowed' => false,
                    'message' => "频率限制：{$timeWindow}秒内最多允许{$maxRequests}次请求"
                ];
            }

            return ['allowed' => true, 'message' => '频率检查通过'];
        } catch (\Throwable $e) {
            // 如果表不存在，跳过频率限制检查
            error_log('ApiKeyAuthService::checkRateLimit error: ' . $e->getMessage());
            return ['allowed' => true, 'message' => '频率检查跳过（表不存在）'];
        }
    }

    /**
     * 检查模型访问权限
     * 
     * @param array $apiKeyData API Key 数据
     * @param string $model 模型名称
     * @return bool
     */
    public static function checkModelAccess(array $apiKeyData, string $model): bool
    {
        // 如果没有配置 models 字段，表示允许所有模型
        if (empty($apiKeyData['models'])) {
            return true;
        }

        $allowedModels = json_decode($apiKeyData['models'], true);
        if (!is_array($allowedModels) || empty($allowedModels)) {
            return true;
        }

        return in_array($model, $allowedModels);
    }

    /**
     * 检查渠道访问权限
     * 
     * @param array $apiKeyData API Key 数据
     * @param int $channelId 渠道 ID
     * @return bool
     */
    public static function checkChannelAccess(array $apiKeyData, int $channelId): bool
    {
        // 检查允许列表
        if (!empty($apiKeyData['allow_channels'])) {
            $allowChannels = json_decode($apiKeyData['allow_channels'], true);
            if (is_array($allowChannels) && !empty($allowChannels)) {
                return in_array($channelId, $allowChannels);
            }
        }

        // 检查禁止列表
        if (!empty($apiKeyData['deny_channels'])) {
            $denyChannels = json_decode($apiKeyData['deny_channels'], true);
            if (is_array($denyChannels) && !empty($denyChannels)) {
                return !in_array($channelId, $denyChannels);
            }
        }

        // 默认允许
        return true;
    }
}
