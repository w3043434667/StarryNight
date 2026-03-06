<?php
/** @var int $user_id */
/** @var array $user */
/** @var array $post */
/** @var array $replies */
/** @var int $repliesTotal */
/** @var array $relatedPosts */
/** @var array $authorOtherPosts */
/** @var bool $isFriend */

// 注册CSS和JS到布局
$GLOBALS['page_css'][] = '/web/default/assets/css/pages/community/detail.css';
$GLOBALS['page_js'][] = '/static/frontend/web/js/community/detail.js';
?>
<div class="page-creation-center page-community-detail" data-post-id="<?= $post['id'] ?>">
    <!-- 顶部导航 -->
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
            <div class="header-actions">
                <?php if ($post['user_id'] == $user_id): ?>
                <a href="/community/edit/<?= $post['id'] ?>" class="btn btn-secondary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    编辑
                </a>
                <?php endif; ?>
                <button class="btn btn-secondary share-btn" onclick="sharePost(<?= $post['id'] ?>)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="18" cy="5" r="3"></circle>
                        <circle cx="6" cy="12" r="3"></circle>
                        <circle cx="18" cy="19" r="3"></circle>
                    </svg>
                    分享
                </button>
            </div>
        </div>
    </div>

    <div class="post-hero-shell">
        <div class="container post-hero-card">
            <div class="post-hero-main">
                <span class="post-hero-badge">帖子详情</span>
                <h1 class="post-hero-title"><?php echo htmlspecialchars($post['title']); ?></h1>
                <div class="post-hero-meta">
                    <span><?php echo timeAgo($post['created_at']); ?></span>
                    <span><?php echo number_format($post['view_count'] ?? 0); ?> 次浏览</span>
                    <span><?php echo number_format($repliesTotal ?? 0); ?> 条回复</span>
                    <?php if (!empty($post['type'])): ?>
                    <span class="post-type-badge type-<?php echo $post['type']; ?>">
                        <?php echo getPostTypeLabel($post['type']); ?>
                    </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($post['tags']) && is_array($post['tags'])): ?>
                <div class="post-hero-tags">
                    <?php foreach ($post['tags'] as $tag): ?>
                    <a href="/community?tag=<?php echo urlencode($tag); ?>" class="post-hero-tag">#<?php echo htmlspecialchars($tag); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="post-hero-actions">
                <a href="#repliesList" class="btn btn-primary">立即回复</a>
                <a href="/community?sort=hot" class="btn btn-secondary">查看热帖</a>
            </div>
        </div>
    </div>

    <div class="container dashboard-v2">
        <div class="dashboard-grid-v2">
            <!-- 左侧：帖子内容 -->
            <div class="main-content">
                <!-- 帖子主卡片 -->
                <div class="dashboard-card-v2 post-detail-card" data-post-id="<?= $post['id'] ?>">
                    <!-- 帖子头部 -->
                    <div class="post-detail-header">
                        <div class="author-info">
                            <a href="/community/userProfile/<?= $post['user_id'] ?>" class="author-avatar-link">
                                <img src="<?= htmlspecialchars($post['user_avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="" class="author-avatar">
                                <?php if ($isFriend): ?>
                                <span class="friend-badge" title="好友">👥</span>
                                <?php endif; ?>
                            </a>
                            <div class="author-meta">
                                <div class="author-name-row">
                                    <a href="/community/userProfile/<?= $post['user_id'] ?>" class="author-name">
                                        <?= htmlspecialchars($post['user_name'] ?? '匿名用户') ?>
                                    </a>
                                    <?php if ($isFriend): ?>
                                    <a href="/friend" class="friend-link">好友</a>
                                    <?php elseif ($post['user_id'] != $user_id): ?>
                                    <button class="add-friend-btn" onclick="addFriend(<?= $post['user_id'] ?>)">
                                        + 好友
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <div class="post-meta-row">
                                    <span class="post-time"><?= timeAgo($post['created_at']) ?></span>
                                    <span class="post-views"><?= number_format($post['view_count'] ?? 0) ?> 次浏览</span>
                                    <?php if (!empty($post['type'])): ?>
                                    <span class="post-type-badge type-<?= $post['type'] ?>">
                                        <?= getPostTypeLabel($post['type']) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- 私信按钮（如果是好友） -->
                        <?php if ($isFriend): ?>
                        <a href="/friend" class="btn btn-secondary message-btn" title="发私信">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            私信
                        </a>
                        <?php endif; ?>
                    </div>

                    <!-- 帖子标题 -->

                    <!-- 帖子内容 -->
                    <div class="post-detail-content">
                        <?= nl2br(htmlspecialchars($post['content'])) ?>
                    </div>

                    <!-- 附件 -->
                    <?php if (!empty($post['attachments']) && is_array($post['attachments'])): ?>
                    <div class="post-attachments">
                        <h4>附件</h4>
                        <div class="attachments-list">
                            <?php foreach ($post['attachments'] as $attachment): ?>
                            <a href="<?= htmlspecialchars($attachment['url'] ?? '#') ?>" class="attachment-item" target="_blank">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                </svg>
                                <?= htmlspecialchars($attachment['name'] ?? '附件') ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- 标签 -->
                    <?php if (!empty($post['tags']) && is_array($post['tags'])): ?>
                    <div class="post-tags">
                        <?php foreach ($post['tags'] as $tag): ?>
                        <a href="/community?tag=<?= urlencode($tag) ?>" class="post-tag">#<?= htmlspecialchars($tag) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- 互动按钮 -->
                    <div class="post-actions-bar">
                        <button class="action-btn-primary like-btn" onclick="toggleLike(<?= $post['id'] ?>)">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                            <span class="action-count"><?= number_format($post['like_count'] ?? 0) ?></span>
                            点赞
                        </button>
                        <button class="action-btn-primary favorite-btn" onclick="toggleFavorite(<?= $post['id'] ?>)">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                            </svg>
                            收藏
                        </button>
                        <button class="action-btn-primary" onclick="document.getElementById('replyInput').focus()">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            回复
                        </button>
                    </div>
                </div>

                <!-- 回复区域 -->
                <div class="dashboard-card-v2 replies-section">
                    <div class="replies-header">
                        <h3>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            回复
                            <span class="replies-count">(<?= $repliesTotal ?>)</span>
                        </h3>
                    </div>

                    <!-- 回复输入框 -->
                    <div class="reply-input-area">
                        <div class="reply-user-avatar">
                            <img src="<?= htmlspecialchars($user['avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="">
                        </div>
                        <div class="reply-input-wrapper">
                            <textarea id="replyInput" class="reply-textarea" placeholder="写下你的回复... 支持 @提及好友" rows="3"></textarea>
                            <div class="reply-toolbar">
                                <div class="toolbar-left">
                                    <button class="toolbar-btn" onclick="insertMention()" title="@提及">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="4"></circle>
                                            <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
                                        </svg>
                                    </button>
                                    <button class="toolbar-btn" title="表情">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                                            <line x1="9" y1="9" x2="9.01" y2="9"></line>
                                            <line x1="15" y1="9" x2="15.01" y2="9"></line>
                                        </svg>
                                    </button>
                                </div>
                                <button class="btn btn-primary" onclick="submitReply()">
                                    发布回复
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 回复列表 -->
                    <div class="replies-list" id="repliesList">
                        <?php if (empty($replies)): ?>
                        <div class="replies-empty">
                            <p>暂无回复，来说几句吧～</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($replies as $reply): ?>
                            <div class="reply-item" data-reply-id="<?= $reply['id'] ?>">
                                <div class="reply-avatar">
                                    <img src="<?= htmlspecialchars($reply['user_avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="">
                                </div>
                                <div class="reply-content">
                                    <div class="reply-header">
                                        <a href="/community/userProfile/<?= $reply['user_id'] ?>" class="reply-author">
                                            <?= htmlspecialchars($reply['user_name'] ?? '匿名用户') ?>
                                        </a>
                                        <?php if ($reply['user_id'] == $post['user_id']): ?>
                                        <span class="author-badge">楼主</span>
                                        <?php endif; ?>
                                        <span class="reply-time"><?= timeAgo($reply['created_at']) ?></span>
                                    </div>
                                    <div class="reply-body">
                                        <?= nl2br(htmlspecialchars($reply['content'])) ?>
                                    </div>
                                    <div class="reply-footer">
                                        <button class="reply-action-btn" onclick="likeReply(<?= $reply['id'] ?>)">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                            </svg>
                                            <?= number_format($reply['like_count'] ?? 0) ?>
                                        </button>
                                        <button class="reply-action-btn" onclick="replyTo(<?= $reply['id'] ?>, '<?= htmlspecialchars($reply['user_name'] ?? '匿名') ?>')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                            </svg>
                                            回复
                                        </button>
                                        <?php if ($reply['user_id'] == $user_id || $post['user_id'] == $user_id): ?>
                                        <button class="reply-action-btn delete-btn" onclick="deleteReply(<?= $reply['id'] ?>)">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            </svg>
                                            删除
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if ($repliesTotal > 20): ?>
                    <div class="load-more-replies">
                        <button class="btn btn-secondary" onclick="loadMoreReplies()">加载更多回复</button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 右侧：侧边栏 -->
            <div class="right-sidebar">
                <!-- 作者信息 -->
                <div class="dashboard-card-v2">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-community">👤</span>
                        <h3>关于作者</h3>
                    </div>
                    <div class="author-profile">
                        <a href="/community/userProfile/<?= $post['user_id'] ?>" class="author-profile-avatar">
                            <img src="<?= htmlspecialchars($post['user_avatar'] ?? '/static/admin/img/default-avatar.png') ?>" alt="">
                        </a>
                        <a href="/community/userProfile/<?= $post['user_id'] ?>" class="author-profile-name">
                            <?= htmlspecialchars($post['user_name'] ?? '匿名用户') ?>
                        </a>
                        <?php if ($isFriend): ?>
                        <span class="friend-status">👥 好友</span>
                        <a href="/friend" class="btn btn-secondary btn-sm message-btn">
                            发私信
                        </a>
                        <?php elseif ($post['user_id'] != $user_id): ?>
                        <button class="btn btn-primary btn-sm" onclick="addFriend(<?= $post['user_id'] ?>)">
                            + 加好友
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 作者其他帖子 -->
                <?php if (!empty($authorOtherPosts)): ?>
                <div class="dashboard-card-v2">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-essence">📝</span>
                        <h3>作者的其他帖子</h3>
                    </div>
                    <div class="related-posts-list">
                        <?php foreach (array_slice($authorOtherPosts, 0, 5) as $otherPost): ?>
                        <?php if ($otherPost['id'] != $post['id']): ?>
                        <a href="/community/detail/<?= $otherPost['id'] ?>" class="related-post-item">
                            <span class="related-post-title"><?= htmlspecialchars($otherPost['title']) ?></span>
                            <span class="related-post-meta"><?= number_format($otherPost['view_count'] ?? 0) ?> 浏览</span>
                        </a>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 相关推荐 -->
                <?php if (!empty($relatedPosts)): ?>
                <div class="dashboard-card-v2">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-hot">🔥</span>
                        <h3>相关推荐</h3>
                    </div>
                    <div class="related-posts-list">
                        <?php foreach ($relatedPosts as $relatedPost): ?>
                        <a href="/community/detail/<?= $relatedPost['id'] ?>" class="related-post-item">
                            <span class="related-post-title"><?= htmlspecialchars($relatedPost['title']) ?></span>
                            <span class="related-post-meta"><?= number_format($relatedPost['like_count'] ?? 0) ?> 赞</span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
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
