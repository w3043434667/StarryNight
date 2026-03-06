<?php

namespace app\services;

use app\services\Database;
use app\services\CacheService;
use PDO;

/**
 * AI 渠道统计服务
 *
 * 提供多维度统计分析功能：
 * - 按渠道统计
 * - 按模型统计
 * - 按时间段趋势分析
 * - 成本与字符数统计
 * - 用户分布统计
 */
class AIChannelStatsService
{
    /**
     * 获取渠道统计（按渠道分组）
     *
     * @param int $hours 统计时间范围（小时）
     * @param int|null $channelId 指定渠道ID（可选）
     * @return array
     */
    public static function getChannelStats(int $hours = 24, ?int $channelId = null): array
    {
        // 缓存键：根据参数生成唯一键
        $cacheKey = 'ai_stats:channel:' . $hours . ':' . ($channelId ?? 'all');
        $cacheTtl = min(300, max(60, $hours * 5)); // 缓存时间：最少60秒，最多300秒，或按小时数*5秒
        
        return CacheService::remember($cacheKey, function() use ($hours, $channelId) {
            $pdo = Database::pdo();
            $prefix = Database::prefix();

        $where = "WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL :hours HOUR)";
        $params = [':hours' => $hours];
        
        if ($channelId !== null && $channelId > 0) {
            $where .= " AND l.channel_id = :channel_id";
            $params[':channel_id'] = $channelId;
        }

        $sql = "SELECT 
                    c.id AS channel_id,
                    c.name AS channel_name,
                    c.type AS channel_type,
                    COUNT(*) AS total_calls,
                    SUM(CASE WHEN l.success = 1 THEN 1 ELSE 0 END) AS success_calls,
                    SUM(CASE WHEN l.success = 0 THEN 1 ELSE 0 END) AS fail_calls,
                    ROUND(AVG(CASE WHEN l.latency_ms IS NOT NULL THEN l.latency_ms END), 2) AS avg_latency_ms,
                    MAX(l.latency_ms) AS max_latency_ms,
                    SUM(l.input_chars) AS total_input_chars,
                    SUM(l.output_chars) AS total_output_chars,
                    SUM(l.starry_night_coins_cost) AS total_coins_cost,
                    COUNT(DISTINCT l.user_id) AS unique_users
                FROM `{$prefix}ai_channel_call_logs` l
                LEFT JOIN `{$prefix}ai_channels` c ON c.id = l.channel_id
                {$where}
                GROUP BY c.id, c.name, c.type
                ORDER BY total_calls DESC";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 计算成功率
        foreach ($rows as &$row) {
            $total = (int)($row['total_calls'] ?? 0);
            $success = (int)($row['success_calls'] ?? 0);
            $row['success_rate'] = $total > 0 ? round(($success / $total) * 100, 2) : 0;
            $row['total_chars'] = (int)($row['total_input_chars'] ?? 0) + (int)($row['total_output_chars'] ?? 0);
        }

        return $rows;
        }, $cacheTtl);
    }

