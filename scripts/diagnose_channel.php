<?php
/**
 * AI渠道诊断脚本
 * 
 * 用于诊断和修复渠道问题
 * 使用方法: php scripts/diagnose_channel.php [channel_id]
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

// 加载环境配置
function get_env($key, $default = '') {
    $value = getenv($key);
    return $value === false ? $default : $value;
}

if (file_exists(ROOT_PATH . '/.env')) {
    $lines = file(ROOT_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if ($value !== '' && $value[0] === '"' && substr($value, -1) === '"') {
            $value = substr($value, 1, -1);
        } elseif ($value !== '' && $value[0] === "'" && substr($value, -1) === "'") {
            $value = substr($value, 1, -1);
        }
        
        if ($name !== '') {
            putenv("{$name}={$value}");
        }
    }
}

// 自动加载器
spl_autoload_register(function ($class) {
    $prefix = 'app\\';
    $baseDir = APP_PATH . '/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) === 0) {
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) require $file;
        return;
    }
    
    $corePrefix = 'Core\\';
    $coreBaseDir = ROOT_PATH . '/core/';
    $coreLen = strlen($corePrefix);
    if (strncmp($corePrefix, $class, $coreLen) === 0) {
        $relativeClass = substr($class, $coreLen);
        $file = $coreBaseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) require $file;
        return;
    }
});

// 获取渠道ID（从命令行参数或默认1）
$channelId = isset($argv[1]) ? (int)$argv[1] : 1;

echo "\n";
echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║        AI渠道诊断工具                                    ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n";
echo "\n";

try {
    $pdo = \app\services\Database::pdo();
    $prefix = \app\services\Database::prefix();
    
    // 获取渠道信息
    $stmt = $pdo->prepare("SELECT * FROM `{$prefix}ai_channels` WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $channelId]);
    $channel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$channel) {
        echo "❌ 渠道 ID {$channelId} 不存在\n";
        exit(1);
    }
    
    echo "============================================================\n";
    echo "  渠道信息 (ID: {$channelId})\n";
    echo "============================================================\n";
    echo "  名称: {$channel['name']}\n";
    echo "  类型: {$channel['type']}\n";
    echo "  状态: {$channel['status']}\n";
    echo "  URL: {$channel['base_url']}\n";
    echo "  API Key: " . substr($channel['api_key'], 0, 10) . "...\n";
    echo "  优先级: {$channel['priority']}\n";
    echo "  权重: {$channel['weight']}\n";
    echo "  免费: " . ($channel['is_free'] ? '是' : '否') . "\n";
    echo "  自动禁用: " . ($channel['auto_disable'] ? '是' : '否') . "\n";
    echo "  最大重试: {$channel['max_retries']}\n";
    echo "  请求数: {$channel['request_count']}\n";
    echo "  成功数: {$channel['success_count']}\n";
    echo "  失败数: {$channel['fail_count']}\n";
    echo "\n";
    
    // 获取失败日志
    echo "============================================================\n";
    echo "  最近失败记录\n";
    echo "============================================================\n";
    
    $stmt = $pdo->prepare(
        "SELECT * FROM `{$prefix}ai_channel_call_logs` 
         WHERE channel_id = :id AND success = 0 
         ORDER BY id DESC 
         LIMIT 10"
    );
    $stmt->execute([':id' => $channelId]);
    $failures = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($failures)) {
        echo "  ℹ️  没有失败记录\n";
    } else {
        foreach ($failures as $i => $log) {
            $time = date('Y-m-d H:i:s', strtotime($log['created_at']));
            echo "  " . ($i + 1) . ". [{$time}] {$log['error_message']}\n";
            if (!empty($log['request_id'])) {
                echo "     请求ID: {$log['request_id']}\n";
            }
        }
    }
    echo "\n";
    
    // 检查配置问题
    echo "============================================================\n";
    echo "  配置检查\n";
    echo "============================================================\n";
    
    $issues = [];
    
    if (empty($channel['base_url'])) {
        $issues[] = "❌ Base URL 为空";
    } else {
        echo "  ✅ Base URL: {$channel['base_url']}\n";
        
        // 检查URL格式
        if (!filter_var($channel['base_url'], FILTER_VALIDATE_URL)) {
            $issues[] = "❌ Base URL 格式不正确";
        }
    }
    
    if (empty($channel['api_key'])) {
        $issues[] = "❌ API Key 为空";
    } else {
        echo "  ✅ API Key: 已配置\n";
    }
    
    if (empty($channel['models_text'])) {
        $issues[] = "⚠️  未配置模型列表";
    } else {
        $models = array_filter(array_map('trim', explode("\n", $channel['models_text'])));
        echo "  ✅ 模型列表: " . count($models) . " 个模型\n";
        if (count($models) > 0) {
            echo "     示例: " . $models[0] . "\n";
        }
    }
    
    if (!empty($issues)) {
        echo "\n  发现的问题:\n";
        foreach ($issues as $issue) {
            echo "  {$issue}\n";
        }
    }
    
    echo "\n";
    
    // 测试连接
    echo "============================================================\n";
    echo "  连接测试\n";
    echo "============================================================\n";
    
    $testResult = \app\models\AIChannel::testConnection($channelId);
    
    if ($testResult['success']) {
        echo "  ✅ 连接测试成功\n";
        if (isset($testResult['latency_ms'])) {
            echo "     响应时间: {$testResult['latency_ms']}ms\n";
        }
    } else {
        echo "  ❌ 连接测试失败\n";
        echo "     错误: {$testResult['message']}\n";
    }
    
    echo "\n";
    
    // 修复建议
    echo "============================================================\n";
    echo "  修复建议\n";
    echo "============================================================\n";
    
    if ($channel['fail_count'] >= $channel['max_retries'] && $channel['auto_disable']) {
        echo "  ⚠️  失败次数已达到最大重试次数，渠道可能已被自动禁用\n";
        echo "  建议操作:\n";
        echo "    1. 检查失败日志中的错误信息\n";
        echo "    2. 验证 API Key 是否正确\n";
        echo "    3. 验证 Base URL 是否可访问\n";
        echo "    4. 如果问题已修复，可以重置失败计数:\n";
        echo "       UPDATE `{$prefix}ai_channels` SET fail_count = 0, status = 'enabled' WHERE id = {$channelId};\n";
    } else {
        echo "  ℹ️  渠道状态正常\n";
        if ($channel['fail_count'] > 0) {
            echo "  建议:\n";
            echo "    1. 查看失败日志了解具体错误\n";
            echo "    2. 如果问题已修复，可以重置失败计数:\n";
            echo "       UPDATE `{$prefix}ai_channels` SET fail_count = 0 WHERE id = {$channelId};\n";
        }
    }
    
    echo "\n";
    echo "============================================================\n";
    echo "  诊断完成\n";
    echo "============================================================\n";
    echo "\n";
    
} catch (Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    exit(1);
}
