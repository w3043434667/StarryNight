<?php
/** @var array $items */
/** @var array|null $edit */
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="crm-page-v2" data-page-type="ai-embeddings">
    <div class="crm-header-v2">
        <div class="crm-header-main">
            <div class="crm-title-group">
                <div class="crm-title-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" />
                    </svg>
                </div>
                <div class="crm-title-content">
                    <h1 class="crm-page-title">嵌入模型配置</h1>
                    <p class="crm-page-desc">配置文本向量化（Embedding）模型及其参数，用于检索与知识库</p>
                </div>
            </div>
        </div>
    </div>

    <div class="crm-table-card">
        <div class="crm-table-header">
            <div class="crm-table-title">
                <span>嵌入模型配置</span>
                <span class="crm-table-count"><?= count($items) ?> 条记录</span>
            </div>
        </div>
        <div class="crm-table-wrapper-v2">
            <table class="crm-data-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>名称</th>
                    <th>类型</th>
                    <th>启用</th>
                    <th>允许用户自定义</th>
                    <th>操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr class="crm-data-row">
                        <td><?= (int)$it['id'] ?></td>
                        <td><?= htmlspecialchars($it['name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($it['type'] ?? '') ?></td>
                        <td><?= ((int)($it['is_enabled'] ?? 0) === 1) ? '是' : '否' ?></td>
                        <td><?= ((int)($it['is_user_customizable'] ?? 0) === 1) ? '是' : '否' ?></td>
                        <td>
                            <?php $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/'); ?>
                            <a class="btn btn-secondary" href="/<?= $adminPrefix ?>/ai/embeddings?edit=<?= (int)$it['id'] ?>">编辑</a>
                            <form method="POST" action="" onsubmit="return confirm('确定删除该嵌入式模型？');" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                <button class="btn btn-danger" type="submit">删除</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                    <tr class="crm-data-row"><td colspan="6" style="text-align:center; padding:40px;">暂无配置</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($edit)): ?>
    <div class="ai-modal-overlay" style="display:flex;">
        <div class="ai-modal">
            <div class="ai-modal-header">
                <div class="ai-modal-title">编辑嵌入模型 #<?= (int)($edit['id'] ?? 0) ?></div>
                <?php $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/'); ?>
                <a class="ai-modal-close" href="/<?= $adminPrefix ?>/ai/embeddings">×</a>
            </div>
            <div class="ai-modal-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

                    <div class="form-row">
                        <div class="form-group" style="flex:2;">
                            <label>名称</label>
                            <input class="form-control" name="name" required value="<?= htmlspecialchars($edit['name'] ?? '') ?>">
                        </div>
                        <div class="form-group" style="flex:3;">
                            <label>描述</label>
                            <input class="form-control" name="description" value="<?= htmlspecialchars($edit['description'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>类型</label>
                            <input class="form-control" name="type" value="<?= htmlspecialchars($edit['type'] ?? 'openai') ?>">
                        </div>
                        <div class="form-group" style="flex:2;">
                            <label>Base URL</label>
                            <input class="form-control" name="base_url" placeholder="可选" value="<?= htmlspecialchars($edit['base_url'] ?? '') ?>">
                        </div>
                        <div class="form-group" style="flex:2;">
                            <label>API Key</label>
                            <input class="form-control" name="api_key" placeholder="可选" value="<?= htmlspecialchars($edit['api_key'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group" style="flex: 1;">
                            <label>配置(JSON)</label>
                            <textarea class="form-control" name="config_json" rows="3" placeholder='{"dimension":1536}'><?= htmlspecialchars($edit['config_json'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label style="display:flex; gap:10px; align-items:center;">
                                <input type="checkbox" name="is_enabled" value="1" <?= ((int)($edit['is_enabled'] ?? 1) === 1) ? 'checked' : '' ?>> 启用
                            </label>
                        </div>
                        <div class="form-group">
                            <label style="display:flex; gap:10px; align-items:center;">
                                <input type="checkbox" name="is_user_customizable" value="1" <?= ((int)($edit['is_user_customizable'] ?? 0) === 1) ? 'checked' : '' ?>> 允许用户自定义
                            </label>
                        </div>
                    </div>

                    <div class="form-row" style="margin-top: 12px;">
                        <div class="form-group" style="display:flex; align-items:flex-end;">
                            <button class="btn btn-primary" type="submit">保存修改</button>
                            <a class="btn btn-secondary" href="/<?= $adminPrefix ?>/ai/embeddings" style="margin-left:10px;">取消编辑</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

