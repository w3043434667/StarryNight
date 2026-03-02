<?php

namespace app\frontend\controller;

use app\models\Announcement;
use app\models\FriendMessage;
use app\models\FriendRequest;
use app\models\SiteMessage;
use Core\Controller;

class MessageController extends Controller
{
    /**
     * 消息接收页面（整合站内公告）
     */
    public function index()
    {
        if (!$this->isLoggedIn()) {
            $this->redirect('/login');
            return;
        }

        $userId = $_SESSION['user_id'];
        
        // 获取公告列表
        $page = intval($_GET['page'] ?? 1);
        $perPage = intval($_GET['per_page'] ?? 20);
        
        $result = Announcement::getUserAnnouncements($userId, $page, $perPage);
        
        // 获取未读数量
        $unreadCount = Announcement::getUnreadCount($userId);
        
        $this->view('message/index', [
            'announcements' => $result['announcements'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'totalPages' => $result['totalPages'],
            'unreadCount' => $unreadCount
        ]);
    }

    /**
     * 标记公告为已读
     */
    public function markRead()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录'
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        $announcementId = intval($_POST['announcement_id'] ?? 0);
        $siteMessageId = intval($_POST['message_id'] ?? 0);

        if ($announcementId <= 0 && $siteMessageId <= 0) {
            $this->json([
                'success' => false,
                'message' => '消息ID无效'
            ]);
            return;
        }

        $success = false;
        if ($announcementId > 0) {
            $success = Announcement::markAsRead($userId, $announcementId);
        } elseif ($siteMessageId > 0) {
            $success = SiteMessage::markAsRead((int)$userId, $siteMessageId);
        }
        
        if ($success) {
            // 重新获取未读数量
            $unreadCount = Announcement::getUnreadCount($userId);
            $this->json([
                'success' => true,
                'message' => '已标记为已读',
                'data' => [
                    'unread_count' => $unreadCount,
                    'summary' => [
                        'announcement' => Announcement::getUnreadCount($userId),
                        'friend_request' => count(FriendRequest::getIncoming((int)$userId, 'pending', 50)),
                        'friend_message' => FriendMessage::getUnreadCount((int)$userId),
                        'community' => SiteMessage::getUnreadCountByCategory((int)$userId, 'community'),
                    ],
                ]
            ]);
        } else {
            $this->json([
                'success' => false,
                'message' => '标记失败'
            ]);
        }
    }

    /**
     * 获取未读数量 API
     */
    public function unreadCount()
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
        $unreadCount = Announcement::getUnreadCount($userId);
        
