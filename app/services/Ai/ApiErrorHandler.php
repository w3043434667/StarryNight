<?php

declare(strict_types=1);

namespace app\services\Ai;

/**
 * AI API 通用错误处理器
 * 
 * 提供统一的错误码定义、错误响应格式和错误处理逻辑
 * 用于所有AI相关API的错误处理
 */
class ApiErrorHandler
{
    // 错误码常量定义
    public const SUCCESS = 0;
    public const INVALID_REQUEST = 1001;
    public const MISSING_API_KEY = 1002;
    public const INVALID_API_KEY = 1003;
    public const RATE_LIMIT_EXCEEDED = 1004;
    public const INSUFFICIENT_BALANCE = 1005;
    public const MODEL_NOT_FOUND = 1006;
    public const MODEL_UNAVAILABLE = 1007;
    public const INVALID_PARAMETERS = 1008;
    public const CONTENT_TOO_LONG = 1009;
    public const PROCESSING_TIMEOUT = 1010;
    public const NETWORK_ERROR = 1011;
    public const API_SERVER_ERROR = 1012;
    public const SERVICE_UNAVAILABLE = 1013;
    public const QUOTA_EXCEEDED = 1014;
    public const PERMISSION_DENIED = 1015;
    public const INVALID_RESPONSE_FORMAT = 1016;
    public const EMBEDDING_FAILED = 1017;
    public const IMAGE_GENERATION_FAILED = 1018;
    public const AUDIO_PROCESSING_FAILED = 1019;
    public const CONFIGURATION_ERROR = 1020;
    public const AUTHENTICATION_FAILED = 1021;
    public const VALIDATION_FAILED = 1022;
    public const INTERNAL_SERVER_ERROR = 9999;

    /**
     * 错误消息映射
     */
    private static array $errorMessages = [
        self::SUCCESS => '成功',
        self::INVALID_REQUEST => '无效请求',
        self::MISSING_API_KEY => '缺少API密钥',
        self::INVALID_API_KEY => '无效的API密钥',
        self::RATE_LIMIT_EXCEEDED => '请求频率超限',
        self::INSUFFICIENT_BALANCE => '余额不足',
        self::MODEL_NOT_FOUND => '未找到指定模型',
        self::MODEL_UNAVAILABLE => '模型当前不可用',
        self::INVALID_PARAMETERS => '参数错误',
        self::CONTENT_TOO_LONG => '内容超出最大长度限制',
        self::PROCESSING_TIMEOUT => '处理超时',
        self::NETWORK_ERROR => '网络连接错误',
        self::API_SERVER_ERROR => 'API服务器错误',
        self::SERVICE_UNAVAILABLE => '服务暂时不可用',
        self::QUOTA_EXCEEDED => '每日配额已用完',
        self::PERMISSION_DENIED => '权限不足',
        self::INVALID_RESPONSE_FORMAT => '响应格式无效',
        self::EMBEDDING_FAILED => '向量化处理失败',
        self::IMAGE_GENERATION_FAILED => '图像生成失败',
        self::AUDIO_PROCESSING_FAILED => '音频处理失败',
        self::CONFIGURATION_ERROR => '配置错误',
        self::AUTHENTICATION_FAILED => '身份验证失败',
        self::VALIDATION_FAILED => '数据验证失败',
        self::INTERNAL_SERVER_ERROR => '内部服务器错误',
    ];

    /**
     * HTTP状态码映射
     */
    private static array $httpStatusCodes = [
        self::SUCCESS => 200,
        self::INVALID_REQUEST => 400,
        self::MISSING_API_KEY => 401,
        self::INVALID_API_KEY => 401,
        self::RATE_LIMIT_EXCEEDED => 429,
        self::INSUFFICIENT_BALANCE => 402,
        self::MODEL_NOT_FOUND => 404,
        self::MODEL_UNAVAILABLE => 503,
        self::INVALID_PARAMETERS => 400,
        self::CONTENT_TOO_LONG => 413,
        self::PROCESSING_TIMEOUT => 408,
        self::NETWORK_ERROR => 503,
        self::API_SERVER_ERROR => 502,
        self::SERVICE_UNAVAILABLE => 503,
        self::QUOTA_EXCEEDED => 429,
        self::PERMISSION_DENIED => 403,
        self::INVALID_RESPONSE_FORMAT => 502,
        self::EMBEDDING_FAILED => 500,
        self::IMAGE_GENERATION_FAILED => 500,
        self::AUDIO_PROCESSING_FAILED => 500,
        self::CONFIGURATION_ERROR => 500,
        self::AUTHENTICATION_FAILED => 401,
        self::VALIDATION_FAILED => 400,
        self::INTERNAL_SERVER_ERROR => 500,
    ];

