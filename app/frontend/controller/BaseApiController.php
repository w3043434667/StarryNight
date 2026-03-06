<?php

namespace app\frontend\controller;

use Core\Controller;
use app\services\Ai\ApiErrorHandler;

/**
 * 基础API控制器
 * 为所有AI相关API提供统一的错误处理和响应格式
 */
class BaseApiController extends Controller
{
    /**
     * 统一的JSON响应方法
     *
     * @param array $data 响应数据
     * @param int $httpCode HTTP状态码
     */
    protected function jsonResponse(array $data, int $httpCode = 200): void
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($httpCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * 返回成功响应
     *
     * @param mixed $data 响应数据
     * @param string $message 成功消息
     */
    protected function success($data = null, string $message = '成功'): void
    {
        $this->jsonResponse(ApiErrorHandler::success($data, $message));
    }

    /**
     * 返回错误响应
     *
     * @param int $code 错误码
     * @param string|null $message 错误消息
     * @param mixed $details 错误详情
     */
    protected function error(int $code, ?string $message = null, $details = null): void
    {
        $response = ApiErrorHandler::error($code, $message, $details);
        $httpCode = ApiErrorHandler::getHttpStatus($code);
        $this->jsonResponse($response, $httpCode);
    }

    /**
     * 返回分页响应
     *
     * @param array $data 数据列表
     * @param int $total 总数
     * @param int $page 当前页
     * @param int $pageSize 每页大小
     */
    protected function paginate(array $data, int $total, int $page = 1, int $pageSize = 20): void
    {
        $this->jsonResponse(ApiErrorHandler::paginate($data, $total, $page, $pageSize));
    }

    /**
     * 处理curl请求错误
     *
     * @param resource $ch curl句柄
     * @param string|null $response 响应内容
     */
    protected function handleCurlError($ch, ?string $response = null): void
    {
        $response = ApiErrorHandler::handleCurlError($ch, $response);
        $httpCode = ApiErrorHandler::getHttpStatus($response['code']);
        $this->jsonResponse($response, $httpCode);
    }

    /**
     * 验证请求参数
     *
     * @param array $data 请求数据
     * @param array $rules 验证规则
     * @return array 验证后的数据
     */
    protected function validateRequest(array $data, array $rules): array
    {
        foreach ($rules as $field => $rule) {
            // 检查必填字段
            if (isset($rule['required']) && $rule['required'] && !isset($data[$field])) {
                $this->error(
                    ApiErrorHandler::VALIDATION_FAILED,
                    "字段 {$field} 是必填的"
                );
            }

            // 检查字段类型
            if (isset($data[$field]) && isset($rule['type'])) {
                $type = $rule['type'];
                $value = $data[$field];

                switch ($type) {
                    case 'string':
                        if (!is_string($value)) {
                            $this->error(
                                ApiErrorHandler::VALIDATION_FAILED,
                                "字段 {$field} 必须是字符串"
                            );
                        }
                        break;
                    case 'int':
                    case 'integer':
                        if (!is_numeric($value)) {
                            $this->error(
                                ApiErrorHandler::VALIDATION_FAILED,
                                "字段 {$field} 必须是数字"
                            );
                        }
                        $data[$field] = (int)$value;
                        break;
                    case 'array':
                        if (!is_array($value)) {
                            $this->error(
                                ApiErrorHandler::VALIDATION_FAILED,
                                "字段 {$field} 必须是数组"
                            );
                        }
                        break;
                    case 'bool':
                    case 'boolean':
                        if (!is_bool($value)) {
                            $data[$field] = in_array(strtolower($value), ['true', '1', 'yes', 'on']);
                        }
                        break;
                }
            }

            // 检查字符串长度
            if (isset($data[$field]) && is_string($data[$field]) && isset($rule['max_length'])) {
                if (mb_strlen($data[$field]) > $rule['max_length']) {
                    $this->error(
                        ApiErrorHandler::CONTENT_TOO_LONG,
                        "字段 {$field} 长度不能超过 {$rule['max_length']} 字符"
                    );
                }
            }

            // 检查数值范围
            if (isset($data[$field]) && is_numeric($data[$field])) {
                if (isset($rule['min']) && $data[$field] < $rule['min']) {
                    $this->error(
                        ApiErrorHandler::VALIDATION_FAILED,
                        "字段 {$field} 不能小于 {$rule['min']}"
                    );
                }
                if (isset($rule['max']) && $data[$field] > $rule['max']) {
                    $this->error(
                        ApiErrorHandler::VALIDATION_FAILED,
                        "字段 {$field} 不能大于 {$rule['max']}"
                    );
                }
            }
        }

        return $data;
    }

    /**
     * 获取JSON请求数据
     *
     * @return array
     */
    protected function getJsonData(): array
    {
        $input = file_get_contents('php://input');
        if ($input === false) {
            $this->error(ApiErrorHandler::INVALID_REQUEST, '无法读取请求数据');
        }

        $data = json_decode($input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error(ApiErrorHandler::INVALID_RESPONSE_FORMAT, '请求数据格式无效');
        }

        return $data ?? [];
    }

    /**
     * 检查用户认证
     *
     * @return int 用户ID
     */
    protected function requireAuth(): int
    {
        if (!isset($_SESSION['user_logged_in']) || !$_SESSION['user_logged_in']) {
            $this->error(ApiErrorHandler::AUTHENTICATION_FAILED, '请先登录');
        }

        return $_SESSION['user_id'];
    }

    /**
     * 检查请求方法
     *
     * @param string $expectedMethod 期望的请求方法
     */
    protected function requireMethod(string $expectedMethod): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== strtoupper($expectedMethod)) {
            $this->error(
                ApiErrorHandler::INVALID_REQUEST,
                "请求方法错误，期望 {$expectedMethod}"
            );
        }
    }

    /**
     * 记录API错误
     *
     * @param int $errorCode 错误码
     * @param string $message 错误消息
     * @param array $context 上下文信息
     */
    protected function logApiError(int $errorCode, string $message, array $context = []): void
    {
        $context['request_uri'] = $_SERVER['REQUEST_URI'] ?? '';
        $context['request_method'] = $_SERVER['REQUEST_METHOD'] ?? '';
        $context['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $context['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';

        ApiErrorHandler::logError($errorCode, $message, $context);
    }
}
