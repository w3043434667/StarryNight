<?php
/** @var int $user_id */
/** @var array $user */
/** @var array $targetUser */
/** @var array $posts */
/** @var int $postsTotal */
/** @var array $replyStats */
/** @var string $friendStatus */
/** @var bool $isMyself */
?>
<div class="page-creation-center page-user-profile">
    <!-- 顶部区域 -->
    <div class="page-header">
        <div class="container center-header-row">
            <div class="header-nav">
                <a href="/community" class="back-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    返回社区
                </a>
            </div>
        </div>
    </div>

    <div class="container dashboard-v2">
        <div class="dashboard-grid-v2">
            <!-- 左侧：用户信息 -->
            <div class="left-sidebar">
                <!-- 用户卡片 -->
                <div class="dashboard-card-v2 user-profile-card">
                    <div class="user-avatar-large">
                        <img src="<?= htmlspecialchars($targetUser['avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="">
                    </div>
                    <h2 class="user-name"><?= htmlspecialchars($targetUser['username'] ?? '匿名用户') ?></h2>
                    <?php if (!empty($targetUser['nickname'])): ?>
                    <span class="user-nickname"><?= htmlspecialchars($targetUser['nickname']) ?></span>
                    <?php endif; ?>

                    <?php if (!$isMyself): ?>
                    <div class="friend-actions">
                        <?php if ($friendStatus === 'friend'): ?>
                        <a href="/friend" class="btn btn-primary btn-block">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            发私信
                        </a>
                        <span class="friend-status-badge">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            好友
                        </span>
                        <?php elseif ($friendStatus === 'pending_sent'): ?>
                        <button class="btn btn-secondary btn-block" disabled>
                            已发送请求
                        </button>
                        <?php elseif ($friendStatus === 'pending_received'): ?>
                        <button class="btn btn-primary btn-block" onclick="acceptFriendRequest(<?= $targetUser['id'] ?>)">
                            通过好友请求
                        </button>
                        <?php else: ?>
                        <button class="btn btn-primary btn-block" onclick="sendFriendRequest(<?= $targetUser['id'] ?>)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <line x1="20" y1="8" x2="20" y2="14"></line>
                                <line x1="23" y1="11" x2="17" y2="11"></line>
                            </svg>
                            加好友
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- 统计信息 -->
                <div class="dashboard-card-v2 stats-card">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-community">📊</span>
                        <h3>社区贡献</h3>
                    </div>
                    <div class="user-stats">
                        <div class="stat-row">
                            <div class="stat-box">
                                <span class="stat-number"><?= number_format($postsTotal) ?></span>
                                <span class="stat-label">帖子</span>
                            </div>
                            <div class="stat-box">
                                <span class="stat-number"><?= number_format($replyStats['total_replies'] ?? 0) ?></span>
                                <span class="stat-label">回复</span>
                            </div>
                        </div>
                        <div class="stat-row">
                            <div class="stat-box">
                                <span class="stat-number"><?= number_format($replyStats['total_likes'] ?? 0) ?></span>
                                <span class="stat-label">获赞</span>
                            </div>
                            <div class="stat-box">
                                <span class="stat-number"><?= number_format($replyStats['best_answer_count'] ?? 0) ?></span>
                                <span class="stat-label">最佳回复</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 互动按钮 -->
                <?php if (!$isMyself && $friendStatus === 'friend'): ?>
                <div class="dashboard-card-v2">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-discussion">💬</span>
                        <h3>快捷互动</h3>
                    </div>
                    <div class="quick-actions">
                        <a href="/friend" class="quick-action-btn">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            发送消息
                        </a>
                        <button class="quick-action-btn" onclick="inviteToCollaborate(<?= $targetUser['id'] ?>)">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            邀请协作
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- 右侧：帖子列表 -->
            <div class="main-content">
                <div class="content-header">
                    <h3>发布的帖子</h3>
                    <span class="posts-count">共 <?= $postsTotal ?> 篇</span>
                </div>

                <?php if (empty($posts)): ?>
                <div class="dashboard-card-v2 empty-card">
                    <div class="empty-state">
                        <div class="empty-icon">📝</div>
                        <p><?= $isMyself ? '你还没有发布过帖子' : '该用户还没有发布过帖子' ?></p>
                        <?php if ($isMyself): ?>
                        <a href="/community/create" class="btn btn-primary">发布第一篇</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="posts-list">
                    <?php foreach ($posts as $post): ?>
                    <div class="dashboard-card-v2 post-item">
                        <div class="post-item-header">
                            <?php if (!empty($post['type'])): ?>
                            <span class="post-type-badge type-<?= $post['type'] ?>">
                                <?= getPostTypeLabel($post['type']) ?>
                            </span>
                            <?php endif; ?>
                            <span class="post-date"><?= timeAgo($post['created_at']) ?></span>
                        </div>

                        <a href="/community/detail/<?= $post['id'] ?>" class="post-item-title">
                            <?= htmlspecialchars($post['title']) ?>
                        </a>

                        <p class="post-item-excerpt">
                            <?= htmlspecialchars(strip_tags(mb_substr($post['content'], 0, 120))) ?><?= mb_strlen($post['content']) > 120 ? '...' : '' ?>
                        </p>

                        <?php if (!empty($post['tags']) && is_array($post['tags'])): ?>
                        <div class="post-item-tags">
                            <?php foreach ($post['tags'] as $tag): ?>
                            <span class="post-tag">#<?= htmlspecialchars($tag) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="post-item-footer">
                            <div class="post-stats">
                                <span class="stat-item">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <?= number_format($post['view_count'] ?? 0) ?>
                                </span>
                                <span class="stat-item">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                    </svg>
                                    <?= number_format($post['like_count'] ?? 0) ?>
                                </span>
                                <span class="stat-item">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                    </svg>
                                    <?= number_format($post['reply_count'] ?? 0) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
