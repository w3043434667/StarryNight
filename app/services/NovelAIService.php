<?php

namespace app\services;

use app\models\AIChannel;
use app\models\AIPromptTemplate;
use app\models\AIModelPrice;
use app\models\User;
use app\models\UserAIDailyUsage;
use app\models\UserLimit;
use app\models\UserTokenBalance;
use app\services\ApiKeyAuthService;

/**
 * 小说创作AI服务类
 * 处理续写、改写、扩写、润色、大纲生成、角色生成等AI功能
 */
class NovelAIService
{
    /**
     * 标准化base_url，确保格式正确
     * 移除可能包含的/v1/chat/completions等路径，只保留基础URL
     * 
     * @param string $baseUrl 原始base_url
     * @return string 标准化后的base_url
     */
    private static function normalizeBaseUrl(string $baseUrl): string
    {
        $baseUrl = trim($baseUrl);
        if (empty($baseUrl)) {
            return '';
        }
        
        // 移除末尾的斜杠
        $baseUrl = rtrim($baseUrl, '/');
        
        // 如果包含/v1/chat/completions，移除它
        if (preg_match('#(/v1/chat/completions|/chat/completions)$#i', $baseUrl)) {
            $baseUrl = preg_replace('#(/v1/chat/completions|/chat/completions)$#i', '', $baseUrl);
            $baseUrl = rtrim($baseUrl, '/');
        }
        
        // 如果包含/v1，保留它（这是正确的格式）
        // 如果不包含/v1，也不自动添加（让调用方决定）
        
        return $baseUrl;
    }

    /**
     * 通用文本生成（供 API Key 调用）
     * 
     * @param array $params
     *   - prompt: string 必填
     *   - model: string|null 可选
     *   - user_custom_channel_id: int|null 可选
     *   - max_retries: int|null 可选
     * @param array|null $apiKeyInfo ApiKeyAuthService::validateApiKey 返回值
     */
    public static function generateText(array $params, ?array $apiKeyInfo = null): array
    {
        $prompt = (string)($params['prompt'] ?? '');
        if (trim($prompt) === '') {
            return ['success' => false, 'error' => 'prompt 不能为空'];
        }

        $model = isset($params['model']) ? (string)$params['model'] : null;
        $userCustomChannelId = isset($params['user_custom_channel_id']) ? (int)$params['user_custom_channel_id'] : null;
        $maxRetries = isset($params['max_retries']) ? (int)$params['max_retries'] : 3;
        $maxRetries = max(1, min(5, $maxRetries));

        return self::callAI($prompt, $model ?: null, null, $apiKeyInfo, $userCustomChannelId, $maxRetries);
    }

