<?php

namespace app\frontend\controller;

use Core\Controller;
use app\models\UserFollow;
use app\models\SiteMessage;
use app\services\Database;
use PDO;

/**
 * 社区关注 API
 */
class FollowController extends Controller
{
    private function getUserDisplayName(int $userId): string
    {
        try {
            $pdo = Database::pdo();
            $prefix = Database::prefix();
            $stmt = $pdo->prepare("SELECT username, nickname FROM `{$prefix}users` WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$row) return '用户' . $userId;
            $nick = trim((string)($row['nickname'] ?? ''));
            $uname = trim((string)($row['username'] ?? ''));
            return $nick !== '' ? $nick : ($uname !== '' ? $uname : ('用户' . $userId));
        } catch (\Throwable $e) {
            return '用户' . $userId;
        }
    }

    public function follow()
    {
        if (!$this->isLoggedIn()) {
            $this->json(['success' => false, 'message' => '请先登录']);
            return;
        }
        $followerId = (int)($_SESSION['user_id'] ?? 0);
        $followeeId = (int)($_POST['followee_id'] ?? 0);
        if ($followeeId <= 0) {
            $this->json(['success' => false, 'message' => '关注对象无效']);
            return;
        }

        $ok = UserFollow::follow($followerId, $followeeId);
        if ($ok) {
            $name = $this->getUserDisplayName($followerId);
            SiteMessage::create(
                $followeeId,
                'community',
                '新关注',
                $name . ' 关注了你'
            );
        }
        $this->json(['success' => (bool)$ok, 'message' => $ok ? '已关注' : '关注失败']);
    }

    public function unfollow()
    {
        if (!$this->isLoggedIn()) {
            $this->json(['success' => false, 'message' => '请先登录']);
            return;
        }
        $followerId = (int)($_SESSION['user_id'] ?? 0);
        $followeeId = (int)($_POST['followee_id'] ?? 0);
        $ok = UserFollow::unfollow($followerId, $followeeId);
        $this->json(['success' => (bool)$ok, 'message' => $ok ? '已取消关注' : '操作失败']);
    }

    public function followers()
    {
        if (!$this->isLoggedIn()) {
            $this->json(['success' => false, 'message' => '请先登录', 'data' => []]);
            return;
        }
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $items = UserFollow::getFollowers($userId, 50);
        $this->json(['success' => true, 'data' => $items]);
    }
}

