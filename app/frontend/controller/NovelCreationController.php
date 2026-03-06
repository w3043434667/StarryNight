<?php

namespace app\frontend\controller;

use app\models\Novel;
use app\models\NovelChapter;
use app\models\NovelOutline;
use app\models\NovelCharacter;
use app\models\UserCustomModel;
use app\services\NovelAIService;
use app\services\StarryNightPermissionService;
use app\config\FrontendConfig;

/**
 * 小说创作工具控制器
 * 处理智能编辑器、大纲生成、角色管理、章节分析等AI创作功能
 * 使用用户中心布局（左侧菜单栏）
 */
class NovelCreationController extends BaseUserController
{
    protected $currentPage = 'novel_creation';

    /**
     * 检查用户是否有权限使用星夜创作引擎
     */
    private function checkStarryNightPermission(string $engineVersion = 'basic'): bool
    {
        $userId = $this->checkAuth();
        $permissionService = new StarryNightPermissionService();
        $permission = $permissionService->checkPermission($userId, $engineVersion);
        return $permission['has_permission'];
    }

    /**
     * 获取用户可用的星夜创作引擎版本
     */
    private function getAvailableEngineVersion(): ?string
    {
        $userId = $this->checkAuth();
        $permissionService = new StarryNightPermissionService();
        return $permissionService->getCurrentVersion($userId);
    }

    /**
     * 小说创作工具首页
     */
    public function index()
    {
        try {
            $userId = $this->checkAuth();
            $permissionService = new StarryNightPermissionService();
            
            try {
                $availableVersion = $permissionService->getCurrentVersion($userId);
            } catch (\Exception $e) {
                // 如果权限检查失败，记录错误但继续显示页面
                error_log('权限检查失败: ' . $e->getMessage());
                $availableVersion = null;
            }
            
            if (!$availableVersion) {
                $this->render('novel_tools/no_permission', [
                    'title' => '无权限访问 - 星夜阁',
                    'message' => '您当前没有权限使用星夜创作引擎，请升级会员后使用。'
                ]);
                return;
            }

            // 获取用户最近的小说（最多2部）
            $allNovels = Novel::findByUser($userId);
            $recentNovels = array_slice($allNovels, 0, 2);
            // 为每部小说获取章节数
            foreach ($recentNovels as &$novel) {
                $chapters = NovelChapter::findByNovel($novel['id']);
                $novel['chapter_count'] = count($chapters);
            }
            
            $this->render('novel_tools/index', [
                'title' => '小说创作中心 - 星夜阁',
                'available_version' => $availableVersion,
                'user_id' => $userId,
                'recent_novels' => $recentNovels
            ]);
        } catch (\Exception $e) {
            error_log('小说创作工具页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 章节分析页面
     */
    public function chapterAnalysis()
    {
        $this->checkAuth();
        $this->render('novel_tools/chapter_analysis/index', ['title' => '章节分析 - 星夜阁']);
    }

    /**
      * 执行章节分析
      */
     public function doChapterAnalysis()
     {
         $this->checkAuth();
         
         if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
             header('Location: /novel_creation/chapter_analysis');
             exit;
         }
         
         $params = [
             'chapter_content' => $_POST['chapter_content'] ?? '',
             'character_settings' => $_POST['character_settings'] ?? '',
             'plot_background' => $_POST['plot_background'] ?? '',
             'model' => $_POST['model'] ?? null
         ];
         
         $result = NovelAIService::analyzeChapter($params);
         
         $this->render('novel_tools/result', [
             'title' => '章节分析结果 - 星夜阁',
             'tool_name' => '章节分析',
             'params' => $params,
             'result' => $result,
             'back_url' => '/novel_creation/chapter_analysis'
         ]);
     }

    /**
     * 拆书分析页面
     */
    public function bookAnalysis()
    {
        $this->checkAuth();
        $this->render('novel_tools/book_analysis/index', ['title' => '拆书分析 - 星夜阁']);
    }

    /**
     * 执行拆书分析
     */
    public function doBookAnalysis()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/book_analysis');
            exit;
        }
        
        $params = [
            'reference_text' => $_POST['reference_text'] ?? ''
        ];
        
        $result = NovelAIService::analyzeWritingTechnique($params);
        
        // 保存分析结果到session供后续使用
        $_SESSION['book_analysis_result'] = $result['content'] ?? '';
        $_SESSION['reference_text'] = $params['reference_text'];
        
        $this->render('novel_tools/book_analysis/result', [
            'title' => '拆书分析结果 - 星夜阁',
            'params' => $params,
            'result' => $result
        ]);
    }

    /**
     * 仿写创作页面
     */
    public function imitationWriting()
    {
        $this->checkAuth();
        
        $analysisResult = $_SESSION['book_analysis_result'] ?? '';
        $referenceText = $_SESSION['reference_text'] ?? '';
        
        if (empty($analysisResult)) {
            header('Location: /novel_creation/book_analysis');
            exit;
        }
        
        $this->render('novel_tools/rewriting/index', [
            'title' => '仿写创作 - 星夜阁',
            'analysis_result' => $analysisResult,
            'reference_text' => $referenceText
        ]);
    }

