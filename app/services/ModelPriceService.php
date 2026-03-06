<?php

namespace app\services;

use app\models\AIChannel;
use app\models\AIModelPrice;
use Exception;

/**
 * 模型定价自动识别与换算服务
 *
 * 职责：
 * - 根据渠道类型与模型名，自动推断上游的「美元价格/1K token」
 * - 按站内汇率和利润率，自动换算为「星夜币/1K 字符」
 * - 如果价格不存在，则自动写入/更新 `ai_model_prices`，供计费使用
 */
class ModelPriceService
{
    /**
     * 获取或自动创建模型价格
     *
     * @return array|null ai_model_prices 的一行记录；无法识别时返回 null
     */
    public static function getOrCreatePrice(int $channelId, string $modelName): ?array
    {
        try {
            $modelName = trim($modelName);
            if ($modelName === '') {
                return null;
            }

            // 1. 已有配置直接用
            $price = AIModelPrice::getActivePriceByChannelAndModel($channelId, $modelName);
            if ($price) {
                return $price;
            }

            // 2. 查渠道信息，用于识别上游类型
            $channel = AIChannel::find($channelId);
            if (!$channel) {
                return null;
            }

            // 3. 根据渠道类型 + 模型名，推断上游美元价格（每 1K token）
            $upstream = self::guessUpstreamPrice($channel, $modelName);
            if (!$upstream) {
                // 找不到映射时，不自动扣费，交给人工在后台配置
                return null;
            }

            $inputUsdPer1k = (float)($upstream['input_usd_per_1k'] ?? 0);
            $outputUsdPer1k = (float)($upstream['output_usd_per_1k'] ?? 0);

            // 4. 按站内汇率和利润率换算为星夜币
            // 每 1 美元折算多少星夜币，默认 100，可在 .env 中配置
            $usdToCoin = (float) get_env('STAR_COIN_PER_USD', '100');
            if ($usdToCoin <= 0) {
                $usdToCoin = 100.0;
            }

            // 统一利润率，可在 .env 中配置 MODEL_PRICE_DEFAULT_PROFIT_PERCENT，例如 30 表示加价 30%
            $profitPercent = (float) get_env('MODEL_PRICE_DEFAULT_PROFIT_PERCENT', '0');
            if ($profitPercent < 0) {
                $profitPercent = 0.0;
            }

            $inputCoinPer1k = $inputUsdPer1k * $usdToCoin;
            $outputCoinPer1k = $outputUsdPer1k * $usdToCoin;

            if ($profitPercent > 0) {
                $factor = 1.0 + $profitPercent / 100.0;
                $inputCoinPer1k *= $factor;
                $outputCoinPer1k *= $factor;
            }

            // 向上取两位小数，避免出现过长小数
            $inputCoinPer1k = round($inputCoinPer1k, 4);
            $outputCoinPer1k = round($outputCoinPer1k, 4);

            // 5. 写入/更新定价表（使用现有 AIModelPrice::save 的 UPSERT 逻辑）
            $data = [
                'channel_id' => $channelId,
                'model_name' => $modelName,
                'input_coin_per_1k' => (string) $inputCoinPer1k,
                'output_coin_per_1k' => (string) $outputCoinPer1k,
                'profit_percent' => (string) $profitPercent,
                'is_active' => 1,
            ];

            // 由于 save(0, ...) 会基于唯一键 (channel_id, model_name) 执行 ON DUPLICATE KEY UPDATE，
            // 这里直接传 0 即可
            $newId = AIModelPrice::save(0, $data);
            if ($newId > 0) {
                $price = AIModelPrice::find($newId);
                if ($price) {
                    return $price;
                }
            }

            // 如果无法通过 lastInsertId 拿到记录，再查一次
            return AIModelPrice::getActivePriceByChannelAndModel($channelId, $modelName);
        } catch (Exception $e) {
            error_log('ModelPriceService::getOrCreatePrice error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * 一键从渠道与模型配置中同步价格
     *
     * 说明：
     * - 遍历所有渠道的 models_text，每一行视为一个模型
     * - 调用 getOrCreatePrice() 为不存在的组合自动生成价格
     * - 已存在的价格不会被覆盖（交由管理员手动调整）
     *
     * @return int 成功创建/更新的价格条数
     */
    public static function syncPricesFromChannels(): int
    {
        $created = 0;

        try {
            $channels = AIChannel::all();
            foreach ($channels as $channel) {
                $channelId = (int)($channel['id'] ?? 0);
                if ($channelId <= 0) {
                    continue;
                }

                $modelsText = (string)($channel['models_text'] ?? '');
                if (trim($modelsText) === '') {
                    continue;
                }

                $lines = preg_split('/\R/u', $modelsText);
                foreach ($lines as $line) {
                    $modelName = trim((string)$line);
                    if ($modelName === '') {
                        continue;
                    }

                    // 如果已存在价格记录，则跳过（避免覆盖手工配置）
                    $existing = AIModelPrice::getActivePriceByChannelAndModel($channelId, $modelName);
                    if ($existing) {
                        continue;
                    }

                    $price = self::getOrCreatePrice($channelId, $modelName);
                    if ($price) {
                        $created++;
                    }
                }
            }
        } catch (Exception $e) {
            error_log('ModelPriceService::syncPricesFromChannels error: ' . $e->getMessage());
        }

        return $created;
    }

    /**
     * 根据渠道与模型名推断上游美元价格（每 1K token）
     *
     * 返回结构：
     * [
     *   'input_usd_per_1k'  => float,
     *   'output_usd_per_1k' => float,
     * ]
     */
    private static function guessUpstreamPrice(array $channel, string $modelName): ?array
    {
        $type = strtolower((string)($channel['type'] ?? ''));
        $modelName = trim($modelName);

        // 优先从渠道 config_json 中读取自定义上游价格（如果管理员已经配置）
        $config = [];
        if (!empty($channel['config_json'])) {
            $decoded = json_decode((string)$channel['config_json'], true);
            if (is_array($decoded)) {
                $config = $decoded;
            }
        }

        // 1) config_json 中直接指定了价格
        if (!empty($config['upstream_prices']) && is_array($config['upstream_prices'])) {
            $prices = $config['upstream_prices'];
            if (isset($prices[$modelName]) && is_array($prices[$modelName])) {
                $p = $prices[$modelName];
                return [
                    'input_usd_per_1k' => (float)($p['input_usd_per_1k'] ?? 0),
                    'output_usd_per_1k' => (float)($p['output_usd_per_1k'] ?? 0),
                ];
            }
        }

        // 2) 按渠道类型做内置映射
        if ($type === 'openai' || $type === 'openai-compatible') {
            return self::guessOpenAIPrice($modelName);
        }
        
        if ($type === 'anthropic' || $type === 'claude') {
            return self::guessAnthropicPrice($modelName);
        }
        
        if ($type === 'google' || $type === 'gemini') {
            return self::guessGeminiPrice($modelName);
        }
        
        if ($type === 'deepseek') {
            return self::guessDeepSeekPrice($modelName);
        }
        
        if ($type === 'moonshot') {
            return self::guessMoonshotPrice($modelName);
        }

        return null;
    }

    /**
     * OpenAI 模型价格映射（单位：美元 / 1K token）
     *
     * 注意：这里是「默认起点」，方便你一键生成定价，后续可以在后台手动调整。
     * 如需完全跟随官方最新价格，可改为定期脚本更新。
     */
    private static function guessOpenAIPrice(string $modelName): ?array
    {
        $modelName = trim($modelName);
        $map = [
            // 2024 左右的典型价格区间，供初始换算使用
            'gpt-4o-mini' => ['input' => 0.150, 'output' => 0.600],
            'gpt-4o'      => ['input' => 2.500, 'output' => 5.000],
            'gpt-4.1-mini'=> ['input' => 0.150, 'output' => 0.600],
            'gpt-4.1'     => ['input' => 2.500, 'output' => 5.000],
            'gpt-3.5-turbo' => ['input' => 0.500, 'output' => 1.500],
        ];

        // 先精确匹配
        if (isset($map[$modelName])) {
            return [
                'input_usd_per_1k' => $map[$modelName]['input'],
                'output_usd_per_1k' => $map[$modelName]['output'],
            ];
        }

        // 再做前缀模糊匹配（例如 gpt-4o-mini-2024-05-13）
        foreach ($map as $key => $val) {
            if (stripos($modelName, $key) === 0) {
                return [
                    'input_usd_per_1k' => $val['input'],
                    'output_usd_per_1k' => $val['output'],
                ];
            }
        }

        return null;
    }

    /**
     * Anthropic Claude 模型价格映射（单位：美元 / 1K token）
     * 参考：https://www.anthropic.com/pricing
     */
    private static function guessAnthropicPrice(string $modelName): ?array
    {
        $modelName = trim($modelName);
        $map = [
            'claude-3-5-sonnet-20241022' => ['input' => 3.000, 'output' => 15.000],
            'claude-3-5-sonnet' => ['input' => 3.000, 'output' => 15.000],
            'claude-3-opus-20240229' => ['input' => 15.000, 'output' => 75.000],
            'claude-3-opus' => ['input' => 15.000, 'output' => 75.000],
            'claude-3-sonnet-20240229' => ['input' => 3.000, 'output' => 15.000],
            'claude-3-sonnet' => ['input' => 3.000, 'output' => 15.000],
            'claude-3-haiku-20240307' => ['input' => 0.250, 'output' => 1.250],
            'claude-3-haiku' => ['input' => 0.250, 'output' => 1.250],
            'claude-2.1' => ['input' => 8.000, 'output' => 24.000],
            'claude-2.0' => ['input' => 8.000, 'output' => 24.000],
            'claude-instant-1.2' => ['input' => 0.800, 'output' => 2.400],
        ];

        // 精确匹配
        if (isset($map[$modelName])) {
            return [
                'input_usd_per_1k' => $map[$modelName]['input'],
                'output_usd_per_1k' => $map[$modelName]['output'],
            ];
        }

        // 前缀模糊匹配
        foreach ($map as $key => $val) {
            if (stripos($modelName, $key) === 0 || stripos($modelName, str_replace('-', '', $key)) === 0) {
                return [
                    'input_usd_per_1k' => $val['input'],
                    'output_usd_per_1k' => $val['output'],
                ];
            }
        }

        return null;
    }

    /**
     * Google Gemini 模型价格映射（单位：美元 / 1K token）
     * 参考：https://ai.google.dev/pricing
     */
    private static function guessGeminiPrice(string $modelName): ?array
    {
        $modelName = trim($modelName);
        $map = [
            'gemini-2.0-flash-exp' => ['input' => 0.000, 'output' => 0.000], // 免费
            'gemini-1.5-pro' => ['input' => 1.250, 'output' => 5.000],
            'gemini-1.5-flash' => ['input' => 0.075, 'output' => 0.300],
            'gemini-1.0-pro' => ['input' => 0.500, 'output' => 1.500],
            'gemini-pro' => ['input' => 0.500, 'output' => 1.500],
        ];

        // 精确匹配
        if (isset($map[$modelName])) {
            return [
                'input_usd_per_1k' => $map[$modelName]['input'],
                'output_usd_per_1k' => $map[$modelName]['output'],
            ];
        }

        // 前缀模糊匹配
        foreach ($map as $key => $val) {
            if (stripos($modelName, $key) === 0) {
                return [
                    'input_usd_per_1k' => $val['input'],
                    'output_usd_per_1k' => $val['output'],
                ];
            }
        }

        return null;
    }

    /**
     * DeepSeek 模型价格映射（单位：美元 / 1K token）
     * 参考：https://www.deepseek.com/pricing
     */
    private static function guessDeepSeekPrice(string $modelName): ?array
    {
        $modelName = trim($modelName);
        $map = [
            'deepseek-chat' => ['input' => 0.140, 'output' => 0.280],
            'deepseek-coder' => ['input' => 0.140, 'output' => 0.280],
            'deepseek-reasoner' => ['input' => 0.550, 'output' => 2.190],
        ];

        // 精确匹配
        if (isset($map[$modelName])) {
            return [
                'input_usd_per_1k' => $map[$modelName]['input'],
                'output_usd_per_1k' => $map[$modelName]['output'],
            ];
        }

        // 前缀模糊匹配
        foreach ($map as $key => $val) {
            if (stripos($modelName, $key) === 0) {
                return [
                    'input_usd_per_1k' => $val['input'],
                    'output_usd_per_1k' => $val['output'],
                ];
            }
        }

        return null;
    }

    /**
     * Moonshot 模型价格映射（单位：美元 / 1K token）
     * 参考：https://platform.moonshot.cn/pricing
     */
    private static function guessMoonshotPrice(string $modelName): ?array
    {
        $modelName = trim($modelName);
        $map = [
            'moonshot-v1-8k' => ['input' => 0.012, 'output' => 0.012],
            'moonshot-v1-32k' => ['input' => 0.024, 'output' => 0.024],
            'moonshot-v1-128k' => ['input' => 0.060, 'output' => 0.060],
        ];

        // 精确匹配
        if (isset($map[$modelName])) {
            return [
                'input_usd_per_1k' => $map[$modelName]['input'],
                'output_usd_per_1k' => $map[$modelName]['output'],
            ];
        }

        // 前缀模糊匹配
        foreach ($map as $key => $val) {
            if (stripos($modelName, $key) === 0) {
                return [
                    'input_usd_per_1k' => $val['input'],
                    'output_usd_per_1k' => $val['output'],
                ];
            }
        }

        return null;
    }
}

