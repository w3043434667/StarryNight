<?php
/**
 * API & 模型设置
 * 依赖变量：
 * - $user
 * - $enableSiteModel (bool)
 * - $customModels (array)
 * - $availableChannels (array)
 * - $defaultChannelId (int)
 */

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>

<div class="uc-page">
    <div class="uc-page-header">
        <h1 class="uc-page-title">API &amp; 模型设置</h1>
        <p class="uc-page-subtitle">管理你的自定义模型 API（如未启用相关功能，将显示为空）。</p>
    </div>

    <div class="uc-card">
        <div class="uc-card-header">
            <h2 class="uc-card-title">本站模型开关</h2>
        </div>
        <div class="uc-card-body">
            <label style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="checkbox" id="enableSiteModel" <?= !empty($enableSiteModel) ? 'checked' : '' ?>>
                <span>启用本站内置模型（关闭后仅使用自定义渠道/模型）</span>
            </label>
            <div style="margin-top:10px;">
                <button type="button" class="btn btn-primary" id="saveEnableSiteModelBtn">保存</button>
                <span id="enableSiteModelHint" style="margin-left:10px;color:var(--text-muted,#6b7280)"></span>
            </div>
        </div>
    </div>

    <div class="uc-card">
        <div class="uc-card-header">
            <h2 class="uc-card-title">用户自定义模型 API</h2>
        </div>
        <div class="uc-card-body">
            <div style="margin-bottom: 16px;">
                <p style="font-size:13px;color:var(--text-muted,#6b7280);margin:0 0 8px;">
                    在这里为当前账号配置自定义模型的调用信息（渠道、Base URL、API Key 等）。创建成功后，系统将在你关闭“启用本站模型”时优先使用这些自定义模型。
                </p>
            </div>

            <form id="customModelForm" style="margin-bottom: 18px;display:flex;flex-direction:column;gap:10px;">
                <div style="display:flex;flex-wrap:wrap;gap:10px;">
                    <div style="flex:1;min-width:220px;">
                        <label style="display:block;font-size:13px;margin-bottom:4px;">渠道 *</label>
                        <select name="channel_id" id="cm_channel_id" class="form-control" required>
                            <option value="">请选择渠道</option>
                            <?php foreach ($availableChannels as $ch): ?>
                                <?php $cid = (int)($ch['id'] ?? 0); ?>
                                <option value="<?= $cid ?>" <?= !empty($defaultChannelId) && $defaultChannelId === $cid ? 'selected' : '' ?>>
                                    <?= $h($ch['name'] ?? ('#' . $cid)) ?>
                                    <?php if (!empty($ch['type'])): ?>
                                        (<?= $h($ch['type']) ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="flex:1;min-width:220px;">
                        <label style="display:block;font-size:13px;margin-bottom:4px;">Base URL（可选）</label>
                        <input type="text" name="base_url" id="cm_base_url" class="form-control" placeholder="例如：https://api.openai.com/v1">
                    </div>
                </div>

                <div style="display:flex;flex-wrap:wrap;gap:10px;">
                    <div style="flex:1;min-width:220px;">
                        <label style="display:block;font-size:13px;margin-bottom:4px;">API Key *</label>
                        <input type="password" name="api_key" id="cm_api_key" class="form-control" placeholder="请输入第三方平台提供的密钥" required>
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:13px;margin-bottom:4px;">额外配置（可选，JSON 格式）</label>
                    <textarea name="config" id="cm_config" class="form-control" rows="3"
                              placeholder='例如：{"model":"gpt-4o-mini","temperature":0.7}'></textarea>
                </div>

                <div style="display:flex;align-items:center;gap:10px;margin-top:4px;flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">新增自定义模型</button>
                    <button type="button" class="btn btn-secondary" id="cm_check_models_btn">检测可用模型</button>
                    <span id="cm_hint" style="font-size:13px;color:var(--text-muted,#6b7280);"></span>
                </div>
            </form>

            <div id="cm_models_result" style="margin-top:8px;font-size:13px;color:var(--text-muted,#6b7280);"></div>

            <hr style="border-color:rgba(31,41,55,0.6);margin:4px 0 14px;">

            <?php if (empty($customModels)): ?>
                <div class="uc-empty">暂无自定义模型。</div>
            <?php else: ?>
                <div class="uc-table-wrap">
                    <table class="uc-table">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>渠道</th>
                            <th>Base URL</th>
                            <th>状态</th>
                            <th>创建时间</th>
                            <th>操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($customModels as $m): ?>
                            <tr>
                                <td><?= (int)($m['id'] ?? 0) ?></td>
                                <td><?= $h($m['channel_name'] ?? ('#' . (int)($m['channel_id'] ?? 0))) ?></td>
                                <td><?= $h($m['base_url'] ?? '-') ?></td>
                                <td>
                                    <?php
                                    $st = (int)($m['status'] ?? 0);
                                    echo $st === 1 ? '已通过' : ($st === 2 ? '待审核' : ($st === 3 ? '已拒绝' : '未知'));
                                    ?>
                                </td>
                                <td><?= $h($m['created_at'] ?? '-') ?></td>
                                <td>
                                    <button type="button"
                                            class="btn btn-danger btn-sm js-delete-custom-model"
                                            data-id="<?= (int)($m['id'] ?? 0) ?>">删除</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
  const btn = document.getElementById('saveEnableSiteModelBtn');
  const ck = document.getElementById('enableSiteModel');
  const hint = document.getElementById('enableSiteModelHint');
  if (!btn || !ck) return;

  btn.addEventListener('click', async function () {
    hint.textContent = '保存中...';
    try {
      const fd = new FormData();
      if (ck.checked) fd.append('enable_site_model', '1');
      const res = await fetch('/user_center/api_settings/save_enable_site_model', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      });
      const data = await res.json().catch(() => ({}));
      if (data && data.success) {
        hint.textContent = '已保存';
      } else {
        hint.textContent = (data && data.error) ? ('保存失败：' + data.error) : '保存失败';
      }
    } catch (e) {
      hint.textContent = '保存失败：网络或服务异常';
    }
  });
})();

