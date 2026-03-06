<?php

namespace api\v1\controllers;

use app\services\ApiKeyAuthService;
use app\services\NovelAIService;

class AiController
{
    private function requireApiKeyValidation(): ?array
    {
        $apiKey = ApiKeyAuthService::extractApiKeyFromRequest();
        if (!$apiKey) {
            $this->jsonResponse(null, false, '缺少 API Key', 401);
            return null;
        }

        $clientIp = ApiKeyAuthService::getClientIp();
        $validation = ApiKeyAuthService::validateApiKey($apiKey, $clientIp);
        if (empty($validation['valid'])) {
            $this->jsonResponse(null, false, $validation['message'] ?? 'API Key 无效', 403);
            return null;
        }

        return $validation;
    }

    /**
     * POST /api/v1/ai/generate
     * Body: { "prompt": "...", "model": "xxx", "user_custom_channel_id": 1, "max_retries": 3 }
     *
     * Auth:
     * - Authorization: Bearer sk-xingye-...
     * - X-API-Key: sk-xingye-...
     */
    public function generate(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) return;

        // 模型权限
        $model = isset($input['model']) ? (string)$input['model'] : null;
        if ($model && !ApiKeyAuthService::checkModelAccess($validation['api_key'], $model)) {
            $this->jsonResponse(null, false, '无权使用此模型', 403);
            return;
        }

        $result = NovelAIService::generateText([
            'prompt' => $input['prompt'] ?? '',
            'model' => $model,
            'user_custom_channel_id' => isset($input['user_custom_channel_id']) ? (int)$input['user_custom_channel_id'] : null,
            'max_retries' => isset($input['max_retries']) ? (int)$input['max_retries'] : 3,
        ], $validation);

        $this->jsonResponse($result, !empty($result['success']), !empty($result['success']) ? 'ok' : ($result['error'] ?? 'failed'), !empty($result['success']) ? 200 : 400);
    }

    /**
     * POST /api/v1/ai/generate-stream
     * Body: { "prompt": "...", "model": "xxx", "user_custom_channel_id": 1 }
     *
     * 说明：
     * - 响应为纯文本流（增量输出），不再包 JSON
     * - 鉴权与计费与 /generate 保持一致
     */
    public function generateStream(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) {
            return;
        }

        $model = isset($input['model']) ? (string)$input['model'] : null;
        if ($model && !ApiKeyAuthService::checkModelAccess($validation['api_key'], $model)) {
            $this->jsonResponse(null, false, '无权使用此模型', 403);
            return;
        }

        // 覆盖入口设置的 JSON 头，改为纯文本流
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');

        // 清理已存在的输出缓冲，减少延迟
        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        $result = NovelAIService::streamText([
            'prompt' => $input['prompt'] ?? '',
            'model' => $model,
            'user_custom_channel_id' => isset($input['user_custom_channel_id']) ? (int)$input['user_custom_channel_id'] : null,
        ], $validation, function (string $delta): void {
            echo $delta;
            @ob_flush();
            @flush();
        });

        // 如果调用失败，在流末尾输出一条简单的错误信息（避免破坏前面的增量内容）
        if (empty($result['success']) && !empty($result['error'])) {
            echo "\n\n[ERROR] " . $result['error'];
        }
    }

    public function continue(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) return;
        $result = NovelAIService::continueWriting($input, $validation);
        $this->jsonResponse($result, !empty($result['success']), !empty($result['success']) ? 'ok' : ($result['error'] ?? 'failed'), !empty($result['success']) ? 200 : 400);
    }

    public function rewrite(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) return;
        $result = NovelAIService::rewrite($input, $validation);
        $this->jsonResponse($result, !empty($result['success']), !empty($result['success']) ? 'ok' : ($result['error'] ?? 'failed'), !empty($result['success']) ? 200 : 400);
    }

    public function expand(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) return;
        $result = NovelAIService::expand($input, $validation);
        $this->jsonResponse($result, !empty($result['success']), !empty($result['success']) ? 'ok' : ($result['error'] ?? 'failed'), !empty($result['success']) ? 200 : 400);
    }

    public function polish(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) return;
        $result = NovelAIService::polish($input, $validation);
        $this->jsonResponse($result, !empty($result['success']), !empty($result['success']) ? 'ok' : ($result['error'] ?? 'failed'), !empty($result['success']) ? 200 : 400);
    }

    public function outline(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) return;
        $result = NovelAIService::generateOutline($input, $validation);
        $this->jsonResponse($result, !empty($result['success']), !empty($result['success']) ? 'ok' : ($result['error'] ?? 'failed'), !empty($result['success']) ? 200 : 400);
    }

    public function character(): void
    {
        $input = $this->getJsonInput();
        $validation = $this->requireApiKeyValidation();
        if (!$validation) return;
        $result = NovelAIService::generateCharacter($input, $validation);
        $this->jsonResponse($result, !empty($result['success']), !empty($result['success']) ? 'ok' : ($result['error'] ?? 'failed'), !empty($result['success']) ? 200 : 400);
    }

    private function getJsonInput(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode((string)$raw, true);
        return is_array($data) ? $data : [];
    }

    private function jsonResponse($data = null, bool $success = true, string $message = 'ok', int $httpCode = 200): void
    {
        http_response_code($httpCode);
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'timestamp' => time(),
        ], JSON_UNESCAPED_UNICODE);
    }
}

