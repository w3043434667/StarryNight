<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

// 按分类组织智能体
$agentsByCategory = [];
if (!empty($agents ?? [])) {
    foreach ($agents as $agent) {
        $category = $agent['category'] ?? 'other';
        if (!isset($agentsByCategory[$category])) {
            $agentsByCategory[$category] = [];
        }
        $agentsByCategory[$category][] = $agent;
    }
}
?>
<div class="page-agents">
    <div class="page-header">
        <div class="container">
            <h1 class="page-title">智能体库</h1>
            <p class="page-subtitle">发现和使用强大的AI智能体助手</p>
        </div>
    </div>

    <div class="container">
        <div class="agents-filters">
            <div class="search-box">
                <form method="GET" action="/agents" class="search-form">
                    <div class="search-input-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" value="<?= $h($searchTerm ?? '') ?>" placeholder="搜索智能体名称、描述...">
                    </div>
                    <button type="submit" class="btn btn-primary">搜索</button>
                </form>
            </div>
            
            <div class="filter-tabs">
                <a href="/agents" class="filter-tab <?= !isset($currentCategory) ? 'active' : '' ?>">
                    <i class="fas fa-th"></i>
                    全部
                </a>
                <?php foreach ($categories ?? [] as $key => $label): ?>
                    <a href="/agents?category=<?= $h($key) ?>" class="filter-tab <?= ($currentCategory ?? '') === $key ? 'active' : '' ?>">
                        <?php
                        $iconMap = [
                            'editor' => 'fa-edit',
                            'plot' => 'fa-book',
                            'character' => 'fa-user-friends',
                            'dialogue' => 'fa-comments',
                            'worldview' => 'fa-globe',
                            'other' => 'fa-cog'
                        ];
                        $icon = $iconMap[$key] ?? 'fa-cog';
                        ?>
                        <i class="fas <?= $icon ?>"></i>
                        <?= $h($label) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($agents ?? [])): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-robot"></i>
                </div>
                <h3>暂无智能体</h3>
                <p>还没有创建任何智能体，快来创建第一个吧！</p>
                <?php if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in']): ?>
                    <a href="/agents/create" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        创建智能体
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php if (!isset($currentCategory)): ?>
                <!-- 显示所有分类 -->
                <?php foreach ($agentsByCategory as $category => $categoryAgents): ?>
                    <div class="category-section">
                        <div class="category-header">
                            <div class="category-info">
                                <?php
                                $icon = $iconMap[$category] ?? 'fa-cog';
                                ?>
                                <div class="category-icon">
                                    <i class="fas <?= $icon ?>"></i>
                                </div>
                                <h2 class="category-title"><?= $h($categories[$category] ?? $category) ?></h2>
                                <span class="category-count"><?= count($categoryAgents) ?> 个智能体</span>
                            </div>
                            <a href="/agents?category=<?= $h($category) ?>" class="view-all-link">
                                查看全部 <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                        
                        <div class="agents-grid">
                            <?php 
                            $categoryAgents = array_slice($categoryAgents, 0, 3); // 每个分类最多显示3个
                            foreach ($categoryAgents as $agent): 
                            ?>
                                <div class="agent-card card card-hover">
                                    <div class="agent-card-header">
                                        <div class="agent-category">
                                            <span class="category-icon">
                                                <i class="fas <?= $iconMap[$agent['category']] ?? 'fa-cog' ?>"></i>
                                            </span>
                                            <?= $h($categories[$agent['category']] ?? $agent['category']) ?>
                                        </div>
                                        <div class="agent-stats">
                                            <span class="stat-item">
                                                <i class="fas fa-eye"></i>
                                                <?= number_format($agent['usage_count'] ?? 0) ?>
                                            </span>
                                            <span class="stat-item">
                                                <i class="fas fa-star"></i>
                                                <?= number_format($agent['rating'] ?? 0, 1) ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="agent-card-body">
                                        <h3 class="agent-title">
                                            <a href="/agents/<?= $h($agent['id']) ?>"><?= $h($agent['name']) ?></a>
                                        </h3>
                                        <p class="agent-description"><?= $h(mb_substr($agent['description'] ?? '', 0, 120)) ?><?= mb_strlen($agent['description'] ?? '') > 120 ? '...' : '' ?></p>
                                        
                                        <?php if (!empty($agent['abilities'])): ?>
                                            <div class="agent-abilities">
                                                <?php 
                                                $abilities = is_array($agent['abilities']) ? $agent['abilities'] : explode(',', $agent['abilities']);
                                                $abilities = array_slice($abilities, 0, 3);
                                                ?>
                                                <?php foreach ($abilities as $ability): ?>
                                                    <span class="ability-tag"><?= $h(trim($ability)) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="agent-card-footer">
                                        <div class="agent-author">
                                            <div class="author-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="author-info">
                                                <span class="author-name"><?= $h($agent['user_nickname'] ?? $agent['username'] ?? '匿名') ?></span>
                                                <span class="created-time"><?= date('Y-m-d', strtotime($agent['created_at'])) ?></span>
                                            </div>
                                        </div>
                                        <div class="agent-actions">
                                            <a href="/agents/<?= $h($agent['id']) ?>" class="btn btn-outline btn-sm">详情</a>
                                            <button class="btn btn-primary btn-sm" onclick="useAgent(<?= $h($agent['id']) ?>)">
                                                <i class="fas fa-play"></i>
                                                使用
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- 显示特定分类 -->
                <div class="category-section">
                    <div class="category-header">
                        <div class="category-info">
                            <?php
                            $icon = $iconMap[$currentCategory] ?? 'fa-cog';
                            ?>
                            <div class="category-icon">
                                <i class="fas <?= $icon ?>"></i>
                            </div>
                            <h2 class="category-title"><?= $h($categories[$currentCategory] ?? $currentCategory) ?></h2>
                            <span class="category-count"><?= count($agents) ?> 个智能体</span>
                        </div>
                        <a href="/agents" class="view-all-link">
                            <i class="fas fa-arrow-left"></i> 返回全部
                        </a>
                    </div>
                    
                    <div class="agents-grid">
                        <?php foreach ($agents as $agent): ?>
                            <div class="agent-card card card-hover">
                                <div class="agent-card-header">
                                    <div class="agent-category">
                                        <span class="category-icon">
                                            <i class="fas <?= $iconMap[$agent['category']] ?? 'fa-cog' ?>"></i>
                                        </span>
                                        <?= $h($categories[$agent['category']] ?? $agent['category']) ?>
                                    </div>
                                    <div class="agent-stats">
                                        <span class="stat-item">
                                            <i class="fas fa-eye"></i>
                                            <?= number_format($agent['usage_count'] ?? 0) ?>
                                        </span>
                                        <span class="stat-item">
                                            <i class="fas fa-star"></i>
                                            <?= number_format($agent['rating'] ?? 0, 1) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="agent-card-body">
                                    <h3 class="agent-title">
                                        <a href="/agents/<?= $h($agent['id']) ?>"><?= $h($agent['name']) ?></a>
                                    </h3>
                                    <p class="agent-description"><?= $h(mb_substr($agent['description'] ?? '', 0, 120)) ?><?= mb_strlen($agent['description'] ?? '') > 120 ? '...' : '' ?></p>
                                    
                                    <?php if (!empty($agent['abilities'])): ?>
                                        <div class="agent-abilities">
                                            <?php 
                                            $abilities = is_array($agent['abilities']) ? $agent['abilities'] : explode(',', $agent['abilities']);
                                            $abilities = array_slice($abilities, 0, 3);
                                            ?>
                                            <?php foreach ($abilities as $ability): ?>
                                                <span class="ability-tag"><?= $h(trim($ability)) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="agent-card-footer">
                                    <div class="agent-author">
                                        <div class="author-avatar">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div class="author-info">
                                            <span class="author-name"><?= $h($agent['user_nickname'] ?? $agent['username'] ?? '匿名') ?></span>
                                            <span class="created-time"><?= date('Y-m-d', strtotime($agent['created_at'])) ?></span>
                                        </div>
                                    </div>
                                    <div class="agent-actions">
                                        <a href="/agents/<?= $h($agent['id']) ?>" class="btn btn-outline btn-sm">详情</a>
                                        <button class="btn btn-primary btn-sm" onclick="useAgent(<?= $h($agent['id']) ?>)">
                                            <i class="fas fa-play"></i>
                                            使用
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (isset($pagination) && $pagination['totalPages'] > 1): ?>
            <div class="pagination">
                <?php if ($pagination['page'] > 1): ?>
                    <a href="/agents?page=<?= $pagination['page'] - 1 ?><?= isset($searchTerm) ? '&search=' . urlencode($searchTerm) : '' ?><?= isset($currentCategory) ? '&category=' . urlencode($currentCategory) : '' ?>" class="pagination-link">上一页</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $pagination['totalPages']; $i++): ?>
                    <?php if ($i == $pagination['page']): ?>
                        <span class="pagination-link active"><?= $i ?></span>
                    <?php elseif ($i == 1 || $i == $pagination['totalPages'] || abs($i - $pagination['page']) <= 2): ?>
                        <a href="/agents?page=<?= $i ?><?= isset($searchTerm) ? '&search=' . urlencode($searchTerm) : '' ?><?= isset($currentCategory) ? '&category=' . urlencode($currentCategory) : '' ?>" class="pagination-link"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($pagination['page'] < $pagination['totalPages']): ?>
                    <a href="/agents?page=<?= $pagination['page'] + 1 ?><?= isset($searchTerm) ? '&search=' . urlencode($searchTerm) : '' ?><?= isset($currentCategory) ? '&category=' . urlencode($currentCategory) : '' ?>" class="pagination-link">下一页</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in']): ?>
            <div class="create-agent-section">
                <a href="/agents/create" class="btn btn-primary btn-lg">
                    <i class="fas fa-plus"></i>
                    新建智能体
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function useAgent(agentId) {
    fetch('/agents/use', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + agentId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // 这里可以跳转到对话页面或者打开使用界面
            window.location.href = '/chat?agent=' + agentId;
        } else {
            alert(data.message || '使用智能体失败');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('网络错误，请稍后重试');
    });
}
</script>
