<?php

namespace app\frontend\controller;

use app\models\CreationCommunity;
use app\models\CommunityReply;
use app\models\Friend;

/**
 * 社区控制器
 */
class CommunityController extends BaseUserController
{
    protected $currentPage = 'community';

    /**
     * 社区首页
     */
    public function index()
    {
        try {
            $userId = $this->checkAuth();
            $user = $this->getCurrentUser();

            // 获取筛选参数
            $sort = $_GET['sort'] ?? 'hot';
            $type = $_GET['type'] ?? null;
            $tag = $_GET['tag'] ?? null;

            // 简化测试 - 只获取基本数据
            $hotPosts = [];
            $posts = [];
            $popularTags = [];
            $stats = [];
            $activeRepliers = [];

            try {
                $hotPosts = CreationCommunity::getPopular(5);
            } catch (\Exception $e) {
                error_log('getPopular error: ' . $e->getMessage());
            }

            try {
                // 根据筛选条件获取帖子列表
                $filters = [];
                if ($type) {
                    $filters['type'] = $type;
                }
                if ($tag) {
                    $filters['tag'] = $tag;
                }
                $postsResult = CreationCommunity::getList(1, 20, $filters);
                $posts = $postsResult['data'] ?? [];

                // 按热度排序
                if ($sort === 'hot') {
                    $posts = $this->sortByHotScore($posts);
                }
            } catch (\Exception $e) {
                error_log('getList error: ' . $e->getMessage());
            }

            try {
                $popularTags = CreationCommunity::getPopularTags(10);
            } catch (\Exception $e) {
                error_log('getPopularTags error: ' . $e->getMessage());
            }

            try {
                $stats = CreationCommunity::getStats();
            } catch (\Exception $e) {
                error_log('getStats error: ' . $e->getMessage());
            }

            try {
                $activeRepliers = CommunityReply::getActiveRepliers(5);
            } catch (\Exception $e) {
                error_log('getActiveRepliers error: ' . $e->getMessage());
            }

            // 使用正式的社区首页视图
            $this->render('community/index', [
                'title' => '星夜社区',
                'user_id' => $userId,
                'user' => $user,
                'sort' => $sort,
                'type' => $type,
                'tag' => $tag,
                'hotPosts' => $hotPosts,
                'posts' => $posts,
                'popularTags' => $popularTags,
                'stats' => $stats,
                'activeRepliers' => $activeRepliers,
                'currentPage' => 'community'
            ]);
        } catch (\Exception $e) {
            error_log('社区页面错误: ' . $e->getMessage());
            echo '<h1>错误</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>';
            exit;
        }
    }

    /**
     * 按热度分数排序
     */
    private function sortByHotScore(array $posts): array
    {
        usort($posts, function($a, $b) {
            $scoreA = $this->calculateHotScore($a);
            $scoreB = $this->calculateHotScore($b);
            return $scoreB <=> $scoreA;
        });
        return $posts;
    }

    /**
     * 计算热度分数（类似 Reddit Hot 算法）
     */
    private function calculateHotScore(array $post): float
    {
        $likes = (int)($post['like_count'] ?? 0);
        $replies = (int)($post['reply_count'] ?? 0);
        $views = (int)($post['view_count'] ?? 0);
        $createdAt = strtotime($post['created_at'] ?? 'now');
        $hoursAgo = (time() - $createdAt) / 3600;

        // 热度分 = 互动综合分数 / 时间衰减
        $engagementScore = $likes * 2 + $replies * 4 + $views * 0.1;
        $timeDecay = pow($hoursAgo + 2, 1.5);

        return $engagementScore / $timeDecay;
    }