    /**
     * 创建成功响应
     *
     * @param mixed $data 响应数据
     * @param string $message 成功消息
     * @return array
     */
    public static function success($data = null, string $message = '成功'): array
    {
        return [
            'code' => self::SUCCESS,
            'message' => $message,
            'data' => $data,
            'timestamp' => time(),
        ];
    }

    /**
     * 创建错误响应
     *
     * @param int $code 错误码
     * @param string|null $message 自定义错误消息
     * @param mixed $details 错误详情
     * @return array
     */
    public static function error(int $code, ?string $message = null, $details = null): array
    {
        return [
            'code' => $code,
            'message' => $message ?? self::$errorMessages[$code] ?? '未知错误',
            'data' => null,
            'details' => $details,
            'timestamp' => time(),
        ];
    }

    /**
     * 根据HTTP状态码创建错误响应
     *
     * @param int $httpCode HTTP状态码
     * @param string $message 错误消息
     * @param mixed $details 错误详情
     * @return array
     */
    public static function httpError(int $httpCode, string $message, $details = null): array
    {
        $errorCode = self::getErrorCodeFromHttpStatus($httpCode);
        return self::error($errorCode, $message, $details);
    }

    /**
     * 处理 curl 错误
     *
     * @param mixed $ch curl 句柄
     * @param string|null $response 响应内容
     * @return array
     */
    public static function handleCurlError($ch, ?string $response = null): array
    {
        if (
            !($ch instanceof \CurlHandle)
            && !(is_resource($ch) && get_resource_type($ch) === 'curl')
        ) {
            return self::error(self::API_SERVER_ERROR, 'AI 请求句柄无效，请稍后重试');
        }

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        if ($curlError) {
            return self::error(self::NETWORK_ERROR, '网络连接失败，请稍后重试');
        }

        if ($httpCode >= 400) {
            $errorCode = self::getErrorCodeFromHttpStatus($httpCode);
            $message = self::parseErrorResponse($response, $httpCode);
            return self::error($errorCode, $message);
        }

        return self::error(self::API_SERVER_ERROR, 'AI 服务暂时不可用，请稍后重试');
    }

    /**
     * 解析API错误响应
     *
     * @param string|null $response 响应内容
     * @param int $httpCode HTTP状态码
     * @return string
     */
    public static function parseErrorResponse(?string $response, int $httpCode): string
    {
        if (!$response) {
            return self::toUserFriendlyMessage('', $httpCode);
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return self::toUserFriendlyMessage('', $httpCode);
        }

        return self::extractReadableMessage($data, $httpCode);
    }

    /**
     * 从已解码响应中提取更友好的错误文案
     *
     * @param mixed $data
     */
    public static function extractReadableMessage($data, int $httpCode = 0): string
    {
        if (!is_array($data)) {
            return self::toUserFriendlyMessage('', $httpCode);
        }

        // 尝试从常见格式中提取错误消息
        $errorFields = ['error', 'message', 'msg', 'detail', 'error_description'];

        foreach ($errorFields as $field) {
            if (!isset($data[$field])) {
                continue;
            }

            $value = $data[$field];
            if (is_array($value) && isset($value['message']) && is_string($value['message'])) {
                return self::toUserFriendlyMessage($value['message'], $httpCode);
            }
            if (is_string($value) && $value !== '') {
                return self::toUserFriendlyMessage($value, $httpCode);
            }
        }

        return self::toUserFriendlyMessage('', $httpCode);
    }