/* 用户主页样式 */
.page-user-profile {
    padding-bottom: 40px;
}

.header-nav {
    display: flex;
    align-items: center;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 0.9rem;
    transition: color 0.2s;
}

.back-link:hover {
    color: #5eead4;
}

/* 布局 */
.dashboard-v2 {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 24px;
    align-items: start;
}

.left-sidebar {
    display: flex;
    flex-direction: column;
    gap: 16px;
    position: sticky;
    top: 80px;
}

.main-content {
    min-width: 0;
}

/* 用户资料卡片 */
.user-profile-card {
    text-align: center;
    padding: 32px 24px;
}

.user-avatar-large {
    width: 100px;
    height: 100px;
    margin: 0 auto 16px;
    position: relative;
}

.user-avatar-large img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 4px solid rgba(94, 234, 212, 0.3);
    object-fit: cover;
}

.user-name {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0 0 4px 0;
}

.user-nickname {
    display: block;
    font-size: 0.9rem;
    color: var(--text-secondary);
    margin-bottom: 16px;
}

.friend-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.friend-status-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 16px;
    background: rgba(94, 234, 212, 0.1);
    border: 1px solid rgba(94, 234, 212, 0.3);
    border-radius: 20px;
    color: #5eead4;
    font-size: 0.85rem;
}

.btn-block {
    width: 100%;
    justify-content: center;
}

/* 统计卡片 */
.stats-card {
    padding: 20px;
}

.user-stats {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.stat-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.stat-box {
    text-align: center;
    padding: 16px 8px;
    background: rgba(255,255,255,0.03);
    border-radius: 12px;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: #5eead4;
}

.stat-label {
    font-size: 0.8rem;
    color: var(--text-secondary);
}

/* 快捷互动 */
.quick-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.quick-action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 16px;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px;
    color: var(--text-primary);
    text-decoration: none;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.2s;
}

.quick-action-btn:hover {
    background: rgba(94, 234, 212, 0.1);
    border-color: rgba(94, 234, 212, 0.3);
}

/* 内容头部 */
.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding: 0 4px;
}

.content-header h3 {
    margin: 0;
    font-size: 1.1rem;
    color: var(--text-primary);
}

