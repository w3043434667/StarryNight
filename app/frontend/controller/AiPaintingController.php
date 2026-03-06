<?php

namespace app\frontend\controller;

use app\config\FrontendConfig;
use app\services\StarryNightPermissionService;

/**
 * AI绘画控制器
 * 处理文生图、图生图、图像编辑等功能
 */
class AiPaintingController extends BaseUserController
{
    protected $currentPage = 'ai_painting';

    /**
     * 检查用户是否有权限使用AI绘画功能
     */
    private function checkPaintingPermission(): bool
    {
        $userId = $this->checkAuth();
        $permissionService = new StarryNightPermissionService();
        // AI绘画需要基础权限即可使用
        $permission = $permissionService->checkPermission($userId, 'basic');
        return $permission['has_permission'];
    }

    /**
     * AI绘画首页/文生图
     */
    public function index()
    {
        try {
            $userId = $this->checkAuth();
            
            if (!$this->checkPaintingPermission()) {
                $this->render('ai_painting/no_permission', [
                    'title' => '无权限访问 - AI绘画',
                    'message' => '您当前没有权限使用AI绘画功能，请升级会员后使用。'
                ]);
                return;
            }

            $user = $this->getCurrentUser();

            $this->render('ai_painting/index', [
                'title' => 'AI绘画 - 星夜阁',
                'currentPage' => 'ai_painting',
                'user' => $user,
                'activeTab' => 'text2img'
            ]);
        } catch (\Exception $e) {
            error_log('AI绘画首页错误: ' . $e->getMessage());
            $this->render('error', [
                'title' => '错误',
                'message' => '页面加载失败，请稍后重试'
            ]);
        }
    }

    /**
     * 图生图页面
     */
    public function img2img()
    {
        try {
            $userId = $this->checkAuth();
            
            if (!$this->checkPaintingPermission()) {
                $this->render('ai_painting/no_permission', [
                    'title' => '无权限访问 - AI绘画',
                    'message' => '您当前没有权限使用AI绘画功能，请升级会员后使用。'
                ]);
                return;
            }

            $user = $this->getCurrentUser();

            $this->render('ai_painting/img2img', [
                'title' => '图生图 - AI绘画',
                'currentPage' => 'ai_painting',
                'user' => $user,
                'activeTab' => 'img2img'
            ]);
        } catch (\Exception $e) {
            error_log('图生图页面错误: ' . $e->getMessage());
            $this->render('error', [
                'title' => '错误',
                'message' => '页面加载失败，请稍后重试'
            ]);
        }
    }

    /**
     * 图像编辑页面
     */
    public function edit()
    {
        try {
            $userId = $this->checkAuth();
            
            if (!$this->checkPaintingPermission()) {
                $this->render('ai_painting/no_permission', [
                    'title' => '无权限访问 - AI绘画',
                    'message' => '您当前没有权限使用AI绘画功能，请升级会员后使用。'
                ]);
                return;
            }

            $user = $this->getCurrentUser();

            $this->render('ai_painting/edit', [
                'title' => '图像编辑 - AI绘画',
                'currentPage' => 'ai_painting',
                'user' => $user,
                'activeTab' => 'edit'
            ]);
        } catch (\Exception $e) {
            error_log('图像编辑页面错误: ' . $e->getMessage());
            $this->render('error', [
                'title' => '错误',
                'message' => '页面加载失败，请稍后重试'
            ]);
        }
    }

    /**
     * 作品库页面
     */
    public function gallery()
    {
        try {
            $userId = $this->checkAuth();
            
            if (!$this->checkPaintingPermission()) {
                $this->render('ai_painting/no_permission', [
                    'title' => '无权限访问 - AI绘画',
                    'message' => '您当前没有权限使用AI绘画功能，请升级会员后使用。'
                ]);
                return;
            }

            $user = $this->getCurrentUser();

            $this->render('ai_painting/gallery', [
                'title' => '作品库 - AI绘画',
                'currentPage' => 'ai_painting',
                'user' => $user,
                'activeTab' => 'gallery'
            ]);
        } catch (\Exception $e) {
            error_log('作品库页面错误: ' . $e->getMessage());
            $this->render('error', [
                'title' => '错误',
                'message' => '页面加载失败，请稍后重试'
            ]);
        }
    }

    /**
     * API: 文生图生成
     */
    public function apiText2img()
    {
        try {
            $userId = $this->checkAuth();
            
            if (!$this->checkPaintingPermission()) {
                return json(['success' => false, 'message' => '无权限访问']);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            
            // 验证输入
            if (empty($data['prompt'])) {
                return json(['success' => false, 'message' => '请输入提示词']);
            }

            // TODO: 调用AI绘画服务生成图片
            // 这里先返回模拟数据
            return json([
                'success' => true,
                'message' => '图片生成任务已提交',
                'data' => [
                    'task_id' => 'task_' . uniqid(),
                    'status' => 'pending'
                ]
            ]);
        } catch (\Exception $e) {
            error_log('文生图API错误: ' . $e->getMessage());
            return json(['success' => false, 'message' => '生成失败，请稍后重试']);
        }
    }

    /**
     * API: 获取任务状态
     */
    public function apiTaskStatus($taskId)
    {
        try {
            $userId = $this->checkAuth();
            
            if (!$this->checkPaintingPermission()) {
                return json(['success' => false, 'message' => '无权限访问']);
            }

            // TODO: 查询任务状态
            return json([
                'success' => true,
                'data' => [
                    'task_id' => $taskId,
                    'status' => 'completed',
                    'image_url' => '' // 图片URL
                ]
            ]);
        } catch (\Exception $e) {
            error_log('获取任务状态错误: ' . $e->getMessage());
            return json(['success' => false, 'message' => '查询失败']);
        }
    }
}
