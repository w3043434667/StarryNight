<?php

declare(strict_types=1);

namespace app\services\Ai;

use app\models\AIChannel;

/**
 * AI 渠道统一客户端
 *
 * 将通用的渠道选择、URL拼接、鉴权头、错误处理统一收敛到 ai 目录，
 * 业务服务仅关注业务本身。
 */
class OpenAIChannelClient
{
    /**
     * 文本对话（chat/completions）
     */
    public static function chat(string $prompt, array $options = []): array
    {
        $channel = self::resolveEnabledChannel();
        if (!$channel) {
            return ApiErrorHandler::error(
                ApiErrorHandler::SERVICE_UNAVAILABLE,
                '当前暂无可用的 AI 渠道，请稍后重试'
            );
        }

        return self::chatWithChannel($prompt, $channel, $options);
    }

    /**
     * 基于指定渠道执行文本对话，供需要自行选择渠道的业务复用。
     */
    public static function chatWithChannel(string $prompt, array $channel, array $options = []): array
    {
        $baseUrl = self::normalizeBaseUrl((string)($channel['base_url'] ?? ''));
        $apiKey = (string)($channel['api_key'] ?? '');
        if ($baseUrl === '' || $apiKey === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::CONFIGURATION_ERROR,
                'AI 渠道配置不完整，请联系管理员'
            );
        }

