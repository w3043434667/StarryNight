<?php
/** @var int $user_id */
/** @var array $user */
?>
<div class="page-creation-center">
    <div class="page-header">
        <div class="container center-header-row">
            <div>
                <h1>星夜社区</h1>
                <p>测试页面 - 如果看到这个说明视图渲染正常</p>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="dashboard-card-v2">
            <h3>调试信息</h3>
            <p>User ID: <?= $user_id ?? 'N/A' ?></p>
            <p>User: <?= isset($user) ? htmlspecialchars($user['username'] ?? 'Unknown') : 'N/A' ?></p>
            <p>Sort: <?= isset($sort) ? htmlspecialchars($sort) : 'N/A' ?></p>
            <p>Hot Posts: <?= isset($hotPosts) ? count($hotPosts) : 'N/A' ?></p>
            <p>Posts: <?= isset($posts) ? (is_array($posts) ? count($posts) : 'not array') : 'N/A' ?></p>
            <p>Popular Tags: <?= isset($popularTags) ? count($popularTags) : 'N/A' ?></p>
            <p>Stats: <?= isset($stats) ? 'loaded' : 'N/A' ?></p>
            <p>Active Repliers: <?= isset($activeRepliers) ? count($activeRepliers) : 'N/A' ?></p>
        </div>
    </div>
</div>