    /**
     * 通用文本生成（流式输出，供 API Key 调用）
     *
     * 注意：
     * - 实际计费逻辑仍然沿用字符计费（与 callAI 一致），只是增加了增量输出能力
     * - $onChunk 会在每次上游返回新内容片段时被调用（粒度由上游决定，通常接近 token 级）
     *
     * @param array         $params   与 generateText 相同
     * @param array|null    $apiKeyInfo ApiKeyAuthService::validateApiKey 返回值
     * @param callable      $onChunk 回调函数，形如 function(string $delta): void
     *
     * @return array 与 callAI 返回结构类似，用于记录日志/调试，但不会再包一层 JSON 返回给前端
     */
    public static function streamText(array $params, ?array $apiKeyInfo, callable $onChunk): array
    {
        $prompt = (string)($params['prompt'] ?? '');
        if (trim($prompt) === '') {
            return ['success' => false, 'error' => 'prompt 不能为空'];
        }

        $model = isset($params['model']) ? (string)$params['model'] : null;
        $userCustomChannelId = isset($params['user_custom_channel_id']) ? (int)$params['user_custom_channel_id'] : null;

        $user = null;
        if (isset($_SESSION['user_logged_in'], $_SESSION['user_id']) && $_SESSION['user_logged_in']) {
            $u = User::find((int)$_SESSION['user_id']);
            if (is_array($u) && isset($u['id'])) {
                $user = $u;
            }
        }

        $startTime = microtime(true);
        $requestId = uniqid('req_', true);

        if ($apiKeyInfo === null && PHP_SAPI !== 'cli') {
            try {
                $maybeKey = ApiKeyAuthService::extractApiKeyFromRequest();
                if ($maybeKey) {
                    $clientIp = ApiKeyAuthService::getClientIp();
                    $apiKeyInfo = ApiKeyAuthService::validateApiKey($maybeKey, $clientIp);
                    if (empty($apiKeyInfo['valid'])) {
                        return ['success' => false, 'error' => $apiKeyInfo['message'] ?? 'API Key 无效'];
                    }
                }
            } catch (\Throwable $e) {
                // 忽略提取失败，继续走用户模式
            }
        }

        if ($apiKeyInfo && isset($apiKeyInfo['api_key']) && is_array($apiKeyInfo['api_key'])) {
            $keyArr = $apiKeyInfo['api_key'];
            if (!$model && !empty($keyArr['models']) && is_array($keyArr['models'])) {
                $model = (string)($keyArr['models'][0] ?? '');
            }
            if ($model && !ApiKeyAuthService::checkModelAccess($keyArr, $model)) {
                return ['success' => false, 'error' => '无权使用此模型'];
            }
            $rate = ApiKeyAuthService::checkRateLimit((int)($keyArr['id'] ?? 0));
            if (empty($rate['allowed'])) {
                return ['success' => false, 'error' => $rate['message'] ?? '请求频率超限', 'http_code' => 429];
            }
        }

        $actualUser = $apiKeyInfo && isset($apiKeyInfo['user']) ? $apiKeyInfo['user'] : $user;
        $apiKey = $apiKeyInfo && isset($apiKeyInfo['api_key']) ? $apiKeyInfo['api_key'] : null;

        $channel = ChannelSelectorService::selectChannel(
            $model,
            $actualUser,
            $apiKey,
            $userCustomChannelId
        );

        if (!$channel) {
            if ($actualUser && ChannelSelectorService::hasFreeQuota($actualUser)) {
                return ['success' => false, 'error' => '您还有免费额度，但没有可用的免费渠道，请稍后再试'];
            }

            $anyChannel = ChannelSelectorService::selectChannel(
                null,
                $actualUser,
                $apiKey,
                $userCustomChannelId
            );
            if ($model && $anyChannel) {
                return [
                    'success' => false,
                    'error' => '所选模型未匹配到任何启用的AI渠道，请在后台「AI渠道」为渠道配置可用模型（models_text）或更换模型'
                ];
            }

            return [
                'success' => false,
                'error' => '没有可用的AI渠道：请检查是否已在后台「AI渠道」启用渠道并配置 key/base_url，且当前账号具备免费额度或付费权限'
            ];
        }

        if (!$model) {
            $modelsText = $channel['models_text'] ?? '';
            if ($modelsText) {
                $models = array_filter(array_map('trim', explode("\n", $modelsText)));
                $model = $models[0] ?? 'gpt-3.5-turbo';
            } else {
                $model = 'gpt-3.5-turbo';
            }
        }

        $result = \app\services\Ai\OpenAIChannelClient::streamChatWithChannel($prompt, $channel, $onChunk, [
            'model' => $model,
            'max_tokens' => 4000,
            'temperature' => 0.7,
            'timeout' => 60,
        ]);

        $latencyMs = (int)((microtime(true) - $startTime) * 1000);
        $inputChars = mb_strlen($prompt, 'UTF-8');
        $fullContent = (string)($result['data']['content'] ?? '');
        $outputChars = mb_strlen($fullContent, 'UTF-8');
        $userId = $actualUser['id'] ?? null;
        $apiKeyId = $apiKey ? ($apiKey['id'] ?? null) : null;
        $channelId = (int)($result['data']['channel_id'] ?? $channel['id']);
        $usedModel = (string)($result['data']['model'] ?? $model);

        if (($result['code'] ?? null) !== 0) {
            $errMsg = (string)($result['message'] ?? 'AI 请求失败，请稍后重试');
            self::logChannelCall($channelId, $userId, $usedModel, false, $latencyMs, $errMsg, $requestId, $inputChars, 0, 0.0, null, $apiKeyId);
            return ['success' => false, 'error' => $errMsg];
        }

        if ($fullContent === '') {
            $errMsg = 'AI 返回数据格式异常，请稍后重试';
            self::logChannelCall($channelId, $userId, $usedModel, false, $latencyMs, $errMsg, $requestId, $inputChars, 0, 0.0, null, $apiKeyId);
            return ['success' => false, 'error' => $errMsg];
        }

        $coinsCost = 0.0;
        $freeChars = 0;
        $paidChars = 0;
        $totalChars = $inputChars + $outputChars;

        if ($apiKeyId && $totalChars > 0) {
            $coinsCost = self::calculateCoinsCost($channelId, $usedModel, $inputChars, $outputChars);

            if ($coinsCost > 0) {
                $okQuota = \app\models\ApiKey::consumeQuota($apiKeyId, (int)ceil($coinsCost));
                if (!$okQuota) {
                    $errMsg = 'API Key 配额不足';
                    self::logChannelCall($channelId, $userId, $usedModel, false, $latencyMs, $errMsg, $requestId, $inputChars, $outputChars, (float)$coinsCost, null, $apiKeyId);
                    return ['success' => false, 'error' => $errMsg];
                }
            }
        } elseif ($actualUser && isset($actualUser['id']) && $totalChars > 0) {
            $isFreeChannel = (int)($channel['is_free'] ?? 0) === 1;

            [$freeChars, $paidChars] = \app\services\AIBillingService::applyFreeQuota(
                (int)$actualUser['id'],
                $totalChars
            );

            if ($isFreeChannel) {
                if ($paidChars > 0) {
                    $coinsCost = self::calculateCoinsCostWithFreeQuota(
                        $channelId,
                        $usedModel,
                        $inputChars,
                        $outputChars,
                        $paidChars,
                        $totalChars
                    );

                    if ($coinsCost > 0) {
                        $okTokens = \app\models\UserTokenBalance::consumeTokens(
                            (int)$actualUser['id'],
                            (int)$coinsCost,
                            'ai_generation',
                            'AI生成消耗（免费额度不足）',
                            null,
                            'ai'
                        );
                        if (!$okTokens) {
                            $errMsg = '免费额度不足，且星夜币余额不足';
                            self::logChannelCall(
                                $channelId,
                                (int)$actualUser['id'],
                                $usedModel,
                                false,
                                $latencyMs,
                                $errMsg,
                                $requestId,
                                $inputChars,
                                $outputChars,
                                (float)$coinsCost,
                                null,
                                null
                            );
                            return ['success' => false, 'error' => $errMsg, 'need_recharge' => true];
                        }
                    }
                }

                \app\services\AIBillingService::addUsage(
                    (int)$actualUser['id'],
                    $freeChars,
                    $paidChars
                );
            } else {
                $coinsCost = self::calculateCoinsCost(
                    $channelId,
                    $usedModel,
                    $inputChars,
                    $outputChars
                );

                if ($coinsCost > 0) {
                    $okTokens = \app\models\UserTokenBalance::consumeTokens(
                        (int)$actualUser['id'],
                        (int)$coinsCost,
                        'ai_generation',
                        'AI生成消耗',
                        null,
                        'ai'
                    );
                    if (!$okTokens) {
                        $errMsg = '星夜币余额不足';
                        self::logChannelCall(
                            $channelId,
                            (int)$actualUser['id'],
                            $usedModel,
                            false,
                            $latencyMs,
                            $errMsg,
                            $requestId,
                            $inputChars,
                            $outputChars,
                            (float)$coinsCost,
                            null,
                            null
                        );
                        return ['success' => false, 'error' => $errMsg, 'need_recharge' => true];
                    }
                }

                \app\services\AIBillingService::addUsage(
                    (int)$actualUser['id'],
                    0,
                    $totalChars
                );
            }
        }

        self::logChannelCall($channelId, $userId, $usedModel, true, $latencyMs, null, $requestId, $inputChars, $outputChars, (float)$coinsCost, null, $apiKeyId);
        ChannelSelectorService::recordSuccess($channelId, $latencyMs);

        return [
            'success' => true,
            'content' => $fullContent,
            'channel_id' => $channelId,
            'model' => $usedModel,
            'coins_cost' => $coinsCost,
            'free_chars' => $freeChars,
            'paid_chars' => $paidChars,
        ];
    }

