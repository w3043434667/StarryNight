-- AI渠道表增强：添加智能路由、负载均衡、故障转移所需字段
-- 说明：为兼容 MySQL 5.7/8.0，这里用 information_schema + PREPARE 动态执行（无 PROCEDURE / 无 IF 语句）

SET @tbl_ai_channels := '__PREFIX__ai_channels';
SET @tbl_call_logs := '__PREFIX__ai_channel_call_logs';

-- ========== ai_channels columns ==========
SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'proxy'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `proxy` VARCHAR(255) DEFAULT NULL COMMENT ''代理地址'' AFTER `config_json`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'auto_disable'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `auto_disable` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''连续失败后自动禁用：0-否 1-是'' AFTER `concurrency_limit`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'max_retries'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `max_retries` INT(11) NOT NULL DEFAULT 3 COMMENT ''最大重试次数'' AFTER `auto_disable`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'fail_count'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `fail_count` INT(11) NOT NULL DEFAULT 0 COMMENT ''连续失败次数'' AFTER `max_retries`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'balance'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `balance` DECIMAL(10,2) DEFAULT NULL COMMENT ''API余额（美元）'' AFTER `fail_count`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'balance_updated_at'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `balance_updated_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''余额更新时间'' AFTER `balance`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'used_quota'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `used_quota` BIGINT(20) NOT NULL DEFAULT 0 COMMENT ''已使用配额'' AFTER `balance_updated_at`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'test_model'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `test_model` VARCHAR(50) DEFAULT NULL COMMENT ''测试用模型'' AFTER `used_quota`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'last_test_at'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `last_test_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''最后测试时间'' AFTER `test_model`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'test_status'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `test_status` TINYINT(1) DEFAULT NULL COMMENT ''测试状态：1-成功 0-失败'' AFTER `last_test_at`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'test_response_time'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `test_response_time` INT(11) DEFAULT NULL COMMENT ''测试响应时间（毫秒）'' AFTER `test_status`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'request_count'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `request_count` INT(11) NOT NULL DEFAULT 0 COMMENT ''总请求次数'' AFTER `test_response_time`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'success_count'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `success_count` INT(11) NOT NULL DEFAULT 0 COMMENT ''成功次数'' AFTER `request_count`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND COLUMN_NAME = 'last_used_at'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD COLUMN `last_used_at` TIMESTAMP NULL DEFAULT NULL COMMENT ''最后使用时间'' AFTER `success_count`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- ========== ai_channel_call_logs columns ==========
SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND COLUMN_NAME = 'user_id'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD COLUMN `user_id` INT(11) UNSIGNED DEFAULT NULL COMMENT ''用户ID'' AFTER `channel_id`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND COLUMN_NAME = 'model_id'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD COLUMN `model_id` INT(11) UNSIGNED DEFAULT NULL COMMENT ''模型ID'' AFTER `user_id`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND COLUMN_NAME = 'model_name'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD COLUMN `model_name` VARCHAR(100) DEFAULT NULL COMMENT ''模型名称'' AFTER `model_id`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND COLUMN_NAME = 'input_chars'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD COLUMN `input_chars` INT(11) NOT NULL DEFAULT 0 COMMENT ''输入字符数'' AFTER `model_name`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND COLUMN_NAME = 'output_chars'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD COLUMN `output_chars` INT(11) NOT NULL DEFAULT 0 COMMENT ''输出字符数'' AFTER `input_chars`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND COLUMN_NAME = 'starry_night_coins_cost'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD COLUMN `starry_night_coins_cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000 COMMENT ''消耗星夜币数量'' AFTER `output_chars`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND COLUMN_NAME = 'request_ip'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD COLUMN `request_ip` VARCHAR(45) DEFAULT NULL COMMENT ''请求IP地址'' AFTER `starry_night_coins_cost`')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- ========== indexes ==========
SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND INDEX_NAME = 'idx_user_id'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD INDEX `idx_user_id` (`user_id`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND INDEX_NAME = 'idx_model_id'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD INDEX `idx_model_id` (`model_id`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND INDEX_NAME = 'idx_created_at'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD INDEX `idx_created_at` (`created_at`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_call_logs AND INDEX_NAME = 'idx_success'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_call_logs, '` ADD INDEX `idx_success` (`success`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND INDEX_NAME = 'idx_status_priority'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD INDEX `idx_status_priority` (`status`, `priority`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND INDEX_NAME = 'idx_is_free'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD INDEX `idx_is_free` (`is_free`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl_ai_channels AND INDEX_NAME = 'idx_is_user_custom'),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_ai_channels, '` ADD INDEX `idx_is_user_custom` (`is_user_custom`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;
