-- AI 模型管理表：用于统一管理模型ID与前端显示名（别名）

CREATE TABLE IF NOT EXISTS `__PREFIX__ai_models` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `model_id` varchar(191) NOT NULL COMMENT '真实模型ID（用于后端调用）',
  `display_name` varchar(191) DEFAULT NULL COMMENT '前端显示名称/别名',
  `description` text DEFAULT NULL COMMENT '模型描述与适用场景',
  `type` varchar(50) NOT NULL DEFAULT 'text' COMMENT 'text/image/embedding/multimodal/video',
  `provider` varchar(100) NOT NULL DEFAULT 'custom' COMMENT '模型供应商：openai/azure/google/ali/baidu/custom 等',
  `default_channel_id` int(11) unsigned DEFAULT NULL COMMENT '默认走的渠道ID（可选，关联 ai_channels.id）',
  `status` varchar(20) NOT NULL DEFAULT 'enabled' COMMENT 'enabled/disabled',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_model_id` (`model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='AI 模型管理与名称映射表';

