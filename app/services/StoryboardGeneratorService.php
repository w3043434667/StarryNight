<?php

namespace app\services;

use app\models\AnimeStoryboard;
use app\models\AnimeProject;
use app\models\UserTokenBalance;
use app\models\UserLimit;
use app\models\UserAIDailyUsage;
use app\services\Ai\OpenAIChannelClient;
use app\services\StandardExceptionHandler;

/**
 * 分镜自动生成服务
 * 根据剧本自动生成分镜
 */
class StoryboardGeneratorService
{
    /**
     * 从剧本生成分镜
     *
     * @param string $script 剧本内容
     * @param int $projectId 项目ID
     * @param int|null $episodeScriptId 剧集脚本ID（可选）
     * @param int $sceneNumber 场景编号（从1开始）
     * @return array
     */
    public function generateFromScript(string $script, int $projectId, ?int $episodeScriptId = null, int $sceneNumber = 1): array
    {
        try {
            if (empty($script)) {
                throw new \InvalidArgumentException('剧本内容不能为空');
            }
            
            // 解析剧本
            $scriptParts = $this->parseScript($script);
            
            // 生成分镜
            $storyboards = [];
            $shotNumber = 1;
            
            foreach ($scriptParts as $index => $part) {
                $storyboard = $this->generateStoryboardFrame($part, $shotNumber, $sceneNumber);
                
                // 映射到AnimeStoryboard的字段结构
                $storyboardData = [
                    'project_id' => $projectId,
                    'episode_script_id' => $episodeScriptId,
                    'scene_number' => $sceneNumber,
                    'shot_number' => $shotNumber,
                    'shot_type' => $this->mapShotType($storyboard['camera_movement']),
                    'camera_angle' => $this->mapCameraAngle($storyboard['camera_movement']),
                    'camera_movement' => $this->mapCameraMovement($storyboard['camera_movement']),
                    'duration' => $storyboard['timing']['duration'] ?? 0.0,
                    'description' => $storyboard['description'],
                    'action_description' => $part['type'] === 'action' ? $part['text'] : null,
                    'dialogue' => $part['type'] === 'character_dialogue' ? $part['text'] : null,
                    'storyboard_image_url' => $storyboard['image_url'],
                    'status' => 'draft',
                    'sort_order' => $shotNumber,
                ];
                
                // 保存分镜
                $storyboardId = AnimeStoryboard::create($storyboardData);
                
                if ($storyboardId) {
                    $storyboards[] = [
                        'id' => $storyboardId,
                        'shot_number' => $shotNumber,
                        'description' => $storyboard['description'],
                        'camera_movement' => $storyboard['camera_movement'],
                        'timing' => $storyboard['timing'],
                        'image_url' => $storyboard['image_url'],
                    ];
                    $shotNumber++;
                }
            }
            
            return [
                'success' => true,
                'storyboards' => $storyboards,
                'total_frames' => count($storyboards),
            ];
        } catch (\Exception $e) {
            return StandardExceptionHandler::handle($e, '分镜生成');
        }
    }
    
    /**
     * 解析剧本
     *
     * @param string $script
     * @return array
     */
    private function parseScript(string $script): array
    {
        // 按段落分割剧本
        $paragraphs = preg_split('/\n\s*\n/', trim($script));
        
        $parts = [];
        foreach ($paragraphs as $paragraph) {
            if (trim($paragraph)) {
                $parts[] = [
                    'text' => trim($paragraph),
                    'type' => $this->detectScriptType($paragraph),
                ];
            }
        }
        
        return $parts;
    }
    
    /**
     * 检测剧本类型
     *
     * @param string $text
     * @return string
     */
    private function detectScriptType(string $text): string
    {
        if (preg_match('/^(INT\.|EXT\.)/i', $text)) {
            return 'scene_header';
        }
        if (preg_match('/^[A-Z\s]+$/m', $text)) {
            return 'character_dialogue';
        }
        return 'action';
    }
    
