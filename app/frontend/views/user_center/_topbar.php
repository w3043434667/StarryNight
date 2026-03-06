<?php
/**
 * 用户中心顶部导航栏（模式切换 + 顶部通知 + 用户操作区）
 * 依赖变量：$topBarNotice, $topBarNoticeItems, $allNoticesForModal, $topBarMarqueeText,
 *          $announcementUnreadCount, $tutorialUrl, $user, $isFestive
 */
use app\config\FrontendConfig;
use app\models\Setting;
?>

<?php
// 统一处理顶部栏显示用的昵称、首字、在线状态与初始头像颜色、ID、会员信息
$rawNickname = trim((string)($user['nickname'] ?? ''));
$displayUserId = (int)($user['id'] ?? 0);

// 如果用户没有设置昵称，则基于用户 ID 生成一个“看起来随机但全站唯一且稳定”的初始昵称
if ($rawNickname === '') {
    $baseName = '星夜用户';
    if ($displayUserId > 0) {
        // 利用用户 ID 生成一个短标签，既保证不同用户之间不重复，又避免每次请求都变
        $hash = strtoupper(substr(dechex(crc32('nick_' . $displayUserId)), 0, 4));
        $displayName = $baseName . '#' . $hash;
    } else {
        // 没有 ID 时退化为一个通用昵称
        $displayName = $baseName;
    }
} else {
    $displayName = $rawNickname;
}

$displayInitial = mb_substr($displayName, 0, 1);

$rawStatus = (string)($user['status'] ?? '');
$isOnline = ($rawStatus === 'active');
$statusClass = $isOnline ? 'status-online' : 'status-offline';
$statusText = $isFestive ? '' : ($isOnline ? '在线' : '离线');

// 顶部栏会员信息：等级名称 + 后台上传的会员图标（如果有）
$membershipLevelName = (string)($dropdownMembership['level_name'] ?? '普通用户');
$membershipIconUrl = !empty($dropdownMembership['icon_url'] ?? null)
    ? (string)$dropdownMembership['icon_url']
    : null;

// 根据用户 ID 生成稳定的初始头像颜色索引（0-5）
$userIdForColor = (int)($user['id'] ?? 0);
$colorIndex = $userIdForColor >= 0 ? $userIdForColor % 6 : 0;
$avatarColorClass = 'avatar-color-' . $colorIndex;
?>

