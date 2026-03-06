<?php
/** @var string $currentPage */
$adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');
?>

<div class="ai-tabs-row">
    <div class="ai-tabs">
        <!-- 核心资源相关：渠道 / 模型 / 定价 / 嵌入 -->
        <a class="ai-tab <?= ($currentPage ?? '') === 'ai-channels' ? 'active' : '' ?>" href="/<?= $adminPrefix ?>/ai/channels">渠道与资源</a>
        <a class="ai-tab <?= ($currentPage ?? '') === 'ai-models' ? 'active' : '' ?>" href="/<?= $adminPrefix ?>/ai/models">模型管理</a>
        <a class="ai-tab <?= ($currentPage ?? '') === 'ai-model-prices' ? 'active' : '' ?>" href="/<?= $adminPrefix ?>/ai/model-prices">计费与定价</a>
        <a class="ai-tab <?= ($currentPage ?? '') === 'ai-embeddings' ? 'active' : '' ?>" href="/<?= $adminPrefix ?>/ai/embeddings">嵌入</a>

        <!-- 扩展能力：模板 / 智能体 / 审核 -->
        <a class="ai-tab <?= ($currentPage ?? '') === 'ai-templates' ? 'active' : '' ?>" href="/<?= $adminPrefix ?>/ai/templates">模板</a>
        <a class="ai-tab <?= ($currentPage ?? '') === 'ai-agents' ? 'active' : '' ?>" href="/<?= $adminPrefix ?>/ai/agents">智能体</a>
        <a class="ai-tab <?= ($currentPage ?? '') === 'ai-audits' ? 'active' : '' ?>" href="/<?= $adminPrefix ?>/ai/audits">审核</a>
    </div>
</div>

