-- AI 统计查询索引优化
-- 用于提升统计查询性能，优化多维度分析查询
-- 创建时间: 2024年
-- 注意：此文件使用动态 SQL 检查索引是否存在，兼容 MySQL 5.7/8.0

SET @tbl_logs := '__PREFIX__ai_channel_call_logs';
SET @tbl_channels := '__PREFIX__ai_channels';
SET @tbl_users := '__PREFIX__users';

-- ============================================
-- 1. ai_channel_call_logs 表索引优化
-- ============================================

-- 复合索引：渠道 + 时间（用于按渠道统计）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_logs 
        AND INDEX_NAME = 'idx_channel_created_success'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_logs, '` ADD INDEX `idx_channel_created_success` (`channel_id`, `created_at` DESC, `success`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- 复合索引：用户 + 时间（用于用户统计）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_logs 
        AND INDEX_NAME = 'idx_user_created'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_logs, '` ADD INDEX `idx_user_created` (`user_id`, `created_at` DESC)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- 复合索引：模型 + 时间（用于按模型统计）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_logs 
        AND INDEX_NAME = 'idx_model_created'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_logs, '` ADD INDEX `idx_model_created` (`model_name`, `created_at` DESC)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- 复合索引：时间 + 成功状态（用于趋势分析）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_logs 
        AND INDEX_NAME = 'idx_created_success'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_logs, '` ADD INDEX `idx_created_success` (`created_at` DESC, `success`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- 复合索引：API Key + 时间（用于 API Key 统计）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_logs 
        AND INDEX_NAME = 'idx_api_key_created'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_logs, '` ADD INDEX `idx_api_key_created` (`api_key_id`, `created_at` DESC)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- 覆盖索引：渠道 + 时间 + 成功 + 延迟（用于性能统计）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_logs 
        AND INDEX_NAME = 'idx_channel_perf'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_logs, '` ADD INDEX `idx_channel_perf` (`channel_id`, `created_at` DESC, `success`, `latency_ms`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- ============================================
-- 2. ai_channels 表索引优化
-- ============================================

-- 复合索引：状态 + 免费标志 + 用户自定义（用于渠道选择）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_channels 
        AND INDEX_NAME = 'idx_status_free_custom'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_channels, '` ADD INDEX `idx_status_free_custom` (`status`, `is_free`, `is_user_custom`)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- 复合索引：优先级 + 权重（用于负载均衡）
SET @stmt := (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.STATISTICS 
      WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = @tbl_channels 
        AND INDEX_NAME = 'idx_priority_weight'
    ),
    'SELECT 1',
    CONCAT('ALTER TABLE `', @tbl_channels, '` ADD INDEX `idx_priority_weight` (`priority` DESC, `weight` DESC)')
  )
);
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

-- ============================================
-- 索引优化完成
-- ============================================
-- 注意：如果索引已存在，MySQL会报错但安装程序会忽略这些错误
