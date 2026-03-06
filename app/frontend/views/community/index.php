<?php
/** @var int $user_id */
/** @var array $user */
/** @var string $sort */
/** @var array $hotPosts */
/** @var array $posts */
/** @var array $popularTags */
/** @var array $stats */
/** @var array $activeRepliers */

// 获取分类统计
$categoryStats = [
    ['type' => 'discussion', 'label' => '讨论', 'icon' => '💬', 'count' => $stats['discussion_count'] ?? 0],
    ['type' => 'question', 'label' => '问答', 'icon' => '❓', 'count' => $stats['question_count'] ?? 0],
    ['type' => 'tutorial', 'label' => '教程', 'icon' => '📚', 'count' => $stats['tutorial_count'] ?? 0],
    ['type' => 'showcase', 'label' => '展示', 'icon' => '🎨', 'count' => $stats['showcase_count'] ?? 0],
];

// 当前筛选
$currentType = $_GET['type'] ?? null;
$currentTag = $_GET['tag'] ?? null;
$searchQuery = $_GET['search'] ?? '';
?>
<?php $GLOBALS['page_css'][] = '/web/default/assets/css/pages/community/index.css?v=' . time(); ?>
<?php $GLOBALS['page_js'][] = '/static/frontend/web/js/community/index.js?v=' . time(); ?>

