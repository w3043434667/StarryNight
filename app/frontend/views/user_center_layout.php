<!DOCTYPE html>
<html lang="zh-CN" data-theme="auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? '仪表盘') ?> - 星夜阁</title>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#6366f1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php 
    use app\models\Setting;
    use app\models\NoticeBar;
    use app\models\Announcement;
    use app\services\ThemeManager;
    use app\config\FrontendConfig;
    
    try {
        $siteName = Setting::get('site_name') ?: (string)get_env('APP_NAME', '星夜阁');
        $siteLogo = Setting::get('site_logo') ?: '/static/logo/logo.png';
    } catch (\Throwable $e) {
        error_log('Layout Setting::get() error: ' . $e->getMessage());
        $siteName = (string)get_env('APP_NAME', '星夜阁');
        $siteLogo = '/static/logo/logo.png';
    }
    
    $themeManager = new ThemeManager();
    $activeThemeId = $themeManager->getActiveThemeId(FrontendConfig::THEME_TYPE_WEB) ?? FrontendConfig::THEME_DEFAULT;
    $themeBasePath = FrontendConfig::getThemePath($activeThemeId);
    // 主题版本号用于样式与脚本缓存控制
    $themeVersion = FrontendConfig::CACHE_VERSION;
    
    $currentPage = $currentPage ?? 'dashboard';
    $user = $user ?? null;
    $isFestive = FrontendConfig::isFestiveSeason();

    $topBarNotice = null;
    $topBarMarqueeText = '';
    $topBarNoticeItems = [];
    $allNoticesForModal = []; // 所有通知的完整数据，用于弹窗显示
    try {
        $notices = NoticeBar::getAll(null, 'enabled');
        if (!empty($notices)) {
            $texts = [];
            $maxPriority = null;

            foreach ($notices as $row) {
                $p = (int)($row['priority'] ?? 0);
                if ($p < 0) {
                    $p = 0;
                }

                $plainText = trim(strip_tags((string)($row['content'] ?? '')));
                if ($plainText === '') {
                    continue;
                }

                // 记录最高优先级的通知，用于初始显示
                if ($topBarNotice === null || $maxPriority === null || $p > $maxPriority) {
                    $topBarNotice = $row;
                    $maxPriority = $p;
                }

                // 收集所有通知的完整数据用于弹窗
                $allNoticesForModal[] = [
                    'id' => (int)($row['id'] ?? 0),
                    'content' => (string)($row['content'] ?? ''),
                    'priority' => $p,
                    'link' => !empty($row['link']) ? (string)$row['link'] : null,
                    'created_at' => !empty($row['created_at']) ? (string)$row['created_at'] : null,
                ];

                if ($p <= 0) {
                    continue;
                }

                // 按优先级分档到 high/medium/low，供前端决定颜色
                if ($p >= FrontendConfig::NOTICE_PRIORITY_HIGH) {
                    $level = 'high';
                    $weight = 3;
                } elseif ($p >= FrontendConfig::NOTICE_PRIORITY_MEDIUM) {
                    $level = 'medium';
                    $weight = 2;
                } else {
                    $level = 'low';
                    $weight = 1;
                }

                // 用权重控制在跑马灯中的出现频次
                for ($i = 0; $i < $weight; $i++) {
                    $texts[] = [
                        'text'  => $plainText,
                        'level' => $level,
                    ];
                }
            }

            if (!empty($texts)) {
                shuffle($texts);
                $topBarNoticeItems = $texts;
                $first = $topBarNoticeItems[0] ?? null;
                if (is_array($first) && isset($first['text'])) {
                    $topBarMarqueeText = (string)$first['text'];
                } else {
                    $topBarMarqueeText = (string)$first;
                }
            }
        }
    } catch (\Throwable $e) {
        error_log('UserCenterLayout NoticeBar::getAll error: ' . $e->getMessage());
    }
    
    // 获取站内公告未读数量
    $announcementUnreadCount = 0;
    if (!empty($user) && !empty($user['id'])) {
        try {
            $announcementUnreadCount = Announcement::getUnreadCount((int)$user['id']);
        } catch (\Throwable $e) {
            error_log('UserCenterLayout Announcement::getUnreadCount error: ' . $e->getMessage());
        }
    }
    
    // 获取教程URL配置（默认使用配置常量中的教程路由）
    $tutorialUrl = FrontendConfig::ROUTE_TUTORIAL;
    try {
        $configTutorialUrl = Setting::get('tutorial_url');
        if (!empty($configTutorialUrl)) {
            $tutorialUrl = $configTutorialUrl;
        }
    } catch (\Throwable $e) {
        error_log('UserCenterLayout Setting::get tutorial_url error: ' . $e->getMessage());
    }
    ?>
    <!-- 用户中心统一使用当前主题包的样式，而不再依赖 /static/frontend/web/css -->
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('style.css', $activeThemeId, $themeVersion)) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('shared/responsive-tables.css', $activeThemeId, $themeVersion)) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('shared/responsive-forms.css', $activeThemeId, $themeVersion)) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('shared/dashboard-base.css', $activeThemeId, $themeVersion)) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('shared/dashboard-v2-cards.css', $activeThemeId, $themeVersion)) ?>">
    <!-- 用户中心页面专用样式 -->
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('pages/user-center.css', $activeThemeId, $themeVersion)) ?>">
    <!-- 创作中心页面样式（小说/动漫/音乐） -->
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('pages/creation-center.css', $activeThemeId, $themeVersion)) ?>">
    <?php 
    // 需要隐藏菜单栏的页面：个人中心、社区、用户中心
    // 这里只控制菜单区域是否渲染 + 内容区域铺满，不改 LOGO 区域和顶部导航栏自身结构
    $shouldHideMenu = FrontendConfig::shouldHideUserCenterMenu($currentPage);
    ?>
    <?php if ($currentPage === 'novel_creation'): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('pages/novel-creation.css', $activeThemeId, $themeVersion)) ?>">
    <script src="<?= htmlspecialchars(FrontendConfig::getAssetUrl(FrontendConfig::PATH_STATIC_FRONTEND_WEB_JS . '/modules/novel-creation.js', $themeVersion)) ?>"></script>
    <?php endif; ?>
    <?php if ($currentPage === 'ai_painting'): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(FrontendConfig::getThemeCssUrl('pages/ai-painting.css', $activeThemeId, $themeVersion)) ?>">
    <?php endif; ?>
    <script src="<?= htmlspecialchars(FrontendConfig::CHART_JS_CDN_URL) ?>" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <!-- 通知弹窗 JS -->
    <script src="<?= htmlspecialchars(FrontendConfig::getAssetUrl(FrontendConfig::PATH_STATIC_FRONTEND_WEB_JS . '/modules/notice-modal.js', $themeVersion)) ?>"></script>
