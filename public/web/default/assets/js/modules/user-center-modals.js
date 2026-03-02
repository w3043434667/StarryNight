// 消息弹窗与公告/通知弹窗逻辑
document.addEventListener('DOMContentLoaded', function () {
    initMessageModal();
    initNoticeAndAnnouncementModals();
});

function initMessageModal() {
    const messageModal = document.getElementById('messageModal');
    const messageModalBtn = document.getElementById('messageModalBtn');
    const messageModalClose = document.getElementById('messageModalClose');
    const messageModalBody = document.getElementById('messageModalBody');
    const messageTabs = document.querySelectorAll('.message-tab');
    let currentCategory = 'friend';

    if (!messageModal || !messageModalBtn || !messageModalClose || !messageModalBody) {
        return;
    }

    function openMessageModal() {
        messageModal.style.display = 'block';
        setTimeout(() => {
            messageModal.classList.add('visible');
        }, 10);
        loadMessages(currentCategory);
        loadUnreadSummary();
    }

    function closeMessageModal() {
        messageModal.classList.remove('visible');
        setTimeout(() => {
            messageModal.style.display = 'none';
        }, 300);
    }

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

    function renderMessages(data) {
        if (!data.items || data.items.length === 0) {
            messageModalBody.innerHTML = '<div class="message-empty"><div class="empty-icon">📭</div><p>暂无消息</p></div>';
            return;
        }

        let html = '<div class="message-list">';
        data.items.forEach(item => {
            const time = formatTime(item.time);
            const isUnread = !item.is_read;
            html += `
                <div class="message-item ${isUnread ? 'unread' : ''}" data-id="${item.id}">
                    <div class="message-item-header">
                        <div class="message-item-title-row">
                            ${isUnread ? '<span class="unread-dot"></span>' : ''}
                            ${item.is_top ? '<span class="top-badge">置顶</span>' : ''}
                            <h3 class="message-item-title">${escapeHtml(item.title || '无标题')}</h3>
                        </div>
                        <div class="message-item-meta">
                            <span class="message-item-time">${time}</span>
                            ${isUnread ? '<span class="read-status unread">未读</span>' : '<span class="read-status">已读</span>'}
                        </div>
                    </div>
                    <div class="message-item-content">${escapeHtml(item.content || '').substring(0, 100)}${item.content && item.content.length > 100 ? '...' : ''}</div>
                    ${isUnread ? `<div class="message-item-actions"><button class="btn-mark-read" onclick="markMessageAsRead(${item.id}, '${data.category}')">标记已读</button></div>` : ''}
                </div>
            `;
        });
        html += '</div>';
        messageModalBody.innerHTML = html;
    }

    function loadUnreadSummary() {
        fetch('/messages/unread-summary')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    const friendCount = data.data.friend_unread || 0;
                    const friendBadge = document.getElementById('tabBadgeFriend');
                    if (friendBadge) {
                        friendBadge.style.display = friendCount > 0 ? 'inline-block' : 'none';
                        friendBadge.textContent = friendCount > 99 ? '99+' : friendCount;
                    }
                }
            })
            .catch(error => {
                console.error('加载未读统计失败:', error);
            });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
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

    window.markMessageAsRead = function(id, category) {
        fetch(`/messages/mark-read?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadMessages(category);
                    loadUnreadSummary();
                } else {
                    alert(data.message || '标记失败');
                }
            })
            .catch(error => {
                console.error('标记消息已读失败:', error);
                alert('标记失败，请稍后重试');
            });
    };

    // tab 切换
    if (messageTabs && messageTabs.length) {
        messageTabs.forEach(tab => {
            tab.addEventListener('click', function() {
                messageTabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                currentCategory = this.dataset.category;
                loadMessages(currentCategory);
            });
        });
    }

    messageModalBtn.addEventListener('click', openMessageModal);
    messageModalClose.addEventListener('click', closeMessageModal);
    messageModal.addEventListener('click', function(e) {
        if (e.target === messageModal || e.target.classList.contains('message-modal-overlay')) {
            closeMessageModal();
        }
    });
}

function initNoticeAndAnnouncementModals() {
    var noticeModal = document.getElementById('noticeModal');
    var noticeModalBtn = document.getElementById('noticeModalBtn');
    var noticeModalClose = document.getElementById('noticeModalClose');
    var noticeModalBody = document.getElementById('noticeModalBody');
    var noticeTabs = document.querySelectorAll('.notice-tab');
    var noticeTabBadgeAnnouncement = document.getElementById('noticeTabBadgeAnnouncement');

    var announcementPopupModal = document.getElementById('announcementPopupModal');
    var announcementPopupClose = document.getElementById('announcementPopupClose');
    var announcementPopupCloseBtn = document.getElementById('announcementPopupCloseBtn');
    var announcementPopupMarkRead = document.getElementById('announcementPopupMarkRead');
    var announcementPopupBody = document.getElementById('announcementPopupBody');

    if (!noticeModal || !noticeModalBtn || !noticeModalClose || !noticeModalBody) {
        return;
    }

    var allNoticesRaw = noticeModalBtn.getAttribute('data-all-notices') || noticeModalBtn.getAttribute('data-all-notices-json') || null;

    function parseNotices() {
        if (!allNoticesRaw) return [];
        try {
            return JSON.parse(allNoticesRaw);
        } catch (e) {
            console.error('解析通知数据失败', e);
            return [];
        }
    }

    function openNoticeModal() {
        noticeModal.style.display = 'block';
        setTimeout(function () {
            noticeModal.classList.add('visible');
        }, 10);
        loadNoticeList();
        loadAnnouncementList();
    }

    function closeNoticeModal() {
        noticeModal.classList.remove('visible');
        setTimeout(function () {
            noticeModal.style.display = 'none';
        }, 300);
    }

    function loadNoticeList() {
        var notices = parseNotices();
        if (!notices.length) {
            noticeModalBody.innerHTML = '<div class="notice-empty"><div class="empty-icon">📭</div><p>暂无通知</p></div>';
            return;
        }
        var html = '<div class="notice-list">';
        notices.forEach(function (item) {
            var time = item.created_at || '';
            html += '<div class="notice-item">' +
                '<div class="notice-item-header">' +
                '<h3 class="notice-item-title">通知 #' + item.id + '</h3>' +
                (time ? '<span class="notice-item-time">' + time + '</span>' : '') +
                '</div>' +
                '<div class="notice-item-content">' + item.content + '</div>' +
                (item.link ? '<div class="notice-item-link"><a href="' + item.link + '" target="_blank" rel="noopener noreferrer">查看详情</a></div>' : '') +
                '</div>';
        });
        html += '</div>';
        noticeModalBody.innerHTML = html;
    }

    function loadAnnouncementList() {
        fetch('/announcements/list')
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data.success) {
                    if (noticeTabBadgeAnnouncement) {
                        noticeTabBadgeAnnouncement.style.display = 'none';
                    }
                    return;
                }
                var list = data.data || [];
                if (noticeTabBadgeAnnouncement) {
                    var unreadCount = list.filter(function (item) { return !item.is_read; }).length;
                    noticeTabBadgeAnnouncement.style.display = unreadCount > 0 ? 'inline-block' : 'none';
                    noticeTabBadgeAnnouncement.textContent = unreadCount > 99 ? '99+' : unreadCount;
                }
            })
            .catch(function (err) {
                console.error('加载公告失败', err);
            });
    }

    function openAnnouncementPopup(latest) {
        if (!announcementPopupModal || !latest) return;
        announcementPopupBody.innerHTML = latest.content || '';
        announcementPopupModal.style.display = 'block';
        setTimeout(function () {
            announcementPopupModal.classList.add('visible');
        }, 10);
    }

    function closeAnnouncementPopup() {
        if (!announcementPopupModal) return;
        announcementPopupModal.classList.remove('visible');
        setTimeout(function () {
            announcementPopupModal.style.display = 'none';
        }, 300);
    }

    function markAnnouncementRead() {
        fetch('/announcements/mark-read-all', { method: 'POST' })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data.success) {
                    alert(data.message || '操作失败');
                    return;
                }
                closeAnnouncementPopup();
                loadAnnouncementList();
            })
            .catch(function (err) {
                console.error('标记公告已读失败', err);
            });
    }

    noticeModalBtn.addEventListener('click', openNoticeModal);
    noticeModalClose.addEventListener('click', closeNoticeModal);
    noticeModal.addEventListener('click', function (e) {
        if (e.target === noticeModal || e.target.classList.contains('notice-modal-overlay')) {
            closeNoticeModal();
        }
    });

    if (noticeTabs && noticeTabs.length) {
        noticeTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                noticeTabs.forEach(function (t) { t.classList.remove('active'); });
                tab.classList.add('active');
                var category = tab.getAttribute('data-category');
                if (category === 'notice') {
                    loadNoticeList();
                } else if (category === 'announcement') {
                    // 这里只是切 tab，真实公告内容展示由公告弹窗处理
                    loadAnnouncementList();
                }
            });
        });
    }

    if (announcementPopupClose) {
        announcementPopupClose.addEventListener('click', closeAnnouncementPopup);
    }
    if (announcementPopupCloseBtn) {
        announcementPopupCloseBtn.addEventListener('click', closeAnnouncementPopup);
    }
    if (announcementPopupMarkRead) {
        announcementPopupMarkRead.addEventListener('click', markAnnouncementRead);
    }
}