.posts-count {
    font-size: 0.85rem;
    color: var(--text-secondary);
}

/* 帖子列表 */
.posts-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.post-item {
    padding: 20px;
}

.post-item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.post-type-badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
}

.post-type-badge.type-question {
    background: rgba(139, 92, 246, 0.2);
    color: #a78bfa;
}

.post-type-badge.type-discussion {
    background: rgba(236, 72, 153, 0.2);
    color: #f472b6;
}

.post-type-badge.type-tutorial {
    background: rgba(6, 182, 212, 0.2);
    color: #22d3ee;
}

.post-type-badge.type-showcase {
    background: rgba(249, 115, 22, 0.2);
    color: #fb923c;
}

.post-date {
    font-size: 0.8rem;
    color: var(--text-secondary);
}

.post-item-title {
    display: block;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-primary);
    text-decoration: none;
    margin-bottom: 8px;
    line-height: 1.4;
}

.post-item-title:hover {
    color: #5eead4;
}

.post-item-excerpt {
    font-size: 0.9rem;
    color: var(--text-secondary);
    line-height: 1.5;
    margin: 0 0 12px 0;
}

.post-item-tags {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 12px;
}

.post-tag {
    padding: 4px 10px;
    background: rgba(94, 234, 212, 0.1);
    border: 1px solid rgba(94, 234, 212, 0.2);
    border-radius: 12px;
    font-size: 0.75rem;
    color: #5eead4;
}

.post-item-footer {
    padding-top: 12px;
    border-top: 1px solid rgba(255,255,255,0.05);
}

.post-stats {
    display: flex;
    gap: 16px;
}

.post-stats .stat-item {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.8rem;
    color: var(--text-secondary);
}

/* 空状态 */
.empty-card {
    padding: 60px 20px;
}

.empty-state {
    text-align: center;
}

.empty-icon {
    font-size: 3rem;
    margin-bottom: 16px;
}

.empty-state p {
    color: var(--text-secondary);
    margin-bottom: 20px;
}

/* 响应式 */
@media (max-width: 992px) {
    .dashboard-v2 {
        grid-template-columns: 1fr;
    }

    .left-sidebar {
        position: static;
        display: grid;
        grid-template-columns: repeat(2, 1fr);
    }

    .user-profile-card {
        grid-column: 1 / -1;
    }
}

@media (max-width: 768px) {
    .left-sidebar {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// 发送好友请求
function sendFriendRequest(userId) {
    fetch('/friend/request', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'user_id=' + userId
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('好友请求已发送');
            location.reload();
        } else {
            showToast(data.message || '发送失败');
        }
    })
    .catch(err => showToast('发送失败'));
}

// 接受好友请求
function acceptFriendRequest(userId) {
    fetch('/friend/accept', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'user_id=' + userId
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('已成为好友');
            location.reload();
        } else {
            showToast(data.message || '操作失败');
        }
    })
    .catch(err => showToast('操作失败'));
}

// 邀请协作
function inviteToCollaborate(userId) {
    // 可以跳转到协作项目页面或显示邀请对话框
    showToast('邀请功能开发中...');
}

// 显示提示
function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        bottom: 100px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(15, 23, 42, 0.9);
        color: #5eead4;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 0.9rem;
        z-index: 1000;
        animation: fadeIn 0.3s;
    `;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 2000);
}
</script>

<?php
// 辅助函数
function timeAgo($time) {
    $time = strtotime($time);
    $now = time();
    $diff = $now - $time;

    if ($diff < 60) return '刚刚';
    if ($diff < 3600) return floor($diff / 60) . '分钟前';
    if ($diff < 86400) return floor($diff / 3600) . '小时前';
    if ($diff < 604800) return floor($diff / 86400) . '天前';

    return date('Y-m-d', $time);
}

function getPostTypeLabel($type) {
    $labels = [
        'question' => '问答',
        'discussion' => '讨论',
        'tutorial' => '教程',
        'showcase' => '展示'
    ];
    return $labels[$type] ?? '其他';
}
?>
