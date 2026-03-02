<?php
/**
 * 用户中心侧边栏（LOGO + 用户信息 + 菜单）
 * 依赖变量：$siteLogo, $siteName, $isFestive, $shouldHideMenu, $user, $dropdownMembership,
 *          $dropdownLimits, $dropdownTodayConsumed, $dropdownTokenBalance, $currentPage
 */
use app\config\FrontendConfig;
?>

<!-- LOGO 区域：单独一块 -->
<aside class="sidebar" id="sidebar">
    <div class="region-logo">
        <a class="sidebar-brand" href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_CENTER) ?>">
            <img src="<?= htmlspecialchars($siteLogo) ?>" alt="<?= htmlspecialchars($siteName) ?>" class="sidebar-logo-img">
            <span class="sidebar-brand-name"><?= htmlspecialchars($siteName) ?></span>
            <?php if ($isFestive): ?>
                <span class="badge badge-festive">🏮 新春</span>
            <?php endif; ?>
        </a>
    </div>
    
    <?php if (!$shouldHideMenu): ?>
    <!-- 菜单栏区域：单独一块，可整体关闭 -->
    <div class="region-sidebar">
    <div class="sidebar-user uc-sidebar-user" id="sidebarUserDropdown" style="display: none;">
        <div class="sidebar-user-left" id="sidebarUserTrigger" role="button" tabindex="0" aria-haspopup="true" aria-expanded="false">
            <div class="sidebar-user-avatar">
                <?php if (!empty($user['avatar'])): ?>
                    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="头像">
                <?php else: ?>
                    <span class="avatar-placeholder"><?= mb_substr(htmlspecialchars($user['nickname'] ?? $user['username'] ?? '用'), 0, 1) ?></span>
                <?php endif; ?>
            </div>
            <div class="sidebar-user-meta">
                <div class="sidebar-user-name"><?= htmlspecialchars($user['nickname'] ?? $user['username'] ?? '用户') ?></div>
                <div class="sidebar-user-status"><?= $isFestive ? '🏮 灵感如泉' : '在线' ?></div>
            </div>
        </div>
        <div class="uc-avatar-dropdown" id="sidebarUserDropdownPanel" aria-hidden="true">
            <div class="dropdown-header">
                <div class="dropdown-avatar">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="">
                    <?php else: ?>
                        <span><?= mb_substr(htmlspecialchars($user['nickname'] ?? $user['username'] ?? '用'), 0, 1) ?></span>
                    <?php endif; ?>
                </div>
                <div class="dropdown-user-info">
                    <div class="dropdown-name"><?= htmlspecialchars($user['nickname'] ?? $user['username'] ?? '用户') ?></div>
                    <div class="dropdown-username">@<?= htmlspecialchars($user['username'] ?? $user['id'] ?? '') ?></div>
                </div>
            </div>
            <div class="dropdown-section">
                <div class="dropdown-row">
                    <span class="dropdown-label"><?= htmlspecialchars($dropdownMembership['level_name'] ?? '普通用户') ?></span>
                    <span class="dropdown-value"><?= ($user['status'] ?? '') === 'active' ? '正常' : htmlspecialchars($user['status'] ?? '正常') ?></span>
                </div>
                <div class="dropdown-row">
                    <span class="dropdown-label">包月会员：</span>
                    <span class="dropdown-value"><?= $dropdownMembership ? '已开通' : '未开通' ?></span>
                    <?php if (!$dropdownMembership): ?>
                        <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MEMBERSHIP) ?>" class="dropdown-link">开通</a>
                    <?php endif; ?>
                </div>
                <?php 
                $dailyLimit = (int)($dropdownLimits['daily_word_limit'] ?? FrontendConfig::USER_CENTER_DAILY_WORD_LIMIT_DEFAULT);
                $todayUsed = $dropdownTodayConsumed ?? 0;
                $tokenBalance = (int)($dropdownTokenBalance['balance'] ?? $user['token_balance'] ?? 0);
                ?>
                <div class="dropdown-row">
                    <span class="dropdown-label">今日额度：</span>
                    <span class="dropdown-value"><?= number_format($todayUsed) ?> / <?= number_format($dailyLimit) ?></span>
                </div>
                <div class="dropdown-row">
                    <span class="dropdown-label">总额度：</span>
                    <span class="dropdown-value"><?= number_format($tokenBalance) ?></span>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MEMBERSHIP_TOKEN_RECORDS) ?>" class="dropdown-link">详情→</a>
                </div>
            </div>
            <div class="dropdown-section">
                <div class="dropdown-row">
                    <span class="dropdown-label">邮箱：</span>
                    <span class="dropdown-value"><?= htmlspecialchars($user['email'] ?? '未绑定') ?></span>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_PROFILE_SETTINGS) ?>#email" class="dropdown-link">换绑</a>
                </div>
                <div class="dropdown-row">
                    <span class="dropdown-label">手机：</span>
                    <span class="dropdown-value"><?= !empty($user['phone']) ? preg_replace('/(\d{3})\d{4}(\d{4})/', '$1****$2', $user['phone']) : '未绑定' ?></span>
                </div>
                <div class="dropdown-row">
                    <span class="dropdown-label">微信：</span>
                    <span class="dropdown-value"><?= !empty($user['wechat_openid'] ?? null) ? '已绑定' : '绑定微信' ?></span>
                </div>
            </div>
            <div class="dropdown-section">
                <div class="dropdown-row">
                    <span class="dropdown-label">用户ID</span>
                    <span class="dropdown-value"><?= (int)($user['id'] ?? 0) ?></span>
                </div>
                <div class="dropdown-row">
                    <span class="dropdown-label">邀请码</span>
                    <span class="dropdown-value"><?= htmlspecialchars(strtoupper(substr(md5('uc_' . ($user['id'] ?? 0)), 0, 8))) ?></span>
                </div>
                <div class="dropdown-row">
                    <span class="dropdown-label">注册时间</span>
                    <span class="dropdown-value"><?= !empty($user['created_at']) ? date('Y/n/j', strtotime($user['created_at'])) : '-' ?></span>
                </div>
            </div>
            <div class="dropdown-actions dropdown-actions-bottom">
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_PROFILE_SETTINGS) ?>" class="dropdown-item">个人中心</a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_FRIEND) ?>" class="dropdown-item">交友</a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MEMBERSHIP) ?>" class="dropdown-item">会员与套餐</a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_LOGOUT) ?>" class="dropdown-item dropdown-item-danger">退出登录</a>
            </div>
        </div>
        <a class="sidebar-logout" href="<?= htmlspecialchars(FrontendConfig::ROUTE_LOGOUT) ?>" title="退出登录">
            <?= icon('logout', ['width' => '18', 'height' => '18']) ?>
        </a>
    </div>

    <div class="sidebar-menu-wrapper">
        <div class="sidebar-menu-card">
            <nav>
            <!-- 创作入口（所有页面都显示） -->
            <div class="menu-section">
                <div class="menu-section-title">创作</div>
                <?php if ($currentPage === 'novel' || $currentPage === 'novel_creation'): ?>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL) ?>" class="menu-item <?= ($currentPage === 'novel') ? 'active' : '' ?>">
                    <?= icon('book', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">我的小说<?= $isFestive ? ' 🏮' : '' ?></span>
                </a>
                <?php endif; ?>
                <?php if ($currentPage === 'ai_music'): ?>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>" class="menu-item active">
                    <?= icon('music', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">我的音乐项目</span>
                </a>
                <?php endif; ?>
                <?php if ($currentPage === 'anime_production'): ?>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>" class="menu-item active">
                    <?= icon('video', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">我的动漫项目</span>
                </a>
                <?php endif; ?>
                <?php if ($currentPage === 'general_features'): ?>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_GENERAL_FEATURES) ?>" class="menu-item active">
                    <?= icon('settings', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">通用功能</span>
                </a>
                <?php endif; ?>
                <?php if ($currentPage === 'community'): ?>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_COMMUNITY) ?>" class="menu-item active">
                    <?= icon('users', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">社区</span>
                </a>
                <?php endif; ?>
                <?php if (!in_array($currentPage, ['novel', 'novel_creation', 'ai_music', 'anime_production', 'general_features', 'community'])): ?>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL) ?>" class="menu-item <?= ($currentPage === 'novel' || $currentPage === 'novel_creation') ? 'active' : '' ?>">
                    <?= icon('book', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">我的小说<?= $isFestive ? ' 🏮' : '' ?></span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>" class="menu-item <?= ($currentPage === 'ai_music') ? 'active' : '' ?>">
                    <?= icon('music', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">我的音乐项目</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>" class="menu-item <?= ($currentPage === 'anime_production') ? 'active' : '' ?>">
                    <?= icon('video', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">我的动漫项目</span>
                </a>
                <?php endif; ?>
            </div>

            <?php if ($currentPage === 'novel_creation'): ?>
            <!-- 小说创作中心专用菜单 -->
            <div class="menu-section">
                <div class="menu-section-title">策划 & 设定</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/outline_generator" class="menu-item">
                    <?= icon('list', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">生成大纲</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/character_manager" class="menu-item">
                    <?= icon('users', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">角色管理</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_KNOWLEDGE) ?>" class="menu-item">
                    <?= icon('database', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">世界观 / 设定库</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">写作助手</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/editor" class="menu-item">
                    <?= icon('edit-3', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">智能续写</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/editor" class="menu-item">
                    <?= icon('refresh-cw', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">改写 / 扩写 / 润色</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/chapter_analysis" class="menu-item">
                    <?= icon('bar-chart-2', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">章节分析</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/book_analysis" class="menu-item">
                    <?= icon('book-open', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">拆书仿写</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">灵感小工具</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/opening_generator" class="menu-item">
                    <?= icon('star', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">黄金开篇生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/title_generator" class="menu-item">
                    <?= icon('type', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">书名生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/description_generator" class="menu-item">
                    <?= icon('file-text', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">简介生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/cheat_generator" class="menu-item">
                    <?= icon('zap', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">金手指设定</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/name_generator" class="menu-item">
                    <?= icon('tag', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">名字生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/short_story" class="menu-item">
                    <?= icon('book-open', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">短篇创作</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_SHORT_DRAMA) ?>" class="menu-item">
                    <?= icon('film', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">短剧剧本</span>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($currentPage === 'ai_music'): ?>
            <!-- 音乐创作中心专用菜单 -->
            <div class="menu-section">
                <div class="menu-section-title">灵感 & 歌词</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/lyrics_generator" class="menu-item">
                    <?= icon('file-text', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">歌词生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/lyrics_upload" class="menu-item">
                    <?= icon('upload', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">歌词上传 & 情感分析</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/inspiration" class="menu-item">
                    <?= icon('lightbulb', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">主题 / 情绪灵感板</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/sheet_upload" class="menu-item">
                    <?= icon('music', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">曲谱上传识别</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">旋律 & 编曲</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/melody_generator" class="menu-item">
                    <?= icon('music', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">旋律生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/humming_recognition" class="menu-item">
                    <?= icon('mic', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">哼唱识别成旋律</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/auto_arrangement" class="menu-item">
                    <?= icon('layers', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">自动编曲</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/chord_suggestion" class="menu-item">
                    <?= icon('sliders', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">和弦进行优化</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">音轨 & 人声</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/multi_track" class="menu-item">
                    <?= icon('sliders', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">多轨编辑器</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/vocal_synthesis" class="menu-item">
                    <?= icon('mic', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">AI 歌声合成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/vocal_tuning" class="menu-item">
                    <?= icon('settings', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">人声修音 / 降噪</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/stem_separation" class="menu-item">
                    <?= icon('git-branch', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">AI 音轨分离 / 融合</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">混音 & 母带 & 导出</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/auto_mix" class="menu-item">
                    <?= icon('sliders', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">自动混音</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/mastering" class="menu-item">
                    <?= icon('star', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">自动母带</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/export" class="menu-item">
                    <?= icon('download', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">导出设置</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>/mv_generator" class="menu-item">
                    <?= icon('video', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">生成音乐视频</span>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($currentPage === 'anime_production'): ?>
            <!-- 动漫创作中心专用菜单 -->
            <div class="menu-section">
                <div class="menu-section-title">企划 & 结构</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/create" class="menu-item">
                    <?= icon('file-text', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">企划方案生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/script_generator" class="menu-item">
                    <?= icon('edit', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">分集脚本生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/storyline" class="menu-item">
                    <?= icon('git-branch', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">主线 / 支线管理</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/foreshadowing" class="menu-item">
                    <?= icon('link', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">伏笔管理</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">视觉设定</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/character_design" class="menu-item">
                    <?= icon('user', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">角色设计</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/scene_design" class="menu-item">
                    <?= icon('image', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">场景设计</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/storyboard" class="menu-item">
                    <?= icon('film', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">分镜生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/action_suggestion" class="menu-item">
                    <?= icon('zap', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">动作 / 表情建议</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">动画 & 音视频</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/keyframe" class="menu-item">
                    <?= icon('image', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">动画关键帧方案</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/audio" class="menu-item">
                    <?= icon('music', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">配音 / 音效 / BGM方案</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/video_synthesis" class="menu-item">
                    <?= icon('video', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">视频合成方案</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/review" class="menu-item">
                    <?= icon('check-circle', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">审核与发布配置</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">短剧快速生成</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>/quick_generate" class="menu-item">
                    <?= icon('zap', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">一键生成短剧</span>
                </a>
            </div>
            <?php endif; ?>

            <?php if (!in_array($currentPage, ['novel_creation', 'ai_music', 'anime_production'])): ?>
            <!-- 其他页面的通用菜单 -->
            <div class="menu-section">
                <div class="menu-section-title">小说助手</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/editor" class="menu-item">
                    <?= icon('edit-3', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">智能编辑器</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/outline_generator" class="menu-item">
                    <?= icon('list', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">大纲生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/character_manager" class="menu-item">
                    <?= icon('users', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">角色管理</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/chapter_analysis" class="menu-item">
                    <?= icon('bar-chart-2', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">章节分析</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_PROMPTS) ?>" class="menu-item <?= ($currentPage === 'prompts') ? 'active' : '' ?>">
                    <?= icon('code', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">提示词工程</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_KNOWLEDGE) ?>" class="menu-item <?= ($currentPage === 'knowledge') ? 'active' : '' ?>">
                    <?= icon('database', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">知识库</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">工具箱</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_TEMPLATES) ?>" class="menu-item <?= ($currentPage === 'templates') ? 'active' : '' ?>">
                    <?= icon('file-text', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">模板库</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_AGENTS) ?>" class="menu-item <?= ($currentPage === 'agents') ? 'active' : '' ?>">
                    <?= icon('cpu', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">智能体</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_SHARE) ?>" class="menu-item <?= ($currentPage === 'share') ? 'active' : '' ?>">
                    <?= icon('share-2', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">资源分享</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">灵感与设定</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/opening_generator" class="menu-item">
                    <?= icon('star', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">黄金开篇</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/title_generator" class="menu-item">
                    <?= icon('type', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">书名生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/description_generator" class="menu-item">
                    <?= icon('file-text', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">简介生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/name_generator" class="menu-item">
                    <?= icon('tag', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">名字生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/character_generator" class="menu-item">
                    <?= icon('user-plus', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">人设生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/cheat_generator" class="menu-item">
                    <?= icon('zap', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">金手指生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_COVER_GENERATOR) ?>" class="menu-item">
                    <?= icon('image', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">封面描述</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/worldview_generator" class="menu-item">
                    <?= icon('globe', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">世界观生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/brainstorm_generator" class="menu-item">
                    <?= icon('lightbulb', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">脑洞生成</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/short_story" class="menu-item">
                    <?= icon('book-open', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">短篇创作</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_SHORT_DRAMA) ?>" class="menu-item">
                    <?= icon('film', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">短剧剧本</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">进阶创作</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL_CREATION) ?>/book_analysis" class="menu-item">
                    <?= icon('book-open', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">拆书仿写</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_RANKING) ?>" class="menu-item <?= ($currentPage === 'ranking') ? 'active' : '' ?>">
                    <?= icon('trending-up', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">排行榜</span>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($currentPage === 'general_features'): ?>
            <!-- 通用功能专用菜单 -->
            <div class="menu-section">
                <div class="menu-section-title">账户与配置</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_STORAGE) ?>" class="menu-item">
                    <?= icon('hard-drive', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">云存储空间</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_STARRY_NIGHT_CONFIG) ?>" class="menu-item">
                    <?= icon('sliders', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">引擎配置</span>
                </a>
            </div>
            <?php endif; ?>

            <?php if ($currentPage === 'community'): ?>
            <!-- 社区专用菜单 -->
            <div class="menu-section">
                <div class="menu-section-title">社区功能</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_CROWDFUNDING) ?>" class="menu-item">
                    <?= icon('heart', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">创作众筹</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_FEEDBACK) ?>" class="menu-item">
                    <?= icon('message-square', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">意见反馈</span>
                </a>
            </div>
            <?php endif; ?>

            <?php if (!in_array($currentPage, ['general_features', 'community'])): ?>
            <!-- 通用功能菜单（所有页面都显示，除了通用功能和社区页面） -->
            <div class="menu-section">
                <div class="menu-section-title">账户与配置</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_STORAGE) ?>" class="menu-item <?= ($currentPage === 'storage') ? 'active' : '' ?>">
                    <?= icon('hard-drive', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">云存储空间</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_STARRY_NIGHT_CONFIG) ?>" class="menu-item <?= ($currentPage === 'starry_night_config') ? 'active' : '' ?>">
                    <?= icon('sliders', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">引擎配置</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">社区功能</div>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_CROWDFUNDING) ?>" class="menu-item <?= ($currentPage === 'crowdfunding') ? 'active' : '' ?>">
                    <?= icon('heart', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">创作众筹</span>
                </a>
                <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_FEEDBACK) ?>" class="menu-item <?= ($currentPage === 'feedback') ? 'active' : '' ?>">
                    <?= icon('message-square', ['width' => '20', 'height' => '20']) ?>
                    <span class="nav-text">意见反馈</span>
                </a>
            </div>
            <?php endif; ?>
            </nav>
        </div>
    </div>
    </div>
    <?php endif; ?>
</aside>

