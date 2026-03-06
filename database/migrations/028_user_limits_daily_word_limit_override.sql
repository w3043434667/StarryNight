-- 028_user_limits_daily_word_limit_override.sql
-- 为 user_limits 增加“每日免费额度覆盖标记”，用于 VIP 优先按会员等级额度，必要时允许后台手动覆盖

SET @tbl_user_limits := '__PREFIX__user_limits';

SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = @tbl_user_limits
        AND COLUMN_NAME = 'daily_word_limit_override'
    ),
    'SELECT 1',
    CONCAT(
      'ALTER TABLE `', @tbl_user_limits, '` ',
      'ADD COLUMN `daily_word_limit_override` TINYINT(1) NOT NULL DEFAULT 0 ',
      'COMMENT ''是否覆盖会员等级额度：0-否(随会员) 1-是(固定使用 user_limits.daily_word_limit)'' ',
      'AFTER `daily_word_limit`'
    )
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

