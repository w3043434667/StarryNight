<?php
/**
 * AI绘画 - 无权限页面
 */
?>
<div class="permission-denied-container">
    <div class="permission-denied-card">
        <div class="permission-icon">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
        </div>
        <h2 class="permission-title">无权限访问</h2>
        <p class="permission-message"><?= htmlspecialchars($message ?? '您当前没有权限使用AI绘画功能') ?></p>
        <div class="permission-actions">
            <a href="/membership" class="btn btn-primary">升级会员</a>
            <a href="/user_center" class="btn btn-secondary">返回用户中心</a>
        </div>
    </div>
</div>
