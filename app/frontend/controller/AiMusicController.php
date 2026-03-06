<?php

namespace app\frontend\controller;

use Core\Controller;
use Core\Exceptions\ErrorCode;
use App\Models\AiMusicProject;
use App\Models\AiMusicLyrics;
use App\Models\AiMusicTrack;
use App\Models\AiMusicMixMaster;
use App\Models\AiMusicExport;
use app\models\User;
use app\services\FrontendDataService;
use app\services\StarryNightPermissionService;
use app\services\Ai\ApiErrorHandler;

/**
 * AI音乐控制器
 */
class AiMusicController extends BaseApiController
{
    protected $currentPage = 'ai_music';
    
    private $projectModel;
    private $lyricsModel;
    private $trackModel;
    private $mixMasterModel;
    private $exportModel;

    public function __construct()
    {
        parent::__construct();
        $this->projectModel = new AiMusicProject();
        $this->lyricsModel = new AiMusicLyrics();
        $this->trackModel = new AiMusicTrack();
        $this->mixMasterModel = new AiMusicMixMaster();
        $this->exportModel = new AiMusicExport();
    }

    /**
     * AI音乐首页 - 创作中心
     */
    public function index()
    {
        try {
            $userId = $this->checkAuth();
            $user = $this->getCurrentUser();

            // 检查星夜创作引擎权限
            $permissionService = new StarryNightPermissionService();
            try {
                $availableVersion = $permissionService->getCurrentVersion($userId);
            } catch (\Exception $e) {
                error_log('权限检查失败: ' . $e->getMessage());
                $availableVersion = null;
            }
            if (!$availableVersion) {
                $this->render('novel_tools/no_permission', [
                    'title' => '无权限访问 - 星夜阁',
                    'message' => '您当前没有权限使用星夜创作引擎，请升级会员后使用。',
                ]);
                return;
            }

            // 获取用户最近的项目（最多2个）
            $allProjects = $this->projectModel->getByUserId($userId, 1, 100);
            $recentProjects = array_slice($allProjects, 0, 2);

            $this->render('music/project/center', [
                'title' => '音乐创作中心',
                'projects' => $recentProjects,
            ]);
        } catch (\Exception $e) {
            error_log('AI音乐页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }
    
    /**
     * 我的音乐项目列表
     */
    public function projectList()
    {
        try {
            $userId = $this->checkAuth();
            $user = $this->getCurrentUser();

            $filters = [];
            if (isset($_GET['status'])) {
                $filters['status'] = $_GET['status'];
            }
            if (isset($_GET['genre'])) {
                $filters['genre'] = $_GET['genre'];
            }

            $projects = $this->projectModel->getByUserId($userId, 1, 100, $filters['status'] ?? null);

            $this->render('music/project/index', [
                'title' => '我的音乐项目',
                'projects' => $projects,
            ]);
        } catch (\Exception $e) {
            error_log('音乐项目列表页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 验证请求参数
     * 使用 FrontendDataService 进行统一验证
     */
    private function validateRequired(array $data, array $required): array
    {
        $rules = [];
        foreach ($required as $field) {
            $rules[$field] = [
                'required' => true,
                'type' => 'string',
                'message' => "字段 {$field} 是必填的",
            ];
        }
        
        $validation = FrontendDataService::validateInput($data, $rules);
        
        if (!$validation['valid']) {
            $this->error(
                ApiErrorHandler::VALIDATION_FAILED,
                '缺少必需参数: ' . implode(', ', array_keys($validation['errors'])),
                $validation['errors']
            );
        }
        
        return $validation['data'];
    }

    /**
     * 创建音乐项目
     */
    public function createProject(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $data = $this->validateRequired($data, ['title']);
        
        $data['user_id'] = $this->checkAuth();
        
        if ($this->projectModel->create($data)) {
            $projectId = $this->getDb()->lastInsertId();
            $project = $this->projectModel->getById($projectId);
            
            $this->success($project, '项目创建成功');
        } else {
            $this->error(ApiErrorHandler::INTERNAL_SERVER_ERROR, '创建项目失败');
        }
    }

    /**
     * 获取音乐项目列表
     */
    public function getProjects(): void
    {
        $userId = $this->checkAuth();
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $status = $_GET['status'] ?? null;
        
        $projects = $this->projectModel->getByUserId($userId, $page, $limit, $status);
        $totalCount = $this->projectModel->getUserTotalCount($userId, $status);
        
        $this->paginate($projects, $totalCount, $page, $limit);
    }

    /**
     * 获取音乐项目详情
     */
    public function getProject(int $id): void
    {
        $project = $this->projectModel->getById($id);
        
        if (!$project) {
            $this->error(ApiErrorHandler::MODEL_NOT_FOUND, '项目不存在');
        }
        
        // 检查权限
        if ($project['user_id'] !== $this->checkAuth() && !$project['is_public']) {
            $this->error(ApiErrorHandler::PERMISSION_DENIED, '无权访问此项目');
        }
        
        // 获取项目统计信息
        $stats = $this->projectModel->getProjectStats($id);
        
        // 获取相关数据
        $data = [
            'project' => $project,
            'stats' => $stats,
            'lyrics' => $this->lyricsModel->getByProjectId($id),
            'tracks' => $this->trackModel->getByProjectId($id),
            'mixes' => $this->mixMasterModel->getByProjectId($id),
            'exports' => $this->exportModel->getByProjectId($id),
        ];
        
        $this->sendSuccess($data, '获取项目详情成功');
    }

    /**
     * 更新音乐项目
     */
    public function updateProject(int $id): void
    {
        $project = $this->projectModel->getById($id);
        
        if (!$project) {
            $this->sendError(ErrorCode::RESOURCE_NOT_FOUND, '项目不存在');
        }
        
        if ($project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权修改此项目');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        
        if ($this->projectModel->update($id, $data)) {
            $updatedProject = $this->projectModel->getById($id);
            $this->sendSuccess($updatedProject, '项目更新成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, '更新项目失败');
        }
    }

    /**
     * 删除音乐项目
     */
    public function deleteProject(int $id): void
    {
        $project = $this->projectModel->getById($id);
        
        if (!$project) {
            $this->sendError(ErrorCode::RESOURCE_NOT_FOUND, '项目不存在');
        }
        
        if ($project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权删除此项目');
        }
        
        if ($this->projectModel->delete($id)) {
            $this->sendSuccess(null, '项目删除成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, '删除项目失败');
        }
    }

    /**
     * 创建歌词
     */
    public function createLyrics(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = $this->validateRequired($data, ['project_id', 'content']);
        
        // 检查项目权限
        $project = $this->projectModel->getById($data['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权访问此项目');
        }
        
        // 分析歌词
        if (!isset($data['emotion_analysis'])) {
            $data['emotion_analysis'] = $this->lyricsModel->analyzeEmotion($data['content']);
        }
        
        if (!isset($data['structure'])) {
            $data['structure'] = $this->lyricsModel->analyzeStructure($data['content']);
        }
        
        if (!isset($data['rhyme_scheme'])) {
            $data['rhyme_scheme'] = $this->lyricsModel->analyzeRhyme($data['content']);
        }
        
        if (!isset($data['syllable_count'])) {
            $data['syllable_count'] = $this->lyricsModel->countSyllables($data['content']);
        }
        
        if ($this->lyricsModel->create($data)) {
            $lyricsId = $this->getDb()->lastInsertId();
            $lyrics = $this->lyricsModel->getById($lyricsId);
            
            $this->sendSuccess($lyrics, '创建歌词成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, '创建歌词失败');
        }
    }

    /**
     * AI生成歌词
     */
    public function generateLyrics(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = $this->validateRequired($data, ['project_id']);
        
        // 检查项目权限
        $project = $this->projectModel->getById($data['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权访问此项目');
        }
        
        $generationParams = [
            'theme' => $data['theme'] ?? $project['title'],
            'emotion' => $data['emotion'] ?? 'happy',
            'style' => $data['style'] ?? $project['genre'] ?? 'pop',
            'word_count' => $data['word_count'] ?? 200
        ];
        
        $generatedLyrics = $this->lyricsModel->generateLyrics($generationParams);
        
        if ($generatedLyrics) {
            $lyricsData = [
                'project_id' => $data['project_id'],
                'content' => $generatedLyrics['content'],
                'emotion_analysis' => $generatedLyrics['emotion_analysis'],
                'structure' => $generatedLyrics['structure'],
                'rhyme_scheme' => $generatedLyrics['rhyme_scheme'],
                'syllable_count' => $generatedLyrics['syllable_count'],
                'is_ai_generated' => 1,
                'generation_prompt' => $generatedLyrics['generation_prompt']
            ];
            
            if ($this->lyricsModel->create($lyricsData)) {
                $lyricsId = $this->getDb()->lastInsertId();
                $lyrics = $this->lyricsModel->getById($lyricsId);
                
                $this->sendSuccess($lyrics, 'AI生成歌词成功');
            } else {
                $this->sendError(ErrorCode::SYSTEM_ERROR, '保存生成的歌词失败');
            }
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, 'AI生成歌词失败');
        }
    }

    /**
     * 创建音轨
     */
    public function createTrack(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = $this->validateRequired($data, ['project_id', 'name', 'type']);
        
        // 检查项目权限
        $project = $this->projectModel->getById($data['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权访问此项目');
        }
        
        // 设置位置
        if (!isset($data['position'])) {
            $data['position'] = $this->trackModel->getNextPosition($data['project_id']);
        }
        
        if ($this->trackModel->create($data)) {
            $trackId = $this->getDb()->lastInsertId();
            $track = $this->trackModel->getById($trackId);
            
            $this->sendSuccess($track, '创建音轨成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, '创建音轨失败');
        }
    }

    /**
     * 更新音轨
     */
    public function updateTrack(int $id): void
    {
        $track = $this->trackModel->getById($id);
        
        if (!$track) {
            $this->sendError(ErrorCode::RESOURCE_NOT_FOUND, '音轨不存在');
        }
        
        // 检查项目权限
        $project = $this->projectModel->getById($track['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权修改此音轨');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        
        if ($this->trackModel->update($id, $data)) {
            $updatedTrack = $this->trackModel->getById($id);
            $this->sendSuccess($updatedTrack, '更新音轨成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, '更新音轨失败');
        }
    }

    /**
     * 删除音轨
     */
    public function deleteTrack(int $id): void
    {
        $track = $this->trackModel->getById($id);
        
        if (!$track) {
            $this->sendError(ErrorCode::RESOURCE_NOT_FOUND, '音轨不存在');
        }
        
        // 检查项目权限
        $project = $this->projectModel->getById($track['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权删除此音轨');
        }
        
        if ($this->trackModel->delete($id)) {
            $this->sendSuccess(null, '音轨删除成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, '删除音轨失败');
        }
    }

    /**
     * AI音轨分离
     */
    public function separateTracks(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = $this->validateRequired($data, ['project_id', 'source_audio_url']);
        
        // 检查项目权限
        $project = $this->projectModel->getById($data['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权访问此项目');
        }
        
        $separatedTracks = $this->trackModel->separateTracks($data['project_id'], $data['source_audio_url']);
        
        if (!empty($separatedTracks)) {
            $this->sendSuccess($separatedTracks, '音轨分离成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, '音轨分离失败');
        }
    }

    /**
     * AI自动混音
     */
    public function autoMix(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = $this->validateRequired($data, ['project_id']);
        
        // 检查项目权限
        $project = $this->projectModel->getById($data['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权访问此项目');
        }
        
        $mixParams = $data['params'] ?? [];
        $result = $this->mixMasterModel->autoMix($data['project_id'], $mixParams);
        
        if ($result['success']) {
            $this->sendSuccess($result, 'AI混音成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, $result['error'] ?? 'AI混音失败');
        }
    }

    /**
     * AI自动母带
     */
    public function autoMaster(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = $this->validateRequired($data, ['project_id']);
        
        // 检查项目权限
        $project = $this->projectModel->getById($data['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权访问此项目');
        }
        
        $masterParams = $data['params'] ?? [];
        $result = $this->mixMasterModel->autoMaster($data['project_id'], $masterParams);
        
        if ($result['success']) {
            $this->sendSuccess($result, 'AI母带处理成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, $result['error'] ?? 'AI母带处理失败');
        }
    }

    /**
     * 导出音频
     */
    public function exportAudio(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $data = $this->validateRequired($data, ['project_id', 'format', 'quality']);
        
        // 检查项目权限
        $project = $this->projectModel->getById($data['project_id']);
        if (!$project || $project['user_id'] !== $this->checkAuth()) {
            $this->sendError(ErrorCode::AUTH_PERMISSION_DENIED, '无权访问此项目');
        }
        
        $result = $this->exportModel->exportAudio($data['project_id'], $data);
        
        if ($result['success']) {
            $this->sendSuccess($result, '音频导出成功');
        } else {
            $this->sendError(ErrorCode::SYSTEM_ERROR, $result['error'] ?? '音频导出失败');
        }
    }

    /**
     * 获取支持的导出格式
     */
    public function getExportFormats(): void
    {
        $formats = $this->exportModel->getSupportedFormats();
        $this->sendSuccess($formats, '获取导出格式成功');
    }

    /**
     * 获取用户项目统计
     */
    public function getUserStats(): void
    {
        $userId = $this->checkAuth();
        $stats = $this->projectModel->getUserProjectStats($userId);
        $this->sendSuccess($stats, '获取统计信息成功');
    }

    /**
     * 搜索公开项目
     */
    public function searchPublicProjects(): void
    {
        $keyword = $_GET['keyword'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        
        if (empty($keyword)) {
            $this->sendError(ErrorCode::INVALID_PARAMETER, '搜索关键词不能为空');
        }
        
        $projects = $this->projectModel->search($keyword, $page, $limit);
        $this->sendSuccess($projects, '搜索成功');
    }

    /**
     * 获取热门项目
     */
    public function getPopularProjects(): void
    {
        $limit = (int)($_GET['limit'] ?? 10);
        $genre = $_GET['genre'] ?? null;
        
        $projects = $this->projectModel->getPopularProjects($limit, $genre);
        $this->sendSuccess($projects, '获取热门项目成功');
    }

    /**
     * 获取最新项目
     */
    public function getLatestProjects(): void
    {
        $limit = (int)($_GET['limit'] ?? 10);
        $genre = $_GET['genre'] ?? null;
        
        $projects = $this->projectModel->getLatestProjects($limit, $genre);
        $this->sendSuccess($projects, '获取最新项目成功');
    }

    /**
     * 获取数据库连接
     */
    private function getDb()
    {
        return \app\services\Database::pdo();
    }
}