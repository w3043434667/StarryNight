<?php

namespace app\frontend\controller;

use Core\Controller;
use app\models\FriendRequest;
use app\models\SiteMessage;
use app\services\Database;
use PDO;

/**
 * 好友申请 API（用于“消息”弹窗通知）
 */
class FriendRequestController extends Controller
{
    public function incoming()
    {
        if (!$this->isLoggedIn()) {
            $this->json(['success' => false, 'message' => '请先登录', 'data' => []]);
            return;
        }
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $status = (string)($_GET['status'] ?? 'pending');
        $items = FriendRequest::getIncoming($userId, $status, 50);
        $this->json(['success' => true, 'data' => $items]);
    }

    public function outgoing()
    {
        if (!$this->isLoggedIn()) {
            $this->json(['success' => false, 'message' => '请先登录', 'data' => []]);
            return;
        }
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $status = (string)($_GET['status'] ?? 'pending');
        $items = FriendRequest::getOutgoing($userId, $status, 50);
        $this->json(['success' => true, 'data' => $items]);
    }

    public function send()
    {
        if (!$this->isLoggedIn()) {
            $this->json(['success' => false, 'message' => '请先登录']);
            return;
        }
        $requesterId = (int)($_SESSION['user_id'] ?? 0);
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $msg = (string)($_POST['message'] ?? '');
        $ret = FriendRequest::send($requesterId, $receiverId, $msg);
        if (($ret['ok'] ?? false) && $receiverId > 0) {
            // 给接收方写入一条站内通知（用于“消息-好友申请”快速提示）
            SiteMessage::create(
                $receiverId,
                'friend',
                '好友申请',
                '有用户向你发起好友申请，打开消息查看并处理。'
            );
        }
        $this->json(['success' => (bool)($ret['ok'] ?? false), 'message' => (string)($ret['message'] ?? '')]);
    }

    public function respond()
    {
        if (!$this->isLoggedIn()) {
            $this->json(['success' => false, 'message' => '请先登录']);
            return;
        }
        $receiverId = (int)($_SESSION['user_id'] ?? 0);
        $requestId = (int)($_POST['request_id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');

        // 先取申请人，便于回写通知
        $requesterId = 0;
        try {
            $pdo = Database::pdo();
            $prefix = Database::prefix();
            $stmt = $pdo->prepare("SELECT requester_id FROM `{$prefix}friend_requests` WHERE id = :id AND receiver_id = :uid LIMIT 1");
            $stmt->execute([':id' => $requestId, ':uid' => $receiverId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($row) {
                $requesterId = (int)($row['requester_id'] ?? 0);
            }
        } catch (\Throwable $e) {
            $requesterId = 0;
        }

        $ret = FriendRequest::respond($receiverId, $requestId, $action);
        if (($ret['ok'] ?? false) && $requesterId > 0 && $action === 'accept') {
            SiteMessage::create(
                $requesterId,
                'friend',
                '好友申请通过',
                '你的好友申请已通过，快去聊天吧。'
            );
        }
        $this->json(['success' => (bool)($ret['ok'] ?? false), 'message' => (string)($ret['message'] ?? '')]);
    }
}

