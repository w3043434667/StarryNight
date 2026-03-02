<?php

namespace app\frontend\controller;

use app\models\Friend;
use app\models\FriendMessage;

class FriendController extends BaseUserController
{
    /**
     * 好友系统主页面
     */
    public function index()
    {
        $this->currentPage = 'friend';
        $this->render('friend/index', [
            'title' => '好友系统',
            'currentPage' => 'friend'
        ]);
    }

    /**
     * 获取好友列表API
     */
    public function getFriends()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录',
                'data' => []
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        $group = $_GET['group'] ?? null; // my_friends, special_focus, strangers
        $search = $_GET['search'] ?? null;

        $friends = Friend::getFriendsWithDetails($userId, $group, $search);

        // 格式化数据
        $formatted = array_map(function($friend) {
            return [
                'id' => (int)$friend['id'],
                'username' => $friend['username'],
                'nickname' => $friend['nickname'] ?: $friend['username'],
                'avatar' => $friend['avatar'] ?: '/static/admin/img/default-avatar.png',
                'signature' => $friend['signature'] ?: '这个人很懒，什么都没留下',
                'online_status' => $friend['online_status'] ?? 'offline',
                'group' => $friend['friend_group'] ?? 'my_friends',
                'last_message' => $friend['last_content'] ?? '',
                'last_time' => $friend['last_time'] ?? null,
                'unread_count' => (int)($friend['unread_count'] ?? 0)
            ];
        }, $friends);

        $this->json([
            'success' => true,
            'data' => $formatted
        ]);
    }

    /**
     * 搜索好友API
     */
    public function search()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录',
                'data' => []
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        $keyword = trim($_GET['keyword'] ?? '');

        if (empty($keyword)) {
            $this->json([
                'success' => true,
                'data' => []
            ]);
            return;
        }

        $friends = Friend::getFriendsWithDetails($userId, null, $keyword);

        $formatted = array_map(function($friend) {
            return [
                'id' => (int)$friend['id'],
                'username' => $friend['username'],
                'nickname' => $friend['nickname'] ?: $friend['username'],
                'avatar' => $friend['avatar'] ?: '/static/admin/img/default-avatar.png',
                'signature' => $friend['signature'] ?: '这个人很懒，什么都没留下',
                'online_status' => $friend['online_status'] ?? 'offline',
                'group' => $friend['friend_group'] ?? 'my_friends',
                'last_message' => $friend['last_content'] ?? '',
                'last_time' => $friend['last_time'] ?? null,
                'unread_count' => (int)($friend['unread_count'] ?? 0)
            ];
        }, $friends);

        $this->json([
            'success' => true,
            'data' => $formatted
        ]);
    }

    /**
     * 设置好友分组API
     */
    public function setGroup()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录'
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        $friendId = intval($_POST['friend_id'] ?? 0);
        $group = $_POST['group'] ?? 'my_friends';

        if ($friendId <= 0) {
            $this->json([
                'success' => false,
                'message' => '好友ID无效'
            ]);
            return;
        }

        $success = Friend::setGroup($userId, $friendId, $group);

        $this->json([
            'success' => $success,
            'message' => $success ? '设置成功' : '设置失败'
        ]);
    }

    /**
     * 获取聊天消息API
     */
    public function getMessages()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录',
                'data' => []
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        $friendId = intval($_GET['friend_id'] ?? 0);
        $sinceId = intval($_GET['since_id'] ?? 0);

        if ($friendId <= 0) {
            $this->json([
                'success' => false,
                'message' => '好友ID无效',
                'data' => []
            ]);
            return;
        }

        // 验证是否为好友
        if (!Friend::areFriends($userId, $friendId)) {
            $this->json([
                'success' => false,
                'message' => '你们还不是好友',
                'data' => []
            ]);
            return;
        }

        $messages = FriendMessage::getChatMessages($userId, $friendId, $sinceId, 50);

        // 标记为已读
        FriendMessage::markReadBetween($userId, $friendId);

        // 格式化消息
        $formatted = array_map(function($msg) use ($userId) {
            return [
                'id' => (int)$msg['id'],
                'sender_id' => (int)$msg['sender_id'],
                'receiver_id' => (int)$msg['receiver_id'],
                'content' => $msg['content'],
                'created_at' => $msg['created_at'],
                'is_me' => (int)$msg['sender_id'] === $userId
            ];
        }, $messages);

        $this->json([
            'success' => true,
            'data' => $formatted
        ]);
    }

    /**
     * 发送消息API
     */
    public function sendMessage()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录'
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        $friendId = intval($_POST['friend_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');

        if ($friendId <= 0) {
            $this->json([
                'success' => false,
                'message' => '好友ID无效'
            ]);
            return;
        }

        if (empty($content)) {
            $this->json([
                'success' => false,
                'message' => '消息内容不能为空'
            ]);
            return;
        }

        $result = FriendMessage::send($userId, $friendId, $content);

        $this->json([
            'success' => $result['ok'],
            'message' => $result['message']
        ]);
    }

    /**
     * 获取未读消息数量API
     */
    public function getUnreadCount()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录',
                'data' => ['unread_count' => 0]
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        $unreadCount = FriendMessage::getUnreadCount($userId);

        $this->json([
            'success' => true,
            'data' => [
                'unread_count' => $unreadCount
            ]
        ]);
    }
}