    /**
     * 将上游错误归一化为更适合用户理解的提示
     */
    public static function toUserFriendlyMessage(string $message, int $httpCode = 0): string
    {
        $normalized = strtolower(trim($message));

        if ($normalized !== '') {
            if (
                str_contains($normalized, 'incorrect api key')
                || str_contains($normalized, 'invalid api key')
                || str_contains($normalized, 'authentication')
                || str_contains($normalized, 'unauthorized')
            ) {
                return 'AI 渠道认证失败，请联系管理员检查配置';
            }

            if (
                str_contains($normalized, 'insufficient_quota')
                || str_contains($normalized, 'quota')
                || str_contains($normalized, 'balance')
                || str_contains($normalized, 'billing')
                || str_contains($normalized, 'credit')
            ) {
                return '当前 AI 渠道额度不足，请稍后再试';
            }

            if (
                str_contains($normalized, 'rate limit')
                || str_contains($normalized, 'too many requests')
            ) {
                return '当前请求较多，请稍后再试';
            }

            if (
                str_contains($normalized, 'model')
                && (str_contains($normalized, 'not found') || str_contains($normalized, 'does not exist'))
            ) {
                return '当前模型暂不可用，请切换模型后重试';
            }

            if (
                str_contains($normalized, 'maximum context length')
                || str_contains($normalized, 'context length')
                || str_contains($normalized, 'too long')
            ) {
                return '输入内容过长，请精简后重试';
            }

            if (
                str_contains($normalized, 'timeout')
                || str_contains($normalized, 'timed out')
            ) {
                return 'AI 处理超时，请稍后重试';
            }

            if (
                str_contains($normalized, 'server error')
                || str_contains($normalized, 'bad gateway')
                || str_contains($normalized, 'service unavailable')
            ) {
                return 'AI 服务暂时不可用，请稍后重试';
            }
        }

        return match ($httpCode) {
            400 => '请求参数有误，请检查后重试',
            401 => 'AI 渠道认证失败，请联系管理员检查配置',
            403 => '当前 AI 渠道无权执行此操作',
            404 => '请求的 AI 能力不存在或暂不可用',
            408 => 'AI 处理超时，请稍后重试',
            413 => '提交内容过长，请精简后重试',
            429 => '当前请求较多，请稍后再试',
            500, 502, 503 => 'AI 服务暂时不可用，请稍后重试',
            default => 'AI 请求失败，请稍后重试',
        };
    }

    /**
     * 根据HTTP状态码获取错误码
     *
     * @param int $httpCode HTTP状态码
     * @return int
     */
    private static function getErrorCodeFromHttpStatus(int $httpCode): int
    {
        return match ($httpCode) {
            400 => self::INVALID_REQUEST,
            401 => self::AUTHENTICATION_FAILED,
            403 => self::PERMISSION_DENIED,
            404 => self::MODEL_NOT_FOUND,
            408 => self::PROCESSING_TIMEOUT,
            413 => self::CONTENT_TOO_LONG,
            429 => self::RATE_LIMIT_EXCEEDED,
            500 => self::API_SERVER_ERROR,
            502 => self::API_SERVER_ERROR,
            503 => self::SERVICE_UNAVAILABLE,
            default => self::INTERNAL_SERVER_ERROR,
        };
    }

    /**
     * 获取HTTP状态码
     *
     * @param int $errorCode 错误码
     * @return int
     */
    public static function getHttpStatus(int $errorCode): int
    {
        return self::$httpStatusCodes[$errorCode] ?? 500;
    }

    /**
     * 获取错误消息
     *
     * @param int $errorCode 错误码
     * @return string
     */
    public static function getErrorMessage(int $errorCode): string
    {
        return self::$errorMessages[$errorCode] ?? '未知错误';
    }

    /**
     * 验证API响应格式
     *
     * @param mixed $response 响应数据
     * @return array [isValid: bool, error: array|null]
     */
    public static function validateResponse($response): array
    {
        if (!is_array($response)) {
            return [false, self::error(self::INVALID_RESPONSE_FORMAT, 'Response must be an array')];
        }

        if (!isset($response['code'])) {
            return [false, self::error(self::INVALID_RESPONSE_FORMAT, 'Missing response code')];
        }

        if (!is_int($response['code'])) {
            return [false, self::error(self::INVALID_RESPONSE_FORMAT, 'Response code must be integer')];
        }

        return [true, null];
    }

    /**
     * 记录错误日志
     *
     * @param int $errorCode 错误码
     * @param string $message 错误消息
     * @param array $context 上下文信息
     * @return void
     */
    public static function logError(int $errorCode, string $message, array $context = []): void
    {
        $logData = [
            'error_code' => $errorCode,
            'error_message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
            'context' => $context,
        ];

        error_log("AI API Error: " . json_encode($logData));
    }

    /**
     * 创建分页响应
     *
     * @param array $data 数据列表
     * @param int $total 总数
     * @param int $page 当前页
     * @param int $pageSize 每页大小
     * @return array
     */
    public static function paginate(array $data, int $total, int $page = 1, int $pageSize = 20): array
    {
        return [
            'code' => self::SUCCESS,
            'message' => '成功',
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
                'total_pages' => ceil($total / $pageSize),
            ],
            'timestamp' => time(),
        ];
    }
}