    /**
     * 帖子列表（AJAX分页）
     */
    public function posts()
    {
        try {
            $userId = $this->checkAuth();

            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['perPage'] ?? 20);
            $sort = $_GET['sort'] ?? 'new';
            $type = $_GET['type'] ?? null;

            $filters = [];
            if ($type) $filters['type'] = $type;

            $result = CreationCommunity::getList($page, $perPage, $filters);

            if ($sort === 'hot') {
                $result['data'] = $this->sortByHotScore($result['data']);
            }

            // 添加好友关系信息
            foreach ($result['data'] as &$post) {
                $post['is_friend'] = Friend::areFriends($userId, $post['user_id']);
            }

            $this->json([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            error_log('获取帖子列表失败: ' . $e->getMessage());
            $this->json([
                'success' => false,
                'message' => '获取帖子列表失败'
            ]);
        }
    }

    /**
     * 帖子详情页
     */
    public function detail($id = null)
    {
        try {
            $userId = $this->checkAuth();
            $user = $this->getCurrentUser();

            $postId = $id ?? (int)($_GET['id'] ?? 0);
            if ($postId <= 0) {
                \app\services\ErrorHandler::handleNotFound('帖子不存在');
                return;
            }

            $post = CreationCommunity::find($postId);
            if (!$post || $post['status'] !== 'published') {
                \app\services\ErrorHandler::handleNotFound('帖子不存在或已被删除');
                return;
            }

            // 增加浏览量
            CreationCommunity::incrementView($postId);

            // 获取回复列表
            $repliesResult = CommunityReply::getByPost($postId, 1, 20);

            // 获取相关帖子
            $relatedPosts = $this->getRelatedPosts($post, 5);

            // 检查是否好友
            $isFriend = Friend::areFriends($userId, $post['user_id']);

            // 获取帖子作者的其他帖子
            $authorOtherPosts = CreationCommunity::getByUser($post['user_id'], 1, 5);

            $this->render('community/detail', [
                'title' => $post['title'] . ' - 星夜社区',
                'user_id' => $userId,
                'user' => $user,
                'post' => $post,
                'replies' => $repliesResult['data'],
                'repliesTotal' => $repliesResult['total'],
                'relatedPosts' => $relatedPosts,
                'authorOtherPosts' => $authorOtherPosts['data'] ?? [],
                'isFriend' => $isFriend,
                'currentPage' => 'community'
            ]);
        } catch (\Exception $e) {
            error_log('帖子详情页错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 获取相关帖子
     */
    private function getRelatedPosts(array $post, int $limit = 5): array
    {
        $filters = [];
        if (!empty($post['category'])) {
            $filters['category'] = $post['category'];
        }
        if (!empty($post['tags']) && is_array($post['tags'])) {
            $filters['tag'] = $post['tags'][0] ?? null;
        }

        $result = CreationCommunity::getList(1, $limit, $filters);

        // 排除当前帖子
        $related = array_filter($result['data'], function($p) use ($post) {
            return $p['id'] != $post['id'];
        });

        return array_slice(array_values($related), 0, $limit);
    }

    /**
     * 发布帖子页面
     */
    public function create()
    {
        try {
            $userId = $this->checkAuth();
            $user = $this->getCurrentUser();

            // 获取热门标签供选择
            $popularTags = CreationCommunity::getPopularTags(20);

            $this->render('community/create', [
                'title' => '发布帖子 - 星夜社区',
                'user_id' => $userId,
                'user' => $user,
                'popularTags' => $popularTags,
                'currentPage' => 'community'
            ]);
        } catch (\Exception $e) {
            error_log('发布帖子页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 保存帖子（AJAX）
     */
    public function store()
    {
        try {
            $userId = $this->checkAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'message' => '请求方式错误']);
                return;
            }

            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $type = $_POST['type'] ?? 'discussion';
            $tags = $_POST['tags'] ?? [];
            $category = $_POST['category'] ?? null;

            if (empty($title) || mb_strlen($title) < 5) {
                $this->json(['success' => false, 'message' => '标题至少需要5个字符']);
                return;
            }

            if (empty($content) || mb_strlen($content) < 10) {
                $this->json(['success' => false, 'message' => '内容至少需要10个字符']);
                return;
            }

            $postId = CreationCommunity::create([
                'user_id' => $userId,
                'title' => $title,
                'content' => $content,
                'type' => $type,
                'tags' => is_array($tags) ? $tags : json_decode($tags, true),
                'category' => $category,
                'status' => 'published'
            ]);

            $this->json([
                'success' => true,
                'message' => '发布成功',
                'data' => ['id' => $postId]
            ]);
        } catch (\Exception $e) {
            error_log('保存帖子失败: ' . $e->getMessage());
            $this->json([
                'success' => false,
                'message' => '发布失败，请稍后重试'
            ]);
        }
    }

    /**
     * 编辑帖子页面
     */
    public function edit($id = null)
    {
        try {
            $userId = $this->checkAuth();
            $user = $this->getCurrentUser();

            $postId = $id ?? (int)($_GET['id'] ?? 0);
            $post = CreationCommunity::find($postId);

            if (!$post) {
                \app\services\ErrorHandler::handleNotFound('帖子不存在');
                return;
            }

            // 检查权限（只能编辑自己的帖子）
            if ($post['user_id'] != $userId) {
                \app\services\ErrorHandler::handleForbidden('没有权限编辑此帖子');
                return;
            }

            // 获取热门标签
            $popularTags = CreationCommunity::getPopularTags(20);

            $this->render('community/create', [
                'title' => '编辑帖子 - 星夜社区',
                'user_id' => $userId,
                'user' => $user,
                'post' => $post,
                'popularTags' => $popularTags,
                'currentPage' => 'community'
            ]);
        } catch (\Exception $e) {
            error_log('编辑帖子页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 更新帖子（AJAX）
     */
    public function update($id = null)
    {
        try {
            $userId = $this->checkAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'message' => '请求方式错误']);
                return;
            }

            $postId = $id ?? (int)($_POST['id'] ?? 0);
            $post = CreationCommunity::find($postId);

            if (!$post) {
                $this->json(['success' => false, 'message' => '帖子不存在']);
                return;
            }

            // 检查权限
            if ($post['user_id'] != $userId) {
                $this->json(['success' => false, 'message' => '没有权限编辑此帖子']);
                return;
            }

            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $tags = $_POST['tags'] ?? [];

            if (empty($title) || mb_strlen($title) < 5) {
                $this->json(['success' => false, 'message' => '标题至少需要5个字符']);
                return;
            }

            if (empty($content) || mb_strlen($content) < 10) {
                $this->json(['success' => false, 'message' => '内容至少需要10个字符']);
                return;
            }

            $success = CreationCommunity::update($postId, [
                'title' => $title,
                'content' => $content,
                'tags' => is_array($tags) ? $tags : json_decode($tags, true)
            ]);

            $this->json([
                'success' => $success,
                'message' => $success ? '更新成功' : '更新失败'
            ]);
        } catch (\Exception $e) {
            error_log('更新帖子失败: ' . $e->getMessage());
            $this->json([
                'success' => false,
                'message' => '更新失败，请稍后重试'
            ]);
        }
    }

    /**
     * 删除帖子
     */
    public function delete($id = null)
    {
        try {
            $userId = $this->checkAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'message' => '请求方式错误']);
                return;
            }

            $postId = $id ?? (int)($_POST['id'] ?? 0);
            $post = CreationCommunity::find($postId);

            if (!$post) {
                $this->json(['success' => false, 'message' => '帖子不存在']);
                return;
            }

            // 检查权限（只能删除自己的帖子，管理员除外）
            if ($post['user_id'] != $userId && !$this->isAdmin()) {
                $this->json(['success' => false, 'message' => '没有权限删除此帖子']);
                return;
            }

            $success = CreationCommunity::update($postId, ['status' => 'deleted']);

            $this->json([
                'success' => $success,
                'message' => $success ? '删除成功' : '删除失败'
            ]);
        } catch (\Exception $e) {
            error_log('删除帖子失败: ' . $e->getMessage());
            $this->json([
                'success' => false,
                'message' => '删除失败，请稍后重试'
            ]);
        }
    }

    /**
     * 热榜页面
     */
    public function hot()
    {
        try {
            $userId = $this->checkAuth();
            $user = $this->getCurrentUser();

            // 获取热门帖子
            $hotPosts = CreationCommunity::getPopular(50);
            $hotPosts = $this->sortByHotScore($hotPosts);

            $this->render('community/hot', [
                'title' => '今日热榜 - 星夜社区',
                'user_id' => $userId,
                'user' => $user,
                'hotPosts' => $hotPosts,
                'currentPage' => 'community'
            ]);
        } catch (\Exception $e) {
            error_log('热榜页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 用户社区主页
     */
    public function userProfile($id = null)
    {
        try {
            $userId = $this->checkAuth();
            $currentUser = $this->getCurrentUser();

            $targetUserId = $id ?? (int)($_GET['id'] ?? 0);
            if ($targetUserId <= 0) {
                \app\services\ErrorHandler::handleNotFound('用户不存在');
                return;
            }

            $targetUser = \app\models\User::find($targetUserId);
            if (!$targetUser) {
                \app\services\ErrorHandler::handleNotFound('用户不存在');
                return;
            }

            // 获取用户帖子
            $posts = CreationCommunity::getByUser($targetUserId, 1, 20);

            // 获取用户回复统计
            $replyStats = CommunityReply::getStats(null, $targetUserId);

            // 检查好友关系
            $friendStatus = $this->getFriendStatus($userId, $targetUserId);

            $this->render('community/user_profile', [
                'title' => $targetUser['username'] . ' 的主页 - 星夜社区',
                'user_id' => $userId,
                'user' => $currentUser,
                'targetUser' => $targetUser,
                'posts' => $posts['data'],
                'postsTotal' => $posts['total'],
                'replyStats' => $replyStats,
                'friendStatus' => $friendStatus,
                'isMyself' => $userId == $targetUserId,
                'currentPage' => 'community'
            ]);
        } catch (\Exception $e) {
            error_log('用户主页错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 获取好友状态
     */
    private function getFriendStatus(int $userId, int $targetUserId): string
    {
        if ($userId == $targetUserId) {
            return 'self';
        }

        if (Friend::areFriends($userId, $targetUserId)) {
            return 'friend';
        }

        // 检查是否已发送好友请求
        if (\app\models\FriendRequest::hasPendingRequest($userId, $targetUserId)) {
            return 'pending_sent';
        }

        if (\app\models\FriendRequest::hasPendingRequest($targetUserId, $userId)) {
            return 'pending_received';
        }

        return 'stranger';
    }

    /**
     * 检查是否为管理员
     * 覆盖基类的 isAdmin 方法时，访问级别不能比父类更严格
     */
    protected function isAdmin(): bool
    {
        // 复用基类的登录与角色判断逻辑（如果有需要也可以直接调用 parent::isAdmin()）
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }
}