        $modelOption = isset($options['model']) ? trim((string)$options['model']) : '';
        $model = $modelOption !== '' ? $modelOption : self::pickModel($channel, 'gpt-3.5-turbo');
        $timeout = (int)($options['timeout'] ?? 60);
        $temperature = (float)($options['temperature'] ?? 0.7);
        $maxTokens = (int)($options['max_tokens'] ?? 2000);

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens' => $maxTokens,
            'temperature' => $temperature,
        ];

        $apiUrl = self::buildEndpoint($baseUrl, '/chat/completions');
        $result = self::requestJson($apiUrl, $apiKey, $payload, $timeout, $channel['proxy'] ?? null);
        if (($result['code'] ?? 0) !== ApiErrorHandler::SUCCESS) {
            return $result;
        }

        $data = $result['data'] ?? [];
        $content = $data['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || $content === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::INVALID_RESPONSE_FORMAT,
                'AI 返回数据格式异常，请稍后重试'
            );
        }

        return ApiErrorHandler::success([
            'content' => $content,
            'usage' => $data['usage'] ?? null,
            'model' => $model,
            'channel_id' => (int)($channel['id'] ?? 0),
        ], '调用成功');
    }

    /**
     * 基于指定渠道执行流式文本输出。
     */
    public static function streamChatWithChannel(string $prompt, array $channel, callable $onChunk, array $options = []): array
    {
        $baseUrl = self::normalizeBaseUrl((string)($channel['base_url'] ?? ''));
        $apiKey = (string)($channel['api_key'] ?? '');
        if ($baseUrl === '' || $apiKey === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::CONFIGURATION_ERROR,
                'AI 渠道配置不完整，请联系管理员'
            );
        }

        $modelOption = isset($options['model']) ? trim((string)$options['model']) : '';
        $model = $modelOption !== '' ? $modelOption : self::pickModel($channel, 'gpt-3.5-turbo');
        $timeout = (int)($options['timeout'] ?? 60);
        $temperature = (float)($options['temperature'] ?? 0.7);
        $maxTokens = (int)($options['max_tokens'] ?? 2000);

        $payload = [
            'model' => $model,
            'stream' => true,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens' => $maxTokens,
            'temperature' => $temperature,
        ];

        $apiUrl = self::buildEndpoint($baseUrl, '/chat/completions');
        $result = self::requestStreamJson($apiUrl, $apiKey, $payload, $timeout, $channel['proxy'] ?? null, $onChunk);
        if (($result['code'] ?? 0) !== ApiErrorHandler::SUCCESS) {
            return $result;
        }

        $content = $result['data']['content'] ?? null;
        if (!is_string($content) || $content === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::INVALID_RESPONSE_FORMAT,
                'AI 返回数据格式异常，请稍后重试'
            );
        }

        return ApiErrorHandler::success([
            'content' => $content,
            'model' => $model,
            'channel_id' => (int)($channel['id'] ?? 0),
        ], '调用成功');
    }

    /**
     * 测试指定渠道的连通性，统一返回用户可读结果。
     */
    public static function testChannelConnection(array $channel, ?string $testModel = null, array $options = []): array
    {
        $model = trim((string)$testModel);
        if ($model === '') {
            $model = self::pickModel($channel, 'gpt-3.5-turbo');
        }

        $startTime = microtime(true);
        $result = self::chatWithChannel('test', $channel, [
            'model' => $model,
            'max_tokens' => (int)($options['max_tokens'] ?? 5),
            'temperature' => (float)($options['temperature'] ?? 0),
            'timeout' => (int)($options['timeout'] ?? 10),
        ]);
        $latencyMs = (int)((microtime(true) - $startTime) * 1000);

        if (($result['code'] ?? 0) !== ApiErrorHandler::SUCCESS) {
            return [
                'success' => false,
                'message' => (string)($result['message'] ?? '渠道连接测试失败，请稍后重试'),
                'latency_ms' => $latencyMs,
                'model' => $model,
                'channel_id' => (int)($channel['id'] ?? 0),
            ];
        }

        return [
            'success' => true,
            'message' => '连接测试成功',
            'latency_ms' => $latencyMs,
            'model' => $model,
            'channel_id' => (int)($channel['id'] ?? 0),
        ];
    }

    /**
     * 图片生成（images/generations）
     */
    public static function generateImage(string $prompt, array $options = []): array
    {
        $channel = self::resolveEnabledChannel();
        if (!$channel) {
            return ApiErrorHandler::error(
                ApiErrorHandler::SERVICE_UNAVAILABLE,
                '当前暂无可用的图像渠道，请稍后重试'
            );
        }

        $baseUrl = (string)($channel['base_url'] ?? '');
        $apiKey = (string)($channel['api_key'] ?? '');
        if ($baseUrl === '' || $apiKey === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::CONFIGURATION_ERROR,
                '图像渠道配置不完整，请联系管理员'
            );
        }

        $payload = [
            'model' => (string)($options['model'] ?? 'dall-e-3'),
            'prompt' => $prompt,
            'n' => (int)($options['n'] ?? 1),
            'size' => (string)($options['size'] ?? '1024x1024'),
            'quality' => (string)($options['quality'] ?? 'standard'),
        ];

        $timeout = (int)($options['timeout'] ?? 60);
        $apiUrl = self::buildEndpoint($baseUrl, '/images/generations');
        $result = self::requestJson($apiUrl, $apiKey, $payload, $timeout, $channel['proxy'] ?? null);
        if (($result['code'] ?? 0) !== ApiErrorHandler::SUCCESS) {
            return $result;
        }

        $data = $result['data'] ?? [];
        $url = $data['data'][0]['url'] ?? null;
        if (!is_string($url) || $url === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::IMAGE_GENERATION_FAILED,
                '图片生成成功但未返回可用地址'
            );
        }

        return ApiErrorHandler::success([
            'url' => $url,
            'channel_id' => (int)($channel['id'] ?? 0),
        ], '图像生成成功');
    }

    /**
     * 音频转写（audio/transcriptions）
     */
    public static function transcribeAudio(string $audioFilePath, array $options = []): array
    {
        if (!is_file($audioFilePath)) {
            return ApiErrorHandler::error(
                ApiErrorHandler::INVALID_PARAMETERS,
                '音频文件不存在或不可读'
            );
        }

        $channel = self::resolveEnabledChannel();
        if (!$channel) {
            return ApiErrorHandler::error(
                ApiErrorHandler::SERVICE_UNAVAILABLE,
                '当前暂无可用的语音渠道，请稍后重试'
            );
        }

        $baseUrl = (string)($channel['base_url'] ?? '');
        $apiKey = (string)($channel['api_key'] ?? '');
        if ($baseUrl === '' || $apiKey === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::CONFIGURATION_ERROR,
                '语音渠道配置不完整，请联系管理员'
            );
        }

        $mimeType = mime_content_type($audioFilePath) ?: 'audio/mpeg';
        $postData = [
            'file' => new \CURLFile($audioFilePath, $mimeType),
            'model' => (string)($options['model'] ?? 'whisper-1'),
            'response_format' => (string)($options['response_format'] ?? 'json'),
        ];

        $timeout = (int)($options['timeout'] ?? 120);
        $apiUrl = self::buildEndpoint($baseUrl, '/audio/transcriptions');
        $result = self::requestMultipart($apiUrl, $apiKey, $postData, $timeout, $channel['proxy'] ?? null);
        if (($result['code'] ?? 0) !== ApiErrorHandler::SUCCESS) {
            return $result;
        }

        $text = (string)(($result['data']['text'] ?? ''));
        if ($text === '') {
            return ApiErrorHandler::error(
                ApiErrorHandler::INVALID_RESPONSE_FORMAT,
                '语音识别返回为空，请更换音频后重试'
            );
        }

        return ApiErrorHandler::success([
            'text' => $text,
            'channel_id' => (int)($channel['id'] ?? 0),
        ], '语音识别成功');
    }

    private static function resolveEnabledChannel(): ?array
    {
        $channels = AIChannel::all();
        foreach ($channels as $ch) {
            if (($ch['status'] ?? '') === 'enabled') {
                return $ch;
            }
        }

        return null;
    }

    private static function pickModel(array $channel, string $fallback): string
    {
        $modelsText = (string)($channel['models_text'] ?? '');
        if ($modelsText === '') {
            return $fallback;
        }

        $models = array_filter(array_map('trim', explode("\n", $modelsText)));
        return $models[0] ?? $fallback;
    }

    private static function normalizeBaseUrl(string $baseUrl): string
    {
        $baseUrl = trim($baseUrl);
        if ($baseUrl === '') {
            return '';
        }

        $baseUrl = rtrim($baseUrl, '/');
        if (preg_match('#(/v1/chat/completions|/chat/completions|/v1/images/generations|/images/generations|/v1/audio/transcriptions|/audio/transcriptions)$#i', $baseUrl)) {
            $baseUrl = (string)preg_replace('#(/v1/chat/completions|/chat/completions|/v1/images/generations|/images/generations|/v1/audio/transcriptions|/audio/transcriptions)$#i', '', $baseUrl);
            $baseUrl = rtrim($baseUrl, '/');
        }

        return $baseUrl;
    }

    private static function buildEndpoint(string $baseUrl, string $path): string
    {
        $baseUrlTrimmed = rtrim(self::normalizeBaseUrl($baseUrl), '/');
        if (strpos($baseUrlTrimmed, '/v1') !== false) {
            return $baseUrlTrimmed . $path;
        }

        return $baseUrlTrimmed . '/v1' . $path;
    }

    private static function requestJson(string $url, string $apiKey, array $payload, int $timeout, ?string $proxy): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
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
            return ApiErrorHandler::error(ApiErrorHandler::NETWORK_ERROR, '网络连接不稳定，请稍后重试');
        }

        if (!$response) {
            return ApiErrorHandler::error(ApiErrorHandler::API_SERVER_ERROR, 'AI 服务无响应，请稍后再试');
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ApiErrorHandler::error(ApiErrorHandler::INVALID_RESPONSE_FORMAT, 'AI 返回内容无法解析，请稍后重试');
        }

        if ($httpCode !== 200) {
            return ApiErrorHandler::httpError($httpCode, ApiErrorHandler::extractReadableMessage($decoded, $httpCode));
        }

        return ApiErrorHandler::success($decoded, 'ok');
    }

    private static function requestStreamJson(string $url, string $apiKey, array $payload, int $timeout, ?string $proxy, callable $onChunk): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        if (!empty($proxy)) {
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
        }

        $fullContent = '';
        $rawResponse = '';

        curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($curl, string $chunk) use (&$fullContent, &$rawResponse, $onChunk) {
            $rawResponse .= $chunk;
            $lines = preg_split("/\r\n|\n|\r/", $chunk);
            if (!$lines) {
                return strlen($chunk);
            }

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || stripos($line, 'data:') !== 0) {
                    continue;
                }

                $payload = trim(substr($line, 5));
                if ($payload === '' || $payload === '[DONE]') {
                    continue;
                }

                $json = json_decode($payload, true);
                if (!is_array($json)) {
                    continue;
                }

                $delta = $json['choices'][0]['delta']['content'] ?? '';
                if (!is_string($delta) || $delta === '') {
                    continue;
                }

                $fullContent .= $delta;

                try {
                    $onChunk($delta);
                } catch (\Throwable $e) {
                    // 忽略回调异常，避免中断流式输出
                }
            }

            return strlen($chunk);
        });

        $ok = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error || $ok === false) {
            return ApiErrorHandler::error(ApiErrorHandler::NETWORK_ERROR, '网络连接不稳定，请稍后重试');
        }

        if ($httpCode !== 200) {
            return ApiErrorHandler::httpError($httpCode, ApiErrorHandler::parseErrorResponse($rawResponse, $httpCode));
        }

        return ApiErrorHandler::success([
            'content' => $fullContent,
        ], 'ok');
    }

    private static function requestMultipart(string $url, string $apiKey, array $postData, int $timeout, ?string $proxy): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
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
            return ApiErrorHandler::error(ApiErrorHandler::NETWORK_ERROR, '语音服务连接失败，请稍后重试');
        }

        if (!$response) {
            return ApiErrorHandler::error(ApiErrorHandler::API_SERVER_ERROR, '语音服务无响应，请稍后再试');
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ApiErrorHandler::error(ApiErrorHandler::INVALID_RESPONSE_FORMAT, '语音识别返回格式异常');
        }

        if ($httpCode !== 200) {
            return ApiErrorHandler::httpError($httpCode, ApiErrorHandler::extractReadableMessage($decoded, $httpCode));
        }

        return ApiErrorHandler::success($decoded, 'ok');
    }
}