        $this->json([
            'success' => true,
            'data' => [
                'unread_count' => $unreadCount
            ]
        ]);
    }

    /**
     * 获取消息列表（按分类）API - 用于弹窗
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
        $category = $_GET['category'] ?? 'announcement'; // announcement, friend_request, friend_message, community
        
        $data = [];
        
        if ($category === 'announcement') {
            // 获取站内公告
            $result = Announcement::getUserAnnouncements($userId, 1, 50);
            $data = [
                'category' => 'announcement',
                'name' => '站内公告',
                'items' => array_map(function($item) {
                    return [
                        'id' => (int)$item['id'],
                        'title' => $item['title'],
                        'content' => strip_tags($item['content']),
                        'time' => $item['published_at'] ?? $item['created_at'],
                        'is_read' => (bool)$item['is_read'],
                        'is_top' => (bool)$item['is_top'],
                        'category' => $item['category'] ?? 'system_update'
                    ];
                }, $result['announcements']),
                'unread_count' => Announcement::getUnreadCount($userId)
            ];
        } elseif ($category === 'friend_request') {
            // 好友申请（待处理的收到申请）
            $incoming = FriendRequest::getIncoming((int)$userId, 'pending', 50);
            $items = array_map(function ($r) {
                $name = trim((string)($r['nickname'] ?? '')) !== '' ? (string)$r['nickname'] : (string)($r['username'] ?? '用户');
                $msg = trim((string)($r['message'] ?? ''));
                return [
                    'id' => (int)($r['id'] ?? 0),
                    'title' => $name . ' 想加你为好友',
                    'content' => $msg !== '' ? $msg : '对方没有填写验证信息',
                    'time' => (string)($r['created_at'] ?? ''),
                    'is_read' => false,
                    'type' => 'friend_request',
                    'request_id' => (int)($r['id'] ?? 0),
                    'requester_id' => (int)($r['requester_id'] ?? 0),
                ];
            }, $incoming);
            $data = [
                'category' => 'friend_request',
                'name' => '好友申请',
                'items' => $items,
                'unread_count' => count($items)
            ];
        } elseif ($category === 'friend_message') {
            // 好友私信会话（用于通知视图）
            $convs = FriendMessage::getConversations((int)$userId, 30);
            $items = array_map(function ($c) {
                $name = trim((string)($c['nickname'] ?? '')) !== '' ? (string)$c['nickname'] : (string)($c['username'] ?? '好友');
                $unread = (int)($c['unread_count'] ?? 0);
                return [
                    'id' => (int)($c['friend_id'] ?? 0),
                    'title' => $name,
                    'content' => (string)($c['last_content'] ?? ''),
                    'time' => (string)($c['last_time'] ?? ''),
                    'is_read' => $unread <= 0,
                    'type' => 'friend_message',
                    'friend_id' => (int)($c['friend_id'] ?? 0),
                    'unread_count' => $unread,
                ];
            }, $convs);
            $data = [
                'category' => 'friend_message',
                'name' => '私信',
                'items' => $items,
                'unread_count' => FriendMessage::getUnreadCount((int)$userId)
            ];
        } elseif ($category === 'community') {
            // 社区互动（关注/点赞/评论等）— 统一走 site_messages: category=community
            $result = SiteMessage::getUserMessagesByCategory((int)$userId, 'community', 1, 50);
            $items = array_map(function ($m) {
                return [
                    'id' => (int)($m['id'] ?? 0),
                    'title' => (string)($m['title'] ?? ''),
                    'content' => strip_tags((string)($m['content'] ?? '')),
                    'time' => (string)($m['created_at'] ?? ''),
                    'is_read' => (($m['status'] ?? '') === 'read'),
                    'type' => 'site_message',
                    'message_id' => (int)($m['id'] ?? 0),
                ];
            }, $result['items'] ?? []);
            $data = [
                'category' => 'community',
                'name' => '社区互动',
                'items' => $items,
                'unread_count' => SiteMessage::getUnreadCountByCategory((int)$userId, 'community'),
            ];
        }
        
        $this->json([
            'success' => true,
            'data' => $data
        ]);
    }

    /**
     * 获取所有分类的未读数量汇总
     */
    public function getUnreadSummary()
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
        
        $this->json([
            'success' => true,
            'data' => [
                'announcement' => Announcement::getUnreadCount($userId),
                'friend_request' => count(FriendRequest::getIncoming((int)$userId, 'pending', 50)),
                'friend_message' => FriendMessage::getUnreadCount((int)$userId),
                'community' => SiteMessage::getUnreadCountByCategory((int)$userId, 'community')
            ]
        ]);
    }

    /**
     * 获取需要弹窗显示的公告
     */
    public function getPopupAnnouncement()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录',
                'data' => null
            ]);
            return;
        }

        $userId = $_SESSION['user_id'];
        
        // 获取前端传来的已查看弹窗ID列表（从localStorage）
        $viewedPopupIds = json_decode($_GET['viewed_ids'] ?? '[]', true);
        if (!is_array($viewedPopupIds)) {
            $viewedPopupIds = [];
        }
        
        $announcement = Announcement::getPopupAnnouncement($userId);
        
        if ($announcement && !in_array($announcement['id'], $viewedPopupIds)) {
            $this->json([
                'success' => true,
                'data' => [
                    'id' => (int)$announcement['id'],
                    'title' => $announcement['title'],
                    'content' => $announcement['content'],
                    'category' => $announcement['category'] ?? 'system_update',
                    'published_at' => $announcement['published_at'] ?? $announcement['created_at']
                ]
            ]);
        } else {
            $this->json([
                'success' => true,
                'data' => null
            ]);
        }
    }

    /**
     * 标记弹窗公告已查看
     */
    public function markPopupViewed()
    {
        if (!$this->isLoggedIn()) {
            $this->json([
                'success' => false,
                'message' => '请先登录'
            ]);
            return;
        }

        $announcementId = intval($_POST['announcement_id'] ?? 0);
        
        if ($announcementId <= 0) {
            $this->json([
                'success' => false,
                'message' => '公告ID无效'
            ]);
            return;
        }

        // 记录到Session
        if (!isset($_SESSION['viewed_popup_announcements'])) {
            $_SESSION['viewed_popup_announcements'] = [];
        }
        
        if (!in_array($announcementId, $_SESSION['viewed_popup_announcements'])) {
            $_SESSION['viewed_popup_announcements'][] = $announcementId;
        }

        $this->json([
            'success' => true,
            'message' => '已记录'
        ]);
    }
}