    /**
     * 调用AI生成文本
     * 
     * @param string $prompt 提示词
     * @param string|null $model 模型名称
     * @param array|null $user 用户信息
     * @param array|null $apiKeyInfo API密钥信息（从 ApiKeyAuthService 验证后返回的数组）
     * @param int|null $userCustomChannelId 用户指定的自定义渠道ID
     * @param int $maxRetries 最大重试次数
     * @return array
     */
    private static function callAI(
        string $prompt,
        ?string $model = null,
        ?array $user = null,
        ?array $apiKeyInfo = null,
        ?int $userCustomChannelId = null,
        int $maxRetries = 3
    ): array {
        if ($user === null && isset($_SESSION['user_logged_in'], $_SESSION['user_id']) && $_SESSION['user_logged_in']) {
            $u = User::find((int)$_SESSION['user_id']);
            if (is_array($u) && isset($u['id'])) {
                $user = $u;
            }
        }

        $startTime = microtime(true);
        $requestId = uniqid('req_', true);
        $attempt = 0;
        $lastError = null;

        if ($apiKeyInfo === null && PHP_SAPI !== 'cli') {
            try {
                $maybeKey = ApiKeyAuthService::extractApiKeyFromRequest();
                if ($maybeKey) {
                    $clientIp = ApiKeyAuthService::getClientIp();
                    $apiKeyInfo = ApiKeyAuthService::validateApiKey($maybeKey, $clientIp);
                    if (empty($apiKeyInfo['valid'])) {
                        return ['success' => false, 'error' => $apiKeyInfo['message'] ?? 'API Key 无效'];
                    }
                }
            } catch (\Throwable $e) {
                // 忽略提取失败，继续走用户模式
            }
        }

        if ($apiKeyInfo && isset($apiKeyInfo['api_key']) && is_array($apiKeyInfo['api_key'])) {
            $keyArr = $apiKeyInfo['api_key'];
            if (!$model && !empty($keyArr['models']) && is_array($keyArr['models'])) {
                $model = (string)($keyArr['models'][0] ?? '');
            }
            if ($model && !ApiKeyAuthService::checkModelAccess($keyArr, $model)) {
                return ['success' => false, 'error' => '无权使用此模型'];
            }
            $rate = ApiKeyAuthService::checkRateLimit((int)($keyArr['id'] ?? 0));
            if (empty($rate['allowed'])) {
                return ['success' => false, 'error' => $rate['message'] ?? '请求频率超限', 'http_code' => 429];
            }
        }

        while ($attempt < $maxRetries) {
            $attempt++;

            try {
                $actualUser = $apiKeyInfo && isset($apiKeyInfo['user']) ? $apiKeyInfo['user'] : $user;
                $apiKey = $apiKeyInfo && isset($apiKeyInfo['api_key']) ? $apiKeyInfo['api_key'] : null;

                $channel = ChannelSelectorService::selectChannel(
                    $model,
                    $actualUser,
                    $apiKey,
                    $userCustomChannelId
                );

                if (!$channel) {
                    if ($actualUser && ChannelSelectorService::hasFreeQuota($actualUser)) {
                        return ['success' => false, 'error' => '您还有免费额度，但没有可用的免费渠道，请稍后再试'];
                    }

                    $anyChannel = ChannelSelectorService::selectChannel(
                        null,
                        $actualUser,
                        $apiKey,
                        $userCustomChannelId
                    );
                    if ($model && $anyChannel) {
                        return [
                            'success' => false,
                            'error' => '所选模型未匹配到任何启用的AI渠道，请在后台「AI渠道」为渠道配置可用模型（models_text）或更换模型'
                        ];
                    }

                    return [
                        'success' => false,
                        'error' => '没有可用的AI渠道：请检查是否已在后台「AI渠道」启用渠道并配置 key/base_url，且当前账号具备免费额度或付费权限'
                    ];
                }

                if (!$model) {
                    $modelsText = $channel['models_text'] ?? '';
                    if ($modelsText) {
                        $models = array_filter(array_map('trim', explode("\n", $modelsText)));
                        $model = $models[0] ?? 'gpt-3.5-turbo';
                    } else {
                        $model = 'gpt-3.5-turbo';
                    }
                }

                $result = \app\services\Ai\OpenAIChannelClient::chatWithChannel($prompt, $channel, [
                    'model' => $model,
                    'max_tokens' => 4000,
                    'temperature' => 0.7,
                    'timeout' => 60,
                ]);

                $latencyMs = (int)((microtime(true) - $startTime) * 1000);
                $inputChars = mb_strlen($prompt, 'UTF-8');
                $userId = $actualUser['id'] ?? null;
                $apiKeyId = $apiKey ? ($apiKey['id'] ?? null) : null;
                $channelId = (int)($result['data']['channel_id'] ?? $channel['id']);
                $usedModel = (string)($result['data']['model'] ?? $model);

                if (($result['code'] ?? null) !== 0) {
                    $lastError = (string)($result['message'] ?? 'AI 请求失败，请稍后重试');
                    self::logChannelCall($channelId, $userId, $usedModel, false, $latencyMs, $lastError, $requestId, $inputChars, 0, 0, null, $apiKeyId);

                    if ($attempt < $maxRetries) {
                        $failoverChannel = ChannelSelectorService::failover($channelId, $usedModel, $actualUser, $apiKey);
                        if ($failoverChannel) {
                            continue;
                        }
                    }

                    return ['success' => false, 'error' => $lastError];
                }

                $content = (string)($result['data']['content'] ?? '');
                if ($content === '') {
                    $lastError = 'AI 返回数据格式异常，请稍后重试';
                    self::logChannelCall($channelId, $userId, $usedModel, false, $latencyMs, $lastError, $requestId, $inputChars, 0, 0, null, $apiKeyId);
                    return ['success' => false, 'error' => $lastError];
                }

                $outputChars = mb_strlen($content, 'UTF-8');
                $coinsCost = 0;
                $freeChars = 0;
                $paidChars = 0;
                $totalChars = $inputChars + $outputChars;

                if ($apiKeyId && $totalChars > 0) {
                    $coinsCost = self::calculateCoinsCost($channelId, $usedModel, $inputChars, $outputChars);

                    if ($coinsCost > 0) {
                        $ok = \app\models\ApiKey::consumeQuota($apiKeyId, (int)ceil($coinsCost));
                        if (!$ok) {
                            $lastError = 'API Key 配额不足';
                            self::logChannelCall($channelId, $userId, $usedModel, false, $latencyMs, $lastError, $requestId, $inputChars, $outputChars, (float)$coinsCost, null, $apiKeyId);
                            return ['success' => false, 'error' => $lastError];
                        }
                    }
                } elseif ($actualUser && isset($actualUser['id']) && $totalChars > 0) {
                    $isFreeChannel = (int)($channel['is_free'] ?? 0) === 1;
                    [$freeChars, $paidChars] = \app\services\AIBillingService::applyFreeQuota(
                        (int)$actualUser['id'],
                        $totalChars
                    );
                    $coinsCost = 0;

                    if ($isFreeChannel) {
                        if ($paidChars > 0) {
                            $coinsCost = self::calculateCoinsCostWithFreeQuota(
                                $channelId,
                                $usedModel,
                                $inputChars,
                                $outputChars,
                                $paidChars,
                                $totalChars
                            );

                            if ($coinsCost > 0) {
                                $ok = \app\models\UserTokenBalance::consumeTokens(
                                    (int)$actualUser['id'],
                                    (int)$coinsCost,
                                    'ai_generation',
                                    'AI生成消耗（免费额度不足）',
                                    null,
                                    'ai'
                                );
                                if (!$ok) {
                                    $lastError = '免费额度不足，且星夜币余额不足';
                                    self::logChannelCall(
                                        $channelId,
                                        (int)$actualUser['id'],
                                        $usedModel,
                                        false,
                                        $latencyMs,
                                        $lastError,
                                        $requestId,
                                        $inputChars,
                                        $outputChars,
                                        (float)$coinsCost,
                                        null,
                                        null
                                    );
                                    return ['success' => false, 'error' => $lastError, 'need_recharge' => true];
                                }
                            }
                        }

                        \app\services\AIBillingService::addUsage(
                            (int)$actualUser['id'],
                            $freeChars,
                            $paidChars
                        );
                    } else {
                        $coinsCost = self::calculateCoinsCost(
                            $channelId,
                            $usedModel,
                            $inputChars,
                            $outputChars
                        );

                        if ($coinsCost > 0) {
                            $ok = \app\models\UserTokenBalance::consumeTokens(
                                (int)$actualUser['id'],
                                (int)$coinsCost,
                                'ai_generation',
                                'AI生成消耗',
                                null,
                                'ai'
                            );
                            if (!$ok) {
                                $lastError = '星夜币余额不足';
                                self::logChannelCall(
                                    $channelId,
                                    (int)$actualUser['id'],
                                    $usedModel,
                                    false,
                                    $latencyMs,
                                    $lastError,
                                    $requestId,
                                    $inputChars,
                                    $outputChars,
                                    (float)$coinsCost,
                                    null,
                                    null
                                );
                                return ['success' => false, 'error' => $lastError, 'need_recharge' => true];
                            }
                        }

                        \app\services\AIBillingService::addUsage(
                            (int)$actualUser['id'],
                            0,
                            $totalChars
                        );
                    }
                }

                self::logChannelCall($channelId, $userId, $usedModel, true, $latencyMs, null, $requestId, $inputChars, $outputChars, (float)$coinsCost, null, $apiKeyId);
                ChannelSelectorService::recordSuccess($channelId, $latencyMs);

                return [
                    'success' => true,
                    'content' => $content,
                    'usage' => $result['data']['usage'] ?? null,
                    'channel_id' => $channelId,
                    'model' => $usedModel,
                    'coins_cost' => $coinsCost,
                    'free_chars' => $freeChars,
                    'paid_chars' => $paidChars,
                ];
            } catch (\Exception $e) {
                $lastError = $e->getMessage();
                error_log('NovelAIService::callAI exception: ' . $lastError);

                if ($attempt >= $maxRetries) {
                    return ['success' => false, 'error' => $lastError];
                }

                if (isset($channel)) {
                    $channelId = (int)($channel['id'] ?? 0);
                    $failoverChannel = ChannelSelectorService::failover($channelId, $model, $actualUser ?? null, $apiKey ?? null);
                    if ($failoverChannel) {
                        continue;
                    }
                }
            }
        }

        return ['success' => false, 'error' => $lastError ?? 'AI调用失败，已重试' . $maxRetries . '次'];
    }

