<?php
/**
 * 修复渠道脚本
 * 
 * 重置渠道失败计数并启用渠道
 * 使用方法: php scripts/fix_channel.php [channel_id]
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
echo "║        AI渠道修复工具                                    ║\n";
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
    
    echo "渠道信息:\n";
    echo "  ID: {$channel['id']}\n";
    echo "  名称: {$channel['name']}\n";
    echo "  当前状态: {$channel['status']}\n";
    echo "  失败次数: {$channel['fail_count']}\n";
    echo "\n";
    
    // 重置失败计数并启用渠道
    echo "正在修复渠道...\n";
    $stmt = $pdo->prepare("UPDATE `{$prefix}ai_channels` 
                           SET fail_count = 0,
                               status = 'enabled',
                               updated_at = NOW()
                           WHERE id = :id");
    $stmt->execute([':id' => $channelId]);
    
    echo "✅ 已重置失败计数并启用渠道\n";
    echo "\n";
    
    // 测试连接
    echo "正在测试连接...\n";
    $testResult = \app\models\AIChannel::testConnection($channelId);
    
    if ($testResult['success']) {
        echo "✅ 连接测试成功\n";
        if (isset($testResult['latency_ms'])) {
            echo "   响应时间: {$testResult['latency_ms']}ms\n";
        }
    } else {
        echo "❌ 连接测试失败\n";
        echo "   错误: {$testResult['message']}\n";
        echo "\n";
        echo "⚠️  请检查:\n";
        echo "   1. Base URL 是否正确 (当前: {$channel['base_url']})\n";
        echo "   2. API Key 是否有效\n";
        echo "   3. 网络连接是否正常\n";
    }
    
    echo "\n";
    echo "============================================================\n";
    echo "  修复完成\n";
    echo "============================================================\n";
    echo "\n";
    
} catch (Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n";
    exit(1);
}
