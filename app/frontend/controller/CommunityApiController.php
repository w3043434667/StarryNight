<?php

namespace app\frontend\controller;

use app\models\CreationCommunity;
use app\models\CommunityReply;
use app\services\Database;
use PDO;

/**
 * 社区 API 控制器
 * 处理点赞、收藏、回复等 AJAX 请求
 */
class CommunityApiController extends BaseUserController
{
    /**
     * 点赞/取消点赞帖子
     */
    public function like()
    {
        try {
            $userId = $this->checkAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'message' => '请求方式错误']);
                return;
            }

            $postId = (int)($_POST['post_id'] ?? 0);
            if ($postId <= 0) {
                $this->json(['success' => false, 'message' => '帖子ID无效']);
                return;
            }

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            // 检查是否已点赞
            $checkSql = "SELECT id FROM `{$prefix}post_likes` WHERE post_id = :post_id AND user_id = :user_id";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([':post_id' => $postId, ':user_id' => $userId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // 取消点赞
                $deleteSql = "DELETE FROM `{$prefix}post_likes` WHERE id = :id";
                $deleteStmt = $pdo->prepare($deleteSql);
                $deleteStmt->execute([':id' => $existing['id']]);

                // 减少点赞数
                $pdo->prepare("UPDATE `{$prefix}creation_community` SET like_count = GREATEST(like_count - 1, 0) WHERE id = :id")
                    ->execute([':id' => $postId]);

                $this->json([
                    'success' => true,
                    'liked' => false,
                    'message' => '已取消点赞'
                ]);
            } else {
                // 添加点赞
                $insertSql = "INSERT INTO `{$prefix}post_likes` (post_id, user_id, type, created_at) 
                              VALUES (:post_id, :user_id, 'like', NOW())";
                $insertStmt = $pdo->prepare($insertSql);
                $insertStmt->execute([':post_id' => $postId, ':user_id' => $userId]);

                // 增加点赞数
                CreationCommunity::incrementLike($postId);

                // 创建通知（给帖子作者）
                $this->createNotification($postId, $userId, 'like');

                $this->json([
                    'success' => true,
                    'liked' => true,
                    'message' => '已点赞'
                ]);
            }
        } catch (\Exception $e) {
            error_log('点赞失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '操作失败']);
        }
    }

    /**
     * 检查是否已点赞
     */
    public function checkLike()
    {
        try {
            $userId = $this->checkAuth();
            $postId = (int)($_GET['post_id'] ?? 0);

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            $sql = "SELECT id FROM `{$prefix}post_likes` WHERE post_id = :post_id AND user_id = :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':post_id' => $postId, ':user_id' => $userId]);

            $this->json([
                'success' => true,
                'liked' => (bool)$stmt->fetch(PDO::FETCH_ASSOC)
            ]);
        } catch (\Exception $e) {
            $this->json(['success' => false, 'message' => '查询失败']);
        }
    }

    /**
     * 收藏/取消收藏帖子
     */
    public function favorite()
    {
        try {
            $userId = $this->checkAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'message' => '请求方式错误']);
                return;
            }

            $postId = (int)($_POST['post_id'] ?? 0);
            $folderName = $_POST['folder_name'] ?? '默认收藏夹';

            if ($postId <= 0) {
                $this->json(['success' => false, 'message' => '帖子ID无效']);
                return;
            }

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            // 检查是否已收藏
            $checkSql = "SELECT id FROM `{$prefix}post_favorites` WHERE post_id = :post_id AND user_id = :user_id";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([':post_id' => $postId, ':user_id' => $userId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // 取消收藏
                $deleteSql = "DELETE FROM `{$prefix}post_favorites` WHERE id = :id";
                $deleteStmt = $pdo->prepare($deleteSql);
                $deleteStmt->execute([':id' => $existing['id']]);

                $this->json([
                    'success' => true,
                    'favorited' => false,
                    'message' => '已取消收藏'
                ]);
            } else {
                // 添加收藏
                $insertSql = "INSERT INTO `{$prefix}post_favorites` (post_id, user_id, folder_name, created_at) 
                              VALUES (:post_id, :user_id, :folder_name, NOW())";
                $insertStmt = $pdo->prepare($insertSql);
                $insertStmt->execute([
                    ':post_id' => $postId,
                    ':user_id' => $userId,
                    ':folder_name' => $folderName
                ]);

                // 增加收藏数
                $pdo->prepare("UPDATE `{$prefix}creation_community` SET favorite_count = favorite_count + 1 WHERE id = :id")
                    ->execute([':id' => $postId]);

                $this->json([
                    'success' => true,
                    'favorited' => true,
                    'message' => '已收藏'
                ]);
            }
        } catch (\Exception $e) {
            error_log('收藏失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '操作失败']);
        }
    }

    /**
     * 获取收藏列表
     */
    public function getFavorites()
    {
        try {
            $userId = $this->checkAuth();
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            $offset = ($page - 1) * $perPage;

            $sql = "SELECT f.*, p.title, p.content, p.view_count, p.like_count, p.reply_count,
                           u.username as author_name, u.avatar as author_avatar
                    FROM `{$prefix}post_favorites` f
                    LEFT JOIN `{$prefix}creation_community` p ON f.post_id = p.id
                    LEFT JOIN `{$prefix}users` u ON p.user_id = u.id
                    WHERE f.user_id = :user_id AND p.status = 'published'
                    ORDER BY f.created_at DESC
                    LIMIT :offset, :limit";

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':user_id', $userId);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->execute();

            $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 获取总数
            $countSql = "SELECT COUNT(*) FROM `{$prefix}post_favorites` WHERE user_id = :user_id";
            $countStmt = $pdo->prepare($countSql);
            $countStmt->execute([':user_id' => $userId]);
            $total = $countStmt->fetchColumn();

            $this->json([
                'success' => true,
                'data' => [
                    'items' => $favorites,
                    'total' => $total,
                    'page' => $page,
                    'per_page' => $perPage
                ]
            ]);
        } catch (\Exception $e) {
            error_log('获取收藏列表失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '获取失败']);
        }
    }

    /**
     * 发布回复
     */
    public function reply()
    {
        try {
            $userId = $this->checkAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'message' => '请求方式错误']);
                return;
            }

            $postId = (int)($_POST['post_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            $parentId = (int)($_POST['parent_id'] ?? 0);

            if ($postId <= 0) {
                $this->json(['success' => false, 'message' => '帖子ID无效']);
                return;
            }

            if (empty($content) || mb_strlen($content) < 2) {
                $this->json(['success' => false, 'message' => '回复内容至少2个字符']);
                return;
            }

            // 创建回复
            $replyId = CommunityReply::create([
                'post_id' => $postId,
                'user_id' => $userId,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'content' => $content
            ]);

            // 增加帖子回复数
            CreationCommunity::incrementReply($postId);

            // 处理@提及
            $this->processMentions($content, $postId, $replyId, $userId);

            // 创建通知（给帖子作者）
            $post = CreationCommunity::find($postId);
            if ($post && $post['user_id'] != $userId) {
                $this->createNotification($postId, $userId, 'reply', $replyId);
            }

            $this->json([
                'success' => true,
                'message' => '回复成功',
                'data' => ['id' => $replyId]
            ]);
        } catch (\Exception $e) {
            error_log('回复失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '回复失败']);
        }
    }

    /**
     * 删除回复
     */
    public function deleteReply()
    {
        try {
            $userId = $this->checkAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['success' => false, 'message' => '请求方式错误']);
                return;
            }

            $replyId = (int)($_POST['id'] ?? 0);
            if ($replyId <= 0) {
                $this->json(['success' => false, 'message' => '回复ID无效']);
                return;
            }

            // 获取回复信息
            $reply = CommunityReply::find($replyId);
            if (!$reply) {
                $this->json(['success' => false, 'message' => '回复不存在']);
                return;
            }

            // 检查权限（只能删除自己的回复，或帖子作者/管理员）
            $post = CreationCommunity::find($reply['post_id']);
            $canDelete = ($reply['user_id'] == $userId) || 
                         ($post && $post['user_id'] == $userId) ||
                         $this->isAdmin();

            if (!$canDelete) {
                $this->json(['success' => false, 'message' => '没有权限删除此回复']);
                return;
            }

            // 软删除
            CommunityReply::update($replyId, ['status' => 'deleted']);

            $this->json(['success' => true, 'message' => '删除成功']);
        } catch (\Exception $e) {
            error_log('删除回复失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '删除失败']);
        }
    }

    /**
     * 点赞回复
     */
    public function likeReply()
    {
        try {
            $userId = $this->checkAuth();
            $replyId = (int)($_POST['reply_id'] ?? 0);

            if ($replyId <= 0) {
                $this->json(['success' => false, 'message' => '回复ID无效']);
                return;
            }

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            // 检查是否已点赞
            $checkSql = "SELECT id FROM `{$prefix}reply_likes` WHERE reply_id = :reply_id AND user_id = :user_id";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([':reply_id' => $replyId, ':user_id' => $userId]);

            if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
                // 取消点赞
                $pdo->prepare("DELETE FROM `{$prefix}reply_likes` WHERE reply_id = :reply_id AND user_id = :user_id")
                    ->execute([':reply_id' => $replyId, ':user_id' => $userId]);
                $pdo->prepare("UPDATE `{$prefix}community_replies` SET like_count = GREATEST(like_count - 1, 0) WHERE id = :id")
                    ->execute([':id' => $replyId]);

                $this->json(['success' => true, 'liked' => false]);
            } else {
                // 添加点赞
                $pdo->prepare("INSERT INTO `{$prefix}reply_likes` (reply_id, user_id, created_at) VALUES (:reply_id, :user_id, NOW())")
                    ->execute([':reply_id' => $replyId, ':user_id' => $userId]);
                CommunityReply::incrementLike($replyId);

                $this->json(['success' => true, 'liked' => true]);
            }
        } catch (\Exception $e) {
            error_log('点赞回复失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '操作失败']);
        }
    }

    /**
     * 获取可@提及的用户列表（好友优先）
     */
    public function mentionUsers()
    {
        try {
            $userId = $this->checkAuth();
            $keyword = trim($_GET['keyword'] ?? '');

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            // 先获取好友列表
            $friendSql = "SELECT u.id, u.username, u.nickname, u.avatar, 1 as is_friend
                          FROM `{$prefix}friends` f
                          JOIN `{$prefix}users` u ON (f.user_id = :user_id AND f.friend_id = u.id)
                          WHERE u.username LIKE :keyword OR u.nickname LIKE :keyword
                          LIMIT 10";

            $friendStmt = $pdo->prepare($friendSql);
            $friendStmt->execute([
                ':user_id' => $userId,
                ':keyword' => '%' . $keyword . '%'
            ]);
            $friends = $friendStmt->fetchAll(PDO::FETCH_ASSOC);

            // 如果不是好友，也搜索其他用户
            $userSql = "SELECT id, username, nickname, avatar, 0 as is_friend
                        FROM `{$prefix}users`
                        WHERE (username LIKE :keyword OR nickname LIKE :keyword)
                        AND id != :user_id
                        AND id NOT IN (SELECT friend_id FROM `{$prefix}friends` WHERE user_id = :user_id)
                        LIMIT 5";

            $userStmt = $pdo->prepare($userSql);
            $userStmt->execute([
                ':keyword' => '%' . $keyword . '%',
                ':user_id' => $userId
            ]);
            $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);

            // 合并结果（好友在前）
            $results = array_merge($friends, $users);

            $this->json([
                'success' => true,
                'data' => $results
            ]);
        } catch (\Exception $e) {
            error_log('获取提及用户失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '获取失败']);
        }
    }

    /**
     * 上传图片
     */
    public function uploadImage()
    {
        try {
            $userId = $this->checkAuth();

            if (!isset($_FILES['image'])) {
                $this->json(['success' => false, 'message' => '请选择图片']);
                return;
            }

            $file = $_FILES['image'];

            // 验证文件
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                $this->json(['success' => false, 'message' => '仅支持 JPG/PNG/GIF/WebP 格式']);
                return;
            }

            if ($file['size'] > 5 * 1024 * 1024) {
                $this->json(['success' => false, 'message' => '图片大小不能超过 5MB']);
                return;
            }

            // 生成文件名
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'community_' . $userId . '_' . time() . '_' . uniqid() . '.' . $ext;
            $uploadPath = '/uploads/community/' . date('Y/m/');
            $fullPath = $_SERVER['DOCUMENT_ROOT'] . $uploadPath;

            // 创建目录
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            // 移动文件
            if (move_uploaded_file($file['tmp_name'], $fullPath . $filename)) {
                $this->json([
                    'success' => true,
                    'data' => [
                        'url' => $uploadPath . $filename,
                        'name' => $file['name']
                    ]
                ]);
            } else {
                $this->json(['success' => false, 'message' => '上传失败']);
            }
        } catch (\Exception $e) {
            error_log('上传图片失败: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => '上传失败']);
        }
    }

    /**
     * 处理@提及
     */
    private function processMentions(string $content, int $postId, int $replyId, int $mentionerId)
    {
        preg_match_all('/@(\w+)/', $content, $matches);
        $usernames = $matches[1] ?? [];

        if (empty($usernames)) return;

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        foreach ($usernames as $username) {
            // 查找用户
            $userSql = "SELECT id FROM `{$prefix}users` WHERE username = :username";
            $userStmt = $pdo->prepare($userSql);
            $userStmt->execute([':username' => $username]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);

            if ($user && $user['id'] != $mentionerId) {
                // 创建提及记录
                $mentionSql = "INSERT INTO `{$prefix}post_mentions` 
                              (post_id, reply_id, mentioned_user_id, mentioner_user_id, created_at)
                              VALUES (:post_id, :reply_id, :mentioned_user_id, :mentioner_user_id, NOW())";
                $mentionStmt = $pdo->prepare($mentionSql);
                $mentionStmt->execute([
                    ':post_id' => $postId,
                    ':reply_id' => $replyId,
                    ':mentioned_user_id' => $user['id'],
                    ':mentioner_user_id' => $mentionerId
                ]);

                // 创建通知
                $this->createMentionNotification($user['id'], $mentionerId, $postId, $replyId);
            }
        }
    }

    /**
     * 创建通知
     */
    private function createNotification(int $postId, int $actorId, string $type, int $replyId = null)
    {
        try {
            $post = CreationCommunity::find($postId);
            if (!$post || $post['user_id'] == $actorId) return;

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            $message = match($type) {
                'like' => '有人赞了你的帖子',
                'reply' => '有人回复了你的帖子',
                default => '有新消息'
            };

            $sql = "INSERT INTO `{$prefix}notifications` 
                    (user_id, type, title, content, related_id, related_type, created_at, is_read)
                    VALUES (:user_id, :type, :title, :content, :related_id, :related_type, NOW(), 0)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $post['user_id'],
                ':type' => $type,
                ':title' => $message,
                ':content' => mb_substr($post['title'], 0, 50),
                ':related_id' => $replyId ?? $postId,
                ':related_type' => $replyId ? 'reply' : 'post'
            ]);
        } catch (\Exception $e) {
            error_log('创建通知失败: ' . $e->getMessage());
        }
    }

    /**
     * 创建@提及通知
     */
    private function createMentionNotification(int $userId, int $actorId, int $postId, int $replyId)
    {
        try {
            $actor = \app\models\User::find($actorId);
            $post = CreationCommunity::find($postId);

            if (!$actor || !$post) return;

            $pdo = Database::pdo();
            $prefix = Database::prefix();

            $sql = "INSERT INTO `{$prefix}notifications` 
                    (user_id, type, title, content, related_id, related_type, created_at, is_read)
                    VALUES (:user_id, 'mention', :title, :content, :related_id, 'mention', NOW(), 0)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':title' => $actor['username'] . ' 在回复中提到了你',
                ':content' => mb_substr($post['title'], 0, 50),
                ':related_id' => $replyId
            ]);
        } catch (\Exception $e) {
            error_log('创建提及通知失败: ' . $e->getMessage());
        }
    }

    /**
     * 检查是否为管理员
     */
    private function isAdmin(): bool
    {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }

    /**
     * 输出 JSON 响应
     */
    protected function json(array $data)
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