    /**
     * 计算星夜币消耗（API Key 调用场景）
     * 如果没有手动配置定价，会尝试通过 ModelPriceService 自动推断并生成价格
     */
    private static function calculateCoinsCost(int $channelId, string $modelName, int $inputChars, int $outputChars): float
    {
        try {
            // 优先使用已有配置；没有则自动推断并创建
            $price = \app\services\ModelPriceService::getOrCreatePrice($channelId, $modelName);
            if (!$price) {
                return 0.0; // 无法识别价格时，不扣费，留待后台人工配置
            }

            $inputPricePer1k = (float)($price['input_coin_per_1k'] ?? 0);
            $outputPricePer1k = (float)($price['output_coin_per_1k'] ?? 0);

            $inputCost = ($inputChars / 1000.0) * $inputPricePer1k;
            $outputCost = ($outputChars / 1000.0) * $outputPricePer1k;

            return round($inputCost + $outputCost, 4);
        } catch (\Exception $e) {
            error_log('NovelAIService::calculateCoinsCost error: ' . $e->getMessage());
            return 0.0;
        }
    }

    /**
     * 记录渠道调用日志
     */
    private static function logChannelCall(
        int $channelId,
        ?int $userId,
        ?string $modelName,
        bool $success,
        int $latencyMs,
        ?string $errorMessage,
        string $requestId,
        int $inputChars,
        int $outputChars,
        float $starryNightCoinsCost,
        ?int $freeChars = null,
        ?int $apiKeyId = null
    ): void {
        try {
            $pdo = \app\services\Database::pdo();
            $prefix = \app\services\Database::prefix();
            
            // 检查是否有 api_key_id 字段（如果迁移已执行）
            $hasApiKeyId = false;
            try {
                $checkStmt = $pdo->query("SHOW COLUMNS FROM `{$prefix}ai_channel_call_logs` LIKE 'api_key_id'");
                $hasApiKeyId = $checkStmt->rowCount() > 0;
            } catch (\Exception $e) {
                // 忽略错误
            }

            if ($hasApiKeyId) {
                $sql = "INSERT INTO `{$prefix}ai_channel_call_logs` 
                        (channel_id, user_id, api_key_id, model_name, endpoint, success, latency_ms, 
                         error_message, request_id, input_chars, output_chars, starry_night_coins_cost, request_ip, created_at)
                        VALUES 
                        (:channel_id, :user_id, :api_key_id, :model_name, :endpoint, :success, :latency_ms,
                         :error_message, :request_id, :input_chars, :output_chars, :starry_night_coins_cost, :request_ip, NOW())";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':channel_id' => $channelId,
                    ':user_id' => $userId,
                    ':api_key_id' => $apiKeyId,
                    ':model_name' => $modelName,
                    ':endpoint' => 'chat/completions',
                    ':success' => $success ? 1 : 0,
                    ':latency_ms' => $latencyMs,
                    ':error_message' => $errorMessage,
                    ':request_id' => $requestId,
                    ':input_chars' => $inputChars,
                    ':output_chars' => $outputChars,
                    ':starry_night_coins_cost' => $starryNightCoinsCost,
                    ':request_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
            } else {
                $sql = "INSERT INTO `{$prefix}ai_channel_call_logs` 
                        (channel_id, user_id, model_name, endpoint, success, latency_ms, 
                         error_message, request_id, input_chars, output_chars, starry_night_coins_cost, request_ip, created_at)
                        VALUES 
                        (:channel_id, :user_id, :model_name, :endpoint, :success, :latency_ms,
                         :error_message, :request_id, :input_chars, :output_chars, :starry_night_coins_cost, :request_ip, NOW())";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':channel_id' => $channelId,
                    ':user_id' => $userId,
                    ':model_name' => $modelName,
                    ':endpoint' => 'chat/completions',
                    ':success' => $success ? 1 : 0,
                    ':latency_ms' => $latencyMs,
                    ':error_message' => $errorMessage,
                    ':request_id' => $requestId,
                    ':input_chars' => $inputChars,
                    ':output_chars' => $outputChars,
                    ':starry_night_coins_cost' => $starryNightCoinsCost,
                    ':request_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
            }
            
            // 成功写入日志后，清除统计缓存（异步，避免阻塞）
            try {
                \app\services\AIChannelStatsService::clearStatsCache();
            } catch (\Exception $e) {
                // 忽略清除缓存的错误，不影响主流程
                error_log('NovelAIService::logChannelCall clearStatsCache error: ' . $e->getMessage());
            }
        } catch (\Exception $e) {
            error_log('NovelAIService::logChannelCall error: ' . $e->getMessage());
        }
    }

