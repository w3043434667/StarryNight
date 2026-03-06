<?php

declare(strict_types=1);

namespace app\services\Ai;

/**
 * AI 大模型 API 客户端（专用于 OpenAI 兼容接口）
 *
 * 目前主要职责：
 * - 根据 Base URL + API Key 调用 /v1/models，自动解析可用模型列表
 * - 后续可以在此集中封装 chat/completions 等通用调用逻辑
 */
class AiModelApiClient
{
    /**
     * 根据 Base URL + API Key 调用 /v1/models，返回模型 ID 列表
     *
     * @param string      $baseUrl 原始 Base URL（可包含或不包含 /v1）
     * @param string      $apiKey  鉴权用 API Key
     * @param string|null $proxy   可选代理地址
     * @return array  成功时返回 ['success' => true, 'data' => 模型数组]，失败时返回错误响应
     */
    public static function listModels(string $baseUrl, string $apiKey, ?string $proxy = null): array
    {
        $baseUrl = trim($baseUrl);
        $apiKey = trim($apiKey);

        if ($baseUrl === '' || $apiKey === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::MISSING_API_KEY,
                'Base URL 和 API Key 不能为空'
            );
        }

        // 标准化 Base URL，确保最后是 /v1
        $baseUrl = rtrim($baseUrl, '/');
        if (substr($baseUrl, -3) !== '/v1') {
            $parsedUrl = parse_url($baseUrl);
            if (empty($parsedUrl['path']) || $parsedUrl['path'] === '/') {
                $baseUrl .= '/v1';
            } else {
                $baseUrl = ($parsedUrl['scheme'] ?? 'https') . '://' .
                           ($parsedUrl['host'] ?? '') .
                           (isset($parsedUrl['port']) ? ':' . $parsedUrl['port'] : '') .
                           '/v1';
            }
        }

        $apiUrl = $baseUrl . '/models';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);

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
                "网络连接失败: {$error}"
            );
        }

        if ($httpCode !== 200) {
            $errorCode = match ($httpCode) {
                401 => ApiErrorHandler::INVALID_API_KEY,
                403 => ApiErrorHandler::PERMISSION_DENIED,
                404 => ApiErrorHandler::MODEL_NOT_FOUND,
                429 => ApiErrorHandler::RATE_LIMIT_EXCEEDED,
                500, 502, 503 => ApiErrorHandler::API_SERVER_ERROR,
                default => ApiErrorHandler::INVALID_REQUEST,
            };
            
            $message = ApiErrorHandler::parseErrorResponse($response, $httpCode);
            return ApiErrorHandler::error($errorCode, $message);
        }

        if (!$response) {
            return ApiErrorHandler::error(
                ApiErrorHandler::API_SERVER_ERROR,
                'API服务器无响应'
            );
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ApiErrorHandler::error(
                ApiErrorHandler::INVALID_RESPONSE_FORMAT,
                '响应格式无效: ' . json_last_error_msg()
            );
        }

        $models = [];

        // OpenAI 标准：{"data":[{"id":"..."}], "object":"list"}
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $model) {
                $modelId = $model['id'] ?? '';
                if ($modelId !== '') {
                    $models[] = $modelId;
                }
            }
        }
        // 某些兼容实现直接返回数组
        elseif (is_array($data) && isset($data[0])) {
            foreach ($data as $model) {
                $modelId = is_string($model) ? $model : ($model['id'] ?? '');
                if ($modelId !== '') {
                    $models[] = $modelId;
                }
            }
        }
        // 兼容 { "models": [...] }
        elseif (isset($data['models']) && is_array($data['models'])) {
            foreach ($data['models'] as $model) {
                $modelId = is_string($model) ? $model : ($model['id'] ?? '');
                if ($modelId !== '') {
                    $models[] = $modelId;
                }
            }
        }

        if (empty($models)) {
            return ApiErrorHandler::error(
                ApiErrorHandler::MODEL_NOT_FOUND,
                '未找到可用模型'
            );
        }

        return ApiErrorHandler::success(array_values(array_unique($models)), '获取模型列表成功');
    }

    /**
     * 解析API错误响应（静态方法供ApiErrorHandler使用）
     *
     * @param string|null $response 响应内容
     * @param int $httpCode HTTP状态码
     * @return string
     */
    public static function parseErrorResponse(?string $response, int $httpCode): string
    {
        if (!$response) {
            return "HTTP {$httpCode} 错误";
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return "HTTP {$httpCode} 错误: 响应格式无效";
        }

        // 尝试从常见格式中提取错误消息
        $errorFields = ['error', 'message', 'msg', 'detail', 'error_description'];
        
        foreach ($errorFields as $field) {
            if (isset($data[$field])) {
                if (is_array($data[$field]) && isset($data[$field]['message'])) {
                    return $data[$field]['message'];
                }
                return is_string($data[$field]) ? $data[$field] : json_encode($data[$field]);
            }
        }

        return "HTTP {$httpCode} 错误";
    }
}