</head>
<body class="page-user-center<?= FrontendConfig::shouldHideUserCenterMenu($currentPage) ? ' uc-hide-menu' : '' ?>">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <?php 
    // 需要隐藏菜单栏的页面：个人中心、社区、用户中心
    $shouldHideMenu = FrontendConfig::shouldHideUserCenterMenu($currentPage);
    ?>

    <?php require __DIR__ . '/user_center/_sidebar.php'; ?>

    <main class="main-content">
        <?php require __DIR__ . '/user_center/_topbar.php'; ?>

        <!-- 内容显示区域：单独一块 -->
        <div class="region-content">
            <div class="main-content-wrapper">
                <div class="content-container">
                    <div class="content-body">
                        <?= $content ?? '' ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php
    $jsVersion = FrontendConfig::CACHE_VERSION;
    ?>
    <script src="<?= htmlspecialchars(FrontendConfig::getThemeJsUrl('sidebar-toggle.js', $activeThemeId, $jsVersion)) ?>"></script>
    <script src="<?= htmlspecialchars(FrontendConfig::getThemeJsUrl('components/sidebar.js', $activeThemeId, $jsVersion)) ?>"></script>
    <script src="<?= htmlspecialchars(FrontendConfig::getThemeJsUrl('theme.js', $activeThemeId, $jsVersion)) ?>"></script>
    <script src="<?= htmlspecialchars(FrontendConfig::getThemeJsUrl('modules/user-center-dropdowns.js', $activeThemeId, $jsVersion)) ?>"></script>
    <script src="<?= htmlspecialchars(FrontendConfig::getThemeJsUrl('modules/user-center-notice-marquee.js', $activeThemeId, $jsVersion)) ?>"></script>

    <!-- 好友系统弹窗 -->
    <div id="friendModal" class="friend-modal" style="display: none;">
        <div class="friend-modal-overlay"></div>
        <div class="friend-modal-content">
            <div class="friend-modal-header">
                <h2 class="friend-modal-title">交友</h2>
                <button class="friend-modal-close" id="friendModalClose" aria-label="关闭">&times;</button>
            </div>
            <div class="friend-system-container">
                <!-- 左侧好友列表 -->
                <div class="friend-list-panel">
                    <!-- 搜索框 -->
                    <div class="friend-search-box">
                        <input type="text" id="friendSearchInput" class="friend-search-input" placeholder="搜索好友...">
                        <svg class="friend-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.35-4.35"></path>
                        </svg>
                    </div>

                    <!-- 分组标签 -->
                    <div class="friend-group-tabs">
                        <button class="friend-group-tab active" data-group="my_friends">
                            <span>我的好友</span>
                            <span class="friend-group-count" id="countMyFriends">0</span>
                        </button>
                        <button class="friend-group-tab" data-group="special_focus">
                            <span>特别关注</span>
                            <span class="friend-group-count" id="countSpecialFocus">0</span>
                        </button>
                        <button class="friend-group-tab" data-group="strangers">
                            <span>陌生人</span>
                            <span class="friend-group-count" id="countStrangers">0</span>
                        </button>
                    </div>

                    <!-- 好友列表 -->
                    <div class="friend-list" id="friendList">
                        <div class="friend-list-loading">
                            <div class="loading-spinner"></div>
                            <p>加载中...</p>
                        </div>
                    </div>
                </div>

                <!-- 右侧聊天窗口 -->
                <div class="friend-chat-panel" id="chatPanel">
                    <div class="friend-chat-empty">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <p>选择一个好友开始聊天</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // 好友系统弹窗功能
    (function() {
        const friendModal = document.getElementById('friendModal');
        const friendModalBtn = document.getElementById('friendModalBtn');
        const friendModalBtnTop = document.getElementById('friendModalBtnTop');
        const friendModalClose = document.getElementById('friendModalClose');
        const friendList = document.getElementById('friendList');
        const chatPanel = document.getElementById('chatPanel');
        const searchInput = document.getElementById('friendSearchInput');
        const groupTabs = document.querySelectorAll('.friend-group-tab');
        
        let currentGroup = 'my_friends';
        let currentFriendId = null;
        let messagePollingInterval = null;
        let lastMessageId = 0;

        // 打开弹窗
        function openFriendModal() {
            friendModal.style.display = 'block';
            setTimeout(() => {
                friendModal.classList.add('visible');
            }, 10);
            init();
        }

        // 关闭弹窗
        function closeFriendModal() {
            friendModal.classList.remove('visible');
            setTimeout(() => {
                friendModal.style.display = 'none';
                // 清理轮询
                if (messagePollingInterval) {
                    clearInterval(messagePollingInterval);
                    messagePollingInterval = null;
                }
            }, 300);
        }

        // 初始化
        function init() {
            loadFriends();
            setupEventListeners();
        }

        function setupEventListeners() {
            // 分组切换
            groupTabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    groupTabs.forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    currentGroup = this.dataset.group;
                    loadFriends();
                });
            });

            // 搜索
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    loadFriends();
                }, 300);
            });
        }

        function loadFriends() {
            const search = searchInput.value.trim();
            const url = search 
                ? `/friend/search?keyword=${encodeURIComponent(search)}`
                : `/friend/getFriends?group=${currentGroup}`;

            friendList.innerHTML = '<div class="friend-list-loading"><div class="loading-spinner"></div><p>加载中...</p></div>';

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderFriendList(data.data);
                        updateGroupCounts(data.data);
                    } else {
                        friendList.innerHTML = '<div class="friend-list-empty">加载失败</div>';
                    }
                })
                .catch(error => {
                    console.error('加载好友列表失败:', error);
                    friendList.innerHTML = '<div class="friend-list-empty">加载失败，请稍后重试</div>';
                });
        }

        function renderFriendList(friends) {
            if (friends.length === 0) {
                friendList.innerHTML = '<div class="friend-list-empty">暂无好友</div>';
                return;
            }

            friendList.innerHTML = friends.map(friend => {
                const isOnline = friend.online_status === 'online';
                const onlineClass = isOnline ? 'online' : 'offline';
                const onlineLabel = isOnline ? '在线' : '离线';
                const unreadBadge = friend.unread_count > 0 
                    ? `<span class="friend-unread-badge">${friend.unread_count > 99 ? '99+' : friend.unread_count}</span>`
                    : '';
                const lastMessage = friend.last_message ? truncateText(friend.last_message, 20) : '';
                const lastTime = friend.last_time ? formatTime(friend.last_time) : '';

                return `
                    <div class="friend-item" data-friend-id="${friend.id}" data-friend-name="${friend.nickname}">
                        <div class="friend-avatar-wrapper">
                            <img src="${escapeHtml(friend.avatar)}" alt="${escapeHtml(friend.nickname)}" class="friend-avatar">
                            <span class="friend-online-status ${onlineClass}"></span>
                        </div>
                        <div class="friend-info">
                            <div class="friend-name-row">
                                <span class="friend-name">${escapeHtml(friend.nickname)}</span>
                                ${unreadBadge}
                            </div>
                            <div class="friend-status-row">
                                <span class="friend-status-badge ${onlineClass}">${onlineLabel}</span>
                            </div>
                            <div class="friend-signature">${escapeHtml(friend.signature)}</div>
                            ${lastMessage ? `<div class="friend-last-message">
                                <span class="friend-last-text">${escapeHtml(lastMessage)}</span>
                                ${lastTime ? `<span class="friend-last-time">${lastTime}</span>` : ''}
                            </div>` : ''}
                        </div>
                        <div class="friend-actions">
                            <button class="friend-action-btn" onclick="setFriendGroup(${friend.id}, '${friend.group === 'my_friends' ? 'special_focus' : 'my_friends'}')" title="切换分组">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            // 绑定点击事件
            friendList.querySelectorAll('.friend-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    if (e.target.closest('.friend-action-btn')) {
                        return;
                    }
                    const friendId = parseInt(this.dataset.friendId);
                    const friendName = this.dataset.friendName;
                    selectFriend(friendId, friendName);
                });
            });
        }

        function updateGroupCounts(friends) {
            const counts = {
                my_friends: 0,
                special_focus: 0,
                strangers: 0
            };

            friends.forEach(friend => {
                const group = friend.group || 'my_friends';
                if (counts.hasOwnProperty(group)) {
                    counts[group]++;
                }
            });

            document.getElementById('countMyFriends').textContent = counts.my_friends;
            document.getElementById('countSpecialFocus').textContent = counts.special_focus;
            document.getElementById('countStrangers').textContent = counts.strangers;
        }

        function selectFriend(friendId, friendName) {
            currentFriendId = friendId;
            lastMessageId = 0;

            friendList.querySelectorAll('.friend-item').forEach(item => {
                item.classList.remove('active');
                if (parseInt(item.dataset.friendId) === friendId) {
                    item.classList.add('active');
                }
            });

            renderChatPanel(friendId, friendName);
            loadMessages(friendId);
            startMessagePolling(friendId);
        }

        function renderChatPanel(friendId, friendName) {
            chatPanel.innerHTML = `
                <div class="friend-chat-header">
                    <div class="friend-chat-header-info">
                        <span class="friend-chat-name">${escapeHtml(friendName)}</span>
                        <span class="friend-chat-status" id="chatFriendStatus">在线</span>
                    </div>
                </div>
                <div class="friend-chat-messages" id="chatMessages">
                    <div class="friend-chat-loading">
                        <div class="loading-spinner"></div>
                        <p>加载消息中...</p>
                    </div>
                </div>
                <div class="friend-chat-input-area">
                    <textarea id="messageInput" class="friend-chat-input" placeholder="输入消息..." rows="1"></textarea>
                    <button id="sendMessageBtn" class="friend-chat-send-btn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            `;

            const sendBtn = document.getElementById('sendMessageBtn');
            const messageInput = document.getElementById('messageInput');
            if (sendBtn) {
                sendBtn.addEventListener('click', sendMessage);
            }
            if (messageInput) {
                messageInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        sendMessage();
                    }
                });
                messageInput.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
                });
            }
        }

        function loadMessages(friendId) {
            const url = `/friend/getMessages?friend_id=${friendId}&since_id=${lastMessageId}`;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderMessages(data.data);
                        if (data.data.length > 0) {
                            lastMessageId = Math.max(...data.data.map(m => m.id));
                        }
                    } else {
                        document.getElementById('chatMessages').innerHTML = 
                            '<div class="friend-chat-error">加载消息失败</div>';
                    }
                })
                .catch(error => {
                    console.error('加载消息失败:', error);
                    document.getElementById('chatMessages').innerHTML = 
                        '<div class="friend-chat-error">加载失败，请稍后重试</div>';
                });
        }

        function renderMessages(messages) {
            const messagesContainer = document.getElementById('chatMessages');
            
            if (messages.length === 0 && messagesContainer.innerHTML.includes('loading')) {
                messagesContainer.innerHTML = '<div class="friend-chat-empty-msg">暂无消息，开始聊天吧~</div>';
                return;
            }

            messages.forEach(msg => {
                const messageEl = document.createElement('div');
                messageEl.className = `friend-chat-message ${msg.is_me ? 'friend-message-me' : 'friend-message-other'}`;
                
                const time = formatChatTime(msg.created_at);
                messageEl.innerHTML = `
                    <div class="friend-message-content">
                        <div class="friend-message-text">${escapeHtml(msg.content)}</div>
                        <div class="friend-message-time">${time}</div>
                    </div>
                `;
                
                messagesContainer.appendChild(messageEl);
            });

            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        function sendMessage() {
            const messageInput = document.getElementById('messageInput');
            const content = messageInput ? messageInput.value.trim() : '';

            if (!content || !currentFriendId) {
                return;
            }

            const formData = new FormData();
            formData.append('friend_id', currentFriendId);
            formData.append('content', content);

            fetch('/friend/sendMessage', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    messageInput.style.height = 'auto';
                    loadMessages(currentFriendId);
                    loadFriends();
                } else {
                    alert(data.message || '发送失败');
                }
            })
            .catch(error => {
                console.error('发送消息失败:', error);
                alert('发送失败，请稍后重试');
            });
        }

        function startMessagePolling(friendId) {
            if (messagePollingInterval) {
                clearInterval(messagePollingInterval);
            }

            messagePollingInterval = setInterval(() => {
                if (currentFriendId === friendId) {
                    loadMessages(friendId);
                }
            }, 3000);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function truncateText(text, maxLength) {
            if (text.length <= maxLength) return text;
            return text.substring(0, maxLength) + '...';
        }

        function formatTime(timeStr) {
            const time = new Date(timeStr);
            const now = new Date();
            const diff = now - time;
            const minutes = Math.floor(diff / 60000);
            const hours = Math.floor(diff / 3600000);
            const days = Math.floor(diff / 86400000);

            if (minutes < 1) return '刚刚';
            if (minutes < 60) return `${minutes}分钟前`;
            if (hours < 24) return `${hours}小时前`;
            if (days < 7) return `${days}天前`;
            
            return time.toLocaleDateString('zh-CN', { month: 'short', day: 'numeric' });
        }

        function formatChatTime(timeStr) {
            const time = new Date(timeStr);
            const now = new Date();
            const diff = now - time;
            const isToday = diff < 86400000 && time.getDate() === now.getDate();
            const isYesterday = diff < 172800000 && time.getDate() === now.getDate() - 1;

            if (isToday) {
                return time.toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' });
            } else if (isYesterday) {
                return '昨天 ' + time.toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' });
            } else {
                return time.toLocaleDateString('zh-CN', { month: 'short', day: 'numeric' }) + ' ' +
                       time.toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' });
            }
        }

        window.setFriendGroup = function(friendId, group) {
            const formData = new FormData();
            formData.append('friend_id', friendId);
            formData.append('group', group);

            fetch('/friend/setGroup', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadFriends();
                } else {
                    alert(data.message || '设置失败');
                }
            })
            .catch(error => {
                console.error('设置分组失败:', error);
                alert('设置失败，请稍后重试');
            });
        };

        // 事件监听
        if (friendModalBtn) {
            friendModalBtn.addEventListener('click', openFriendModal);
        }
        if (friendModalBtnTop) {
            friendModalBtnTop.addEventListener('click', openFriendModal);
        }
        if (friendModalClose) {
            friendModalClose.addEventListener('click', closeFriendModal);
        }
        if (friendModal) {
            friendModal.addEventListener('click', function(e) {
                if (e.target === friendModal || e.target.classList.contains('friend-modal-overlay')) {
                    closeFriendModal();
                }
            });
        }

        window.addEventListener('beforeunload', function() {
            if (messagePollingInterval) {
                clearInterval(messagePollingInterval);
            }
        });
    })();
    </script>
    <script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('topBarNoticeMarqueeText');
    if (!el) return;

    var pill = document.getElementById('topBarNoticePill');
    var container = el.parentElement; // .notice-pill-content

    var raw = el.getAttribute('data-notice-items') || '[]';
    var list;
    try {
        list = JSON.parse(raw);
    } catch (e) {
        list = [];
    }
    if (!Array.isArray(list) || list.length === 0) return;

    function normalizeItem(idx) {
        var item = list[idx];
        if (typeof item === 'string') {
            return { text: item, level: null };
        }
        if (item && typeof item === 'object') {
            return {
                text: String(item.text || ''),
                level: item.level || null
            };
        }
        return { text: '', level: null };
    }

    function applyLevel(level) {
        if (!pill || !level) return;
        pill.classList.remove('notice-level-high', 'notice-level-medium', 'notice-level-low');
        pill.classList.add('notice-level-' + level);
    }

    // ===== 跑马灯速度控制 =====
    // 以固定像素/秒控制阅读速度：文字越长，动画越久 → 不会“单句话跑太快”
    var PX_PER_SEC = 28;          // 越小越慢，只影响滚动速度
    var MIN_MS = 18000;           // 最短一轮滚动时长
    var MAX_MS = 90000;           // 最长一轮滚动时长
    // 多条通知之间的切换等待时间（不读完整个滚动就可以切下一条）
    var DEFAULT_SWITCH_MS = 8000; // 无需滚动（文字不超宽）时，单条通知大约停留 8 秒

    function computeDurationMs() {
        if (!container) return 30000;
        // scrollWidth 是纯文本宽度；动画实际需要走过的距离≈文本宽度 + 容器宽度（对应 padding-left:100%）
        var textW = el.scrollWidth || 0;
        var boxW = container.getBoundingClientRect().width || 0;
        if (textW <= 0 || boxW <= 0) return 30000;

        // 文字没超出容器：不需要滚动
        if (textW <= boxW + 2) return 0;

        // keyframes 使用 translateX(calc(-100% - 100%))，等价于走 2 倍元素宽度
        // 元素宽度≈文本宽度 + 容器宽度（padding-left:100%），因此这里乘 2 匹配真实滚动距离
        var distance = (textW + boxW) * 2;
        var ms = Math.round((distance / PX_PER_SEC) * 1000);
        if (ms < MIN_MS) ms = MIN_MS;
        if (ms > MAX_MS) ms = MAX_MS;
        return ms;
    }

    // 根据滚动时长，换算“切到下一条”的等待时间
    // 规则：大约用滚动时长的 60%，并限制在 [8s, 20s] 区间内，避免“等太久”
    function getSwitchIntervalMs(scrollMs) {
        if (!scrollMs || scrollMs <= 0) return DEFAULT_SWITCH_MS;
        var MIN_SWITCH_MS = 8000;
        var MAX_SWITCH_MS = 20000;
        var interval = Math.round(scrollMs * 0.6);
        if (interval < MIN_SWITCH_MS) interval = MIN_SWITCH_MS;
        if (interval > MAX_SWITCH_MS) interval = MAX_SWITCH_MS;
        return interval;
    }

    function applyMarqueeForCurrentText() {
        var ms = computeDurationMs();

        if (ms === 0) {
            // 静态显示：必须把 padding-left 从 100% 改成 0，否则文字会被顶到右侧看不到
            el.classList.remove('notice-marquee-running');
            el.style.setProperty('--notice-marquee-duration', '');
            el.style.paddingLeft = '0';
            el.style.transform = 'none';
            el.style.animation = 'none';
            return 0;
        }

        // 恢复跑马灯样式（清掉静态显示的 inline 覆盖）
        el.style.animation = '';
        el.style.paddingLeft = '';
        el.style.transform = '';
        el.style.setProperty('--notice-marquee-duration', ms + 'ms');

        // 重置动画让新 duration 立刻生效
        el.classList.remove('notice-marquee-running');
        void el.offsetWidth;
        el.classList.add('notice-marquee-running');
        return ms;
    }

    // 如果只有一个通知，不需要轮播
    if (list.length === 1) {
        // 单条也要根据内容长度动态放慢速度；并且如果不需要滚动就静态显示
        // 用 rAF 等布局完成，确保 scrollWidth / container width 可靠
        requestAnimationFrame(function () {
            applyMarqueeForCurrentText();
        });
        return;
    }

    var idx = 0;
    var timer = null;
    var currentIntervalMs = 0;

    function restartTimer(intervalMs) {
        if (timer) clearInterval(timer);
        currentIntervalMs = intervalMs;
        timer = setInterval(function () {
            nextNotice();
        }, currentIntervalMs);
    }

    function nextNotice() {
        idx = (idx + 1) % list.length;
        var item = normalizeItem(idx);

        el.textContent = item.text;
        if (item.level) {
            applyLevel(item.level);
        }

        // 应用滚动速度（只调滚动，不调切换逻辑）
        var scrollMs = applyMarqueeForCurrentText();
        // 由滚动时长算出“切下一条”的等待时间（不必等整个滚动结束）
        var intervalMs = getSwitchIntervalMs(scrollMs);
        if (intervalMs !== currentIntervalMs) restartTimer(intervalMs);
    }

    // 初始显示第一个通知
    var first = normalizeItem(0);
    el.textContent = first.text;
    if (first.level) {
        applyLevel(first.level);
    }
    // 初始应用跑马灯速度并启动轮播定时器
    var firstScrollMs = applyMarqueeForCurrentText();
    var firstIntervalMs = getSwitchIntervalMs(firstScrollMs);
    restartTimer(firstIntervalMs);

    // 监听动画结束事件作为备用机制
    el.addEventListener('animationend', function () {
        // 如果定时器还在运行，这里不需要再次调用 nextNotice
        // 但可以确保动画正确结束
    });

    // 窗口尺寸变化时重新计算（只影响滚动速度）
    window.addEventListener('resize', function () {
        var scrollMs = applyMarqueeForCurrentText();
        var intervalMs = getSwitchIntervalMs(scrollMs);
        if (intervalMs !== currentIntervalMs) restartTimer(intervalMs);
    });

    // 页面卸载时清理定时器
    window.addEventListener('beforeunload', function() {
        if (timer) {
            clearInterval(timer);
        }
    });
});
    </script>
    
    <!-- 通知弹窗 -->
    <div id="noticeModal" class="notice-modal" style="display: none;">
        <div class="notice-modal-overlay"></div>
        <div class="notice-modal-content">
            <div class="notice-modal-header">
                <h2 class="notice-modal-title">通知</h2>
                <button class="notice-modal-close" id="noticeModalClose" aria-label="关闭">&times;</button>
            </div>
            <div class="notice-modal-tabs">
                <button class="notice-tab active" data-category="notice">
                    <span class="tab-name">通知栏</span>
                </button>
                <button class="notice-tab" data-category="announcement">
                    <span class="tab-name">站内公告</span>
                    <span class="tab-badge" id="noticeTabBadgeAnnouncement" style="display: none;">0</span>
                </button>
            </div>
            <div class="notice-modal-body" id="noticeModalBody">
                <!-- 通知列表将在这里动态渲染 -->
            </div>
        </div>
    </div>

    <!-- 公告弹窗（自动弹出） -->
    <div id="announcementPopupModal" class="announcement-popup-modal" style="display: none;">
        <div class="announcement-popup-overlay"></div>
        <div class="announcement-popup-content">
            <div class="announcement-popup-header">
                <div class="announcement-popup-title-row">
                    <span class="announcement-popup-icon">📢</span>
                    <h2 class="announcement-popup-title" id="announcementPopupTitle">站内公告</h2>
                </div>
                <button class="announcement-popup-close" id="announcementPopupClose" aria-label="关闭">&times;</button>
            </div>
            <div class="announcement-popup-body" id="announcementPopupBody">
                <!-- 公告内容将在这里动态渲染 -->
            </div>
            <div class="announcement-popup-footer">
                <button class="announcement-popup-btn-secondary" id="announcementPopupMarkRead">标记已读</button>
                <button class="announcement-popup-btn-primary" id="announcementPopupCloseBtn">我知道了</button>
            </div>
        </div>
    </div>

    <!-- 消息弹窗（类似微信） -->
    <div id="messageModal" class="message-modal" style="display: none;">
        <div class="message-modal-overlay"></div>
        <div class="message-modal-content">
            <div class="message-modal-header">
                <h2 class="message-modal-title">消息</h2>
                <button class="message-modal-close" id="messageModalClose" aria-label="关闭">&times;</button>
            </div>
            <div class="message-modal-tabs">
                <button class="message-tab active" data-category="friend_request">
                    <span class="tab-name">好友申请</span>
                    <span class="tab-badge" id="tabBadgeFriendRequest" style="display: none;">0</span>
                </button>
                <button class="message-tab" data-category="friend_message">
                    <span class="tab-name">私信</span>
                    <span class="tab-badge" id="tabBadgeFriendMessage" style="display: none;">0</span>
                </button>
                <button class="message-tab" data-category="community">
                    <span class="tab-name">社区</span>
                    <span class="tab-badge" id="tabBadgeCommunity" style="display: none;">0</span>
                </button>
            </div>
            <div class="message-modal-body" id="messageModalBody">
                <div class="message-loading">
                    <div class="loading-spinner"></div>
                    <p>加载中...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
    // 消息弹窗功能
    (function() {
        const messageModal = document.getElementById('messageModal');
        const messageModalBtn = document.getElementById('messageModalBtn');
        const messageModalClose = document.getElementById('messageModalClose');
        const messageModalBody = document.getElementById('messageModalBody');
        const messageTabs = document.querySelectorAll('.message-tab');
        let currentCategory = 'friend_request';

        // 打开弹窗
        function openMessageModal() {
            messageModal.style.display = 'block';
            setTimeout(() => {
                messageModal.classList.add('visible');
            }, 10);
            loadMessages(currentCategory);
            loadUnreadSummary();
        }

        // 关闭弹窗
        function closeMessageModal() {
            messageModal.classList.remove('visible');
            setTimeout(() => {
                messageModal.style.display = 'none';
            }, 300);
        }

        // 加载消息列表
        function loadMessages(category) {
            messageModalBody.innerHTML = '<div class="message-loading"><div class="loading-spinner"></div><p>加载中...</p></div>';
            
            fetch(`/messages/get?category=${category}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderMessages(data.data);
                    } else {
                        messageModalBody.innerHTML = '<div class="message-empty">加载失败</div>';
                    }
                })
                .catch(error => {
                    console.error('加载消息失败:', error);
                    messageModalBody.innerHTML = '<div class="message-empty">加载失败，请稍后重试</div>';
                });
        }

        // 渲染消息列表
        function renderMessages(data) {
            if (!data || !data.items || data.items.length === 0) {
                messageModalBody.innerHTML = '<div class="message-empty"><div class="empty-icon">📭</div><p>暂无内容</p></div>';
                return;
            }

            let html = `<div class="message-list" data-category="${escapeHtml(data.category || '')}">`;
            data.items.forEach(item => {
                const time = formatTime(item.time);
                const isUnread = !item.is_read;
                const title = escapeHtml(item.title || '无标题');
                const content = escapeHtml(item.content || '');
                const preview = content.length > 160 ? (content.substring(0, 160) + '...') : content;

                // friend_request: accept/reject
                if (item.type === 'friend_request') {
                    html += `
                        <div class="message-item ${isUnread ? 'unread' : ''}" data-id="${item.id}">
                            <div class="message-item-header">
                                <div class="message-item-title-row">
                                    ${isUnread ? '<span class="unread-dot"></span>' : ''}
                                    <h3 class="message-item-title">${title}</h3>
                                </div>
                                <div class="message-item-meta">
                                    <span class="message-item-time">${time}</span>
                                    <span class="read-status unread">待处理</span>
                                </div>
                            </div>
                            <div class="message-item-content">${preview || '—'}</div>
                            <div class="message-item-actions">
                                <button class="btn-mark-read" onclick="respondFriendRequest(${item.request_id}, 'accept')">同意</button>
                                <button class="btn-mark-read" onclick="respondFriendRequest(${item.request_id}, 'reject')">拒绝</button>
                            </div>
                        </div>
                    `;
                    return;
                }

                // friend_message: show unread badge + go chat
                if (item.type === 'friend_message') {
                    const unreadCount = item.unread_count || 0;
                    html += `
                        <div class="message-item ${unreadCount > 0 ? 'unread' : ''}" data-id="${item.id}">
                            <div class="message-item-header">
                                <div class="message-item-title-row">
                                    ${unreadCount > 0 ? '<span class="unread-dot"></span>' : ''}
                                    <h3 class="message-item-title">${title}</h3>
                                </div>
                                <div class="message-item-meta">
                                    <span class="message-item-time">${time}</span>
                                    ${unreadCount > 0 ? `<span class="read-status unread">${unreadCount > 99 ? '99+' : unreadCount} 未读</span>` : '<span class="read-status">已读</span>'}
                                </div>
                            </div>
                            <div class="message-item-content">${preview || '—'}</div>
                            <div class="message-item-actions">
                                <a class="btn-mark-read" href="/friend">去聊天</a>
                            </div>
                        </div>
                    `;
                    return;
                }

                // site_message/community
                const canMarkRead = isUnread && (item.message_id || item.id);
                html += `
                    <div class="message-item ${isUnread ? 'unread' : ''}" data-id="${item.id}">
                        <div class="message-item-header">
                            <div class="message-item-title-row">
                                ${isUnread ? '<span class="unread-dot"></span>' : ''}
                                <h3 class="message-item-title">${title}</h3>
                            </div>
                            <div class="message-item-meta">
                                <span class="message-item-time">${time}</span>
                                ${isUnread ? '<span class="read-status unread">未读</span>' : '<span class="read-status">已读</span>'}
                            </div>
                        </div>
                        <div class="message-item-content">${preview || '—'}</div>
                        ${canMarkRead ? `<div class="message-item-actions"><button class="btn-mark-read" onclick="markSiteMessageRead(${item.message_id || item.id})">标记已读</button></div>` : ''}
                    </div>
                `;
            });
            html += '</div>';
            messageModalBody.innerHTML = html;
        }

        // 加载未读数量汇总
        function loadUnreadSummary() {
            fetch('/messages/unread-summary')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateTabBadges(data.data);
                        updateTopBarBadge(data.data);
                    }
                })
                .catch(error => {
                    console.error('加载未读数量失败:', error);
                });
        }

        // 更新标签页徽章
        function updateTabBadges(summary) {
            const badges = {
                friend_request: document.getElementById('tabBadgeFriendRequest'),
                friend_message: document.getElementById('tabBadgeFriendMessage'),
                community: document.getElementById('tabBadgeCommunity')
            };

            Object.keys(badges).forEach(category => {
                const count = summary[category] || 0;
                const badge = badges[category];
                if (count > 0) {
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.style.display = 'inline-flex';
                } else {
                    badge.style.display = 'none';
                }
            });
        }

        // 更新顶部导航栏徽章
        function updateTopBarBadge(summary) {
            const total = (summary.friend_request || 0) + (summary.friend_message || 0) + (summary.community || 0);
            const badge = document.getElementById('messageUnreadBadge');
            if (total > 0) {
                if (badge) {
                    badge.textContent = total > 99 ? '99+' : total;
                } else {
                    const btn = document.getElementById('messageModalBtn');
                    if (btn) {
                        const newBadge = document.createElement('span');
                        newBadge.id = 'messageUnreadBadge';
                        newBadge.className = 'unread-count';
                        newBadge.style.cssText = 'position: absolute; top: 6px; right: 6px; width: 18px; height: 18px; background: #ef4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #fff; font-weight: 600; border: 2px solid var(--bg-sidebar, rgba(15, 23, 42, 0.7));';
                        newBadge.textContent = total > 99 ? '99+' : total;
                        btn.appendChild(newBadge);
                    }
                }
            } else {
                if (badge) badge.remove();
            }
        }

        // 格式化时间
        function formatTime(timeStr) {
            if (!timeStr) return '';
            const time = new Date(timeStr);
            const now = new Date();
            const diff = now - time;
            const minutes = Math.floor(diff / 60000);
            const hours = Math.floor(diff / 3600000);
            const days = Math.floor(diff / 86400000);

            if (minutes < 1) return '刚刚';
            if (minutes < 60) return minutes + '分钟前';
            if (hours < 24) return hours + '小时前';
            if (days < 7) return days + '天前';
            return time.toLocaleDateString('zh-CN', { month: 'short', day: 'numeric' });
        }

        // HTML转义
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // 标记消息为已读
        window.markSiteMessageRead = function(messageId) {
            fetch('/messages/mark-read', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'message_id=' + encodeURIComponent(messageId)
            }).then(r => r.json()).then(res => {
                if (res.success) {
                    loadMessages(currentCategory);
                    loadUnreadSummary();
                } else {
                    alert(res.message || '操作失败');
                }
            }).catch(err => {
                console.error('标记已读失败:', err);
                alert('操作失败，请稍后重试');
            });
        }

        window.respondFriendRequest = function(requestId, action) {
            fetch('/friend-request/respond', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'request_id=' + encodeURIComponent(requestId) + '&action=' + encodeURIComponent(action)
            }).then(r => r.json()).then(res => {
                if (res.success) {
                    loadMessages('friend_request');
                    loadUnreadSummary();
                } else {
                    alert(res.message || '操作失败');
                }
            }).catch(err => {
                console.error('处理好友申请失败:', err);
                alert('操作失败，请稍后重试');
            });
        }

        // 事件监听
        if (messageModalBtn) {
            messageModalBtn.addEventListener('click', openMessageModal);
        }
        if (messageModalClose) {
            messageModalClose.addEventListener('click', closeMessageModal);
        }
        if (messageModal) {
            messageModal.addEventListener('click', function(e) {
                if (e.target === messageModal || e.target.classList.contains('message-modal-overlay')) {
                    closeMessageModal();
                }
            });
        }

        // 标签页切换
        messageTabs.forEach(tab => {
            tab.addEventListener('click', function() {
                messageTabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                currentCategory = this.dataset.category;
                loadMessages(currentCategory);
            });
        });

        // 定期更新未读数量
        setInterval(loadUnreadSummary, 60000); // 每分钟更新一次
    })();

    // 通知弹窗功能
    (function() {
        const noticeModal = document.getElementById('noticeModal');
        const noticeModalBtn = document.getElementById('noticeModalBtn');
        const noticeModalClose = document.getElementById('noticeModalClose');
        const noticeModalBody = document.getElementById('noticeModalBody');
        const topBarNoticePill = document.getElementById('topBarNoticePill');
        const noticeTabs = document.querySelectorAll('.notice-tab');
        let currentNoticeCategory = 'notice';
        
        function toPlainText(html) {
            const div = document.createElement('div');
            div.innerHTML = html || '';
            return (div.textContent || div.innerText || '').trim();
        }

        // 打开通知弹窗
        function openNoticeModal() {
            noticeModal.style.display = 'block';
            setTimeout(() => {
                noticeModal.classList.add('visible');
            }, 10);
            loadNoticeContent(currentNoticeCategory);
            loadNoticeUnreadCount();
        }

        // 关闭通知弹窗
        function closeNoticeModal() {
            noticeModal.classList.remove('visible');
            setTimeout(() => {
                noticeModal.style.display = 'none';
            }, 300);
        }

        // 加载通知内容
        function loadNoticeContent(category) {
            noticeModalBody.innerHTML = '<div class="notice-loading"><div class="loading-spinner"></div><p>加载中...</p></div>';
            
            if (category === 'notice') {
                renderNoticeBarList();
            } else if (category === 'announcement') {
                loadAnnouncementList();
            }
        }

        // 渲染通知栏列表
        function renderNoticeBarList() {
            const allNotices = topBarNoticePill ? JSON.parse(topBarNoticePill.dataset.allNotices || '[]') : [];
            
            if (allNotices.length === 0) {
                noticeModalBody.innerHTML = '<div class="notice-modal-empty"><div class="empty-icon">📭</div><p>暂无通知</p></div>';
                return;
            }

            let html = '<div class="notice-list">';
            allNotices.forEach(notice => {
                const time = formatNoticeTime(notice.created_at);
                const plain = toPlainText(notice.content || '');
                const preview = escapeHtml(plain).substring(0, 140) + (plain.length > 140 ? '…' : '');
                html += `
                    <div class="notice-item">
                        <div class="notice-item-header">
                            <span class="notice-item-priority notice-priority-${getPriorityLevel(notice.priority)}">${getPriorityLabel(notice.priority)}</span>
                            <span class="notice-item-time">${time}</span>
                        </div>
                        <div class="notice-item-content">${preview || '—'}</div>
                        ${notice.link ? `<div class="notice-item-link"><a href="${notice.link}" target="_blank" rel="noopener noreferrer">查看详情 →</a></div>` : ''}
                    </div>
                `;
            });
            html += '</div>';
            noticeModalBody.innerHTML = html;
        }

        // 加载站内公告列表
        function loadAnnouncementList() {
            fetch('/messages/get?category=announcement')
                .then(response => response.json())
                .then(data => {
                    console.log('收到的公告数据:', data);
                    if (data.success) {
                        console.log('公告列表数据:', data.data);
                        console.log('公告项:', data.data.items);
                        renderAnnouncementList(data.data);
                    } else {
                        noticeModalBody.innerHTML = '<div class="notice-modal-empty"><div class="empty-icon">📭</div><p>加载失败</p></div>';
                    }
                })
                .catch(error => {
                    console.error('加载站内公告失败:', error);
                    noticeModalBody.innerHTML = '<div class="notice-modal-empty"><div class="empty-icon">📭</div><p>加载失败，请稍后重试</p></div>';
                });
        }

        // 渲染站内公告列表
        function renderAnnouncementList(data) {
            if (!data.items || data.items.length === 0) {
                noticeModalBody.innerHTML = '<div class="notice-modal-empty"><div class="empty-icon">📭</div><p>暂无公告</p></div>';
                return;
            }

            // 分类映射
            const categoryMap = {
                'system_update': '系统更新',
                'activity_notice': '活动通知',
                'maintenance': '维护公告'
            };

            let html = '<div class="notice-list">';
            data.items.forEach(item => {
                const time = formatNoticeTime(item.time);
                const isUnread = !item.is_read;
                // 确保分类字段存在，如果为空则使用默认值
                const itemCategory = item.category || 'system_update';
                const categoryName = categoryMap[itemCategory] || '系统公告';
                
                // 调试：输出分类信息
                console.log('公告分类:', itemCategory, '分类名称:', categoryName, '完整item:', item);
                
                html += `
                    <div class="notice-item ${isUnread ? 'unread' : ''}" data-id="${item.id}">
                        <div class="notice-item-header">
                            <div class="notice-item-title-row">
                                ${isUnread ? '<span class="unread-dot"></span>' : ''}
                                ${item.is_top ? '<span class="top-badge">置顶</span>' : ''}
                                <span class="notice-item-category">${categoryName}</span>
                            </div>
                            <h3 class="notice-item-title">${escapeHtml(item.title || '无标题')}</h3>
                            <div class="notice-item-meta">
                                <span class="notice-item-time">${time}</span>
                                ${isUnread ? '<span class="read-status unread">未读</span>' : '<span class="read-status">已读</span>'}
                            </div>
                        </div>
                        <div class="notice-item-content">${escapeHtml(item.content || '').substring(0, 200)}${item.content && item.content.length > 200 ? '...' : ''}</div>
                        ${isUnread ? `<div class="notice-item-actions"><button class="btn-mark-read" onclick="markAnnouncementAsRead(${item.id})">标记已读</button></div>` : ''}
                    </div>
                `;
            });
            html += '</div>';
            noticeModalBody.innerHTML = html;
        }

        // 加载未读数量
        function loadNoticeUnreadCount() {
            fetch('/messages/unread-summary')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateNoticeTabBadge(data.data.announcement || 0);
                        updateNoticeTopBarBadge(data.data.announcement || 0);
                    }
                })
                .catch(error => {
                    console.error('加载未读数量失败:', error);
                });
        }

        // 更新通知标签页徽章
        function updateNoticeTabBadge(count) {
            const badge = document.getElementById('noticeTabBadgeAnnouncement');
            if (count > 0) {
                if (badge) {
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.style.display = 'inline-flex';
                }
            } else {
                if (badge) badge.style.display = 'none';
            }
        }

        // 更新通知按钮徽章
        function updateNoticeTopBarBadge(count) {
            const btn = document.getElementById('noticeModalBtn');
            let badge = btn ? btn.querySelector('.unread-count') : null;
            if (count > 0) {
                if (badge) {
                    badge.textContent = count > 99 ? '99+' : count;
                } else if (btn) {
                    badge = document.createElement('span');
                    badge.className = 'unread-count';
                    badge.style.cssText = 'position: absolute; top: 6px; right: 6px; width: 18px; height: 18px; background: #ef4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #fff; font-weight: 600; border: 2px solid var(--bg-sidebar, rgba(15, 23, 42, 0.7));';
                    badge.textContent = count > 99 ? '99+' : count;
                    btn.appendChild(badge);
                }
            } else {
                if (badge) badge.remove();
            }
        }

        function formatNoticeTime(timeStr) {
            if (!timeStr) return '';
            const time = new Date(timeStr);
            const now = new Date();
            const diff = now - time;
            const minutes = Math.floor(diff / 60000);
            const hours = Math.floor(diff / 3600000);
            const days = Math.floor(diff / 86400000);

            if (minutes < 1) return '刚刚';
            if (minutes < 60) return minutes + '分钟前';
            if (hours < 24) return hours + '小时前';
            if (days < 7) return days + '天前';
            return time.toLocaleString('zh-CN', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        }

        function getPriorityLevel(priority) {
            const p = parseInt(priority) || 0;
            if (p >= 80) return 'high';
            if (p >= 40) return 'medium';
            return 'low';
        }

        function getPriorityLabel(priority) {
            const p = parseInt(priority) || 0;
            if (p >= 80) return '重要';
            if (p >= 40) return '提醒';
            return '提示';
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // 标记公告为已读
        window.markAnnouncementAsRead = function(id) {
            fetch('/messages/mark-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'announcement_id=' + id
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadAnnouncementList();
                    loadNoticeUnreadCount();
                } else {
                    alert(data.message || '操作失败');
                }
            })
            .catch(error => {
                console.error('标记已读失败:', error);
                alert('操作失败，请稍后重试');
            });
        };

        // 事件监听
        if (noticeModalBtn) {
            noticeModalBtn.addEventListener('click', openNoticeModal);
        }
        if (topBarNoticePill) {
            topBarNoticePill.addEventListener('click', openNoticeModal);
        }
        if (noticeModalClose) {
            noticeModalClose.addEventListener('click', closeNoticeModal);
        }
        if (noticeModal) {
            noticeModal.addEventListener('click', function(e) {
                if (e.target === noticeModal || e.target.classList.contains('notice-modal-overlay')) {
                    closeNoticeModal();
                }
            });
        }

        // 标签页切换
        noticeTabs.forEach(tab => {
            tab.addEventListener('click', function() {
                noticeTabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                currentNoticeCategory = this.dataset.category;
                loadNoticeContent(currentNoticeCategory);
            });
        });

        // 定期更新未读数量
        setInterval(loadNoticeUnreadCount, 60000);
    })();
    </script>
</body>
</html>