    /**
     * 应用每日免费额度，返回 [freeChars, paidChars]
     */
    private static function applyFreeQuota(int $userId, int $totalChars): array
    {
        $limits = UserLimit::getLimitsByUserId($userId);
        $dailyLimit = (int)($limits['daily_word_limit'] ?? 0);

        if ($dailyLimit <= 0) {
            return [0, $totalChars];
        }

        $today = AIFreeQuotaService::getQuotaDate();
        $usage = UserAIDailyUsage::getOrCreate($userId, $today);
        $used = (int)($usage['free_used_chars'] ?? 0);
        $remaining = max(0, $dailyLimit - $used);

        $free = min($remaining, $totalChars);
        $paid = max(0, $totalChars - $free);

        return [$free, $paid];
    }

    /**
     * 根据模型价格计算星夜币消耗（向上取整，最小为1）
     */
    private static function calculateCoinsCostWithFreeQuota(int $channelId, string $modelName, int $inputChars, int $outputChars, int $paidChars, int $totalChars): float
    {
        // 优先使用已有配置；没有则自动推断并创建
        $price = \app\services\ModelPriceService::getOrCreatePrice($channelId, $modelName);
        if (!$price) {
            return 0;
        }

        $inputPer1k = (float)($price['input_coin_per_1k'] ?? 0);
        $outputPer1k = (float)($price['output_coin_per_1k'] ?? 0);

        $baseCost = ($inputChars / 1000.0) * $inputPer1k + ($outputChars / 1000.0) * $outputPer1k;
        if ($totalChars > 0 && $paidChars > 0 && $paidChars < $totalChars) {
            $baseCost = $baseCost * ($paidChars / $totalChars);
        }
        $costInt = (int)ceil($baseCost);
        return max(0, $costInt);
    }

    /**
     * 续写小说
     */
    public static function continueWriting(array $params, ?array $apiKeyInfo = null): array
    {
        $context = $params['context'] ?? '';
        $characters = $params['characters'] ?? '';
        $plotRequirements = $params['plot_requirements'] ?? '';
        $style = $params['style'] ?? '';
        $wordCount = (int)($params['word_count'] ?? 500);

        $prompt = "你是一位资深小说作家。根据以下内容继续创作：\n";
        $prompt .= "【上文内容】：{$context}\n";
        if ($characters) $prompt .= "【人物设定】：{$characters}\n";
        if ($plotRequirements) $prompt .= "【情节要求】：{$plotRequirements}\n";
        if ($style) $prompt .= "【风格要求】：{$style}\n";
        $prompt .= "请继续创作 {$wordCount} 字的内容，保持风格统一，情节连贯。";

        return self::callAI($prompt, $params['model'] ?? null, null, $apiKeyInfo);
    }

    /**
     * 改写小说
     */
    public static function rewrite(array $params, ?array $apiKeyInfo = null): array
    {
        $content = $params['content'] ?? '';
        $requirements = $params['requirements'] ?? '';

        $prompt = "你是一位资深小说编辑。请根据以下要求改写以下内容：\n";
        $prompt .= "【原文】：{$content}\n";
        $prompt .= "【改写要求】：{$requirements}\n";
        $prompt .= "请保持原意，但按照要求进行改写。";

        return self::callAI($prompt, $params['model'] ?? null, null, $apiKeyInfo);
    }

    /**
     * 扩写小说
     */
    public static function expand(array $params, ?array $apiKeyInfo = null): array
    {
        $content = $params['content'] ?? '';
        $targetWords = (int)($params['target_words'] ?? 1000);
        $direction = $params['direction'] ?? '';

        $prompt = "你是一位资深小说作家。请将以下内容扩写到约 {$targetWords} 字：\n";
        $prompt .= "【原文】：{$content}\n";
        if ($direction) $prompt .= "【扩写方向】：{$direction}\n";
        $prompt .= "请保持风格统一，增加细节描写和情节展开。";

        return self::callAI($prompt, $params['model'] ?? null, null, $apiKeyInfo);
    }

    /**
     * 润色小说
     */
    public static function polish(array $params, ?array $apiKeyInfo = null): array
    {
        $content = $params['content'] ?? '';
        $style = $params['style'] ?? '';

        $prompt = "你是一位资深小说编辑。请对以下内容进行润色，提升文笔质量：\n";
        $prompt .= "【原文】：{$content}\n";
        if ($style) $prompt .= "【风格要求】：{$style}\n";
        $prompt .= "请保持原意和情节，但提升文字表达和可读性。";

        return self::callAI($prompt, $params['model'] ?? null, null, $apiKeyInfo);
    }