    /**
     * 执行仿写创作
     */
    public function doImitationWriting()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/imitation_writing');
            exit;
        }
        
        $params = [
            'reference_text' => $_POST['reference_text'] ?? '',
            'analysis' => $_POST['analysis'] ?? '',
            'new_theme' => $_POST['new_theme'] ?? '',
            'requirements' => $_POST['requirements'] ?? '',
            'word_count' => (int)($_POST['word_count'] ?? 500),
            'model' => $_POST['model'] ?? null
        ];
        
        $result = NovelAIService::generateImitation($params);
        
        $this->render('novel_tools/result', [
            'title' => '仿写创作结果 - 星夜阁',
            'tool_name' => '仿写创作',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/imitation_writing'
        ]);
    }

    /**
     * 黄金开篇页面
     */
    public function openingGenerator()
    {
        $this->checkAuth();
        $this->render('novel_tools/opening_generator/index', ['title' => '黄金开篇 - 星夜阁']);
    }

    /**
     * 执行黄金开篇
     */
    public function doOpeningGenerator()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/opening_generator');
            exit;
        }
        
        $params = [
            'novel_type' => $_POST['novel_type'] ?? '',
            'core_theme' => $_POST['core_theme'] ?? '',
            'main_character' => $_POST['main_character'] ?? '',
            'opening_atmosphere' => $_POST['opening_atmosphere'] ?? '',
            'word_count' => (int)($_POST['word_count'] ?? 500)
        ];
        
        $result = NovelAIService::generateOpening($params);
        
        $this->render('novel_tools/result', [
            'title' => '黄金开篇结果 - 星夜阁',
            'tool_name' => '黄金开篇',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/opening_generator'
        ]);
    }

    /**
     * 书名生成页面
     */
    public function titleGenerator()
    {
        $this->checkAuth();
        $this->render('novel_tools/title_generator/index', ['title' => '书名生成 - 星夜阁']);
    }

    /**
     * 执行书名生成
     */
    public function doTitleGenerator()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/title_generator');
            exit;
        }
        
        $params = [
            'novel_type' => $_POST['novel_type'] ?? '',
            'core_theme' => $_POST['core_theme'] ?? '',
            'keywords' => $_POST['keywords'] ?? '',
            'count' => (int)($_POST['count'] ?? 5)
        ];
        
        $result = NovelAIService::generateTitle($params);
        
        $this->render('novel_tools/result', [
            'title' => '书名生成结果 - 星夜阁',
            'tool_name' => '书名生成',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/title_generator'
        ]);
    }

    /**
     * 简介生成页面
     */
    public function descriptionGenerator()
    {
        $this->checkAuth();
        $this->render('novel_tools/description_generator/index', ['title' => '简介生成 - 星夜阁']);
    }

    /**
     * 执行简介生成
     */
    public function doDescriptionGenerator()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/description_generator');
            exit;
        }
        
        $params = [
            'title' => $_POST['title'] ?? '',
            'novel_type' => $_POST['novel_type'] ?? '',
            'core_theme' => $_POST['core_theme'] ?? '',
            'main_character' => $_POST['main_character'] ?? '',
            'word_count' => (int)($_POST['word_count'] ?? 200)
        ];
        
        $result = NovelAIService::generateDescription($params);
        
        $this->render('novel_tools/result', [
            'title' => '简介生成结果 - 星夜阁',
            'tool_name' => '简介生成',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/description_generator'
        ]);
    }

    /**
     * 金手指生成页面
     */
    public function cheatGenerator()
    {
        $this->checkAuth();
        $this->render('novel_tools/cheat_generator/index', ['title' => '金手指生成 - 星夜阁']);
    }

    /**
     * 执行金手指生成
     */
    public function doCheatGenerator()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/cheat_generator');
            exit;
        }
        
        $params = [
            'novel_type' => $_POST['novel_type'] ?? '',
            'core_theme' => $_POST['core_theme'] ?? '',
            'main_character' => $_POST['main_character'] ?? ''
        ];
        
        $result = NovelAIService::generateCheat($params);
        
        $this->render('novel_tools/result', [
            'title' => '金手指生成结果 - 星夜阁',
            'tool_name' => '金手指生成',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/cheat_generator'
        ]);
    }

    /**
     * 名字生成页面
     */
    public function nameGenerator()
    {
        $this->checkAuth();
        $this->render('novel_tools/name_generator/index', ['title' => '名字生成 - 星夜阁']);
    }

    /**
     * 执行名字生成
     */
    public function doNameGenerator()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/name_generator');
            exit;
        }
        
        $params = [
            'name_type' => $_POST['name_type'] ?? 'character',
            'genre' => $_POST['genre'] ?? '',
            'style' => $_POST['style'] ?? '',
            'count' => (int)($_POST['count'] ?? 10)
        ];
        
        $result = NovelAIService::generateName($params);
        
        $this->render('novel_tools/result', [
            'title' => '名字生成结果 - 星夜阁',
            'tool_name' => '名字生成',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/name_generator'
        ]);
    }

    /**
     * 封面描述页面
     */
    public function coverGenerator()
    {
        $this->checkAuth();
        if (!$this->checkStarryNightPermission('basic')) {
            $this->render('novel_tools/no_permission', [
                'title' => '无权限访问 - 星夜阁',
                'message' => '您当前没有权限使用星夜创作引擎，请升级会员后使用。',
            ]);
            return;
        }
        $this->render('novel_tools/cover_generator/index', ['title' => '封面描述 - 星夜阁']);
    }

    /**
     * 执行封面描述
     */
    public function doCoverGenerator()
    {
        $this->checkAuth();
        if (!$this->checkStarryNightPermission('basic')) {
            $this->render('novel_tools/no_permission', [
                'title' => '无权限访问 - 星夜阁',
                'message' => '您当前没有权限使用星夜创作引擎，请升级会员后使用。',
            ]);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/cover_generator');
            exit;
        }
        
        $params = [
            'title' => $_POST['title'] ?? '',
            'novel_type' => $_POST['novel_type'] ?? '',
            'core_theme' => $_POST['core_theme'] ?? '',
            'key_elements' => $_POST['key_elements'] ?? ''
        ];
        
        $result = NovelAIService::generateCoverDescription($params);
        
        $this->render('novel_tools/result', [
            'title' => '封面描述结果 - 星夜阁',
            'tool_name' => '封面描述',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/cover_generator'
        ]);
    }

    /**
     * 短篇创作页面
     */
    public function shortStory()
    {
        $this->checkAuth();
        $this->render('novel_tools/short_story/index', ['title' => '短篇创作 - 星夜阁']);
    }

    /**
     * 执行短篇创作
     */
    public function doShortStory()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/short_story');
            exit;
        }
        
        $params = [
            'genre' => $_POST['genre'] ?? '',
            'theme' => $_POST['theme'] ?? '',
            'main_character' => $_POST['main_character'] ?? '',
            'plot' => $_POST['plot'] ?? '',
            'word_count' => (int)($_POST['word_count'] ?? 2000)
        ];
        
        $result = NovelAIService::writeShortStory($params);
        
        $this->render('novel_tools/result', [
            'title' => '短篇创作结果 - 星夜阁',
            'tool_name' => '短篇创作',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/short_story'
        ]);
    }

    /**
     * 短剧剧本页面
     */
    public function shortDrama()
    {
        $this->checkAuth();
        if (!$this->checkStarryNightPermission('basic')) {
            $this->render('novel_tools/no_permission', [
                'title' => '无权限访问 - 星夜阁',
                'message' => '您当前没有权限使用星夜创作引擎，请升级会员后使用。',
            ]);
            return;
        }
        $this->render('novel_tools/short_drama/index', ['title' => '短剧剧本 - 星夜阁']);
    }

    /**
     * 执行短剧剧本
     */
    public function doShortDrama()
    {
        $this->checkAuth();
        if (!$this->checkStarryNightPermission('basic')) {
            $this->render('novel_tools/no_permission', [
                'title' => '无权限访问 - 星夜阁',
                'message' => '您当前没有权限使用星夜创作引擎，请升级会员后使用。',
            ]);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/short_drama');
            exit;
        }
        
        $params = [
            'title' => $_POST['title'] ?? '',
            'genre' => $_POST['genre'] ?? '',
            'main_character' => $_POST['main_character'] ?? '',
            'plot' => $_POST['plot'] ?? '',
            'episode_count' => (int)($_POST['episode_count'] ?? 1)
        ];
        
        $result = NovelAIService::writeShortDrama($params);
        
        $this->render('novel_tools/result', [
            'title' => '短剧剧本结果 - 星夜阁',
            'tool_name' => '短剧剧本',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/short_drama'
        ]);
    }

    // ==================== 智能编辑器功能 ====================

    /**
     * 智能编辑器页面
     */
    public function editor()
    {
        $this->checkAuth();
        
        $novelId = (int)($_GET['novel_id'] ?? 0);
        $chapterId = (int)($_GET['chapter_id'] ?? 0);
        
        $novels = Novel::findByUser($this->checkAuth());
        $currentNovel = null;
        $currentChapter = null;
        $chapters = [];
        
        if ($novelId > 0) {
            $currentNovel = Novel::find($novelId);
            if ($currentNovel) {
                $chapters = NovelChapter::findByNovel($novelId);
            }
        }
        
        if ($chapterId > 0) {
            $currentChapter = NovelChapter::find($chapterId);
            if ($currentChapter && !$novelId) {
                $novelId = $currentChapter['novel_id'];
                $currentNovel = Novel::find($novelId);
                $chapters = NovelChapter::findByNovel($novelId);
            }
        }
        
        $this->render('novel/project/editor', [
            'title' => '智能编辑器 - 星夜阁',
            'novels' => $novels,
            'current_novel' => $currentNovel,
            'chapters' => $chapters,
            'current_chapter' => $currentChapter,
            'novel_id' => $novelId,
            'chapter_id' => $chapterId
        ]);
    }

    /**
     * 获取章节版本历史
     */
    public function getChapterVersions()
    {
        $this->checkAuth();
        
        $chapterId = (int)($_GET['chapter_id'] ?? 0);
        if ($chapterId <= 0) {
            echo json_encode(['success' => false, 'error' => '无效的章节ID']);
            exit;
        }
        
        $versions = NovelChapter::getVersions($chapterId);
        echo json_encode(['success' => true, 'versions' => $versions]);
    }

    /**
     * 恢复章节版本
     */
    public function restoreVersion()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $versionId = (int)($_POST['version_id'] ?? 0);
        $chapterId = (int)($_POST['chapter_id'] ?? 0);
        
        if ($versionId <= 0 || $chapterId <= 0) {
            echo json_encode(['success' => false, 'error' => '无效的参数']);
            exit;
        }
        
        $versions = NovelChapter::getVersions($chapterId);
        $targetVersion = null;
        foreach ($versions as $v) {
            if ($v['id'] == $versionId) {
                $targetVersion = $v;
                break;
            }
        }
        
        if (!$targetVersion) {
            echo json_encode(['success' => false, 'error' => '版本不存在']);
            exit;
        }
        
        // 恢复内容
        NovelChapter::update($chapterId, [
            'content' => $targetVersion['content'],
            'word_count' => $targetVersion['word_count']
        ]);
        
        echo json_encode(['success' => true, 'message' => '版本已恢复']);
    }

    /**
     * AI续写
     */
    public function aiContinue()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $params = [
            'context' => $_POST['context'] ?? '',
            'characters' => $_POST['characters'] ?? '',
            'plot_requirements' => $_POST['plot_requirements'] ?? '',
            'style' => $_POST['style'] ?? '',
            'word_count' => (int)($_POST['word_count'] ?? 500)
        ];
        
        $result = NovelAIService::continueWriting($params);
        echo json_encode($result);
    }

    /**
     * AI改写
     */
    public function aiRewrite()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $params = [
            'content' => $_POST['content'] ?? '',
            'requirements' => $_POST['requirements'] ?? ''
        ];
        
        $result = NovelAIService::rewrite($params);
        echo json_encode($result);
    }

    /**
     * AI扩写
     */
    public function aiExpand()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $params = [
            'content' => $_POST['content'] ?? '',
            'target_words' => (int)($_POST['target_words'] ?? 1000),
            'direction' => $_POST['direction'] ?? ''
        ];
        
        $result = NovelAIService::expand($params);
        echo json_encode($result);
    }

    /**
     * AI润色
     */
    public function aiPolish()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $params = [
            'content' => $_POST['content'] ?? '',
            'style' => $_POST['style'] ?? ''
        ];
        
        $result = NovelAIService::polish($params);
        echo json_encode($result);
    }

    // ==================== 大纲生成系统 ====================

    /**
     * 大纲生成页面
     */
    public function outlineGenerator()
    {
        $this->checkAuth();
        
        $novelId = (int)($_GET['novel_id'] ?? 0);
        $outlineType = $_GET['outline_type'] ?? 'chapter';
        
        $novels = Novel::findByUser($this->checkAuth());
        $outlines = [];
        
        if ($novelId > 0) {
            $outlines = NovelOutline::findByNovel($novelId, $outlineType);
        }
        
        $this->render('novel_tools/outline/index', [
            'title' => '大纲生成 - 星夜阁',
            'novels' => $novels,
            'novel_id' => $novelId,
            'outlines' => $outlines,
            'outline_type' => $outlineType
        ]);
    }

    /**
     * 执行大纲生成
     */
    public function doOutlineGenerator()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/outline_generator');
            exit;
        }
        
        $params = [
            'genre' => $_POST['genre'] ?? '',
            'type' => $_POST['type'] ?? '',
            'theme' => $_POST['theme'] ?? '',
            'target_words' => (int)($_POST['target_words'] ?? 0),
            'conflict' => $_POST['conflict'] ?? '',
            'outline_level' => $_POST['outline_level'] ?? 'detailed' // chapter/plot/detail
        ];
        
        $result = NovelAIService::generateOutline($params);
        
        $this->render('novel_tools/outline/result', [
            'title' => '大纲生成结果 - 星夜阁',
            'tool_name' => '大纲生成',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/outline_generator'
        ]);
    }

    /**
     * 保存大纲
     */
    public function saveOutline()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $novelId = (int)($_POST['novel_id'] ?? 0);
        $outlineType = $_POST['outline_type'] ?? 'chapter';
        $outlineData = $_POST['outline_data'] ?? '';
        
        if ($novelId <= 0) {
            echo json_encode(['success' => false, 'error' => '请先选择或创建小说']);
            exit;
        }
        
        // 解析JSON大纲数据
        $outlines = json_decode($outlineData, true);
        if (!$outlines) {
            echo json_encode(['success' => false, 'error' => '无效的大纲数据']);
            exit;
        }
        
        $levelMap = [
            'chapter' => 1,
            'plot' => 2,
            'detail' => 3
        ];
        $level = $levelMap[$outlineType] ?? 1;
        
        foreach ($outlines as $index => $item) {
            NovelOutline::create([
                'novel_id' => $novelId,
                'outline_type' => $outlineType,
                'title' => $item['title'] ?? '',
                'content' => $item['content'] ?? $item['description'] ?? '',
                'level' => $level,
                'sort_order' => $index
            ]);
        }
        
        echo json_encode(['success' => true, 'message' => '大纲已保存']);
    }

    /**
     * 删除大纲
     */
    public function deleteOutline()
    {
        $this->checkAuth();
        
        $outlineId = (int)($_POST['outline_id'] ?? 0);
        
        if ($outlineId > 0) {
            NovelOutline::delete($outlineId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => '无效的大纲ID']);
        }
    }

    // ==================== 角色管理系统 ====================

    /**
     * 角色管理页面
     */
    public function characterManager()
    {
        $userId = $this->checkAuth();

        $novelId = (int)($_GET['novel_id'] ?? 0);
        
        $novels = Novel::findByUser($userId);
        $characters = [];
        $relationships = [];
        
        $outlines = [];
        if ($novelId > 0) {
            $characters = NovelCharacter::findByNovel($novelId);
            $relationships = NovelCharacter::getRelationships($novelId);
            // 获取小说的大纲列表
            $outlines = NovelOutline::findByNovel($novelId);
        }
        
        // 获取可用的AI模型列表（默认使用站内模型列表）
        // - 角色生成属于“文本”能力，优先从 ai_models 表按 type=text 读取
        // - 若 ai_models 表不存在（未跑迁移 029_ai_models.sql），回退到启用渠道的 models_text 汇总，并做文本模型过滤
        $availableModels = \app\models\AIModel::enabledModelIdsByType('text');
    
        if (empty($availableModels)) {
            $availableModels = [];
    
            // 简易分类过滤：排除明显的非文本模型
            $isTextModel = static function (string $modelId): bool {
                $id = strtolower(trim($modelId));
                if ($id === '') return false;
                if (str_contains($id, 'embedding')) return false;
                if (str_contains($id, 'image') || str_contains($id, 'dall-e') || str_contains($id, 'sd') || str_contains($id, 'flux')) return false;
                if (str_contains($id, 'video') || str_contains($id, 'vision')) return false;
                return true;
            };
    
            $channels = \app\models\AIChannel::all();
            foreach ($channels as $channel) {
                if (($channel['status'] ?? '') === 'enabled') {
                    $modelsText = (string)($channel['models_text'] ?? '');
                    if (trim($modelsText) === '') {
                        continue;
                    }
                    $models = array_filter(array_map('trim', preg_split('/\R/u', $modelsText)));
                    foreach ($models as $model) {
                        if ($isTextModel($model) && !in_array($model, $availableModels, true)) {
                            $availableModels[] = $model;
                        }
                    }
                }
            }
    
            // 如果仍未找到模型，添加一些默认文本模型
            if (empty($availableModels)) {
                $availableModels = ['gpt-3.5-turbo', 'gpt-4', 'gpt-4o', 'gpt-4o-mini'];
            }
        }
    
        // 读取用户在「API设置」中保存的“启用本站模型”偏好，作为默认勾选状态
        $enableSiteModel = true;
        try {
            $pdo = \app\services\Database::pdo();
            $prefix = \app\services\Database::prefix();
            $stmt = $pdo->prepare("SELECT value FROM `{$prefix}user_settings` WHERE user_id = :user_id AND setting_key = 'enable_site_model'");
            $stmt->execute([':user_id' => $userId]);
            $setting = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($setting) {
                $enableSiteModel = (int)$setting['value'] === 1;
            }
        } catch (\Throwable $e) {
            // user_settings 表不存在或查询失败时，保持默认启用本站模型
        }

        // 如果用户关闭了“启用本站模型”，则尝试根据其自定义 Base URL 自动识别可用模型列表
        if (!$enableSiteModel) {
            try {
                $customModels = UserCustomModel::getByUserId($userId);
                if (!empty($customModels)) {
                    $first = $customModels[0];
                    $baseUrl = trim((string)($first['base_url'] ?? ''));
                    $apiKey = trim((string)($first['api_key'] ?? ''));
                    if ($baseUrl !== '' && $apiKey !== '') {
                        $detectedModels = $this->detectModelsFromCustomApi($baseUrl, $apiKey);
                        if (!empty($detectedModels)) {
                            $availableModels = $detectedModels;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // 自动检测失败时，继续使用站内模型列表，避免页面 500
                error_log('NovelCreationController::characterManager detectModelsFromCustomApi error: ' . $e->getMessage());
            }
        }

        sort($availableModels);
        
        $this->render('novel_tools/characters/manager', [
            'title' => '通用功能 - 角色库',
            'currentPage' => 'general_features', // 使用通用功能菜单，而不是小说创作菜单
            'novels' => $novels,
            'novel_id' => $novelId,
            'characters' => $characters,
            'relationships' => $relationships,
            'outlines' => $outlines,
            'available_models' => $availableModels,
            'enableSiteModel' => $enableSiteModel
        ]);
    }

    /**
     * 角色生成页面
     */
    public function characterGenerator()
    {
        $this->checkAuth();
        
        $novelId = (int)($_GET['novel_id'] ?? 0);
        $outlines = [];
        if ($novelId > 0) {
            try {
                $outlines = \app\models\NovelOutline::findByNovel($novelId);
            } catch (\Throwable $e) {
                $outlines = [];
            }
        }

        // 获取可用的AI模型列表（文本模型）
        $availableModels = \app\models\AIModel::enabledModelIdsByType('text');
        if (empty($availableModels)) {
            // 回退：从启用渠道的 models_text 汇总，并做文本模型过滤
            $availableModels = [];
            $isTextModel = static function (string $modelId): bool {
                $id = strtolower(trim($modelId));
                if ($id === '') return false;
                if (str_contains($id, 'embedding')) return false;
                if (str_contains($id, 'image') || str_contains($id, 'dall-e') || str_contains($id, 'sd') || str_contains($id, 'flux')) return false;
                if (str_contains($id, 'video') || str_contains($id, 'vision')) return false;
                return true;
            };

            $channels = \app\models\AIChannel::all();
            foreach ($channels as $channel) {
                if (($channel['status'] ?? '') !== 'enabled') {
                    continue;
                }
                $modelsText = (string)($channel['models_text'] ?? '');
                if (trim($modelsText) === '') {
                    continue;
                }
                $models = array_filter(array_map('trim', preg_split('/\R/u', $modelsText)));
                foreach ($models as $model) {
                    if ($isTextModel($model) && !in_array($model, $availableModels, true)) {
                        $availableModels[] = $model;
                    }
                }
            }

            if (empty($availableModels)) {
                $availableModels = ['gpt-4o-mini', 'gpt-4o', 'gpt-4', 'gpt-3.5-turbo'];
            }
        }
        sort($availableModels);
        
        $this->render('novel_tools/characters/generator', [
            'title' => 'AI角色生成 - 星夜阁',
            'novel_id' => $novelId,
            'available_models' => $availableModels,
            'outlines' => $outlines,
            'noLayout' => true
        ]);
    }

    /**
     * 执行角色生成
     */
    public function doCharacterGenerator()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/character_generator');
            exit;
        }
        
        $params = [
            'role_type' => $_POST['role_type'] ?? 'other',
            'story_background' => $_POST['story_background'] ?? '',
            'personality_hints' => $_POST['personality_hints'] ?? '',
            'story_function' => $_POST['story_function'] ?? '',
            'model' => $_POST['model'] ?? null,
        ];
        
        $result = NovelAIService::generateCharacter($params);

        // 如果是 AJAX 请求，返回 JSON，供前端在同一页面做流式展示
        $isAjax = (
            (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (!empty($_POST['ajax']) && (string)$_POST['ajax'] === '1')
        );

        if ($isAjax) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=UTF-8');
            }

            echo json_encode([
                'success' => !empty($result['success']),
                'params' => $params,
                'result' => $result,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        $this->render('novel_tools/characters/result', [
            'title' => '角色生成结果 - 星夜阁',
            'tool_name' => 'AI角色生成',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/character_generator'
        ]);
    }

    /**
     * 角色生成（流式输出，Token 级实时返回）
     * 支持单角色和批量生成模式，支持大纲联动
     */
    public function streamCharacterGenerator()
    {
        $this->checkAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if (!headers_sent()) {
                header('HTTP/1.1 405 Method Not Allowed');
                header('Content-Type: text/plain; charset=UTF-8');
            }
            echo 'Method Not Allowed';
            exit;
        }

        // 准备参数
        $mode = $_POST['mode'] ?? 'single';
        $roleType = $_POST['role_type'] ?? 'other';
        $storyBackground = $_POST['story_background'] ?? '';
        $personalityHints = $_POST['personality_hints'] ?? '';
        $storyFunction = $_POST['story_function'] ?? '';
        $model = $_POST['model'] ?? null;
        $outlineId = !empty($_POST['outline_id']) ? (int)$_POST['outline_id'] : null;
        $batchCount = ($mode === 'batch') ? (int)($_POST['batch_count'] ?? 3) : 1;
        $batchStrategy = $_POST['batch_strategy'] ?? 'diverse';

        // 大纲联动：如果选择了大纲，从大纲中提取角色需求
        $outlineContent = '';
        if ($outlineId > 0) {
            try {
                $outline = \app\models\NovelOutline::find($outlineId);
                if ($outline) {
                    $outlineContent = is_array($outline['content']) 
                        ? json_encode($outline['content'], JSON_UNESCAPED_UNICODE) 
                        : ($outline['content'] ?? '');
                    
                    // 将大纲内容合并到故事背景
                    if ($outlineContent) {
                        $storyBackground = trim($storyBackground);
                        $outlineTitle = $outline['title'] ?? '大纲';
                        $storyBackground = $storyBackground 
                            ? "{$storyBackground}\n\n【关联大纲：{$outlineTitle}】\n{$outlineContent}"
                            : "【关联大纲：{$outlineTitle}】\n{$outlineContent}";
                    }
                }
            } catch (\Throwable $e) {
                error_log('获取大纲失败: ' . $e->getMessage());
            }
        }

        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-cache');
            header('X-Accel-Buffering: no');
        }

        // 关闭输出缓冲，尽量做到实时
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();

        // 批量生成模式
        if ($mode === 'batch' && $batchCount > 1) {
            $this->streamBatchCharacterGeneration(
                $batchCount,
                $batchStrategy,
                $roleType,
                $storyBackground,
                $personalityHints,
                $storyFunction,
                $model,
                $outlineContent
            );
        } else {
            // 单角色生成模式
            $this->streamSingleCharacterGeneration(
                $roleType,
                $storyBackground,
                $personalityHints,
                $storyFunction,
                $model
            );
        }

        exit;
    }

    /**
     * 流式输出单个角色生成
     */
    private function streamSingleCharacterGeneration(
        string $roleType,
        string $storyBackground,
        string $personalityHints,
        string $storyFunction,
        ?string $model
    ): void {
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

        $fullText = '';

        $result = \app\services\NovelAIService::streamText(
            [
                'prompt' => $prompt,
                'model' => $model,
            ],
            null,
            function (string $delta) use (&$fullText) {
                $fullText .= $delta;
                echo $delta;
                if (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                } else {
                    @flush();
                }
            }
        );

        if (empty($result['success'])) {
            $errorMsg = $result['error'] ?? '生成失败';
            echo "\n\n[ERROR] {$errorMsg}";
            flush();
        }
    }

    /**
     * 流式输出批量角色生成
     */
    private function streamBatchCharacterGeneration(
        int $batchCount,
        string $batchStrategy,
        string $baseRoleType,
        string $storyBackground,
        string $personalityHints,
        string $storyFunction,
        ?string $model,
        string $outlineContent
    ): void {
        // 从大纲中提取角色需求（如果提供了大纲）
        $characterRequirements = $this->extractCharacterRequirementsFromOutline(
            $outlineContent,
            $batchCount,
            $batchStrategy
        );

        // 如果没有从大纲提取到需求，根据策略生成角色类型分布
        if (empty($characterRequirements)) {
            $characterRequirements = $this->generateCharacterRequirements(
                $batchCount,
                $batchStrategy,
                $baseRoleType
            );
        }

        $roleTypeMap = [
            'protagonist' => '主角',
            'supporting' => '配角',
            'antagonist' => '反派',
            'other' => '其他'
        ];

        $generatedCount = 0;
        foreach ($characterRequirements as $index => $req) {
            $generatedCount++;
            $roleType = $req['role_type'] ?? $baseRoleType;
            $roleTypeName = $roleTypeMap[$roleType] ?? '其他';
            $customHints = $req['personality_hints'] ?? $personalityHints;
            $customFunction = $req['story_function'] ?? $storyFunction;

            // 输出分隔标记
            echo "\n\n=== 角色 #{$generatedCount}/{$batchCount} ({$roleTypeName}) ===\n\n";

            $prompt = "你是一位角色设计专家。请根据以下要求创建角色：\n";
            $prompt .= "【角色类型】：{$roleTypeName}\n";
            if ($storyBackground) $prompt .= "【故事背景】：{$storyBackground}\n";
            if ($customHints) $prompt .= "【性格特点】：{$customHints}\n";
            if ($customFunction) $prompt .= "【故事作用】：{$customFunction}\n";
            
            // 批量生成时的特殊要求
            if ($batchStrategy === 'diverse') {
                $prompt .= "\n【重要提示】：这是批量生成的第{$generatedCount}个角色，请确保与之前生成的角色在性格、背景、能力等方面有明显差异，避免同质化。\n";
            }
            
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

            flush();

            $fullText = '';
            $result = \app\services\NovelAIService::streamText(
                [
                    'prompt' => $prompt,
                    'model' => $model,
                ],
                null,
                function (string $delta) use (&$fullText) {
                    $fullText .= $delta;
                    echo $delta;
                    if (function_exists('fastcgi_finish_request')) {
                        @fastcgi_finish_request();
                    } else {
                        @flush();
                    }
                }
            );

            if (empty($result['success'])) {
                $errorMsg = $result['error'] ?? '生成失败';
                echo "\n[ERROR] {$errorMsg}";
                flush();
            }

            // 批量生成时，每个角色之间稍作延迟，避免API限流
            if ($generatedCount < $batchCount) {
                usleep(500000); // 0.5秒延迟
            }
        }
    }

    /**
     * 从大纲中提取角色需求
     */
    private function extractCharacterRequirementsFromOutline(
        string $outlineContent,
        int $targetCount,
        string $strategy
    ): array {
        if (empty($outlineContent)) {
            return [];
        }

        // 使用AI分析大纲，提取角色需求
        $analysisPrompt = "你是一位小说策划专家。请分析以下大纲内容，提取出需要创建的主要角色信息。\n\n";
        $analysisPrompt .= "【大纲内容】：\n{$outlineContent}\n\n";
        $analysisPrompt .= "请提取出至少{$targetCount}个主要角色，每个角色包含：\n";
        $analysisPrompt .= "1. 角色类型（主角/配角/反派/其他）\n";
        $analysisPrompt .= "2. 性格特点提示（可选）\n";
        $analysisPrompt .= "3. 故事作用（可选）\n\n";
        $analysisPrompt .= "请以JSON数组格式返回，格式如下：\n";
        $analysisPrompt .= '[{"role_type": "protagonist", "personality_hints": "...", "story_function": "..."}, ...]';

        $result = \app\services\NovelAIService::callAI($analysisPrompt, null);
        
        if (!empty($result['success']) && !empty($result['content'])) {
            $json = json_decode($result['content'], true);
            if (is_array($json) && count($json) > 0) {
                // 限制数量
                return array_slice($json, 0, $targetCount);
            }
        }

        // 如果AI分析失败，使用简单的关键词提取
        return $this->simpleExtractCharacterRequirements($outlineContent, $targetCount);
    }

    /**
     * 简单关键词提取角色需求（备用方案）
     */
    private function simpleExtractCharacterRequirements(string $content, int $targetCount): array
    {
        $requirements = [];
        $lines = explode("\n", $content);
        
        $protagonistKeywords = ['主角', '主人公', '男主', '女主', '英雄'];
        $antagonistKeywords = ['反派', '敌人', '对手', '恶人', '反派角色'];
        $supportingKeywords = ['配角', '伙伴', '朋友', '助手', '队友'];

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || mb_strlen($line) > 200) {
                continue;
            }

            $roleType = 'other';
            foreach ($protagonistKeywords as $kw) {
                if (mb_strpos($line, $kw) !== false) {
                    $roleType = 'protagonist';
                    break;
                }
            }
            if ($roleType === 'other') {
                foreach ($antagonistKeywords as $kw) {
                    if (mb_strpos($line, $kw) !== false) {
                        $roleType = 'antagonist';
                        break;
                    }
                }
            }
            if ($roleType === 'other') {
                foreach ($supportingKeywords as $kw) {
                    if (mb_strpos($line, $kw) !== false) {
                        $roleType = 'supporting';
                        break;
                    }
                }
            }

            if ($roleType !== 'other' || count($requirements) < $targetCount) {
                $requirements[] = [
                    'role_type' => $roleType,
                    'personality_hints' => '',
                    'story_function' => mb_substr($line, 0, 100)
                ];
            }

            if (count($requirements) >= $targetCount) {
                break;
            }
        }

        // 如果提取不足，补充默认角色
        while (count($requirements) < $targetCount) {
            $roleTypes = ['protagonist', 'supporting', 'antagonist', 'other'];
            $requirements[] = [
                'role_type' => $roleTypes[count($requirements) % count($roleTypes)],
                'personality_hints' => '',
                'story_function' => ''
            ];
        }

        return array_slice($requirements, 0, $targetCount);
    }

    /**
     * 根据策略生成角色需求分布
     */
    private function generateCharacterRequirements(
        int $count,
        string $strategy,
        string $baseRoleType
    ): array {
        $requirements = [];

        if ($strategy === 'diverse') {
            // 多样化策略：确保角色类型分布均匀
            $roleTypes = ['protagonist', 'supporting', 'antagonist', 'other'];
            for ($i = 0; $i < $count; $i++) {
                $requirements[] = [
                    'role_type' => $roleTypes[$i % count($roleTypes)],
                    'personality_hints' => '',
                    'story_function' => ''
                ];
            }
        } else {
            // 其他策略：基于基础角色类型
            for ($i = 0; $i < $count; $i++) {
                $requirements[] = [
                    'role_type' => $baseRoleType,
                    'personality_hints' => '',
                    'story_function' => ''
                ];
            }
        }

        return $requirements;
    }

    /**
     * AI生成角色（从角色管理页面调用）
     */
    public function doAiCharacterGenerate()
    {
        try {
            $userId = $this->checkAuth();
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => '请求方法错误']);
                exit;
            }
            
            $novelId = (int)($_POST['novel_id'] ?? 0);

            // 1）前端如果显式传了 enable_site_model，就以表单为准；
            // 2）否则回退到用户在「API 设置」中保存的偏好（与 characterManager 页保持一致）
            if (array_key_exists('enable_site_model', $_POST)) {
                $enableSiteModel = !empty($_POST['enable_site_model']);
            } else {
                $enableSiteModel = true;
                try {
                    $pdo = \app\services\Database::pdo();
                    $prefix = \app\services\Database::prefix();
                    $stmt = $pdo->prepare("SELECT value FROM `{$prefix}user_settings` WHERE user_id = :user_id AND setting_key = 'enable_site_model'");
                    $stmt->execute([':user_id' => $userId]);
                    $setting = $stmt->fetch(\PDO::FETCH_ASSOC);
                    if ($setting) {
                        $enableSiteModel = (int)$setting['value'] === 1;
                    }
                } catch (\Throwable $e) {
                    // user_settings 表不存在或查询失败时，保持默认启用本站模型
                }
            }
            
            $params = [
                'role_type' => $_POST['role_type'] ?? 'other',
                'story_background' => $_POST['story_background'] ?? '',
                'personality_hints' => $_POST['personality_hints'] ?? '',
                'story_function' => $_POST['story_function'] ?? ''
            ];
            
            // 如果用户在页面上选择了具体模型（无论是否启用本站模型），都优先使用该模型
            if (!empty($_POST['model'])) {
                $params['model'] = $_POST['model'];
            }

            // 默认不使用用户自定义通道（走本站模型）
            $userCustomChannelId = null;

            // 当“启用本站模型”关闭时，尝试走用户自定义API通道
            if (!$enableSiteModel) {
                $customModels = UserCustomModel::getByUserId($userId);
                if (empty($customModels)) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'error' => '尚未配置自定义API通道，请在用户中心的“API设置”中添加后再试。'
                    ]);
                    exit;
                }
                // 目前简单选用用户的第一个自定义通道
                $first = $customModels[0];
                $userCustomChannelId = (int)($first['channel_id'] ?? 0);
                if ($userCustomChannelId <= 0) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'error' => '自定义API通道配置异常，请检查后重试。'
                    ]);
                    exit;
                }
            }

            $generateImagePrompt = !empty($_POST['generate_image_prompt']);
            
            // 生成角色（根据 enableSiteModel / userCustomChannelId 决定走本站模型还是用户自定义API）
            $result = NovelAIService::generateCharacter($params, null, $userCustomChannelId);
            
            header('Content-Type: application/json');
            
            if (!$result['success']) {
                echo json_encode(['success' => false, 'error' => $result['error'] ?? '生成失败']);
                exit;
            }
            
            // 解析角色数据
            $characterData = $result['character'] ?? null;
            if (!$characterData && $result['content']) {
                // 尝试从内容中提取JSON
                $json = json_decode($result['content'], true);
                if ($json) {
                    $characterData = $json;
                } else {
                    // 如果不是JSON，尝试解析文本格式
                    $characterData = $this->parseCharacterText($result['content']);
                }
            }
            
            $imagePrompt = null;
            if ($generateImagePrompt && $characterData) {
                // 生成图片提示词
                $imageResult = NovelAIService::generateCharacterImagePrompt([
                    'character_data' => $characterData,
                    'style' => 'anime'
                ]);
                if ($imageResult['success']) {
                    $imagePrompt = $imageResult['image_prompt'] ?? null;
                }
            }
            
            // 格式化角色数据
            $formattedData = [
                'name' => $characterData['name'] ?? $characterData['姓名'] ?? '',
                'role_type' => $params['role_type'],
                'age' => $characterData['age'] ?? $characterData['年龄'] ?? null,
                'gender' => $this->normalizeGender($characterData['gender'] ?? $characterData['性别'] ?? 'unknown'),
                'appearance' => $characterData['appearance'] ?? $characterData['外貌描写'] ?? $characterData['外貌'] ?? '',
                'personality' => $characterData['personality'] ?? $characterData['性格特征'] ?? $characterData['性格'] ?? '',
                'background' => $characterData['background'] ?? $characterData['背景故事'] ?? $characterData['背景'] ?? '',
                'abilities' => $characterData['abilities'] ?? $characterData['能力特长'] ?? $characterData['能力'] ?? '',
                'motivation' => $characterData['motivation'] ?? $characterData['人物动机'] ?? $characterData['动机'] ?? ''
            ];
            
            echo json_encode([
                'success' => true,
                'character_data' => $formattedData,
                'image_prompt' => $imagePrompt,
                'novel_id' => $novelId
            ]);
            exit;
        } catch (\Throwable $e) {
            // 防止异常被全局错误处理器渲染为 HTML 页面，统一以 JSON 返回
            error_log('AI角色生成失败: ' . $e->getMessage());
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            echo json_encode([
                'success' => false,
                'error' => '生成失败：' . $e->getMessage(),
            ]);
            exit;
        }
    }
    
    /**
     * 解析文本格式的角色数据
     */
    private function parseCharacterText(string $text): array
    {
        $data = [];
        
        // 提取姓名
        if (preg_match('/姓名[：:]\s*([^\n]+)/u', $text, $matches)) {
            $data['name'] = trim($matches[1]);
        }
        // 提取年龄
        if (preg_match('/年龄[：:]\s*(\d+)/u', $text, $matches)) {
            $data['age'] = (int)$matches[1];
        }
        
        // 提取性别
        if (preg_match('/性别[：:]\s*([^\n]+)/u', $text, $matches)) {
            $gender = trim($matches[1]);
            $data['gender'] = $this->normalizeGender($gender);
        }
        
        // 提取外貌描写
        if (preg_match('/外貌[^：:]*[：:]\s*([^\n]+(?:\n(?!\d+\.|【)[^\n]+)*)/u', $text, $matches)) {
            $data['appearance'] = trim($matches[1]);
        }
        
        // 提取性格特征
        if (preg_match('/性格[^：:]*[：:]\s*([^\n]+(?:\n(?!\d+\.|【)[^\n]+)*)/u', $text, $matches)) {
            $data['personality'] = trim($matches[1]);
        }
        
        // 提取背景故事
        if (preg_match('/背景[^：:]*[：:]\s*([^\n]+(?:\n(?!\d+\.|【)[^\n]+)*)/u', $text, $matches)) {
            $data['background'] = trim($matches[1]);
        }
        
        // 提取能力特长
        if (preg_match('/能力[^：:]*[：:]\s*([^\n]+(?:\n(?!\d+\.|【)[^\n]+)*)/u', $text, $matches)) {
            $data['abilities'] = trim($matches[1]);
        }
        
        // 提取人物动机
        if (preg_match('/动机[^：:]*[：:]\s*([^\n]+(?:\n(?!\d+\.|【)[^\n]+)*)/u', $text, $matches)) {
            $data['motivation'] = trim($matches[1]);
        }
        
        return $data;
    }

    /**
     * 根据用户自定义 Base URL + API Key 调用 /v1/models 自动识别可用模型ID列表
     *
     * @param string $baseUrl
     * @param string $apiKey
     * @return array<int, string>
     */
    private function detectModelsFromCustomApi(string $baseUrl, string $apiKey): array
    {
        $baseUrl = trim($baseUrl);
        $apiKey = trim($apiKey);

        if ($baseUrl === '' || $apiKey === '') {
            return [];
        }

        return \app\services\Ai\AiModelApiClient::listModels($baseUrl, $apiKey, null);
    }
    
    /**
     * 标准化性别字段
     */
    private function normalizeGender(string $gender): string
    {
        $gender = trim($gender);
        if (preg_match('/男|male|m/i', $gender)) {
            return 'male';
        } elseif (preg_match('/女|female|f/i', $gender)) {
            return 'female';
        }
        return 'unknown';
    }

    /**
     * 保存角色
     */
    public function saveCharacter()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $novelId = (int)($_POST['novel_id'] ?? 0);
        $characterData = $_POST['character_data'] ?? '';
        $characterId = (int)($_POST['character_id'] ?? 0);
        
        if ($novelId <= 0) {
            echo json_encode(['success' => false, 'error' => '请先选择或创建小说']);
            exit;
        }
        
        $data = json_decode($characterData, true);
        if (!$data) {
            echo json_encode(['success' => false, 'error' => '无效的角色数据']);
            exit;
        }
        
        $data['novel_id'] = $novelId;
        
        if ($characterId > 0) {
            NovelCharacter::update($characterId, $data);
            echo json_encode(['success' => true, 'message' => '角色已更新', 'character_id' => $characterId]);
        } else {
            $newId = NovelCharacter::create($data);
            echo json_encode(['success' => true, 'message' => '角色已创建', 'character_id' => $newId]);
        }
    }

    /**
     * 删除角色
     */
    public function deleteCharacter()
    {
        $this->checkAuth();
        
        $characterId = (int)($_POST['character_id'] ?? 0);
        
        if ($characterId > 0) {
            NovelCharacter::delete($characterId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => '无效的角色ID']);
        }
    }

    /**
     * 角色一致性检查页面
     */
    public function characterConsistencyCheck()
    {
        $this->checkAuth();
        
        $novelId = (int)($_GET['novel_id'] ?? 0);
        $chapterId = (int)($_GET['chapter_id'] ?? 0);
        
        $novels = Novel::findByUser($this->checkAuth());
        $characters = [];
        $chapters = [];
        
        if ($novelId > 0) {
            $characters = NovelCharacter::findByNovel($novelId);
            $chapters = NovelChapter::findByNovel($novelId);
        }
        
        $currentChapter = null;
        if ($chapterId > 0) {
            $currentChapter = NovelChapter::find($chapterId);
        }
        
        $this->render('novel_tools/characters/consistency', [
            'title' => '角色一致性检查 - 星夜阁',
            'novels' => $novels,
            'novel_id' => $novelId,
            'characters' => $characters,
            'chapters' => $chapters,
            'current_chapter' => $currentChapter,
            'chapter_id' => $chapterId
        ]);
    }

    /**
     * 执行角色一致性检查
     */
    public function doCharacterConsistencyCheck()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /novel_creation/character_consistency_check');
            exit;
        }
        
        $params = [
            'chapter_content' => $_POST['chapter_content'] ?? '',
            'character_settings' => $_POST['character_settings'] ?? '',
            'model' => $_POST['model'] ?? null
        ];
        
        $result = NovelAIService::checkCharacterConsistency($params);
        
        $this->render('novel_tools/result', [
            'title' => '角色一致性检查结果 - 星夜阁',
            'tool_name' => '角色一致性检查',
            'params' => $params,
            'result' => $result,
            'back_url' => '/novel_creation/character_consistency_check'
        ]);
    }

    // ==================== 小说项目管理 ====================

    /**
     * 创建小说
     */
    public function createNovel()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $novelId = Novel::create([
            'user_id' => $this->checkAuth(),
            'title' => $_POST['title'] ?? '未命名小说',
            'genre' => $_POST['genre'] ?? '',
            'type' => $_POST['type'] ?? '',
            'theme' => $_POST['theme'] ?? '',
            'target_words' => (int)($_POST['target_words'] ?? 0),
            'description' => $_POST['description'] ?? ''
        ]);
        
        echo json_encode(['success' => true, 'novel_id' => $novelId]);
    }

    /**
     * 保存章节
     */
    public function saveChapter()
    {
        $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }
        
        $novelId = (int)($_POST['novel_id'] ?? 0);
        $chapterId = (int)($_POST['chapter_id'] ?? 0);
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';
        $status = $_POST['status'] ?? 'draft';
        
        if ($novelId <= 0) {
            echo json_encode(['success' => false, 'error' => '无效的小说ID']);
            exit;
        }
        
        $wordCount = mb_strlen(strip_tags($content), 'UTF-8');
        
        if ($chapterId > 0) {
            NovelChapter::update($chapterId, [
                'title' => $title,
                'content' => $content,
                'status' => $status,
                'word_count' => $wordCount
            ]);
            
            // 重新计算小说总字数
            Novel::updateWordCount($novelId);
            
            echo json_encode(['success' => true, 'chapter_id' => $chapterId, 'message' => '章节已保存']);
        } else {
            // 获取最大章节号
            $chapters = NovelChapter::findByNovel($novelId);
            $maxChapterNumber = 0;
            foreach ($chapters as $c) {
                $maxChapterNumber = max($maxChapterNumber, (int)$c['chapter_number']);
            }
            
            $newChapterId = NovelChapter::create([
                'novel_id' => $novelId,
                'chapter_number' => $maxChapterNumber + 1,
                'title' => $title ?: '第 ' . ($maxChapterNumber + 1) . ' 章',
                'content' => $content,
                'status' => $status,
                'word_count' => $wordCount,
                'sort_order' => count($chapters)
            ]);
            
            echo json_encode(['success' => true, 'chapter_id' => $newChapterId, 'message' => '章节已创建']);
        }
    }

    /**
     * 删除章节
     */
    public function deleteChapter()
    {
        $this->checkAuth();
        
        $chapterId = (int)($_POST['chapter_id'] ?? 0);
        
        if ($chapterId > 0) {
            NovelChapter::delete($chapterId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => '无效的章节ID']);
        }
    }

    /**
     * 重新排序章节
     */
    public function reorderChapters()
    {
        $this->checkAuth();
        
        $orders = $_POST['orders'] ?? [];
        
        foreach ($orders as $index => $chapterId) {
            NovelChapter::update((int)$chapterId, [
                'sort_order' => (int)$index,
                'chapter_number' => $index + 1
            ]);
        }
        
        echo json_encode(['success' => true]);
    }

    /**
     * 世界观生成器
     */
    public function worldviewGenerator()
    {
        $userId = $this->checkAuth();
        
        $this->render('novel_tools/worldview_generator/index', [
            'title' => '世界观生成器 - 小说创作工具',
        ]);
    }

    /**
     * 执行世界观生成
     */
    public function doWorldviewGenerator()
    {
        $userId = $this->checkAuth();
        
        if (!$this->checkStarryNightPermission()) {
            echo json_encode(['success' => false, 'message' => '您没有权限使用此功能']);
            exit;
        }

        $theme = $_POST['theme'] ?? '';
        $genre = $_POST['genre'] ?? '';
        $elements = $_POST['elements'] ?? [];
        $complexity = $_POST['complexity'] ?? 'medium';

        try {
            $aiService = new NovelAIService();
            $availableVersion = $this->getAvailableEngineVersion();
            
            $prompt = "请生成一个{$genre}类型的世界观设定，主题为：{$theme}。";
            if (!empty($elements)) {
                $prompt .= "需要包含以下元素：" . implode('、', $elements) . "。";
            }
            $prompt .= "复杂度：{$complexity}。请详细描述世界观的核心设定、地理环境、社会结构、历史背景、魔法/科技体系等。";

            $result = $aiService->generateContent($prompt, $availableVersion ?? 'basic');
            
            echo json_encode([
                'success' => true,
                'worldview' => $result['content'] ?? '',
            ]);
        } catch (\Exception $e) {
            error_log('世界观生成失败: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => '生成失败：' . $e->getMessage()]);
        }
    }

    /**
     * 脑洞生成器
     */
    public function brainstormGenerator()
    {
        $userId = $this->checkAuth();
        
        $this->render('novel_tools/brainstorm/index', [
            'title' => '脑洞生成器 - 小说创作工具',
        ]);
    }

    /**
     * 执行脑洞生成
     */
    public function doBrainstormGenerator()
    {
        $userId = $this->checkAuth();
        
        if (!$this->checkStarryNightPermission()) {
            echo json_encode(['success' => false, 'message' => '您没有权限使用此功能']);
            exit;
        }

        $type = $_POST['type'] ?? 'plot';
        $keywords = $_POST['keywords'] ?? '';
        $count = intval($_POST['count'] ?? 5);

        try {
            $aiService = new NovelAIService();
            $availableVersion = $this->getAvailableEngineVersion();
            
            $typeNames = [
                'plot' => '情节',
                'character' => '角色',
                'setting' => '设定',
                'conflict' => '冲突',
                'twist' => '反转'
            ];
            
            $typeName = $typeNames[$type] ?? '情节';
            
            $prompt = "请基于关键词：{$keywords}，生成{$count}个{$typeName}相关的创意脑洞。每个脑洞应该独特、有趣、有潜力发展成完整的故事。";

            $result = $aiService->generateContent($prompt, $availableVersion ?? 'basic');
            
            // 尝试解析为数组格式
            $ideas = [];
            $content = $result['content'] ?? '';
            $lines = explode("\n", $content);
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line) && (preg_match('/^\d+[\.、]/', $line) || preg_match('/^[•·-]/', $line))) {
                    $ideas[] = preg_replace('/^\d+[\.、]\s*|^[•·-]\s*/', '', $line);
                }
            }
            
            if (empty($ideas)) {
                $ideas = [$content];
            }
            
            echo json_encode([
                'success' => true,
                'ideas' => array_slice($ideas, 0, $count),
            ]);
        } catch (\Exception $e) {
            error_log('脑洞生成失败: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => '生成失败：' . $e->getMessage()]);
        }
    }
}

