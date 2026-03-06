<?php
/** @var array $channels */
/** @var array $stats */
/** @var array $recentErrors */
/** @var array $channelStats */
/** @var array $modelStats */
/** @var array $timeSeries */
/** @var array $userStats */
/** @var array $costSummary */
/** @var int $channelId */
/** @var int $hours */

$adminPrefix = trim((string) get_env('ADMIN_PATH', 'admin'), '/');
?>

<div class="operations-page" data-page-type="ai-monitor">
    <div class="operations-card">
        <div class="operations-card-body">
            <div class="dashboard-section-header border-revenue">
                <div class="dashboard-section-indicator bg-revenue"></div>
                <h2 class="dashboard-section-title">AI 渠道监控</h2>
                <a href="/<?= $adminPrefix ?>" class="dashboard-back-button" title="返回仪表盘">
                    <?= render_icon('arrow-left', ['width' => '16', 'height' => '16']) ?>
                    <span>返回</span>
                </a>
            </div>

            <div class="operations-filters">
                <form method="GET" action="" class="dashboard-filter-form">
                    <div style="display:flex;gap:12px;flex-wrap:wrap;">
                        <div>
                            <label style="display:block;font-size:13px;margin-bottom:4px;">渠道</label>
                            <select class="dashboard-select" name="channel_id" onchange="this.form.submit()">
                                <option value="0">全部</option>
                                <?php foreach ($channels as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= ((int)$channelId === (int)$c['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name'] ?? '') ?> (<?= htmlspecialchars($c['type'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:13px;margin-bottom:4px;">小时数</label>
                            <input class="dashboard-select" style="min-width:120px;" type="number" name="hours" value="<?= (int)$hours ?>" min="1" max="168" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>
            </div>

            <div class="realtime-stats" style="margin-top:10px;">
                <div class="realtime-stat">
                    <div class="realtime-stat-icon">
                        <?= render_icon('activity', ['width' => '20', 'height' => '20']) ?>
                    </div>
                    <div class="realtime-stat-info">
                        <div class="realtime-stat-value"><?= (int)($stats['total_calls'] ?? 0) ?></div>
                        <div class="realtime-stat-label">调用量</div>
                    </div>
                    <div class="realtime-indicator"></div>
                </div>
                <div class="realtime-stat">
                    <div class="realtime-stat-icon">
                        <?= render_icon('check-circle', ['width' => '20', 'height' => '20']) ?>
                    </div>
                    <div class="realtime-stat-info">
                        <div class="realtime-stat-value"><?= htmlspecialchars((string)($stats['success_rate'] ?? 0)) ?>%</div>
                        <div class="realtime-stat-label">成功率</div>
                    </div>
                </div>
                <div class="realtime-stat">
                    <div class="realtime-stat-icon">
                        <?= render_icon('clock', ['width' => '20', 'height' => '20']) ?>
                    </div>
                    <div class="realtime-stat-info">
                        <div class="realtime-stat-value"><?= htmlspecialchars((string)($stats['avg_latency_ms'] ?? 0)) ?> ms</div>
                        <div class="realtime-stat-label">平均延迟</div>
                    </div>
                </div>
                <div class="realtime-stat">
                    <div class="realtime-stat-icon">
                        <?= render_icon('trending-up', ['width' => '20', 'height' => '20']) ?>
                    </div>
                    <div class="realtime-stat-info">
                        <div class="realtime-stat-value"><?= (int)($stats['max_latency_ms'] ?? 0) ?> ms</div>
                        <div class="realtime-stat-label">最大延迟</div>
                    </div>
                </div>
            </div>

            <div class="realtime-stats" style="margin-top:10px;">
                <div class="realtime-stat">
                    <div class="realtime-stat-icon">
                        <?= render_icon('file-text', ['width' => '20', 'height' => '20']) ?>
                    </div>
                    <div class="realtime-stat-info">
                        <div class="realtime-stat-value"><?= number_format((int)($costSummary['total_chars'] ?? 0)) ?></div>
                        <div class="realtime-stat-label">总字符数</div>
                    </div>
                </div>
                <div class="realtime-stat">
                    <div class="realtime-stat-icon">
                        <?= render_icon('coins', ['width' => '20', 'height' => '20']) ?>
                    </div>
                    <div class="realtime-stat-info">
                        <div class="realtime-stat-value"><?= number_format((float)($costSummary['total_coins_cost'] ?? 0), 2) ?></div>
                        <div class="realtime-stat-label">星夜币消耗</div>
                    </div>
                </div>
                <div class="realtime-stat">
                    <div class="realtime-stat-icon">
                        <?= render_icon('users', ['width' => '20', 'height' => '20']) ?>
                    </div>
                    <div class="realtime-stat-info">
                        <div class="realtime-stat-value"><?= (int)($costSummary['unique_users'] ?? 0) ?></div>
                        <div class="realtime-stat-label">活跃用户</div>
                    </div>
                </div>
            </div>
            <!-- 趋势图表 -->
            <div class="ops-charts" style="margin-top:16px;">
                <div class="ops-chart-card full-width">
                    <div class="ops-chart-header">
                        <div class="ops-chart-title">调用趋势（近 <?= (int)$hours ?> 小时）</div>
                    </div>
                    <div class="ops-chart-body">
                        <canvas id="trendChart" class="dashboard-chart"></canvas>
                    </div>
                </div>
            </div>

            <!-- 按渠道统计 -->
            <?php if (!empty($channelStats)): ?>
            <div class="operations-data-table">
                <div class="operations-table-header">
                    <h3>按渠道统计</h3>
                </div>
                <div class="operations-table-container">
                    <table class="operations-table">
                    <thead>
                    <tr>
                        <th>渠道</th>
                        <th>调用量</th>
                        <th>成功率</th>
                        <th>平均延迟</th>
                        <th>总字符数</th>
                        <th>星夜币消耗</th>
                        <th>活跃用户</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($channelStats as $cs): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($cs['channel_name'] ?? '未知') ?></strong>
                                <div style="opacity:0.7; font-size:12px;"><?= htmlspecialchars($cs['channel_type'] ?? '') ?></div>
                            </td>
                            <td><?= (int)($cs['total_calls'] ?? 0) ?></td>
                            <td>
                                <span style="color: <?= ($cs['success_rate'] ?? 0) >= 95 ? '#10b981' : (($cs['success_rate'] ?? 0) >= 80 ? '#f59e0b' : '#ef4444') ?>">
                                    <?= htmlspecialchars((string)($cs['success_rate'] ?? 0)) ?>%
                                </span>
                            </td>
                            <td><?= htmlspecialchars((string)($cs['avg_latency_ms'] ?? 0)) ?> ms</td>
                            <td><?= number_format((int)($cs['total_chars'] ?? 0)) ?></td>
                            <td><?= number_format((float)($cs['total_coins_cost'] ?? 0), 2) ?></td>
                            <td><?= (int)($cs['unique_users'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- 按模型统计 -->
            <?php if (!empty($modelStats)): ?>
            <div class="operations-data-table" style="margin-top:16px;">
                <div class="operations-table-header">
                    <h3>按模型统计（Top 20）</h3>
                </div>
                <div class="operations-table-container">
                    <table class="operations-table">
                    <thead>
                    <tr>
                        <th>模型</th>
                        <th>调用量</th>
                        <th>成功率</th>
                        <th>平均延迟</th>
                        <th>总字符数</th>
                        <th>星夜币消耗</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($modelStats as $ms): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($ms['model_name'] ?? '未知') ?></strong></td>
                            <td><?= (int)($ms['total_calls'] ?? 0) ?></td>
                            <td>
                                <span style="color: <?= ($ms['success_rate'] ?? 0) >= 95 ? '#10b981' : (($ms['success_rate'] ?? 0) >= 80 ? '#f59e0b' : '#ef4444') ?>">
                                    <?= htmlspecialchars((string)($ms['success_rate'] ?? 0)) ?>%
                                </span>
                            </td>
                            <td><?= htmlspecialchars((string)($ms['avg_latency_ms'] ?? 0)) ?> ms</td>
                            <td><?= number_format((int)($ms['total_chars'] ?? 0)) ?></td>
                            <td><?= number_format((float)($ms['total_coins_cost'] ?? 0), 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Top 用户统计 -->
            <?php if (!empty($userStats)): ?>
            <div class="operations-data-table" style="margin-top:16px;">
                <div class="operations-table-header">
                    <h3>Top 10 活跃用户</h3>
                </div>
                <div class="operations-table-container">
                    <table class="operations-table">
                    <thead>
                    <tr>
                        <th>用户</th>
                        <th>调用量</th>
                        <th>成功率</th>
                        <th>总字符数</th>
                        <th>星夜币消耗</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($userStats as $us): ?>
                        <tr>
                            <td>
                                <strong>#<?= (int)($us['user_id'] ?? 0) ?></strong>
                                <div style="opacity:0.7; font-size:12px;"><?= htmlspecialchars($us['display_name'] ?? '') ?></div>
                            </td>
                            <td><?= (int)($us['total_calls'] ?? 0) ?></td>
                            <td>
                                <?php
                                $total = (int)($us['total_calls'] ?? 0);
                                $success = (int)($us['success_calls'] ?? 0);
                                $rate = $total > 0 ? round(($success / $total) * 100, 2) : 0;
                                ?>
                                <span style="color: <?= $rate >= 95 ? '#10b981' : ($rate >= 80 ? '#f59e0b' : '#ef4444') ?>">
                                    <?= $rate ?>%
                                </span>
                            </td>
                            <td><?= number_format((int)($us['total_chars'] ?? 0)) ?></td>
                            <td><?= number_format((float)($us['total_coins_cost'] ?? 0), 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- 最近错误 -->
            <div class="operations-data-table" style="margin-top:16px;">
                <div class="operations-table-header">
                    <h3>最近错误</h3>
                </div>
                <div class="operations-table-container">
                    <table class="operations-table">
                <thead>
                <tr>
                    <th>时间</th>
                    <th>渠道</th>
                    <th>模型</th>
                    <th>HTTP</th>
                    <th>延迟(ms)</th>
                    <th>错误</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentErrors as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['created_at'] ?? '') ?></td>
                        <td><?= htmlspecialchars($e['channel_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($e['model_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars((string)($e['http_status'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($e['latency_ms'] ?? '')) ?></td>
                        <td><?= htmlspecialchars($e['error_message'] ?? ($e['error_code'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recentErrors)): ?>
                    <tr><td colspan="6">暂无错误日志（或尚未写入调用日志）</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>

<script>
// 趋势图表
<?php if (!empty($timeSeries)): ?>
const timeLabels = <?= json_encode(array_column($timeSeries, 'time_label')) ?>;
const callData = <?= json_encode(array_column($timeSeries, 'total_calls')) ?>;
const successData = <?= json_encode(array_column($timeSeries, 'success_calls')) ?>;
const latencyData = <?= json_encode(array_column($timeSeries, 'avg_latency_ms')) ?>;

const ctx = document.getElementById('trendChart');
if (ctx) {
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: timeLabels,
            datasets: [
                {
                    label: '总调用量',
                    data: callData,
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    yAxisID: 'y',
                },
                {
                    label: '成功调用',
                    data: successData,
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    yAxisID: 'y',
                },
                {
                    label: '平均延迟 (ms)',
                    data: latencyData,
                    borderColor: 'rgb(245, 158, 11)',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: '调用量'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: '延迟 (ms)'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            }
        }
    });
}
<?php endif; ?>
</script>