    /**
     * 生成分镜帧
     *
     * @param array $part
     * @param int $shotNumber
     * @param int $sceneNumber
     * @return array
     */
    private function generateStoryboardFrame(array $part, int $shotNumber, int $sceneNumber): array
    {
        $cameraMovement = $this->suggestCameraMovement($part);
        $timing = $this->estimateTiming($part);
        
        return [
            'description' => $this->generateDescription($part),
            'image_url' => $this->generateStoryboardImage($part, $shotNumber, $sceneNumber),
            'camera_movement' => $cameraMovement,
            'timing' => $timing,
        ];
    }
    
    /**
     * 生成描述
     *
     * @param array $part
     * @return string
     */
    private function generateDescription(array $part): string
    {
        $text = $part['text'];
        $type = $part['type'];
        
        if ($type === 'scene_header') {
            return "场景：" . trim($text);
        }
        
        if ($type === 'character_dialogue') {
            return "对话：" . substr($text, 0, 50) . '...';
        }
        
        return "动作：" . substr($text, 0, 100) . '...';
    }
    
    /**
     * 建议摄像机运动
     *
     * @param array $part
     * @return array
     */
    private function suggestCameraMovement(array $part): array
    {
        $text = strtolower($part['text']);
        
        $movements = [];
        
        if (strpos($text, 'close') !== false || strpos($text, '特写') !== false) {
            $movements[] = 'close_up';
        }
        if (strpos($text, 'wide') !== false || strpos($text, '全景') !== false) {
            $movements[] = 'wide_shot';
        }
        if (strpos($text, 'pan') !== false || strpos($text, '摇') !== false) {
            $movements[] = 'pan';
        }
        if (strpos($text, 'zoom') !== false || strpos($text, '推') !== false) {
            $movements[] = 'zoom';
        }
        
        return $movements ?: ['medium_shot'];
    }
    
    /**
     * 估算时长
     *
     * @param array $part
     * @return array
     */
    private function estimateTiming(array $part): array
    {
        $text = $part['text'];
        $wordCount = str_word_count($text);
        
        // 对话：平均每分钟150词
        // 动作：平均每10词1秒
        if ($part['type'] === 'character_dialogue') {
            $duration = ($wordCount / 150) * 60; // 转换为秒
        } else {
            $duration = $wordCount / 10;
        }
        
        return [
            'start' => 0, // 需要根据前一个分镜计算
            'duration' => max(1, round($duration, 2)),
        ];
    }
    
    /**
     * 生成分镜图
     *
     * @param array $part
     * @param int $shotNumber
     * @param int $sceneNumber
     * @return string|null
     */
    private function generateStoryboardImage(array $part, int $shotNumber, int $sceneNumber): ?string
    {
        try {
            // 费用预检查：如果免费额度和星夜币都不足，则直接阻止调用上游并抛错
            $this->assertCanGenerateImage($sceneNumber);

            // 构建分镜图提示词
            $prompt = $this->buildStoryboardPrompt($part, $shotNumber, $sceneNumber);
            
            // 调用AI图像生成服务
            $imageUrl = $this->callAIImageGeneration($prompt);
            
            if ($imageUrl) {
                // 生成成功后进行计费（按张计费，带每日免费额度）
                $this->billForGeneratedImage($sceneNumber);
                return $imageUrl;
            }
            
            // 如果AI生成失败，返回null（前端可以显示占位图）
            return null;
        } catch (\Exception $e) {
            error_log("生成分镜图失败: " . $e->getMessage());
            return null;
        }
    }

