<?php
/** @var int $user_id */
/** @var array $user */
/** @var array $hotPosts */

// 注册CSS和JS到布局
$GLOBALS['page_css'][] = '/web/default/assets/css/pages/community/index.css';
$GLOBALS['page_js'][] = '/static/frontend/web/js/community/index.js';
?>
<div class="page-creation-center page-community">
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
            <div>
                <h1>今日热榜</h1>
                <p>热门讨论，精彩不断</p>
            </div>
        </div>
    </div>

    <div class="container dashboard-v2">
        <div class="main-content">
            <!-- 热榜列表 -->
            <div class="posts-container">
                <?php foreach ($hotPosts as $index => $post): ?>
                <div class="dashboard-card-v2 community-post-card">
                    <div class="post-header">
                        <a href="/community/userProfile/<?= $post['user_id'] ?>" class="post-avatar-link">
                            <img src="<?= htmlspecialchars($post['user_avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="" class="post-avatar">
                        </a>
                        <div class="post-meta">
                            <a href="/community/userProfile/<?= $post['user_id'] ?>" class="post-author"><?= htmlspecialchars($post['user_name'] ?? '匿名用户') ?></a>
                            <span class="post-time"><?= timeAgo($post['created_at']) ?></span>
                        </div>
                        <span class="hot-rank-number rank-<?= $index < 3 ? ($index + 1) : 'other' ?>">#<?= $index + 1 ?></span>
                    </div>

                    <a href="/community/detail/<?= $post['id'] ?>" class="post-title-link">
                        <h3 class="post-title"><?= htmlspecialchars($post['title']) ?></h3>
                    </a>

                    <a href="/community/detail/<?= $post['id'] ?>" class="post-excerpt-link">
                        <p class="post-excerpt"><?= htmlspecialchars(strip_tags(mb_substr($post['content'], 0, 150))) ?><?= mb_strlen($post['content']) > 150 ? '...' : '' ?></p>
                    </a>

                    <div class="post-footer">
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
                        <div class="post-actions">
                            <button class="action-btn" onclick="sharePost(<?= $post['id'] ?>)" title="分享">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="18" cy="5" r="3"></circle>
                                    <circle cx="6" cy="12" r="3"></circle>
                                    <circle cx="18" cy="19" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($hotPosts)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <p>暂无热榜内容</p>
                <a href="/community/create" class="btn btn-primary">发布第一篇</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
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
?>