    /**
     * 获取模型统计（按模型分组）
     *
     * @param int $hours 统计时间范围（小时）
     * @param int|null $channelId 指定渠道ID（可选）
     * @return array
     */
    public static function getModelStats(int $hours = 24, ?int $channelId = null): array
    {
        $cacheKey = 'ai_stats:model:' . $hours . ':' . ($channelId ?? 'all');
        $cacheTtl = min(300, max(60, $hours * 5));
        
        return CacheService::remember($cacheKey, function() use ($hours, $channelId) {
            $pdo = Database::pdo();
            $prefix = Database::prefix();

        $where = "WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL :hours HOUR) AND l.model_name IS NOT NULL AND l.model_name != ''";
        $params = [':hours' => $hours];
        
        if ($channelId !== null && $channelId > 0) {
            $where .= " AND l.channel_id = :channel_id";
            $params[':channel_id'] = $channelId;
        }

        $sql = "SELECT 
                    l.model_name,
                    COUNT(*) AS total_calls,
                    SUM(CASE WHEN l.success = 1 THEN 1 ELSE 0 END) AS success_calls,
                    SUM(CASE WHEN l.success = 0 THEN 1 ELSE 0 END) AS fail_calls,
                    ROUND(AVG(CASE WHEN l.latency_ms IS NOT NULL THEN l.latency_ms END), 2) AS avg_latency_ms,
                    SUM(l.input_chars) AS total_input_chars,
                    SUM(l.output_chars) AS total_output_chars,
                    SUM(l.starry_night_coins_cost) AS total_coins_cost,
                    COUNT(DISTINCT l.user_id) AS unique_users
                FROM `{$prefix}ai_channel_call_logs` l
                {$where}
                GROUP BY l.model_name
                ORDER BY total_calls DESC
                LIMIT 20";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $total = (int)($row['total_calls'] ?? 0);
            $success = (int)($row['success_calls'] ?? 0);
            $row['success_rate'] = $total > 0 ? round(($success / $total) * 100, 2) : 0;
            $row['total_chars'] = (int)($row['total_input_chars'] ?? 0) + (int)($row['total_output_chars'] ?? 0);
        }

        return $rows;
        }, $cacheTtl);
    }

    /**
     * 获取时间段趋势数据（用于图表）
     *
     * @param int $hours 统计时间范围（小时）
     * @param int|null $channelId 指定渠道ID（可选）
     * @param string $interval 时间间隔（hour/day）
     * @return array
     */
    public static function getTimeSeriesStats(int $hours = 24, ?int $channelId = null, string $interval = 'hour'): array
    {
        $cacheKey = 'ai_stats:timeseries:' . $hours . ':' . ($channelId ?? 'all') . ':' . $interval;
        $cacheTtl = min(300, max(60, $hours * 5));
        
        return CacheService::remember($cacheKey, function() use ($hours, $channelId, $interval) {
            $pdo = Database::pdo();
            $prefix = Database::prefix();

        $where = "WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL :hours HOUR)";
        $params = [':hours' => $hours];
        
        if ($channelId !== null && $channelId > 0) {
            $where .= " AND l.channel_id = :channel_id";
            $params[':channel_id'] = $channelId;
        }

        // 根据间隔选择时间格式化
        if ($interval === 'day') {
            $timeFormat = "DATE_FORMAT(l.created_at, '%Y-%m-%d')";
            $groupBy = "DATE(l.created_at)";
        } else {
            $timeFormat = "DATE_FORMAT(l.created_at, '%Y-%m-%d %H:00')";
            $groupBy = "DATE_FORMAT(l.created_at, '%Y-%m-%d %H:00')";
        }

        $sql = "SELECT 
                    {$timeFormat} AS time_label,
                    COUNT(*) AS total_calls,
                    SUM(CASE WHEN l.success = 1 THEN 1 ELSE 0 END) AS success_calls,
                    SUM(CASE WHEN l.success = 0 THEN 1 ELSE 0 END) AS fail_calls,
                    ROUND(AVG(CASE WHEN l.latency_ms IS NOT NULL THEN l.latency_ms END), 2) AS avg_latency_ms,
                    SUM(l.input_chars) AS total_input_chars,
                    SUM(l.output_chars) AS total_output_chars,
                    SUM(l.starry_night_coins_cost) AS total_coins_cost
                FROM `{$prefix}ai_channel_call_logs` l
                {$where}
                GROUP BY {$groupBy}
                ORDER BY time_label ASC";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }, $cacheTtl);
    }

    /**
     * 获取用户分布统计（Top N 用户）
     *
     * @param int $hours 统计时间范围（小时）
     * @param int $limit Top N
     * @return array
     */
    public static function getUserStats(int $hours = 24, int $limit = 10): array
    {
        $cacheKey = 'ai_stats:user:' . $hours . ':' . $limit;
        $cacheTtl = min(300, max(60, $hours * 5));
        
        return CacheService::remember($cacheKey, function() use ($hours, $limit) {
            $pdo = Database::pdo();
            $prefix = Database::prefix();

        $sql = "SELECT 
                    l.user_id,
                    u.username,
                    u.nickname,
                    COUNT(*) AS total_calls,
                    SUM(CASE WHEN l.success = 1 THEN 1 ELSE 0 END) AS success_calls,
                    SUM(l.input_chars) AS total_input_chars,
                    SUM(l.output_chars) AS total_output_chars,
                    SUM(l.starry_night_coins_cost) AS total_coins_cost
                FROM `{$prefix}ai_channel_call_logs` l
                LEFT JOIN `{$prefix}users` u ON u.id = l.user_id
                WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL :hours HOUR)
                    AND l.user_id IS NOT NULL
                GROUP BY l.user_id, u.username, u.nickname
                ORDER BY total_calls DESC
                LIMIT :limit";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':hours', $hours, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['total_chars'] = (int)($row['total_input_chars'] ?? 0) + (int)($row['total_output_chars'] ?? 0);
            $row['display_name'] = !empty($row['nickname']) ? $row['nickname'] : ($row['username'] ?? '用户#' . $row['user_id']);
        }

        return $rows;
        }, $cacheTtl);
    }

    /**
     * 获取成本统计汇总
     *
     * @param int $hours 统计时间范围（小时）
     * @return array
     */
    public static function getCostSummary(int $hours = 24): array
    {
        $cacheKey = 'ai_stats:cost:' . $hours;
        $cacheTtl = min(300, max(60, $hours * 5));
        
        return CacheService::remember($cacheKey, function() use ($hours) {
            $pdo = Database::pdo();
            $prefix = Database::prefix();

        $sql = "SELECT 
                    SUM(l.starry_night_coins_cost) AS total_coins_cost,
                    SUM(l.input_chars) AS total_input_chars,
                    SUM(l.output_chars) AS total_output_chars,
                    COUNT(*) AS total_calls,
                    COUNT(DISTINCT l.user_id) AS unique_users
                FROM `{$prefix}ai_channel_call_logs` l
                WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL :hours HOUR)
                    AND l.success = 1";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':hours', $hours, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_coins_cost' => round((float)($row['total_coins_cost'] ?? 0), 2),
            'total_input_chars' => (int)($row['total_input_chars'] ?? 0),
            'total_output_chars' => (int)($row['total_output_chars'] ?? 0),
            'total_chars' => (int)($row['total_input_chars'] ?? 0) + (int)($row['total_output_chars'] ?? 0),
            'total_calls' => (int)($row['total_calls'] ?? 0),
            'unique_users' => (int)($row['unique_users'] ?? 0),
        ];
        }, $cacheTtl);
    }

    /**
     * 清除统计缓存（当有新的调用日志写入时调用）
     * 
     * 使用延迟清除策略：如果距离上次清除时间小于5秒，则跳过本次清除
     * 这样可以避免高频写入时频繁清除缓存影响性能
     */
    public static function clearStatsCache(): void
    {
        static $lastClearTime = 0;
        $now = time();
        
        // 如果距离上次清除时间小于5秒，跳过本次清除
        // 这样可以避免高频写入时频繁清除缓存
        if ($now - $lastClearTime < 5) {
            return;
        }
        
        try {
            CacheService::deleteByPattern('ai_stats:*');
            $lastClearTime = $now;
        } catch (\Exception $e) {
            error_log('AIChannelStatsService::clearStatsCache error: ' . $e->getMessage());
        }
    }
}
