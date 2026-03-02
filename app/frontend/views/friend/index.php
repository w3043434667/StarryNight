<?php
/**
 * 好友系统主页面
 * 左侧：好友列表（分组、搜索、未读提示）
 * 右侧：聊天窗口
 */
?>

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

<script>
(function() {
    const friendList = document.getElementById('friendList');
    const chatPanel = document.getElementById('chatPanel');
    const searchInput = document.getElementById('friendSearchInput');
    const groupTabs = document.querySelectorAll('.friend-group-tab');
    
    let currentGroup = 'my_friends';
    let currentFriendId = null;
    let messagePollingInterval = null;
    let lastMessageId = 0;

    // 初始化
    init();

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

        // 发送消息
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
        }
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
            const onlineClass = friend.online_status === 'online' ? 'online' : 'offline';
            const unreadBadge = friend.unread_count > 0 
                ? `<span class="friend-unread-badge">${friend.unread_count > 99 ? '99+' : friend.unread_count}</span>`
                : '';
            const lastMessage = friend.last_message ? truncateText(friend.last_message, 20) : '';
            const lastTime = friend.last_time ? formatTime(friend.last_time) : '';

            return `
                <div class="friend-item" data-friend-id="${friend.id}" data-friend-name="${friend.nickname}">
                    <div class="friend-avatar-wrapper">
                        <img src="${friend.avatar}" alt="${friend.nickname}" class="friend-avatar">
                        <span class="friend-online-status ${onlineClass}"></span>
                    </div>
                    <div class="friend-info">
                        <div class="friend-name-row">
                            <span class="friend-name">${escapeHtml(friend.nickname)}</span>
                            ${unreadBadge}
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
                // 如果点击的是操作按钮，不切换聊天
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

        // 更新选中状态
        friendList.querySelectorAll('.friend-item').forEach(item => {
            item.classList.remove('active');
            if (parseInt(item.dataset.friendId) === friendId) {
                item.classList.add('active');
            }
        });

        // 渲染聊天窗口
        renderChatPanel(friendId, friendName);
        
        // 加载消息
        loadMessages(friendId);
        
        // 开始轮询新消息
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

        // 重新绑定事件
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
            // 自动调整高度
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

        // 滚动到底部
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
                // 重新加载消息
                loadMessages(currentFriendId);
                // 刷新好友列表（更新最后消息）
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
        // 清除之前的轮询
        if (messagePollingInterval) {
            clearInterval(messagePollingInterval);
        }

        // 每3秒轮询一次新消息
        messagePollingInterval = setInterval(() => {
            if (currentFriendId === friendId) {
                loadMessages(friendId);
            }
        }, 3000);
    }

    // 工具函数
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

    // 全局函数：设置好友分组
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

    // 页面卸载时清除轮询
    window.addEventListener('beforeunload', function() {
        if (messagePollingInterval) {
            clearInterval(messagePollingInterval);
        }
    });
})();
</script>
