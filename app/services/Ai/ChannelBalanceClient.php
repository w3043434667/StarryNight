<?php

declare(strict_types=1);

namespace app\services\Ai;

/**
 * AI 渠道余额查询客户端
 *
 * 将余额查询端点选择、URL 归一化、HTTP 请求与用户可读错误
 * 统一收敛到 ai 目录中，供后台巡检类服务复用。
 */
class ChannelBalanceClient
{
    /**
     * 查询单个渠道余额。
     */
    public static function fetchBalance(array $channel): array
    {
        $baseUrl = self::normalizeBaseUrl((string)($channel['base_url'] ?? ''));
        $apiKey = (string)($channel['api_key'] ?? '');
        $proxy = isset($channel['proxy']) && $channel['proxy'] !== '' ? (string)$channel['proxy'] : null;
        $type = strtolower((string)($channel['type'] ?? 'custom'));
        $customEndpoint = self::resolveCustomBalanceEndpoint((string)($channel['config_json'] ?? ''));

        if ($baseUrl === '' || $apiKey === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::CONFIGURATION_ERROR,
                '渠道配置不完整，请检查 key 与 base_url'
            );
        }

        if ($customEndpoint) {
            $endpoints = [$customEndpoint];
        } elseif (in_array($type, ['openai', 'openai-compatible'], true)) {
            $endpoints = [
                '/v1/dashboard/billing/subscription',
                '/v1/billing/subscription',
                '/dashboard/billing/subscription',
            ];
        } else {
            $endpoints = [
                '/v1/balance',
                '/api/balance',
                '/balance',
                '/v1/account/balance',
            ];
        }

        $lastError = '未找到可用的余额查询端点';
        foreach ($endpoints as $endpoint) {
            $result = self::requestBalance($baseUrl, $apiKey, (string)$endpoint, $proxy);
            if (($result['code'] ?? null) === ApiErrorHandler::SUCCESS) {
                return $result;
            }

            $lastError = (string)($result['message'] ?? $lastError);
        }

        return ApiErrorHandler::error(ApiErrorHandler::SERVICE_UNAVAILABLE, $lastError);
    }

    private static function resolveCustomBalanceEndpoint(string $configJson): ?string
    {
        if ($configJson === '') {
            return null;
        }

        $config = json_decode($configJson, true);
        if (!is_array($config)) {
            return null;
        }

        $endpoint = isset($config['balance_endpoint']) ? trim((string)$config['balance_endpoint']) : '';
        return $endpoint !== '' ? $endpoint : null;
    }

    private static function requestBalance(string $baseUrl, string $apiKey, string $endpoint, ?string $proxy): array
    {
        $url = self::buildUrl($baseUrl, $endpoint);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        if (!empty($proxy)) {
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ApiErrorHandler::error(
                ApiErrorHandler::NETWORK_ERROR,
                '余额查询失败，网络连接不稳定，请稍后重试'
            );
        }

        if ($response === false || $response === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::API_SERVER_ERROR,
                '余额服务暂无响应，请稍后再试'
            );
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            return ApiErrorHandler::error(
                ApiErrorHandler::INVALID_RESPONSE_FORMAT,
                '余额接口返回格式异常'
            );
        }

        if ($httpCode !== 200) {
            return ApiErrorHandler::httpError(
                $httpCode,
                ApiErrorHandler::extractReadableMessage($data, $httpCode)
            );
        }

        $balance = self::extractBalance($data);
        if ($balance === null) {
            return ApiErrorHandler::error(
                ApiErrorHandler::INVALID_RESPONSE_FORMAT,
                '余额接口未返回可识别的余额字段'
            );
        }

        return ApiErrorHandler::success([
            'balance' => $balance,
            'endpoint' => $url,
        ], '余额获取成功');
    }

    private static function extractBalance(array $data): ?float
    {
        $balanceFields = ['balance', 'available_balance', 'credit_balance', 'credits', 'amount', 'total_credits'];
        foreach ($balanceFields as $field) {
            if (isset($data[$field]) && is_numeric($data[$field])) {
                return (float)$data[$field];
            }
        }

        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($balanceFields as $field) {
                if (isset($data['data'][$field]) && is_numeric($data['data'][$field])) {
                    return (float)$data['data'][$field];
                }
            }
        }

        if (
            isset($data['subscription'])
            && is_array($data['subscription'])
            && isset($data['subscription']['hard_limit_usd'])
            && is_numeric($data['subscription']['hard_limit_usd'])
        ) {
            return (float)$data['subscription']['hard_limit_usd'];
        }

        return null;
    }

    private static function buildUrl(string $baseUrl, string $endpoint): string
    {
        if (preg_match('#^https?://#i', $endpoint)) {
            return $endpoint;
        }

        $baseUrlTrimmed = rtrim($baseUrl, '/');
        $normalizedEndpoint = '/' . ltrim($endpoint, '/');

        if (preg_match('#/v1$#i', $baseUrlTrimmed) && preg_match('#^/v1/#i', $normalizedEndpoint)) {
            $normalizedEndpoint = substr($normalizedEndpoint, 3);
        }

        return $baseUrlTrimmed . $normalizedEndpoint;
    }

    private static function normalizeBaseUrl(string $baseUrl): string
    {
        $baseUrl = trim($baseUrl);
        if ($baseUrl === '') {
            return '';
        }

        $baseUrl = rtrim($baseUrl, '/');
        if (
            preg_match(
                '#(/v1/dashboard/billing/subscription|/dashboard/billing/subscription|/v1/billing/subscription|/v1/balance|/api/balance|/balance|/v1/account/balance)$#i',
                $baseUrl
            )
        ) {
            $baseUrl = (string)preg_replace(
                '#(/v1/dashboard/billing/subscription|/dashboard/billing/subscription|/v1/billing/subscription|/v1/balance|/api/balance|/balance|/v1/account/balance)$#i',
                '',
                $baseUrl
            );
            $baseUrl = rtrim($baseUrl, '/');
        }

        return $baseUrl;
    }
}
