<?php
/** @var array $items */
/** @var array $channels */
/** @var array|null $edit */
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="crm-page-v2" data-page-type="ai-models">
    <div class="crm-header-v2">
        <div class="crm-header-main">
            <div class="crm-title-group">
                <div class="crm-title-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="16" rx="2" />
                        <path d="M7 8h5M7 12h10M7 16h7" />
                    </svg>
                </div>
                <div class="crm-title-content">
                    <h1 class="crm-page-title">模型管理</h1>
                    <p class="crm-page-desc">按类型与供应商统一管理模型列表，并为前端提供可读的展示名称</p>
                </div>
            </div>
        </div>
        <div class="crm-header-actions">
            <?php $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/'); ?>
            <a class="crm-btn-v2 crm-btn-primary-v2" href="/<?= $adminPrefix ?>/ai/models?new=1">
                新增模型
            </a>
        </div>
    </div>

    <div class="crm-table-card">
        <div class="crm-table-header">
            <div class="crm-table-title">
                <span>模型列表</span>
                <span class="crm-table-count"><?= count($items) ?> 条记录</span>
            </div>
        </div>
        <div class="crm-table-wrapper-v2">
            <table class="crm-data-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>模型ID（真实调用）</th>
                    <th>前端显示名</th>
                    <th>类型</th>
                    <th>供应商</th>
                    <th>默认渠道</th>
                    <th>状态</th>
                    <th>操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr class="crm-data-row">
                        <td><?= (int)$it['id'] ?></td>
                        <td><code><?= htmlspecialchars($it['model_id'] ?? '') ?></code></td>
                        <td><?= htmlspecialchars($it['display_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($it['type'] ?? '') ?></td>
                        <td><?= htmlspecialchars($it['provider'] ?? '') ?></td>
                        <td><?= htmlspecialchars($it['channel_name'] ?? '') ?></td>
                        <td><?= (($it['status'] ?? 'enabled') === 'enabled') ? '启用' : '停用' ?></td>
                        <td>
                            <?php $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/'); ?>
                            <a class="btn btn-secondary" href="/<?= $adminPrefix ?>/ai/models?edit=<?= (int)$it['id'] ?>">编辑</a>
                            <form method="POST" action="" onsubmit="return confirm('确定删除该模型？仅删除映射，不影响渠道配置和价格。');" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                <button class="btn btn-danger" type="submit">删除</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                    <tr class="crm-data-row"><td colspan="8" style="text-align:center; padding:40px;">暂无模型配置</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');
$openModal = isset($_GET['new']) || !empty($edit);
if ($openModal):
    $modalTitle = !empty($edit) ? ('编辑模型 #' . (int)$edit['id']) : '新增模型';
    $closeHref = "/{$adminPrefix}/ai/models";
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
                            <label>模型ID（真实调用ID）</label>
                            <input class="form-control ai-monospace" name="model_id" required
                                   value="<?= htmlspecialchars($edit['model_id'] ?? '') ?>"
                                   placeholder="例如：gpt-4o-mini / text-embedding-3-small">
                        </div>
                        <div class="form-group" style="flex:3;">
                            <label>前端显示名（可选）</label>
                            <input class="form-control" name="display_name"
                                   value="<?= htmlspecialchars($edit['display_name'] ?? '') ?>"
                                   placeholder="例如：星夜·对话大模型（高效版）">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>类型</label>
                            <select class="form-control" name="type">
                                <?php
                                $type = $edit['type'] ?? 'text';
                                $types = [
                                    'text' => '文本模型',
                                    'image' => '图像生成',
                                    'embedding' => '嵌入式模型',
                                    'multimodal' => '多模态',
                                    'video' => '视频生成',
                                ];
                                foreach ($types as $k => $label): ?>
                                    <option value="<?= htmlspecialchars($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>供应商</label>
                            <?php
                            $provider = $edit['provider'] ?? 'custom';
                            $providers = [
                                'openai' => 'OpenAI / 兼容',
                                'azure' => 'Azure',
                                'google' => 'Google / Gemini',
                                'anthropic' => 'Anthropic',
                                'ali' => '阿里云 / 通义',
                                'baidu' => '百度 / 文心',
                                'custom' => '自定义/其他',
                            ];
                            ?>
                            <select class="form-control" name="provider">
                                <?php foreach ($providers as $k => $label): ?>
                                    <option value="<?= htmlspecialchars($k) ?>" <?= $provider === $k ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>默认渠道（可选）</label>
                            <select class="form-control" name="default_channel_id">
                                <option value="0">不指定</option>
                                <?php foreach ($channels as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= ((int)($edit['default_channel_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name'] ?? '') ?> (<?= htmlspecialchars($c['type'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>状态</label>
                            <select class="form-control" name="status">
                                <?php $status = $edit['status'] ?? 'enabled'; ?>
                                <option value="enabled" <?= $status === 'enabled' ? 'selected' : '' ?>>启用</option>
                                <option value="disabled" <?= $status === 'disabled' ? 'selected' : '' ?>>停用</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group" style="flex:1;">
                            <label>描述（可选）</label>
                            <textarea class="form-control" name="description" rows="3"
                                      placeholder="例如：适用于长文本对话，平衡质量与速度"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="form-row" style="margin-top: 10px;">
                        <div class="form-group" style="display:flex; align-items:flex-end;">
                            <button class="btn btn-primary" type="submit"><?= !empty($edit) ? '保存修改' : '新增/覆盖' ?></button>
                            <a class="btn btn-secondary" href="<?= htmlspecialchars($closeHref) ?>" style="margin-left:10px;">取消</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // 确保 AI 模型管理弹窗始终挂在 body 下，避免被父容器裁剪或被其他容器遮挡
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            var modalOverlay = document.querySelector('.ai-modal-overlay');
            if (modalOverlay && modalOverlay.parentNode !== document.body) {
                document.body.appendChild(modalOverlay);
            }
        });
    })();
</script>