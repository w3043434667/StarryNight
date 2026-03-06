-- 用户 AI 每日用量汇总表

CREATE TABLE IF NOT EXISTS `__PREFIX__user_ai_daily_usage` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL,
  `usage_date` date NOT NULL COMMENT '统计日期（按天）',
  `free_used_chars` int(11) NOT NULL DEFAULT 0 COMMENT '当日已使用免费额度（字符）',
  `paid_used_chars` int(11) NOT NULL DEFAULT 0 COMMENT '当日已使用付费额度（字符）',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_date` (`user_id`,`usage_date`),
  KEY `idx_usage_date` (`usage_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户AI每日用量汇总';