    /**
     * 生成小说大纲
     */
    public static function generateOutline(array $params, ?array $apiKeyInfo = null): array
    {
        $genre = $params['genre'] ?? '';
        $type = $params['type'] ?? '';
        $theme = $params['theme'] ?? '';
        $targetWords = (int)($params['target_words'] ?? 0);
        $conflict = $params['conflict'] ?? '';

        $prompt = "你是一位经验丰富的小说策划师。请根据以下要求生成小说大纲：\n";
        $prompt .= "【题材】：{$genre}\n";
        $prompt .= "【类型】：{$type}\n";
        $prompt .= "【主题】：{$theme}\n";
        $prompt .= "【目标字数】：{$targetWords}\n";
        if ($conflict) $prompt .= "【核心冲突】：{$conflict}\n";
        $prompt .= "\n请生成包含以下内容的详细大纲：\n";
        $prompt .= "1. 故事背景与世界观\n";
        $prompt .= "2. 主要角色设定（至少3个）\n";
        $prompt .= "3. 核心情节线（起承转合）\n";
        $prompt .= "4. 章节规划（每章核心事件）\n";
        $prompt .= "5. 高潮设计\n";
        $prompt .= "6. 结局方向\n\n";
        $prompt .= "要求：结构完整、逻辑清晰、冲突设置合理。\n";
        $prompt .= "请以JSON格式返回，包含上述所有内容。";

        $result = self::callAI($prompt, $params['model'] ?? null, null, $apiKeyInfo);
        if ($result['success']) {
            // 尝试解析JSON
            $json = json_decode($result['content'], true);
            if ($json) {
                $result['outline'] = $json;
            }
        }
        return $result;
    }

    /**
     * 生成角色设定
     */
    public static function generateCharacter(array $params, ?array $apiKeyInfo = null, ?int $userCustomChannelId = null): array
    {
        $roleType = $params['role_type'] ?? 'other';
        $storyBackground = $params['story_background'] ?? '';
        $personalityHints = $params['personality_hints'] ?? '';
        $storyFunction = $params['story_function'] ?? '';

        $roleTypeMap = [
            'protagonist' => '主角',
            'supporting' => '配角',
            'antagonist' => '反派',
            'other' => '其他'
        ];
        $roleTypeName = $roleTypeMap[$roleType] ?? '其他';

        $prompt = "你是一位角色设计专家。请根据以下要求创建角色：\n";
        $prompt .= "【角色类型】：{$roleTypeName}\n";
        if ($storyBackground) $prompt .= "【故事背景】：{$storyBackground}\n";
        if ($personalityHints) $prompt .= "【性格特点】：{$personalityHints}\n";
        if ($storyFunction) $prompt .= "【故事作用】：{$storyFunction}\n";
        $prompt .= "\n请生成包含以下内容的角色档案：\n";
        $prompt .= "1. 基本信息：姓名、年龄、性别、职业\n";
        $prompt .= "2. 外貌描写：具体而有特色\n";
        $prompt .= "3. 性格特征：优点、缺点、矛盾点\n";
        $prompt .= "4. 背景故事：成长经历、关键事件\n";
        $prompt .= "5. 能力特长：擅长什么、弱点是什么\n";
        $prompt .= "6. 人物动机：核心追求、恐惧、价值观\n";
        $prompt .= "7. 关系网络：与其他角色的关系\n\n";
        $prompt .= "要求：立体丰满、有成长空间、符合故事逻辑。\n";
        $prompt .= "请以JSON格式返回，包含上述所有内容。";

        $result = self::callAI($prompt, $params['model'] ?? null, null, $apiKeyInfo, $userCustomChannelId, 3);
        if ($result['success']) {
            // 尝试解析JSON
            $json = json_decode($result['content'], true);
            if ($json) {
                $result['character'] = $json;
            }
        }
        return $result;
    }

    /**
     * 生成角色图片提示词
     * 
     * @param array $params
     *   - character_data: array 角色数据（包含name, appearance, personality等）
     *   - style: string|null 图片风格（可选）
     * @param array|null $apiKeyInfo
     * @return array
     */
    public static function generateCharacterImagePrompt(array $params, ?array $apiKeyInfo = null): array
    {
        $characterData = $params['character_data'] ?? [];
        $style = $params['style'] ?? 'anime';
        
        $name = $characterData['name'] ?? '角色';
        $appearance = $characterData['appearance'] ?? '';
        $personality = $characterData['personality'] ?? '';
        $roleType = $characterData['role_type'] ?? 'other';
        
        $roleTypeMap = [
            'protagonist' => '主角',
            'supporting' => '配角',
            'antagonist' => '反派',
            'other' => '其他'
        ];
        $roleTypeName = $roleTypeMap[$roleType] ?? '其他';
        
        $prompt = "你是一位专业的AI图片生成提示词专家。请根据以下角色信息生成详细的图片生成提示词（prompt）：\n\n";
        $prompt .= "【角色名称】：{$name}\n";
        $prompt .= "【角色类型】：{$roleTypeName}\n";
        if ($appearance) {
            $prompt .= "【外貌描写】：{$appearance}\n";
        }
        if ($personality) {
            $personalityText = is_array($personality) ? implode('、', $personality) : $personality;
            $prompt .= "【性格特点】：{$personalityText}\n";
        }
        
        $prompt .= "\n请生成一个详细的英文图片生成提示词，要求：\n";
        $prompt .= "1. 风格：{$style}风格，高质量，精细细节\n";
        $prompt .= "2. 包含角色的外貌特征（发型、发色、眼睛、服装、身材等）\n";
        $prompt .= "3. 体现角色的性格特点（表情、姿态、氛围）\n";
        $prompt .= "4. 添加合适的背景和环境\n";
        $prompt .= "5. 使用专业的AI图片生成术语（如：masterpiece, best quality, detailed等）\n";
        $prompt .= "6. 提示词长度控制在200-300个英文单词\n";
        $prompt .= "7. 格式：直接输出提示词，不要添加其他说明\n\n";
        $prompt .= "请直接输出图片生成提示词：";
        
        $result = self::callAI($prompt, $params['model'] ?? null, null, $apiKeyInfo);
        
        if ($result['success']) {
            // 清理提示词，移除可能的说明文字
            $imagePrompt = trim($result['content']);
            // 移除可能的引号
            $imagePrompt = trim($imagePrompt, '"\'');
            // 移除可能的"提示词："等前缀
            $imagePrompt = preg_replace('/^(提示词|Prompt|prompt)[：:]\s*/i', '', $imagePrompt);
            $result['image_prompt'] = trim($imagePrompt);
        }
        
        return $result;
    }

