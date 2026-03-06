<?php
/** @var array $items */
/** @var array $channels */
/** @var array|null $edit */

$adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');
$openModal = isset($_GET['new']) || !empty($edit);
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="crm-page-v2" data-page-type="ai-model-prices">
    <div class="crm-header-v2">
        <div class="crm-header-main">
            <div class="crm-title-group">
                <div class="crm-title-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                    </svg>
                </div>
                <div class="crm-title-content">
                    <h1 class="crm-page-title">计费与定价</h1>
                    <p class="crm-page-desc">按「渠道 + 模型名称」配置输入/输出 Token 的星夜币单价与盈利比例，用于统一计费与成本控制</p>
                </div>
            </div>
            <div class="crm-header-actions">
                <form method="POST" action="" style="display:flex; gap:8px; align-items:center; margin:0;">
                    <input type="hidden" name="action" value="sync_from_channels">
                    <button type="submit" class="crm-btn-v2 crm-btn-primary-v2">
                        一键同步价格
                    </button>
                </form>
                <form method="POST" action="" style="display:flex; gap:4px; align-items:center; margin:0 0 0 8px;">
                    <input type="hidden" name="action" value="batch_set_profit">
                    <input type="number" name="batch_profit_percent" class="form-control"
                           style="width:90px;" min="0" max="100" step="1"
                           placeholder="盈利%">
                    <button type="submit" class="crm-btn-v2">
                        批量设置盈利%
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php if (!empty($_SESSION['flash_message'])): ?>
        <div class="alert alert-info" style="margin: 0 0 16px 0; border-radius: 12px;">
            <?= htmlspecialchars($_SESSION['flash_message']) ?>
        </div>
        <?php unset($_SESSION['flash_message']); ?>
    <?php endif; ?>
    
    <div class="crm-table-card">
        <div class="crm-table-header">
            <div class="crm-table-title">
                <span>定价列表</span>
                <span class="crm-table-count"><?= count($items) ?> 条记录</span>
            </div>
            <div style="color:#666; font-size:12px; margin-top: 8px;">
                说明：点击「一键同步价格」可根据渠道模型自动生成默认定价；如需单独配置或覆盖，请在下方列表中编辑具体条目。批量设置盈利百分比会更改所有模型的盈利率。
            </div>
        </div>
        <div class="crm-table-wrapper-v2">
            <table class="crm-data-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>渠道</th>
                    <th>模型</th>
                    <th>输入/1K</th>
                    <th>输出/1K</th>
                    <th>盈利%</th>
                    <th>启用</th>
                    <th>操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr class="crm-data-row">
                        <td><?= (int)$it['id'] ?></td>
                        <td><?= htmlspecialchars(($it['channel_name'] ?? '') . ' (' . ($it['channel_type'] ?? '') . ')') ?></td>
                        <td><?= htmlspecialchars($it['model_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars((string)($it['input_coin_per_1k'] ?? '0')) ?></td>
                        <td><?= htmlspecialchars((string)($it['output_coin_per_1k'] ?? '0')) ?></td>
                        <td><?= htmlspecialchars((string)($it['profit_percent'] ?? '0')) ?></td>
                        <td><?= ((int)($it['is_active'] ?? 0) === 1) ? '是' : '否' ?></td>
                        <td>
                            <?php $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/'); ?>
                            <a class="btn btn-secondary" href="/<?= $adminPrefix ?>/ai/model-prices?edit=<?= (int)$it['id'] ?>">编辑</a>
                            <form method="POST" action="" onsubmit="return confirm('确定删除该定价？');" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                <button class="btn btn-danger" type="submit">删除</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                    <tr class="crm-data-row"><td colspan="8" style="text-align:center; padding:40px;">暂无模型价格</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($openModal): ?>
    <?php
    $modalTitle = !empty($edit) ? ('编辑定价 #' . (int)$edit['id']) : '新增定价';
    $closeHref = "/{$adminPrefix}/ai/model-prices";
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
                        <div class="form-group">
                            <label>所属渠道</label>
                            <select class="form-control" name="channel_id" required>
                                <option value="">请选择</option>
                                <?php foreach ($channels as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= ((int)($edit['channel_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name'] ?? '') ?> (<?= htmlspecialchars($c['type'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="flex:2;">
                            <label>模型名称</label>
                            <input class="form-control" name="model_name" placeholder="例如 gpt-4o-mini" required value="<?= htmlspecialchars($edit['model_name'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>输入(星夜币/1K)</label>
                            <input class="form-control" name="input_coin_per_1k" value="<?= htmlspecialchars((string)($edit['input_coin_per_1k'] ?? '0')) ?>">
                        </div>
                        <div class="form-group">
                            <label>输出(星夜币/1K)</label>
                            <input class="form-control" name="output_coin_per_1k" value="<?= htmlspecialchars((string)($edit['output_coin_per_1k'] ?? '0')) ?>">
                        </div>
                        <div class="form-group">
                            <label>盈利百分比(0-100)</label>
                            <input class="form-control" name="profit_percent" value="<?= htmlspecialchars((string)($edit['profit_percent'] ?? '0')) ?>">
                        </div>
                        <div class="form-group">
                            <label style="display:flex; gap:10px; align-items:center;">
                                <input type="checkbox" name="is_active" value="1" <?= ((int)($edit['is_active'] ?? 1) === 1) ? 'checked' : '' ?>> 启用
                            </label>
                        </div>
                    </div>

                    <div class="form-row" style="margin-top:10px;">
                        <div class="form-group" style="display:flex; align-items:flex-end;">
                            <button class="btn btn-primary" type="submit"><?= !empty($edit) ? '保存修改' : '新增/覆盖' ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // 确保计费与定价弹窗始终挂在 body 下，避免被父容器裁剪或被其他容器遮挡
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            var modalOverlay = document.querySelector('.ai-modal-overlay');
            if (modalOverlay && modalOverlay.parentNode !== document.body) {
                document.body.appendChild(modalOverlay);
            }
        });
    })();
</script>