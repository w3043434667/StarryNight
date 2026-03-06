<?php
/** @var array $channels */
/** @var array|null $edit */
?>

<?php require __DIR__ . '/_nav.php'; ?>

<?php
$adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');
$group = trim((string)($_GET['group'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$type = trim((string)($_GET['type'] ?? ''));
$isFree = trim((string)($_GET['is_free'] ?? ''));
$isUserCustom = trim((string)($_GET['is_user_custom'] ?? ''));

// 生成分组选项（用于 chips）
$groups = [];
$types = [];
foreach ($channels as $c) {
    $g = trim((string)($c['model_group'] ?? ''));
    if ($g !== '') {
        $groups[$g] = true;
    }
    $t = trim((string)($c['type'] ?? ''));
    if ($t !== '') {
        $types[$t] = true;
    }
}
$groups = array_keys($groups);
sort($groups, SORT_STRING);
$types = array_keys($types);
sort($types, SORT_STRING);

// 控制是否显示新增 / 编辑弹窗：
// - 有 new=... 参数时视为新增
// - 有 edit=... 参数或已经加载到 $edit 数据时视为编辑
$openModal = false;
if (isset($_GET['new']) && $_GET['new'] !== '') {
    $openModal = true;
} elseif (isset($_GET['edit']) && (int)$_GET['edit'] > 0) {
    $openModal = true;
} elseif (!empty($edit)) {
    $openModal = true;
}

// 统计卡片
$totalCount = count($channels);
$enabledCount = 0;
$disabledCount = 0;
$freeCount = 0;
$userCustomCount = 0;
foreach ($channels as $c) {
    if (($c['status'] ?? 'enabled') === 'enabled') $enabledCount++;
    else $disabledCount++;
    if ((int)($c['is_free'] ?? 0) === 1) $freeCount++;
    if ((int)($c['is_user_custom'] ?? 0) === 1) $userCustomCount++;
}

$filtersOpen = ($group !== '' || $q !== '' || $status !== '' || $type !== '' || $isFree !== '' || $isUserCustom !== '');
?>

<div class="crm-page-v2" data-page-type="ai-channels">
    <div class="crm-header-v2">
        <div class="crm-header-main">
            <div class="crm-title-group">
                <div class="crm-title-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2a4 4 0 0 0-4 4v1H7a3 3 0 0 0-3 3v3a3 3 0 0 0 3 3h1v1a4 4 0 0 0 8 0v-1h1a3 3 0 0 0 3-3V10a3 3 0 0 0-3-3h-1V6a4 4 0 0 0-4-4Z"/>
                        <path d="M9 12h6"/>
                    </svg>
                </div>
                <div class="crm-title-content">
                    <h1 class="crm-page-title">AI 渠道与资源</h1>
                    <p class="crm-page-desc">统一管理上游 AI 资源：Base URL / API Key / 可用模型列表，并通过高级选项配置限流、权重与容灾策略</p>
                </div>
            </div>
            <div class="crm-header-actions">
                <a class="crm-btn-v2 crm-btn-primary-v2" href="/<?= $adminPrefix ?>/ai/channels?new=1">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    新增渠道
                </a>
                <button type="button" class="crm-btn-v2 crm-btn-glass" onclick="toggleAiChannelFilters()">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span id="aiFilterToggleText"><?= $filtersOpen ? '收起筛选' : '筛选' ?></span>
                </button>
            </div>
        </div>

        <div id="aiChannelFilters" class="crm-filters-panel-v2" style="display: <?= $filtersOpen ? 'block' : 'none' ?>;">
            <form method="GET" action="" class="crm-filters-form-v2">
                <div class="crm-filters-grid-v2">
                    <div class="crm-filter-field">
                        <label class="crm-filter-label-v2">搜索</label>
                        <input type="text" class="crm-input-v2" name="q" placeholder="URL / 分组 / 模型 / 名称" value="<?= htmlspecialchars($q) ?>">
                    </div>
                    <div class="crm-filter-field">
                        <label class="crm-filter-label-v2">分组</label>
                        <select class="crm-select-v2" name="group">
                            <option value="">全部</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= htmlspecialchars($g) ?>" <?= $group === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="crm-filter-field">
                        <label class="crm-filter-label-v2">状态</label>
                        <select class="crm-select-v2" name="status">
                            <option value="">全部</option>
                            <option value="enabled" <?= $status === 'enabled' ? 'selected' : '' ?>>启用</option>
                            <option value="disabled" <?= $status === 'disabled' ? 'selected' : '' ?>>禁用</option>
                        </select>
                    </div>
                    <div class="crm-filter-field">
                        <label class="crm-filter-label-v2">类型</label>
                        <select class="crm-select-v2" name="type">
                            <option value="">全部</option>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="crm-filter-field">
                        <label class="crm-filter-label-v2">免费渠道</label>
                        <select class="crm-select-v2" name="is_free">
                            <option value="">全部</option>
                            <option value="1" <?= $isFree === '1' ? 'selected' : '' ?>>是</option>
                            <option value="0" <?= $isFree === '0' ? 'selected' : '' ?>>否</option>
                        </select>
                    </div>
                    <div class="crm-filter-field">
                        <label class="crm-filter-label-v2">用户自定义</label>
                        <select class="crm-select-v2" name="is_user_custom">
                            <option value="">全部</option>
                            <option value="1" <?= $isUserCustom === '1' ? 'selected' : '' ?>>是</option>
                            <option value="0" <?= $isUserCustom === '0' ? 'selected' : '' ?>>否</option>
                        </select>
                    </div>
                </div>
                <div class="crm-filters-footer">
                    <button type="submit" class="crm-btn-v2 crm-btn-primary-v2 crm-btn-sm">应用筛选</button>
                    <a href="/<?= $adminPrefix ?>/ai/channels" class="crm-btn-v2 crm-btn-glass crm-btn-sm">清除筛选</a>
                </div>
            </form>
        </div>
    </div>

    <div class="crm-stats-row">
        <div class="crm-stat-card-v2 crm-stat-purple">
            <div class="crm-stat-info">
                <div class="crm-stat-number"><?= number_format($totalCount) ?></div>
                <div class="crm-stat-label">总渠道数</div>
            </div>
        </div>
        <div class="crm-stat-card-v2 crm-stat-green">
            <div class="crm-stat-info">
                <div class="crm-stat-number"><?= number_format($enabledCount) ?></div>
                <div class="crm-stat-label">启用</div>
            </div>
        </div>
        <div class="crm-stat-card-v2 crm-stat-orange">
            <div class="crm-stat-info">
                <div class="crm-stat-number"><?= number_format($disabledCount) ?></div>
                <div class="crm-stat-label">禁用</div>
            </div>
        </div>
        <div class="crm-stat-card-v2 crm-stat-blue">
            <div class="crm-stat-info">
                <div class="crm-stat-number"><?= number_format($freeCount) ?></div>
                <div class="crm-stat-label">免费渠道</div>
            </div>
        </div>
    </div>

    <div class="crm-table-card">
        <div class="crm-table-header">
            <div class="crm-table-title">
                <span>渠道列表</span>
                <span class="crm-table-count"><?= number_format($totalCount) ?> 条记录</span>
            </div>
        </div>

        <div class="crm-table-wrapper-v2">
            <table class="crm-data-table">
                <thead>
                <tr>
                    <th style="width:84px;">ID</th>
                    <th>渠道信息</th>
                    <th style="width:140px;">分组/标签</th>
                    <th style="width:120px;">模型数</th>
                    <th style="width:160px;">优先级/权重</th>
                    <th style="width:160px;">统计</th>
                    <th style="width:140px;">状态</th>
                    <th style="width:160px;">操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($channels as $c): ?>
                    <?php
                    $modelsText = (string)($c['models_text'] ?? '');
                    $modelsCount = 0;
                    if (trim($modelsText) !== '') {
                        $lines = preg_split('/\R/u', $modelsText);
                        $lines = array_values(array_filter(array_map('trim', $lines)));
                        $modelsCount = count($lines);
                    }
                    $isEnabled = (($c['status'] ?? 'enabled') === 'enabled');
                    $badges = [];
                    if ((int)($c['is_free'] ?? 0) === 1) $badges[] = '免费';
                    if ((int)($c['is_user_custom'] ?? 0) === 1) $badges[] = '用户自定义';
                    if ((int)($c['auto_disable'] ?? 0) === 1) $badges[] = '自动禁用';
                    ?>
                    <tr class="crm-data-row">
                        <td><span class="crm-id-badge">#<?= (int)$c['id'] ?></span></td>
                        <td>
                            <div style="display:flex; flex-direction:column; gap:6px; min-width: 260px;">
                                <div style="font-weight:700; color: rgba(255,255,255,0.92);">
                                    <?= htmlspecialchars(($c['name'] ?? '') !== '' ? $c['name'] : '渠道') ?>
                                    <span style="opacity:.7; font-weight:500; margin-left:6px;">
                                        <?= htmlspecialchars((string)($c['type'] ?? '')) ?>
                                    </span>
                                </div>
                                <div class="ai-monospace" style="opacity:.85; font-size: 12px;">
                                    URL: <?= htmlspecialchars((string)($c['base_url'] ?? '')) ?>
                                </div>
                                <div class="ai-monospace" style="opacity:.75; font-size: 12px;">
                                    Key: <?= htmlspecialchars(\app\models\AIChannel::maskKey($c['api_key'] ?? null)) ?>
                                    <?php if (!empty($c['proxy'])): ?>
                                        <span style="margin-left:10px;">Proxy: <?= htmlspecialchars((string)$c['proxy']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex; flex-direction:column; gap:6px;">
                                <?php if (trim((string)($c['model_group'] ?? '')) !== ''): ?>
                                    <span class="crm-membership-tag crm-member-vip"><?= htmlspecialchars((string)$c['model_group']) ?></span>
                                <?php else: ?>
                                    <span class="crm-membership-tag crm-member-none">未分组</span>
                                <?php endif; ?>
                                <?php if (!empty($badges)): ?>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <?php foreach ($badges as $b): ?>
                                            <span class="crm-membership-tag crm-member-none"><?= htmlspecialchars($b) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="crm-date-text"><?= (int)$modelsCount ?> 个</span>
                            <?php if (!empty($c['test_model'])): ?>
                                <div style="opacity:.7; font-size:12px; margin-top:4px;">测试模型：<?= htmlspecialchars((string)$c['test_model']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; flex-direction:column; gap:4px;">
                                <div>优先级：<b><?= (int)($c['priority'] ?? 0) ?></b></div>
                                <div>权重：<b><?= (int)($c['weight'] ?? 100) ?></b></div>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex; flex-direction:column; gap:4px; opacity:.9;">
                                <div>请求：<b><?= (int)($c['request_count'] ?? 0) ?></b></div>
                                <div>成功：<b><?= (int)($c['success_count'] ?? 0) ?></b></div>
                                <div>失败：<b><?= (int)($c['fail_count'] ?? 0) ?></b></div>
                            </div>
                        </td>
                        <td>
                            <span class="crm-status-tag <?= $isEnabled ? 'crm-status-active-v2' : 'crm-status-disabled-v2' ?>">
                                <?= $isEnabled ? '启用' : '禁用' ?>
                            </span>
                            <?php if (!empty($c['last_used_at'])): ?>
                                <div class="crm-date-text" style="margin-top:6px; opacity:.8; font-size:12px;">
                                    最近：<?= htmlspecialchars((string)$c['last_used_at']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; gap:8px; align-items:center;">
                                <a class="crm-btn-v2 crm-btn-glass crm-btn-sm" href="/<?= $adminPrefix ?>/ai/channels?edit=<?= (int)$c['id'] ?>">编辑</a>
                                <form method="POST" action="" onsubmit="return confirm('确定删除该渠道？');" style="display:inline; margin:0;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button class="crm-btn-v2 crm-btn-danger-v2 crm-btn-sm" type="submit">删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($channels)): ?>
                    <tr class="crm-empty-row-v2">
                        <td colspan="8">
                            <div class="crm-empty-state-v2">
                                <div class="crm-empty-title-v2">暂无渠道配置</div>
                                <div class="crm-empty-desc-v2">请点击右上角“新增渠道”按钮创建首个渠道配置</div>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function toggleAiChannelFilters() {
        var panel = document.getElementById('aiChannelFilters');
        var text = document.getElementById('aiFilterToggleText');
        if (!panel) return;
        var isHidden = panel.style.display === 'none' || panel.style.display === '';
        panel.style.display = isHidden ? 'block' : 'none';
        if (text) text.textContent = isHidden ? '收起筛选' : '筛选';
    }
    
    // 页面加载后，将弹窗移到 body 的直接子元素，确保它在最上层
    (function() {
        document.addEventListener('DOMContentLoaded', function() {
            var modalOverlay = document.querySelector('.ai-modal-overlay');
            if (modalOverlay && modalOverlay.parentNode !== document.body) {
                document.body.appendChild(modalOverlay);
            }
            
            // Base URL 自动补全功能
            var baseUrlInput = document.getElementById('base-url-input');
            if (baseUrlInput) {
                // 失去焦点时自动补全
                baseUrlInput.addEventListener('blur', function() {
                    var value = this.value.trim();
                    if (!value) return;
                    
                    // 如果已经包含协议，不处理
                    if (value.match(/^https?:\/\//i)) {
                        return;
                    }
                    
                    // 如果只是域名，自动补全为 https://域名/v1
                    var normalized = value;
                    if (!normalized.match(/^https?:\/\//i)) {
                        normalized = 'https://' + normalized;
                    }
                    // 如果没有路径，默认添加 /v1
                    if (!normalized.match(/\/[^\/]/)) {
                        normalized = normalized.replace(/\/$/, '') + '/v1';
                    }
                    
                    if (normalized !== value) {
                        this.value = normalized;
                    }
                });
                
                // 表单提交前也自动补全
                var form = baseUrlInput.closest('form');
                if (form) {
                    form.addEventListener('submit', function(e) {
                        var value = baseUrlInput.value.trim();
                        if (value && !value.match(/^https?:\/\//i)) {
                            var normalized = 'https://' + value;
                            if (!normalized.match(/\/[^\/]/)) {
                                normalized = normalized.replace(/\/$/, '') + '/v1';
                            }
                            baseUrlInput.value = normalized;
                        }
                    });
                }
            }
            
            // 自动检查模型按钮事件
            var checkModelsBtn = document.getElementById('check-models-btn');
            var modelsTextarea = document.getElementById('models-textarea');
            var checkStatus = document.getElementById('check-models-status');
            
            if (checkModelsBtn && modelsTextarea) {
                checkModelsBtn.addEventListener('click', function() {
                    var baseUrlInput = document.getElementById('base-url-input') || document.querySelector('input[name="base_url"]');
                    var baseUrl = baseUrlInput.value.trim();
                    var apiKey = document.querySelector('input[name="api_key"]').value.trim();
                    
                    // 自动补全 Base URL
                    if (baseUrl && !baseUrl.match(/^https?:\/\//i)) {
                        baseUrl = 'https://' + baseUrl;
                        if (!baseUrl.match(/\/[^\/]/)) {
                            baseUrl = baseUrl.replace(/\/$/, '') + '/v1';
                        }
                        baseUrlInput.value = baseUrl;
                    }
                    
                    if (!baseUrl || !apiKey) {
                        checkStatus.textContent = '请先填写 Base URL 和 API Key';
                        checkStatus.style.color = 'rgba(239, 68, 68, 0.9)';
                        return;
                    }
                    
                    checkModelsBtn.disabled = true;
                    checkStatus.textContent = '正在检查...';
                    checkStatus.style.color = 'rgba(59, 130, 246, 0.9)';
                    
                    // 调用后端 API 检查模型
                    var checkUrl = '/<?= $adminPrefix ?>/ai/channels/check-models';
                    console.log('Checking models, URL:', checkUrl);
                    fetch(checkUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            base_url: baseUrl,
                            api_key: apiKey,
                            proxy: document.querySelector('input[name="proxy"]')?.value.trim() || ''
                        })
                    })
                    .then(function(response) {
                        if (!response.ok) {
                            return response.text().then(function(text) {
                                throw new Error('HTTP ' + response.status + ': ' + (text.substring(0, 100) || '请求失败'));
                            });
                        }
                        return response.json();
                    })
                    .then(function(data) {
                        if (data.success && data.models && data.models.length > 0) {
                            var modelNames = data.models.map(function(m) {
                                return typeof m === 'string' ? m : (m.id || m.name || '');
                            }).filter(function(m) { return m; });
                            modelsTextarea.value = modelNames.join('\n');
                            checkStatus.textContent = '成功获取 ' + modelNames.length + ' 个模型';
                            checkStatus.style.color = 'rgba(16, 185, 129, 0.9)';
                        } else {
                            checkStatus.textContent = data.message || '未能获取模型列表';
                            checkStatus.style.color = 'rgba(239, 68, 68, 0.9)';
                        }
                    })
                    .catch(function(error) {
                        console.error('Check models error:', error);
                        checkStatus.textContent = '检查失败：' + (error.message || '网络错误');
                        checkStatus.style.color = 'rgba(239, 68, 68, 0.9)';
                    })
                    .finally(function() {
                        checkModelsBtn.disabled = false;
                    });
                });
            }
        });
    })();
</script>

<?php if ($openModal): ?>
    <?php
    $modalTitle = !empty($edit) ? ('编辑配置 #' . (int)$edit['id']) : '新增配置';
    $closeHref = "/{$adminPrefix}/ai/channels";
    if ($group !== '') { $closeHref .= "?group=" . rawurlencode($group); }
    if ($q !== '') {
        $closeHref .= (strpos($closeHref, '?') === false ? '?' : '&') . "q=" . rawurlencode($q);
    }
    if ($status !== '') {
        $closeHref .= (strpos($closeHref, '?') === false ? '?' : '&') . "status=" . rawurlencode($status);
    }
    if ($type !== '') {
        $closeHref .= (strpos($closeHref, '?') === false ? '?' : '&') . "type=" . rawurlencode($type);
    }
    if ($isFree !== '') {
        $closeHref .= (strpos($closeHref, '?') === false ? '?' : '&') . "is_free=" . rawurlencode($isFree);
    }
    if ($isUserCustom !== '') {
        $closeHref .= (strpos($closeHref, '?') === false ? '?' : '&') . "is_user_custom=" . rawurlencode($isUserCustom);
    }
    ?>
    <div class="ai-modal-overlay">
        <div class="ai-modal">
            <div class="ai-modal-header">
                <div class="ai-modal-title"><?= htmlspecialchars($modalTitle) ?></div>
                <a class="ai-modal-close" href="<?= htmlspecialchars($closeHref) ?>">×</a>
            </div>
            <div class="ai-modal-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

                    <div class="form-row">
                        <div class="form-group" style="flex:2;">
                            <label>Base URL</label>
                            <input class="form-control ai-monospace" name="base_url" id="base-url-input" value="<?= htmlspecialchars($edit['base_url'] ?? '') ?>" placeholder="例如：api.openai.com 或 https://api.openai.com/v1" required>
                            <div class="ai-help" style="font-size:11px; margin-top:4px; opacity:0.7;">只需输入域名即可，系统会自动补全协议和路径</div>
                        </div>
                        <div class="form-group" style="flex:2;">
                            <label>API Key</label>
                            <input class="form-control ai-monospace" name="api_key" value="<?= htmlspecialchars($edit['api_key'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group" style="flex:1;">
                            <label>模型名称（每行一个）</label>
                            <div style="display:flex; gap:8px; margin-bottom:8px;">
                                <textarea class="form-control ai-monospace" name="models_text" id="models-textarea" rows="8" style="flex:1;"><?= htmlspecialchars($edit['models_text'] ?? '') ?></textarea>
                            </div>
                            <div style="display:flex; gap:8px; align-items:center; margin-bottom:8px;">
                                <button type="button" class="btn btn-secondary" id="check-models-btn" style="font-size:13px; padding:6px 12px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle; margin-right:4px;">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                    </svg>
                                    自动检查模型
                                </button>
                                <span id="check-models-status" style="font-size:12px; color:rgba(255,255,255,0.6);"></span>
                            </div>
                            <div class="ai-help">示例：`gpt-4o-mini` / `claude-3-5-sonnet`（每行一个）。点击"自动检查模型"可从 API 自动获取可用模型列表。</div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>分组（可选）</label>
                            <input class="form-control" name="model_group" list="model-groups-list" value="<?= htmlspecialchars($edit['model_group'] ?? '') ?>" placeholder="选择已有分组或输入新分组">
                            <datalist id="model-groups-list">
                                <?php foreach ($groups as $g): ?>
                                    <option value="<?= htmlspecialchars($g) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="form-group">
                            <label>状态</label>
                            <select class="form-control" name="status">
                                <option value="enabled" <?= (($edit['status'] ?? 'enabled') === 'enabled') ? 'selected' : '' ?>>启用</option>
                                <option value="disabled" <?= (($edit['status'] ?? '') === 'disabled') ? 'selected' : '' ?>>禁用</option>
                            </select>
                        </div>
                    </div>

                    <details style="margin-top: 6px;">
                        <summary style="cursor:pointer; color: rgba(255,255,255,0.75);">高级选项</summary>
                        <div style="margin-top: 10px;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>名称（可选）</label>
                                    <input class="form-control" name="name" value="<?= htmlspecialchars($edit['name'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>类型（可选）</label>
                                    <input class="form-control" name="type" value="<?= htmlspecialchars($edit['type'] ?? 'custom') ?>">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>优先级</label>
                                    <input class="form-control" type="number" name="priority" value="<?= htmlspecialchars((string)($edit['priority'] ?? 0)) ?>">
                                </div>
                                <div class="form-group">
                                    <label>权重</label>
                                    <input class="form-control" type="number" name="weight" value="<?= htmlspecialchars((string)($edit['weight'] ?? 100)) ?>">
                                </div>
                                <div class="form-group">
                                    <label>并发限制</label>
                                    <input class="form-control" type="number" name="concurrency_limit" value="<?= htmlspecialchars((string)($edit['concurrency_limit'] ?? 0)) ?>">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group" style="flex:2;">
                                    <label>代理（可选）</label>
                                    <input class="form-control ai-monospace" name="proxy" placeholder="例如 http://127.0.0.1:7890" value="<?= htmlspecialchars($edit['proxy'] ?? '') ?>">
                                    <div class="ai-help">用于该渠道的 cURL 代理（留空不走代理）</div>
                                </div>
                                <div class="form-group">
                                    <label>最大失败次数</label>
                                    <input class="form-control" type="number" name="max_retries" value="<?= htmlspecialchars((string)($edit['max_retries'] ?? 3)) ?>" min="1" max="50">
                                    <div class="ai-help">连续失败达到阈值时可自动禁用</div>
                                </div>
                                <div class="form-group" style="display:flex; align-items:flex-end;">
                                    <label style="display:flex; gap:10px; align-items:center; margin:0;">
                                        <input type="checkbox" name="auto_disable" value="1" <?= ((int)($edit['auto_disable'] ?? 0) === 1) ? 'checked' : '' ?>> 自动禁用
                                    </label>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group" style="flex:1;">
                                    <label>额外配置(JSON)</label>
                                    <textarea class="form-control ai-monospace" name="config_json" rows="3"><?= htmlspecialchars($edit['config_json'] ?? '') ?></textarea>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label style="display:flex; gap:10px; align-items:center;">
                                        <input type="checkbox" name="is_free" value="1" <?= ((int)($edit['is_free'] ?? 0) === 1) ? 'checked' : '' ?>> 免费渠道
                                    </label>
                                </div>
                            </div>

                            <?php if (!empty($edit)): ?>
                                <div class="form-row" style="opacity:.85;">
                                    <div class="form-group">
                                        <label>失败计数</label>
                                        <input class="form-control" value="<?= htmlspecialchars((string)($edit['fail_count'] ?? 0)) ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label>请求数</label>
                                        <input class="form-control" value="<?= htmlspecialchars((string)($edit['request_count'] ?? 0)) ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label>成功数</label>
                                        <input class="form-control" value="<?= htmlspecialchars((string)($edit['success_count'] ?? 0)) ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label>最近使用</label>
                                        <input class="form-control" value="<?= htmlspecialchars((string)($edit['last_used_at'] ?? '')) ?>" readonly>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>

                    <div class="form-row" style="margin-top: 12px;">
                        <div class="form-group" style="display:flex; align-items:flex-end;">
                            <button class="btn btn-primary" type="submit">保存</button>
                            <a class="btn btn-secondary" href="<?= htmlspecialchars($closeHref) ?>" style="margin-left:10px;">取消</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

