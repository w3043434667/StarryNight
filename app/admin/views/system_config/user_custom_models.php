<?php $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/'); ?>
<?php require __DIR__ . '/_nav.php'; ?>
<?php
use app\models\Setting;

$enableUserCustomModels = (string)($settings['enable_user_custom_models'] ?? '1') === '1';
$vipOnlyUserCustomModels = (string)($settings['user_custom_models_vip_only'] ?? '0') === '1';
?>

<div class="dashboard-section">
    <div class="section-header">
        <h2>用户自定义模型与 API 设置</h2>
        <p class="section-subtitle">
            控制前端用户是否可以配置自己的第三方 AI 模型（OpenAI / DeepSeek / Gemini 等），以及是否仅限会员使用。
        </p>
    </div>

    <form method="POST" class="sysconfig-form">
        <div class="sysconfig-card">
            <h3>功能开关</h3>
            <p class="sysconfig-help">
                关闭后，前端用户无法在“用户中心 &gt; API 设置”中使用自定义模型，所有功能统一走平台配置的 AI 渠道。
            </p>

            <div class="sysconfig-row">
                <label class="sysconfig-label" for="enable_user_custom_models">
                    启用用户自定义模型功能
                </label>
                <div class="sysconfig-field">
                    <label class="switch">
                        <input type="checkbox" id="enable_user_custom_models" name="enable_user_custom_models" value="1" <?= $enableUserCustomModels ? 'checked' : '' ?>>
                        <span class="slider round"></span>
                    </label>
                    <div class="sysconfig-note">
                        开启后，用户可以在前端配置自己的 API Key / Base URL，用于角色生成、写作等功能。
                    </div>
                </div>
            </div>

            <div class="sysconfig-row">
                <label class="sysconfig-label" for="user_custom_models_vip_only">
                    仅会员可用
                </label>
                <div class="sysconfig-field">
                    <label class="switch">
                        <input type="checkbox" id="user_custom_models_vip_only" name="user_custom_models_vip_only" value="1" <?= $vipOnlyUserCustomModels ? 'checked' : '' ?>>
                        <span class="slider round"></span>
                    </label>
                    <div class="sysconfig-note">
                        开启后，只有付费会员（根据会员体系判断）可以在前端使用自定义模型。普通用户仍然可以使用平台预设模型。
                    </div>
                </div>
            </div>
        </div>

        <div class="sysconfig-card">
            <h3>提示说明</h3>
            <ul class="sysconfig-info-list">
                <li>用户在前端配置的 API Key 会加密存储在 <code>user_custom_models</code> 表中，后台仅管理功能开关，不显示具体密钥。</li>
                <li>当用户在工具内关闭“启用本站模型”时，系统会优先尝试使用其自定义模型；如未配置或无权限，则返回友好的错误提示。</li>
                <li>可以与会员体系联动：通过“仅会员可用”开关，引导用户开通会员以解锁自定义模型能力。</li>
            </ul>
        </div>

        <div class="sysconfig-actions">
            <button type="submit" class="btn-primary">保存设置</button>
        </div>
    </form>
</div>