    /**
     * 预检查：是否有足够的免费额度或星夜币生成一张分镜图
     * 不修改任何用量/余额，只在不足时抛出异常，阻止对上游的请求
     */
    private function assertCanGenerateImage(int $sceneNumber): void
    {
        try {
            $projectId = isset($_REQUEST['project_id']) ? (int)$_REQUEST['project_id'] : 0;
            if ($projectId <= 0) {
                return;
            }

            $project = AnimeProject::getById($projectId);
            if (!$project || !isset($project['user_id'])) {
                return;
            }

            $userId = (int)$project['user_id'];
            if ($userId <= 0) {
                return;
            }

            $today = AIFreeQuotaService::getQuotaDate();

            $limits = UserLimit::getLimitsByUserId($userId);
            $dailyLimit = (int)($limits['daily_image_limit'] ?? 0);

            $totalImages = 1;
            $freeImages = 0;
            $paidImages = $totalImages;

            if ($dailyLimit > 0) {
                $usage = UserAIDailyUsage::getOrCreate($userId, $today);
                $used = (int)($usage['free_used_images'] ?? 0);
                $remaining = max(0, $dailyLimit - $used);

                $freeImages = min($remaining, $totalImages);
                $paidImages = max(0, $totalImages - $freeImages);
            }

            $coinsPerImage = (float) get_env('IMAGE_COST_COINS_PER_1', '10');
            if ($coinsPerImage < 0) {
                $coinsPerImage = 0;
            }

            $coinsCost = $paidImages > 0 ? (int)ceil($paidImages * $coinsPerImage) : 0;

            if ($coinsCost > 0 && !UserTokenBalance::hasEnoughTokens($userId, $coinsCost)) {
                throw new \RuntimeException('免费图片额度和星夜币余额不足，无法生成分镜图，请先充值或升级会员');
            }
        } catch (\Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }
            // 其他异常不阻断主流程
            error_log('StoryboardGeneratorService::assertCanGenerateImage error: ' . $e->getMessage());
        }
    }

    /**
     * 为生成的分镜图计费（B 方案：先用免费额度，不足部分扣星夜币）
     *
     * 说明：
     * - 每张图视为 1 个“图片用量单位”
     * - 免费额度字段：user_limits.daily_image_limit（如存在）
     * - 用量记录：user_ai_daily_usage.free_used_images / paid_used_images（如存在）
     * - 扣费账户：UserTokenBalance（星夜币）
     *
     * @param int $sceneNumber 用于在无法精确定位项目ID时的简单标记（这里主要用于日志上下文）
     */
    private function billForGeneratedImage(int $sceneNumber): void
    {
        try {
            // 通过当前项目 ID 找到所属用户
            // 这里假设在请求上下文中已经设置了 project_id（在调用 generateFromScript 前）
            $projectId = isset($_REQUEST['project_id']) ? (int)$_REQUEST['project_id'] : 0;
            if ($projectId <= 0) {
                return;
            }

            $project = AnimeProject::getById($projectId);
            if (!$project || !isset($project['user_id'])) {
                return;
            }

            $userId = (int)$project['user_id'];
            if ($userId <= 0) {
                return;
            }

            $today = AIFreeQuotaService::getQuotaDate();

            // 1. 读取每日免费图片额度
            $limits = UserLimit::getLimitsByUserId($userId);
            $dailyLimit = (int)($limits['daily_image_limit'] ?? 0);

            $totalImages = 1; // 本次生成 1 张分镜图
            $freeImages = 0;
            $paidImages = $totalImages;

            if ($dailyLimit > 0) {
                $usage = UserAIDailyUsage::getOrCreate($userId, $today);
                $used = (int)($usage['free_used_images'] ?? 0);
                $remaining = max(0, $dailyLimit - $used);

                $freeImages = min($remaining, $totalImages);
                $paidImages = max(0, $totalImages - $freeImages);
            }

            // 2. 计算付费部分的星夜币消耗
            $coinsCost = 0;
            if ($paidImages > 0) {
                $coinsPerImage = (float) get_env('IMAGE_COST_COINS_PER_1', '10'); // 默认每张 10 星夜币
                if ($coinsPerImage < 0) {
                    $coinsPerImage = 0;
                }
                $coinsCost = (int)ceil($paidImages * $coinsPerImage);
            }

            // 3. 先记录免费/付费用量（如果相关列存在）
            UserAIDailyUsage::addImageUsage($userId, $today, $freeImages, $paidImages);

            // 4. 对付费部分扣除星夜币
            if ($coinsCost > 0) {
                $ok = UserTokenBalance::consumeTokens(
                    $userId,
                    $coinsCost,
                    'image_generation',
                    'AI 分镜图生成消耗',
                    $projectId,
                    'storyboard'
                );

                if (!$ok) {
                    // 星夜币不足时，这里暂不回滚图片生成，只记录日志，交由上层业务决定是否限制继续生成
                    error_log("Storyboard image billing failed for user {$userId}, scene {$sceneNumber}, cost {$coinsCost}");
                }
            }
        } catch (\Throwable $e) {
            // 计费异常不影响主流程，但需要记录
            error_log('StoryboardGeneratorService::billForGeneratedImage error: ' . $e->getMessage());
        }
    }
    
    /**
     * 构建分镜图提示词
     *
     * @param array $part
     * @param int $shotNumber
     * @param int $sceneNumber
     * @return string
     */
    private function buildStoryboardPrompt(array $part, int $shotNumber, int $sceneNumber): string
    {
        $text = $part['text'];
        $type = $part['type'];
        $cameraMovement = $this->suggestCameraMovement($part);
        
        $prompt = "Storyboard frame for scene {$sceneNumber}, shot {$shotNumber}. ";
        
        if ($type === 'scene_header') {
            $prompt .= "Scene setting: " . trim($text) . ". ";
        } elseif ($type === 'character_dialogue') {
            $prompt .= "Character dialogue scene: " . substr($text, 0, 100) . ". ";
        } else {
            $prompt .= "Action scene: " . substr($text, 0, 150) . ". ";
        }
        
        // 添加摄像机运动描述
        if (!empty($cameraMovement)) {
            $movementDesc = implode(', ', $cameraMovement);
            $prompt .= "Camera: {$movementDesc}. ";
        }
        
        $prompt .= "Style: anime storyboard sketch, black and white, simple line art, clear composition, professional storyboard style.";
        
        return $prompt;
    }
    
    /**
     * 调用AI图像生成服务
     *
     * @param string $prompt
     * @return string|null 生成的图片URL
     */
    private function callAIImageGeneration(string $prompt): ?string
    {
        try {
            $result = OpenAIChannelClient::generateImage($prompt, [
                'model' => 'dall-e-3',
                'n' => 1,
                'size' => '1024x1024',
                'quality' => 'standard',
                'timeout' => 60,
            ]);

            if (($result['code'] ?? null) !== 0) {
                error_log('AI图像生成失败: ' . ($result['message'] ?? 'AI 请求失败'));
                return null;
            }

            $imageUrl = $result['data']['url'] ?? null;
            if (!is_string($imageUrl) || $imageUrl === '') {
                return null;
            }

            $localPath = $this->downloadAndSaveImage($imageUrl);
            
            return $localPath ?: $imageUrl;
            
        } catch (\Exception $e) {
            error_log("AI图像生成异常: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * 下载并保存图片到本地
     *
     * @param string $imageUrl
     * @return string|null 本地文件路径
     */
    private function downloadAndSaveImage(string $imageUrl): ?string
    {
        try {
            $storageDir = __DIR__ . '/../../storage/app/storyboards';
            if (!is_dir($storageDir)) {
                mkdir($storageDir, 0755, true);
            }
            
            $filename = 'storyboard_' . time() . '_' . uniqid() . '.png';
            $localPath = $storageDir . '/' . $filename;
            
            // 下载图片
            $imageData = file_get_contents($imageUrl);
            if ($imageData === false) {
                return null;
            }
            
            // 保存到本地
            if (file_put_contents($localPath, $imageData) === false) {
                return null;
            }
            
            // 返回相对于public目录的路径
            return '/storage/app/storyboards/' . $filename;
            
        } catch (\Exception $e) {
            error_log("下载图片失败: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * 映射镜头类型
     *
     * @param array $cameraMovement
     * @return string
     */
    private function mapShotType(array $cameraMovement): string
    {
        if (in_array('close_up', $cameraMovement)) {
            return 'close_up';
        }
        if (in_array('wide_shot', $cameraMovement)) {
            return 'wide';
        }
        return 'medium';
    }
    
    /**
     * 映射摄像机角度
     *
     * @param array $cameraMovement
     * @return string
     */
    private function mapCameraAngle(array $cameraMovement): string
    {
        // 根据摄像机运动推断角度
        if (in_array('zoom', $cameraMovement)) {
            return 'low_angle';
        }
        return 'eye_level';
    }
    
    /**
     * 映射摄像机运动
     *
     * @param array $cameraMovement
     * @return string
     */
    private function mapCameraMovement(array $cameraMovement): string
    {
        if (in_array('pan', $cameraMovement)) {
            return 'pan';
        }
        if (in_array('zoom', $cameraMovement)) {
            return 'zoom';
        }
        return 'static';
    }
}