// 用户自定义模型 API 表单
(function () {
  const form = document.getElementById('customModelForm');
  const hint = document.getElementById('cm_hint');
  const checkBtn = document.getElementById('cm_check_models_btn');
  const modelsResult = document.getElementById('cm_models_result');
  if (!form) return;

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (hint) hint.textContent = '提交中...';

    const fd = new FormData(form);

    try {
      const res = await fetch('/user_center/api_settings/create_custom_model', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      });
      const data = await res.json().catch(() => ({}));
      if (data && data.success) {
        if (hint) hint.textContent = '创建成功，页面即将刷新...';
        setTimeout(function () {
          window.location.reload();
        }, 800);
      } else {
        if (hint) hint.textContent = (data && data.error) ? ('创建失败：' + data.error) : '创建失败';
      }
    } catch (err) {
      if (hint) hint.textContent = '创建失败：网络或服务异常';
    }
  });

  // 检测可用模型（根据 Base URL + API Key 调用 /v1/models）
  if (checkBtn && modelsResult) {
    checkBtn.addEventListener('click', async function () {
      const baseUrlInput = document.getElementById('cm_base_url');
      const apiKeyInput = document.getElementById('cm_api_key');
      const baseUrl = baseUrlInput ? baseUrlInput.value.trim() : '';
      const apiKey = apiKeyInput ? apiKeyInput.value.trim() : '';

      if (!baseUrl || !apiKey) {
        modelsResult.textContent = '请先填写 Base URL 和 API Key 再检测模型列表。';
        return;
      }

      modelsResult.textContent = '正在检测可用模型，请稍候...';

      try {
        const fd = new FormData();
        fd.append('base_url', baseUrl);
        fd.append('api_key', apiKey);

        const res = await fetch('/user_center/api_settings/check_models', {
          method: 'POST',
          body: fd,
          credentials: 'same-origin'
        });
        const data = await res.json().catch(() => ({}));

        if (data && data.success && Array.isArray(data.models)) {
          const count = data.models.length;
          const preview = data.models.slice(0, 20).join(', ');
          let text = `成功识别到 ${count} 个模型。`;
          if (preview) {
            text += ' 示例：' + preview + (count > 20 ? ' ...' : '');
          }
          modelsResult.textContent = text;
        } else {
          modelsResult.textContent = (data && data.message) ? ('检测失败：' + data.message) : '检测失败：未知错误';
        }
      } catch (err) {
        modelsResult.textContent = '检测失败：网络或服务异常';
      }
    });
  }

  // 删除自定义模型
  document.querySelectorAll('.js-delete-custom-model').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      const id = this.getAttribute('data-id');
      if (!id) return;
      if (!confirm('确定删除该自定义模型吗？')) return;

      if (hint) hint.textContent = '删除中...';

      try {
        const res = await fetch('/user_center/api_settings/delete_custom_model/' + encodeURIComponent(id), {
          method: 'POST',
          credentials: 'same-origin'
        });
        const data = await res.json().catch(() => ({}));
        if (data && data.success) {
          if (hint) hint.textContent = '删除成功，页面即将刷新...';
          setTimeout(function () {
            window.location.reload();
          }, 600);
        } else {
          if (hint) hint.textContent = (data && data.error) ? ('删除失败：' + data.error) : '删除失败';
        }
      } catch (err) {
        if (hint) hint.textContent = '删除失败：网络或服务异常';
      }
    });
  });
})();
</script>

