<?php

namespace app\services;

use app\models\Setting;

/**
 * AI 免费额度配置与“刷新日”计算服务
 *
 * 说明：
 * - 免费额度目前以 user_limits.daily_word_limit（字符数）为准
 * - 用量记录在 user_ai_daily_usage，按 usage_date 聚合
 * - 为支持“额度刷新时间”配置：用“时间偏移”计算业务日，例如 04:00 刷新，则 04:00-次日03:59 视为同一天
 */
class AIFreeQuotaService
{
    /**
     * 免费额度“业务日”刷新时间（HH:MM）
     */
    public static function getResetTime(): string
    {
        $v = (string)(Setting::get('ai_free_quota_reset_time', '00:00') ?? '00:00');
        $v = trim($v);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) {
            return '00:00';
        }
        return $v;
    }

    /**
     * 计算“业务日”日期（Y-m-d）
     *
     * @param int|null $timestamp Unix timestamp，默认当前时间
     */
    public static function getQuotaDate(?int $timestamp = null): string
    {
        $ts = $timestamp ?? time();
        $offset = self::getResetOffsetSeconds();
        return date('Y-m-d', $ts - $offset);
    }

    /**
     * 免费额度最大上限（用于注册赠送/后台调整时的硬性封顶）
     */
    public static function getFreeDailyMax(): int
    {
        $max = (int)(Setting::get('ai_free_daily_word_limit_max', 100000) ?? 100000);
        // 允许为 0（表示不允许免费额度），但不允许为负
        return max(0, $max);
    }

    /**
     * 普通用户默认每日免费额度（字符）
     */
    public static function getFreeDailyDefault(): int
    {
        $def = (int)(Setting::get('ai_free_daily_word_limit_default', 10000) ?? 10000);
        $def = max(0, $def);
        return min($def, self::getFreeDailyMax());
    }

    /**
     * 注册赠送的每日免费额度（字符）；为 0 则表示不赠送/不创建 user_limits 记录
     */
    public static function getRegisterGiftDailyQuota(): int
    {
        $gift = (int)(Setting::get('register_gift_daily_word_limit', self::getFreeDailyDefault()) ?? self::getFreeDailyDefault());
        $gift = max(0, $gift);
        return min($gift, self::getFreeDailyMax());
    }

    /**
     * 使用邀请码注册时，被邀请人额外获得的每日免费额度（字符）
     *
     * 说明：
     * - 该额度应在业务层按需叠加到新用户的 daily_word_limit 上
     * - 为 0 表示通过邀请码注册时不对被邀请人做额外赠送
     */
    public static function getInviteRegisterInviteeDailyQuota(): int
    {
        $v = (int)(Setting::get('invite_register_invitee_daily_word_limit', 0) ?? 0);
        $v = max(0, $v);
        return min($v, self::getFreeDailyMax());
    }

    /**
     * 使用邀请码注册成功后，邀请人每成功邀请 1 名有效用户，额外获得的每日免费额度（字符）
     *
     * 注意：
     * - 这里只负责读取和做“0..max”归一化，具体发放逻辑由邀请业务控制
     * - 建议在调整邀请人每日免费额度时，同样遵守 getFreeDailyMax 的封顶规则
     */
    public static function getInviteRegisterInviterDailyQuotaPerInvite(): int
    {
        $v = (int)(Setting::get('invite_register_inviter_daily_word_limit_per_invitee', 0) ?? 0);
        $v = max(0, $v);
        return min($v, self::getFreeDailyMax());
    }

    /**
     * 归一化每日免费额度输入（0..max）
     */
    public static function normalizeDailyQuota(int $value): int
    {
        $value = max(0, $value);
        return min($value, self::getFreeDailyMax());
    }

    private static function getResetOffsetSeconds(): int
    {
        [$h, $m] = array_map('intval', explode(':', self::getResetTime()));
        return $h * 3600 + $m * 60;
    }
}