<div class="page-creation-center page-community">
    <!-- 顶部英雄区 -->
    <div class="page-header community-hero-shell">
        <div class="container community-hero-card">
            <div class="community-hero-copy">
                <span class="community-hero-badge">创作交流 · 灵感碰撞 · 作品展示</span>
                <h1>星夜社区</h1>
                <p>围绕创作、AI 工作流、作品展示与协作讨论，建立更清晰的信息流与更有温度的互动体验。</p>
                <div class="community-hero-meta">
                    <div class="hero-meta-item">
                        <strong><?= number_format($stats['total_posts'] ?? 0) ?></strong>
                        <span>累计帖子</span>
                    </div>
                    <div class="hero-meta-item">
                        <strong><?= number_format($stats['total_replies'] ?? 0) ?></strong>
                        <span>社区回复</span>
                    </div>
                    <div class="hero-meta-item">
                        <strong><?= number_format($stats['unique_users'] ?? 0) ?></strong>
                        <span>活跃创作者</span>
                    </div>
                </div>
            </div>
            <div class="community-hero-actions">
                <a href="/community/create" class="btn btn-primary community-primary-cta">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    发布帖子
                </a>
                <a href="/community?sort=hot" class="btn btn-secondary community-secondary-cta">查看热榜</a>
            </div>
        </div>
    </div>

    <div class="container community-layout">
        <!-- 主内容：帖子流 -->
        <div class="community-main">
            <section class="community-discovery-panel dashboard-card-v2">
                <!-- 搜索和筛选区 -->
                <div class="community-filter-bar">
                    <div class="community-search-box">
                        <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.35-4.35"></path>
                        </svg>
                        <input type="text" id="communitySearch" class="community-search-input" placeholder="搜索帖子、标签、作者..." value="<?= htmlspecialchars($searchQuery) ?>">
                    </div>
                    <div class="sort-tabs">
                        <a href="/community?sort=hot<?= $currentType ? '&type=' . $currentType : '' ?>" class="sort-tab <?= $sort === 'hot' ? 'active' : '' ?>">🔥 最热</a>
                        <a href="/community?sort=new<?= $currentType ? '&type=' . $currentType : '' ?>" class="sort-tab <?= $sort === 'new' || !$sort ? 'active' : '' ?>">🆕 最新</a>
                    </div>
                </div>

                <!-- 分类筛选器 -->
                <div class="category-filter">
                    <a href="/community<?= $sort ? '?sort=' . $sort : '' ?>" class="category-chip <?= !$currentType ? 'active' : '' ?>">
                        📋 全部 <span class="count"><?= number_format($stats['total_posts'] ?? 0) ?></span>
                    </a>
                    <?php foreach ($categoryStats as $cat): ?>
                    <a href="/community?type=<?= $cat['type'] ?><?= $sort ? '&sort=' . $sort : '' ?>" class="category-chip <?= $currentType === $cat['type'] ? 'active' : '' ?>">
                        <?= $cat['icon'] ?> <?= $cat['label'] ?> <span class="count"><?= number_format($cat['count']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- 当前筛选提示 -->
                <?php if ($currentTag): ?>
                <div class="active-filter-notice">
                    🏷️ 当前筛选标签：<strong>#<?= htmlspecialchars($currentTag) ?></strong>
                    <a href="/community<?= $sort ? '?sort=' . $sort : '' ?>" class="clear-filter">✕ 清除</a>
                </div>
                <?php endif; ?>
                <?php if ($searchQuery): ?>
                <div class="active-filter-notice search-notice">
                    🔍 搜索结果："<?= htmlspecialchars($searchQuery) ?>"
                    <a href="/community<?= $currentType ? '?type=' . $currentType : '' ?>" class="clear-filter">✕ 清除</a>
                </div>
                <?php endif; ?>
            </section>

            <!-- 帖子列表区域 -->
            <div class="posts-container" id="postsContainer" data-page="1" data-sort="<?= $sort ?>" data-type="<?= $currentType ?>" data-tag="<?= $currentTag ?>" data-search="<?= $searchQuery ?>">
                <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📝</div>
                    <p>暂无帖子，来发布第一篇吧！</p>
                    <a href="/community/create" class="btn btn-primary">发布帖子</a>
                </div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                    <div class="community-post-card dashboard-card-v2 <?= $post['is_pinned'] ? 'is-pinned' : '' ?> <?= $post['is_essence'] ? 'is-essence' : '' ?>" data-post-id="<?= $post['id'] ?>">
                        <div class="post-header">
                            <a href="/community/userProfile/<?= $post['user_id'] ?>" class="post-avatar-link">
                                <img src="<?= htmlspecialchars($post['user_avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="" class="post-avatar">
                            </a>
                            <div class="post-meta">
                                <a href="/community/userProfile/<?= $post['user_id'] ?>" class="post-author">
                                    <?= htmlspecialchars($post['user_name'] ?? '匿名用户') ?>
                                </a>
                                <span class="post-time"><?= timeAgo($post['created_at']) ?></span>
                            </div>
                            <?php if (!empty($post['type'])): ?>
                            <span class="post-type-badge type-<?= $post['type'] ?>">
                                <?= getPostTypeLabel($post['type']) ?>
                            </span>
                            <?php endif; ?>
                        </div>

                        <a href="/community/detail/<?= $post['id'] ?>" class="post-title-link">
                            <h3 class="post-title"><?= htmlspecialchars($post['title']) ?></h3>
                        </a>

                        <a href="/community/detail/<?= $post['id'] ?>" class="post-excerpt-link">
                            <p class="post-excerpt"><?= htmlspecialchars(strip_tags(mb_substr($post['content'], 0, 150))) ?><?= mb_strlen($post['content']) > 150 ? '...' : '' ?></p>
                        </a>

                        <?php if (!empty($post['tags']) && is_array($post['tags'])): ?>
                        <div class="post-tags">
                            <?php foreach ($post['tags'] as $tag): ?>
                            <a href="/community?tag=<?= urlencode($tag) ?>" class="post-tag">#<?= htmlspecialchars($tag) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="post-footer">
                            <div class="post-stats">
                                <span class="stat-item" title="浏览">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <?= number_format($post['view_count'] ?? 0) ?>
                                </span>
                                <span class="stat-item" title="点赞">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                    </svg>
                                    <?= number_format($post['like_count'] ?? 0) ?>
                                </span>
                                <span class="stat-item" title="回复">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                    </svg>
                                    <?= number_format($post['reply_count'] ?? 0) ?>
                                </span>
                            </div>
                            <div class="post-actions">
                                <button class="action-btn share-btn" onclick="sharePost(<?= $post['id'] ?>)" title="分享">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="18" cy="5" r="3"></circle>
                                        <circle cx="6" cy="12" r="3"></circle>
                                        <circle cx="18" cy="19" r="3"></circle>
                                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- 加载更多 -->
            <div class="load-more-container" id="loadMoreContainer">
                <button class="btn btn-secondary" id="loadMoreBtn">
                    <span class="btn-text">加载更多</span>
                    <span class="loading-spinner" style="display: none;">
                        <span class="spinner"></span> 加载中...
                    </span>
                </button>
            </div>
        </div>

        <!-- 侧栏：公告、热榜、标签、统计 -->
        <aside class="community-sidebar">
            <!-- 社区公告 -->
            <div class="dashboard-card-v2 community-card community-notice-card">
                <div class="card-header">
                    <span class="card-icon-v2 bg-system">📢</span>
                    <h3>社区公告</h3>
                </div>
                <div class="announcement-list">
                    <div class="announcement-item">
                        <span class="announcement-tag">置顶</span>
                        <a href="#" class="announcement-title">欢迎加入星夜阁社区，分享你的作品、灵感与经验</a>
                    </div>
                    <div class="announcement-item">
                        <span class="announcement-tag">规则</span>
                        <a href="#" class="announcement-title">发布前请先完善标题、标签与上下文，提升讨论质量</a>
                    </div>
                    <div class="announcement-item">
                        <span class="announcement-tag">推荐</span>
                        <a href="#" class="announcement-title">教程、案例拆解与工作流实录更容易进入精选区域</a>
                    </div>
                </div>
            </div>

            <!-- 活跃回复者 -->
            <?php if (!empty($activeRepliers)): ?>
            <div class="dashboard-card-v2 community-card">
                <div class="card-header">
                    <span class="card-icon-v2 bg-hot">🏆</span>
                    <h3>活跃创作者</h3>
                </div>
                <div class="active-repliers-list">
                    <?php foreach (array_slice($activeRepliers, 0, 5) as $index => $replier): ?>
                    <div class="active-replier">
                        <img src="<?= htmlspecialchars($replier['user_avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="" class="active-replier-avatar">
                        <div class="active-replier-info">
                            <a href="/community/userProfile/<?= $replier['user_id'] ?>" class="active-replier-name">
                                <?= htmlspecialchars($replier['user_name'] ?? '匿名用户') ?>
                            </a>
                            <span class="active-replier-meta"><?= $replier['reply_count'] ?> 条回复</span>
                        </div>
                        <span class="active-replier-rank <?= $index < 3 ? 'top' : '' ?>"><?= $index + 1 ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 今日热榜 -->
            <div class="dashboard-card-v2 community-card">
                <div class="card-header">
                    <span class="card-icon-v2 bg-hot">🔥</span>
                    <h3>今日热榜</h3>
                    <a href="/community/hot" style="margin-left: auto; font-size: 0.8rem; color: #5eead4; text-decoration: none;">查看全部 →</a>
                </div>
                <div class="hot-rank-list">
                    <?php foreach (array_slice($hotPosts, 0, 5) as $index => $post): ?>
                    <div class="hot-rank-item">
                        <span class="hot-rank-number rank-<?= $index < 3 ? ($index + 1) : 'other' ?>"><?= $index + 1 ?></span>
                        <div class="hot-rank-content">
                            <a href="/community/detail/<?= $post['id'] ?>" class="hot-rank-title"><?= htmlspecialchars($post['title']) ?></a>
                            <span class="hot-rank-meta"><?= $post['like_count'] ?> 赞 · <?= $post['reply_count'] ?> 回复</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 热门标签 -->
            <div class="dashboard-card-v2 community-card">
                <div class="card-header">
                    <span class="card-icon-v2 bg-essence">🏷️</span>
                    <h3>热门标签</h3>
                </div>
                <div class="tag-cloud">
                    <?php foreach ($popularTags as $tag): ?>
                    <a href="/community?tag=<?= urlencode($tag['tag']) ?>" class="tag-item">
                        <?= htmlspecialchars($tag['tag']) ?>
                        <span class="tag-count"><?= $tag['usage_count'] ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 社区统计 -->
            <div class="dashboard-card-v2 community-card">
                <div class="card-header">
                    <span class="card-icon-v2 bg-community">📊</span>
                    <h3>社区统计</h3>
                </div>
                <div class="stats-grid">
                    <div class="stat-item">
                        <span class="stat-value"><?= number_format($stats['total_posts'] ?? 0) ?></span>
                        <span class="stat-label">帖子</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value"><?= number_format($stats['total_replies'] ?? 0) ?></span>
                        <span class="stat-label">回复</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value"><?= number_format($stats['unique_users'] ?? 0) ?></span>
                        <span class="stat-label">用户</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <!-- 悬浮发布按钮 -->
    <button class="community-fab" onclick="location.href='/community/create'" title="发布帖子">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
    </button>
</div>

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