    // ==================== 角色一致性检查 ====================

    /**
     * 角色一致性检查
     */
    public static function checkCharacterConsistency(array $params): array
    {
        $chapterContent = $params['chapter_content'] ?? '';
        $characterSettings = $params['character_settings'] ?? '';
        
        $prompt = "你是一位资深文学编辑。请检查以下章节中角色行为是否符合其设定：\n";
        $prompt .= "【章节内容】：{$chapterContent}\n\n";
        $prompt .= "【角色设定】：{$characterSettings}\n\n";
        $prompt .= "请分析：\n";
        $prompt .= "1. 角色行为是否符合其性格设定\n";
        $prompt .= "2. 角色对话是否符合其说话方式\n";
        $prompt .= "3. 角色情绪变化是否合理\n";
        $prompt .= "4. 是否有OOC（Out of Character）行为\n";
        $prompt .= "5. 具体的问题点和修改建议\n\n";
        $prompt .= "请给出详细的问题分析和修改建议。";
        
        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 章节分析功能 ====================

    /**
     * 章节质量评估
     */
    public static function analyzeChapter(array $params): array
    {
        $chapterContent = $params['chapter_content'] ?? '';
        $characterSettings = $params['character_settings'] ?? '';
        $plotBackground = $params['plot_background'] ?? '';

        $prompt = "你是一位资深文学编辑。请对以下章节进行专业分析：\n";
        $prompt .= "【章节内容】：{$chapterContent}\n";
        if ($characterSettings) {
            $prompt .= "【角色设定】：{$characterSettings}\n";
        }
        if ($plotBackground) {
            $prompt .= "【情节背景】：{$plotBackground}\n";
        }
        $prompt .= "\n请从以下维度分析：\n";
        $prompt .= "1. 情节评估（1-10分）\n";
        $prompt .= "   - 节奏：是否合理\n";
        $prompt .= "   - 冲突：是否突出\n";
        $prompt .= "   - 转折：是否自然\n\n";
        $prompt .= "2. 角色表现（1-10分）\n";
        $prompt .= "   - 行为合理性\n";
        $prompt .= "   - 对话质量\n";
        $prompt .= "   - 情感刻画\n\n";
        $prompt .= "3. 文笔质量（1-10分）\n";
        $prompt .= "   - 语言流畅度\n";
        $prompt .= "   - 描写生动性\n";
        $prompt .= "   - 氛围营造\n\n";
        $prompt .= "4. 具体建议\n";
        $prompt .= "   - 需要加强的地方（至少3点）\n";
        $prompt .= "   - 可以删减的内容\n";
        $prompt .= "   - 修改方向\n\n";
        $prompt .= "请给出评分（总分/各项满分）和详细分析。";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 拆书仿写功能 ====================

    /**
     * 拆书分析
     */
    public static function analyzeWritingTechnique(array $params): array
    {
        $referenceText = $params['reference_text'] ?? '';

        $prompt = "你是一位文学分析专家。请分析以下文本的写作技巧：\n";
        $prompt .= "【参考文本】：{$referenceText}\n\n";
        $prompt .= "请分析：\n";
        $prompt .= "1. 写作技巧\n";
        $prompt .= "   - 叙事视角\n";
        $prompt .= "   - 描写手法\n";
        $prompt .= "   - 修辞技巧\n\n";
        $prompt .= "2. 风格特点\n";
        $prompt .= "   - 语言风格\n";
        $prompt .= "   - 节奏控制\n";
        $prompt .= "   - 氛围营造\n\n";
        $prompt .= "3. 结构特点\n";
        $prompt .= "   - 段落安排\n";
        $prompt .= "   - 信息展示顺序\n";
        $prompt .= "   - 留白技巧\n\n";
        $prompt .= "4. 仿写建议\n";
        $prompt .= "   - 可以学习的技巧\n";
        $prompt .= "   - 练习方向\n";
        $prompt .= "   - 注意事项\n";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    /**
     * 仿写生成
     */
    public static function generateImitation(array $params): array
    {
        $referenceText = $params['reference_text'] ?? '';
        $analysis = $params['analysis'] ?? '';
        $newTheme = $params['new_theme'] ?? '';
        $requirements = $params['requirements'] ?? '';
        $wordCount = (int)($params['word_count'] ?? 500);

        $prompt = "基于以下分析，请仿照该风格创作：\n";
        $prompt .= "【原文分析】：{$analysis}\n";
        $prompt .= "【原文参考】：{$referenceText}\n\n";
        $prompt .= "【仿写主题】：{$newTheme}\n";
        if ($requirements) {
            $prompt .= "【仿写要求】：{$requirements}\n";
        }
        $prompt .= "请创作约 {$wordCount} 字的内容，保持原文的风格和技巧。";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 黄金开篇生成器 ====================

    /**
     * 生成黄金开篇
     */
    public static function generateOpening(array $params): array
    {
        $novelType = $params['novel_type'] ?? '';
        $coreTheme = $params['core_theme'] ?? '';
        $mainCharacter = $params['main_character'] ?? '';
        $openingAtmosphere = $params['opening_atmosphere'] ?? '';
        $wordCount = (int)($params['word_count'] ?? 500);

        $prompt = "你是一位资深小说编辑。请根据以下信息，为小说创作一个引人入胜的开篇：\n";
        $prompt .= "【小说类型】：{$novelType}\n";
        $prompt .= "【核心主题】：{$coreTheme}\n";
        $prompt .= "【主要人物】：{$mainCharacter}\n";
        $prompt .= "【开篇氛围】：{$openingAtmosphere}\n";
        $prompt .= "请创作一个约 {$wordCount} 字的开篇，要求悬念迭起，引人入胜，奠定作品基调。";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 书名生成器 ====================

    /**
     * 生成书名
     */
    public static function generateTitle(array $params): array
    {
        $novelType = $params['novel_type'] ?? '';
        $coreTheme = $params['core_theme'] ?? '';
        $keywords = $params['keywords'] ?? '';
        $count = (int)($params['count'] ?? 5);

        $prompt = "你是一位爆款书名策划师。请根据以下小说信息，生成{$count}个吸引人的书名：\n";
        $prompt .= "【小说类型】：{$novelType}\n";
        $prompt .= "【核心主题】：{$coreTheme}\n";
        if ($keywords) {
            $prompt .= "【关键词】：{$keywords}\n";
        }
        $prompt .= "\n要求：简洁、有力、有记忆点，能够吸引读者眼球。\n";
        $prompt .= "请以列表形式返回书名，每个书名附上简要说明。";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 简介生成器 ====================

    /**
     * 生成简介
     */
    public static function generateDescription(array $params): array
    {
        $title = $params['title'] ?? '';
        $novelType = $params['novel_type'] ?? '';
        $coreTheme = $params['core_theme'] ?? '';
        $mainCharacter = $params['main_character'] ?? '';
        $wordCount = (int)($params['word_count'] ?? 200);

        $prompt = "你是一位资深小说编辑。请为以下小说创作一个精炼吸睛的简介：\n";
        $prompt .= "【书名】：{$title}\n";
        $prompt .= "【小说类型】：{$novelType}\n";
        $prompt .= "【核心主题】：{$coreTheme}\n";
        $prompt .= "【主要人物】：{$mainCharacter}\n";
        $prompt .= "请创作一个约 {$wordCount} 字的简介，让读者欲罢不能，产生阅读冲动。";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 金手指生成器 ====================

    /**
     * 生成金手指设计
     */
    public static function generateCheat(array $params): array
    {
        $novelType = $params['novel_type'] ?? '';
        $coreTheme = $params['core_theme'] ?? '';
        $mainCharacter = $params['main_character'] ?? '';

        $prompt = "你是一位创意写作专家。请为以下小说设计一个出其不意的金手指（特殊能力/设定）：\n";
        $prompt .= "【小说类型】：{$novelType}\n";
        $prompt .= "【核心主题】：{$coreTheme}\n";
        $prompt .= "【主要人物】：{$mainCharacter}\n\n";
        $prompt .= "请设计一个新颖、有趣且与故事紧密结合的金手指，包括：\n";
        $prompt .= "1. 金手指的具体设定\n";
        $prompt .= "2. 使用条件和限制\n";
        $prompt .= "3. 如何推动剧情发展\n";
        $prompt .= "4. 可能产生的戏剧冲突\n";
        $prompt .= "5. 后续升级方向\n";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 名字生成器 ====================

    /**
     * 生成名字
     */
    public static function generateName(array $params): array
    {
        $nameType = $params['name_type'] ?? 'character';
        $genre = $params['genre'] ?? '';
        $characterType = $params['character_type'] ?? '';
        $style = $params['style'] ?? '';
        $count = (int)($params['count'] ?? 10);

        $nameTypeMap = [
            'character' => '人物名字',
            'place' => '地名',
            'faction' => '势力/组织名',
            'skill' => '技能名',
            'item' => '物品名'
        ];
        $nameTypeName = $nameTypeMap[$nameType] ?? '名字';

        $prompt = "请为以下设定生成{$count}个独特而富有寓意的{$nameTypeName}：\n";
        if ($genre) {
            $prompt .= "【题材风格】：{$genre}\n";
        }
        if ($characterType) {
            $prompt .= "【人物类型】：{$characterType}\n";
        }
        if ($style) {
            $prompt .= "【风格要求】：{$style}\n";
        }
        $prompt .= "\n请以列表形式返回，每个名字附上简要寓意说明。";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 封面描述生成器 ====================

    /**
     * 生成封面描述
     */
    public static function generateCoverDescription(array $params): array
    {
        $title = $params['title'] ?? '';
        $novelType = $params['novel_type'] ?? '';
        $coreTheme = $params['core_theme'] ?? '';
        $keyElements = $params['key_elements'] ?? '';

        $prompt = "请根据以下小说信息，生成一个精美的封面描述：\n";
        $prompt .= "【书名】：{$title}\n";
        $prompt .= "【小说类型】：{$novelType}\n";
        $prompt .= "【核心主题】：{$coreTheme}\n";
        if ($keyElements) {
            $prompt .= "【关键元素】：{$keyElements}\n";
        }
        $prompt .= "\n请描述一个吸引人的封面视觉设计，包括：\n";
        $prompt .= "1. 整体风格和色调\n";
        $prompt .= "2. 主要视觉元素\n";
        $prompt .= "3. 氛围和情绪\n";
        $prompt .= "4. 文字排版建议\n";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 短篇创作 ====================

    /**
     * 短篇创作
     */
    public static function writeShortStory(array $params): array
    {
        $genre = $params['genre'] ?? '';
        $theme = $params['theme'] ?? '';
        $mainCharacter = $params['main_character'] ?? '';
        $plot = $params['plot'] ?? '';
        $wordCount = (int)($params['word_count'] ?? 2000);

        $prompt = "请创作一个精彩的短篇小说：\n";
        $prompt .= "【题材类型】：{$genre}\n";
        $prompt .= "【核心主题】：{$theme}\n";
        $prompt .= "【主要人物】：{$mainCharacter}\n";
        $prompt .= "【情节梗概】：{$plot}\n";
        $prompt .= "\n请创作约 {$wordCount} 字的故事，要求情节完整，人物立体，结局有回味。";

        return self::callAI($prompt, $params['model'] ?? null);
    }

    // ==================== 短剧剧本 ====================

    /**
     * 短剧剧本创作
     */
    public static function writeShortDrama(array $params): array
    {
        $title = $params['title'] ?? '';
        $genre = $params['genre'] ?? '';
        $mainCharacter = $params['main_character'] ?? '';
        $plot = $params['plot'] ?? '';
        $episodeCount = (int)($params['episode_count'] ?? 1);

        $prompt = "请创作一个精彩的短剧剧本：\n";
        $prompt .= "【剧名】：{$title}\n";
        $prompt .= "【类型】：{$genre}\n";
        $prompt .= "【主要人物】：{$mainCharacter}\n";
        $prompt .= "【剧情梗概】：{$plot}\n";
        $prompt .= "\n请创作 {$episodeCount} 集剧本，包含：\n";
        $prompt .= "1. 场景描述\n";
        $prompt .= "2. 人物对白（标注说话人）\n";
        $prompt .= "3. 动作提示\n";
        $prompt .= "4. 情绪变化\n";
        $prompt .= "5. 每集结尾的悬念设置\n";

        return self::callAI($prompt, $params['model'] ?? null);
    }
}