<!-- 顶部导航栏区域：单独一块 -->
<div class="region-topbar">
<header class="top-bar">
    <div class="top-bar-left">
        <button class="top-bar-mode-toggle" id="topBarModeToggle" type="button">
            <span class="mode-toggle-icon">
                <?= icon('grid', ['width' => '18', 'height' => '18']) ?>
            </span>
            <span class="mode-toggle-text">创作模式</span>
        </button>
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <div class="mode-switch-menu" id="modeSwitchMenu" aria-hidden="true">
            <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_NOVEL) ?>" class="mode-switch-item">
                <span class="mode-switch-item-label">小说创作</span>
            </a>
            <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MUSIC_PROJECT_LIST) ?>" class="mode-switch-item">
                <span class="mode-switch-item-label">音乐创作</span>
            </a>
            <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_ANIME_PROJECT_LIST) ?>" class="mode-switch-item">
                <span class="mode-switch-item-label">动漫制作</span>
            </a>
            <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_COVER_GENERATOR) ?>" class="mode-switch-item">
                <span class="mode-switch-item-label">AI绘画</span>
            </a>
            <div class="mode-switch-divider"></div>
            <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_GENERAL_FEATURES) ?>" class="mode-switch-item">
                <span class="mode-switch-item-label">通用功能</span>
            </a>
            <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_COMMUNITY) ?>" class="mode-switch-item">
                <span class="mode-switch-item-label">社区</span>
            </a>
            <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_CENTER) ?>" class="mode-switch-item">
                <span class="mode-switch-item-label">用户中心</span>
            </a>
        </div>
    </div>
    
    <div class="top-bar-center">
        <?php if (!empty($topBarNotice) && !empty($topBarNoticeItems)): ?>
            <?php
                $priority = (int)($topBarNotice['priority'] ?? 0);
                if ($priority >= FrontendConfig::NOTICE_PRIORITY_HIGH) {
                    $noticeLevel = 'high';
                    $noticeLabel = '重要通知';
                } elseif ($priority >= FrontendConfig::NOTICE_PRIORITY_MEDIUM) {
                    $noticeLevel = 'medium';
                    $noticeLabel = '提醒';
                } else {
                    $noticeLevel = 'low';
                    $noticeLabel = '提示';
                }
                $noticeText = (string)($topBarMarqueeText ?? '');
            ?>
            <div class="top-bar-notice-pill notice-level-<?= htmlspecialchars($noticeLevel) ?>" id="topBarNoticePill" data-all-notices='<?= htmlspecialchars(json_encode($allNoticesForModal, JSON_UNESCAPED_UNICODE)) ?>' style="cursor: pointer;" title="点击查看所有通知">
                <span class="notice-pill-label"><?= htmlspecialchars($noticeLabel) ?></span>
                <span class="notice-pill-content">
                    <span class="notice-pill-content-inner" id="topBarNoticeMarqueeText" data-notice-items='<?= htmlspecialchars(json_encode($topBarNoticeItems, JSON_UNESCAPED_UNICODE)) ?>'>
                        <?= htmlspecialchars($noticeText) ?>
                    </span>
                </span>
            </div>
        <?php else: ?>
            <div class="top-bar-notice-pill top-bar-notice-pill-empty">
                <span class="notice-pill-content">
                    <span class="notice-pill-content-inner" style="padding-left: 0; animation: none;">
                        暂无通知
                    </span>
                </span>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="user-actions">
        <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_CHAT) ?>" class="icon-btn" title="对话">
            <?= icon('message-circle', ['width' => '18', 'height' => '18']) ?>
            <span class="icon-btn-text">对话</span>
        </a>
        <button type="button" class="icon-btn" id="messageModalBtn" title="消息" style="position: relative;">
            <?= icon('mail', ['width' => '18', 'height' => '18']) ?>
            <span class="icon-btn-text">消息</span>
        </button>
        <button type="button" class="icon-btn" id="noticeModalBtn" title="通知" style="position: relative;">
            <?= icon('bell', ['width' => '18', 'height' => '18']) ?>
            <span class="icon-btn-text">通知</span>
            <?php if ($announcementUnreadCount > 0): ?>
                <span class="unread-count" style="position: absolute; top: 6px; right: 6px; width: 18px; height: 18px; background: #ef4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #fff; font-weight: 600; border: 2px solid var(--bg-sidebar, rgba(15, 23, 42, 0.7));">
                    <?= $announcementUnreadCount > 99 ? '99+' : $announcementUnreadCount ?>
                </span>
            <?php endif; ?>
        </button>
        <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MEMBERSHIP_RECHARGE) ?>" class="icon-btn hide-mobile user-action-collapsible" title="充值">
            <?= icon('credit-card', ['width' => '18', 'height' => '18']) ?>
            <span class="icon-btn-text">充值</span>
        </a>
        <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_HISTORY) ?>" class="icon-btn hide-mobile user-action-collapsible" title="历史">
            <?= icon('clock', ['width' => '18', 'height' => '18']) ?>
            <span class="icon-btn-text">历史</span>
        </a>
        <a href="<?= htmlspecialchars($tutorialUrl) ?>" class="icon-btn hide-mobile user-action-collapsible" title="教程" <?= strpos($tutorialUrl, 'http') === 0 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
            <?= icon('book-open', ['width' => '18', 'height' => '18']) ?>
            <span class="icon-btn-text">教程</span>
        </a>
        <!-- 移动端"更多"按钮 -->
        <div class="user-actions-more hide-desktop">
            <button type="button" class="icon-btn" id="userActionsMoreBtn" title="更多">
                <?= icon('more-horizontal', ['width' => '18', 'height' => '18']) ?>
                <span class="icon-btn-text">更多</span>
            </button>
            <div class="uc-avatar-dropdown user-actions-more-dropdown" id="userActionsMoreDropdownPanel" aria-hidden="true">
                <div class="dropdown-actions">
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MEMBERSHIP_RECHARGE) ?>" class="dropdown-item">
                        <?= icon('credit-card', ['width' => '16', 'height' => '16']) ?>
                        <span>充值</span>
                    </a>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_HISTORY) ?>" class="dropdown-item">
                        <?= icon('clock', ['width' => '16', 'height' => '16']) ?>
                        <span>历史记录</span>
                    </a>
                    <a href="<?= htmlspecialchars($tutorialUrl) ?>" class="dropdown-item" <?= strpos($tutorialUrl, 'http') === 0 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <?= icon('book-open', ['width' => '16', 'height' => '16']) ?>
                        <span>使用教程</span>
                    </a>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_STORAGE) ?>" class="dropdown-item">
                        <?= icon('hard-drive', ['width' => '16', 'height' => '16']) ?>
                        <span>云存储空间</span>
                    </a>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_STARRY_NIGHT_CONFIG) ?>" class="dropdown-item">
                        <?= icon('sliders', ['width' => '16', 'height' => '16']) ?>
                        <span>引擎配置</span>
                    </a>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_FEEDBACK) ?>" class="dropdown-item">
                        <?= icon('message-square', ['width' => '16', 'height' => '16']) ?>
                        <span>意见反馈</span>
                    </a>
                </div>
            </div>
        </div>
        <div class="top-bar-settings-wrapper hide-mobile user-action-collapsible" id="topBarSettingsDropdown">
            <button type="button" class="icon-btn" id="topBarSettingsBtn" title="设置">
                <?= icon('settings', ['width' => '18', 'height' => '18']) ?>
                <span class="icon-btn-text">设置</span>
            </button>
            <div class="uc-avatar-dropdown" id="topBarSettingsDropdownPanel" aria-hidden="true">
                <div class="dropdown-actions">
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_STORAGE) ?>" class="dropdown-item">
                        <?= icon('hard-drive', ['width' => '16', 'height' => '16']) ?>
                        <span>云存储空间</span>
                    </a>
                    <a href="/user_center/api_settings" class="dropdown-item">
                        <?= icon('sliders', ['width' => '16', 'height' => '16']) ?>
                        <span>API &amp; 模型设置</span>
                    </a>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_USER_STARRY_NIGHT_CONFIG) ?>" class="dropdown-item">
                        <?= icon('sliders', ['width' => '16', 'height' => '16']) ?>
                        <span>引擎配置</span>
                    </a>
                    <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_FEEDBACK) ?>" class="dropdown-item">
                        <?= icon('message-square', ['width' => '16', 'height' => '16']) ?>
                        <span>意见反馈</span>
                    </a>
                </div>
            </div>
        </div>
        <div class="top-bar-user" id="topBarUserDropdown">
            <div class="top-bar-user-trigger" id="topBarUserTrigger" role="button" tabindex="0" aria-haspopup="true" aria-expanded="false">
                <div class="top-bar-user-avatar <?= htmlspecialchars($avatarColorClass) ?>">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="头像">
                    <?php else: ?>
                        <span class="avatar-placeholder"><?= htmlspecialchars($displayInitial) ?></span>
                    <?php endif; ?>
                </div>
                <div class="top-bar-user-meta">
                    <!-- 第一行：会员信息（图标 + 等级名称） -->
                    <div class="top-bar-user-membership">
                        <?php if (!empty($membershipIconUrl)): ?>
                            <img src="<?= htmlspecialchars($membershipIconUrl) ?>" alt="会员" class="top-bar-user-membership-icon">
                        <?php else: ?>
                            <!-- 没有上传图标时的简洁默认图标 -->
                            <span class="top-bar-user-membership-icon-fallback">
                                <?= icon('star', ['width' => '14', 'height' => '14']) ?>
                            </span>
                        <?php endif; ?>
                        <span class="top-bar-user-membership-label">
                            <?= htmlspecialchars($membershipLevelName) ?>
                        </span>
                    </div>

                    <!-- 第二行：昵称 -->
                    <div class="top-bar-user-name-row">
                        <div class="top-bar-user-name"><?= htmlspecialchars($displayName) ?></div>
                    </div>

                    <!-- 第三行：ID 在前，在线状态在后 -->
                    <div class="top-bar-user-status-row">
                        <?php if ($displayUserId > 0): ?>
                            <span class="top-bar-user-id">id: <?= $displayUserId ?></span>
                        <?php endif; ?>
                        <span class="top-bar-user-status <?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($statusText) ?></span>
                    </div>
                </div>
            </div>
            <div class="uc-avatar-dropdown" id="topBarUserDropdownPanel" aria-hidden="true">
                <div class="dropdown-header">
                    <div class="dropdown-avatar <?= htmlspecialchars($avatarColorClass) ?>">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="">
                        <?php else: ?>
                            <span><?= htmlspecialchars($displayInitial) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-user-info">
                        <div class="dropdown-name"><?= htmlspecialchars($displayName) ?></div>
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
                    // 站内货币名称由后台"基础设置 - 货币名称"控制，余额使用星夜币余额
                    $currencyName = Setting::get('currency_name') ?: '星夜币';
                    $tokenBalance = (float)($dropdownTokenBalance['balance'] ?? 0);
                    ?>
                    <div class="dropdown-row">
                        <span class="dropdown-label">今日额度（免费渠道）：</span>
                        <span class="dropdown-value"><?= number_format($todayUsed) ?> / <?= number_format($dailyLimit) ?></span>
                    </div>
                    <div class="dropdown-row">
                        <span class="dropdown-label"><?= htmlspecialchars($currencyName) ?>：</span>
                        <span class="dropdown-value"><?= number_format($tokenBalance, 0) ?></span>
                        <a href="<?= htmlspecialchars(FrontendConfig::ROUTE_MEMBERSHIP_RECHARGE) ?>" class="dropdown-link">充值→</a>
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
        </div>
    </div>
</header>

</div>

