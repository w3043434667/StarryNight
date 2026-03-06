<?php $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/'); ?>
<?php require __DIR__ . '/_nav.php'; ?>
<div class="card">
    <div class="card-header"><h2 class="sysconfig-card-title">注册设置</h2></div>
    <div class="card-body">
        <form method="POST" class="form-horizontal">
            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="register_email_enabled" id="register_email_enabled" value="1" <?= (!isset($data['register_email_enabled']) || $data['register_email_enabled'] === '1' || $data['register_email_enabled'] === '') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="register_email_enabled">启用邮箱注册</label>
                </div>
                <small class="text-muted">允许用户使用邮箱地址注册账号</small>
            </div>
            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="register_phone_enabled" id="register_phone_enabled" value="1" <?= (!isset($data['register_phone_enabled']) || $data['register_phone_enabled'] === '1' || $data['register_phone_enabled'] === '') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="register_phone_enabled">启用手机号注册</label>
                </div>
                <small class="text-muted">允许用户使用手机号码注册账号</small>
            </div>
            <div class="mb-3">
                <label class="form-label">默认注册方式</label>
                <select name="register_default_method" class="form-control">
                    <option value="email" <?= ($data['register_default_method'] ?? 'email') === 'email' ? 'selected' : '' ?>>邮箱注册</option>
                    <option value="phone" <?= ($data['register_default_method'] ?? 'email') === 'phone' ? 'selected' : '' ?>>手机号注册</option>
                </select>
                <small class="text-muted">用户打开注册页面时默认显示的注册方式</small>
            </div>
            <div class="mb-3">
                <label class="form-label">验证码有效时间（分钟）</label>
                <input type="number" name="register_code_expire_minutes" class="form-control" min="1" max="60" value="<?= htmlspecialchars($data['register_code_expire_minutes'] !== '' ? $data['register_code_expire_minutes'] : '10') ?>">
                <small class="text-muted">用于注册时发送的邮箱/短信验证码有效时长，默认 10 分钟。</small>
            </div>

            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="register_invite_enabled" id="register_invite_enabled" value="1" <?= (!isset($data['register_invite_enabled']) || $data['register_invite_enabled'] === '1' || $data['register_invite_enabled'] === '') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="register_invite_enabled">启用邀请码 / 邀请链接注册功能</label>
                </div>
                <small class="text-muted">
                    关闭后，注册页面将不再展示“邀请码 / 邀请链接码”输入框，后端也会忽略相关参数；开启后，前端会展示输入框，但是否必填由前端校验规则控制。
                </small>
            </div>

            <hr>
            <h5 style="margin:0 0 12px;">AI 免费额度设置（字符）</h5>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">注册赠送每日免费额度</label>
                    <input type="number" name="register_gift_daily_word_limit" class="form-control" min="0" value="<?= htmlspecialchars($data['register_gift_daily_word_limit'] !== '' ? $data['register_gift_daily_word_limit'] : '10000') ?>">
                    <small class="text-muted">新用户注册后写入到 `user_limits.daily_word_limit`；填 0 表示不赠送（不创建记录）。</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">普通用户默认每日免费额度</label>
                    <input type="number" name="ai_free_daily_word_limit_default" class="form-control" min="0" value="<?= htmlspecialchars($data['ai_free_daily_word_limit_default'] !== '' ? $data['ai_free_daily_word_limit_default'] : '10000') ?>">
                    <small class="text-muted">无 `user_limits` 记录时的默认值（用于免费渠道的“今日额度”）。</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">最大免费额度（封顶）</label>
                    <input type="number" name="ai_free_daily_word_limit_max" class="form-control" min="0" value="<?= htmlspecialchars($data['ai_free_daily_word_limit_max'] !== '' ? $data['ai_free_daily_word_limit_max'] : '100000') ?>">
                    <small class="text-muted">对“注册赠送/后台调整/默认值”统一封顶，防止填超。</small>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">使用邀请码注册 - 被邀请人额外每日免费额度</label>
                    <input type="number" name="invite_register_invitee_daily_word_limit" class="form-control" min="0" value="<?= htmlspecialchars($data['invite_register_invitee_daily_word_limit'] !== '' ? $data['invite_register_invitee_daily_word_limit'] : '0') ?>">
                    <small class="text-muted">
                        新用户在注册时填写有效邀请码，可在注册赠送基础上，额外获得的每日免费额度；填 0 表示不额外赠送。
                    </small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">使用邀请码注册 - 邀请人每日免费额度奖励（每成功邀请 1 人）</label>
                    <input type="number" name="invite_register_inviter_daily_word_limit_per_invitee" class="form-control" min="0" value="<?= htmlspecialchars($data['invite_register_inviter_daily_word_limit_per_invitee'] !== '' ? $data['invite_register_inviter_daily_word_limit_per_invitee'] : '0') ?>">
                    <small class="text-muted">
                        当被邀请人通过邀请码成功注册且满足规则后，邀请人账号在其每日免费额度基础上，额外增加的额度；具体发放时机由业务逻辑控制，填 0 表示不赠送。
                    </small>
                </div>
            </div>

            <hr>
            <h5 style="margin:0 0 12px;">使用邀请码注册 - 星夜币奖励（需要单独开启）</h5>

            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="invite_register_coin_enabled" id="invite_register_coin_enabled" value="1" <?= (!isset($data['invite_register_coin_enabled']) || $data['invite_register_coin_enabled'] === '1') ? 'checked' : '' ?>>
                    <label class="form-check-label" for="invite_register_coin_enabled">启用邀请码注册星夜币奖励</label>
                </div>
                <small class="text-muted">
                    关闭时，即使用户填写有效邀请码，也不会发放星夜币；仅发放上方配置的“每日免费额度”（如有）。
                </small>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">被邀请人星夜币奖励（注册成功）</label>
                    <input type="number" name="invite_register_invitee_coin_amount" class="form-control" min="0" value="<?= htmlspecialchars($data['invite_register_invitee_coin_amount'] !== '' ? $data['invite_register_invitee_coin_amount'] : '0') ?>">
                    <small class="text-muted">填 0 表示不赠送。</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">邀请人星夜币奖励（每成功邀请 1 人注册）</label>
                    <input type="number" name="invite_register_inviter_coin_amount_per_invitee" class="form-control" min="0" value="<?= htmlspecialchars($data['invite_register_inviter_coin_amount_per_invitee'] !== '' ? $data['invite_register_inviter_coin_amount_per_invitee'] : '0') ?>">
                    <small class="text-muted">填 0 表示不赠送。</small>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">额度刷新时间（每日）</label>
                <input type="time" name="ai_free_quota_reset_time" class="form-control" value="<?= htmlspecialchars($data['ai_free_quota_reset_time'] !== '' ? $data['ai_free_quota_reset_time'] : '00:00') ?>">
                <small class="text-muted">例如填 04:00，则每天 04:00 刷新“今日免费额度”统计日（不是自然日 0 点）。</small>
            </div>
            <button type="submit" class="btn btn-primary">保存</button>
        </form>
    </div>
</div>

