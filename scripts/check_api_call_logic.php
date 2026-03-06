<?php
/**
 * API调用逻辑检查脚本
 *
 * 检查从后台添加到前端调用和生成的完整流程
 * 包括权限控制、渠道选择、计费逻辑等
 *
 * 使用方法: php scripts/check_api_call_logic.php
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 定义常量
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

// 加载环境配置函数
function get_env($key, $default = '') {
    $value = getenv($key);
    return $value === false ? $default : $value;
}

// 加载环境配置
if (file_exists(ROOT_PATH . '/.env')) {
    $lines = file(ROOT_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        
        // 正确解析键值对
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        // 移除引号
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

// 加载composer自动加载器
if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require ROOT_PATH . '/vendor/autoload.php';
}

// 自动加载器
spl_autoload_register(function ($class) {
    // 处理 app\ 命名空间
    $prefix = 'app\\';
    $baseDir = APP_PATH . '/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) === 0) {
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) require $file;
        return;
    }
    
    // 处理 Core\ 命名空间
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

// 初始化Session（如果未启动）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 输出函数
function printHeader($title) {
    echo "\n" . str_repeat('=', 60) . "\n";
    echo "  {$title}\n";
    echo str_repeat('=', 60) . "\n";
}

function printSection($title) {
    echo "\n" . str_repeat('-', 40) . "\n";
    echo "  {$title}\n";
    echo str_repeat('-', 40) . "\n";
}

function printResult($name, $status, $message = '') {
    $icon = $status ? '✅' : '❌';
    echo "  {$icon} {$name}";
    if ($message) echo " - {$message}";
    echo "\n";
}

function printWarning($name, $message = '') {
    echo "  ⚠️  {$name}";
    if ($message) echo " - {$message}";
    echo "\n";
}

function printInfo($message) {
    echo "  ℹ️  {$message}\n";
}

// 开始检查
echo "\n";
echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║        API调用逻辑检查脚本 - 星夜阁系统                  ║\n";
echo "║        检查从后台添加到前端调用的完整流程                ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n";

// 存储检查结果
$results = [
    'total' => 0,
    'passed' => 0,
    'failed' => 0,
    'warnings' => 0
];

// ============================================================
// 1. 数据库连接检查
// ============================================================
printHeader('1. 数据库连接检查');

$pdo = null;
$dbConnected = false;
try {
    $pdo = \app\services\Database::pdo();
    $results['total']++;
    printResult('数据库连接', true);
    $results['passed']++;
    $dbConnected = true;
    
    // 检查表前缀
    $prefix = \app\services\Database::prefix();
    printInfo("表前缀: {$prefix}");
} catch (Exception $e) {
    $results['total']++;
    printResult('数据库连接', false, $e->getMessage());
    $results['failed']++;
    printWarning('数据库连接失败', '将跳过需要数据库的检查项目，继续检查文件结构');
    
    // 尝试获取表前缀（可能不需要连接）
    try {
        $prefix = \app\services\Database::prefix();
        printInfo("表前缀: {$prefix}");
    } catch (Exception $e2) {
        $prefix = 'sn_'; // 使用默认前缀
        printInfo("使用默认表前缀: {$prefix}");
    }
}

// ============================================================
// 2. 后台API管理功能检查
// ============================================================
printHeader('2. 后台API管理功能检查');

// 2.1 检查AI渠道表
printSection('2.1 AI渠道表检查');
if (!$dbConnected) {
    printWarning('跳过数据库表检查', '数据库未连接');
    $results['warnings']++;
} else {
    try {
        $prefix = \app\services\Database::prefix();
        $stmt = $pdo->query("SHOW TABLES LIKE '{$prefix}ai_channels'");
        $tableExists = $stmt->fetch() !== false;
    $results['total']++;
    
    if ($tableExists) {
        printResult('ai_channels表存在', true);
        $results['passed']++;
        
        // 检查表结构
        $columns = $pdo->query("DESCRIBE {$prefix}ai_channels")->fetchAll(PDO::FETCH_ASSOC);
        $columnNames = array_column($columns, 'Field');
        
        $requiredColumns = [
            'id', 'name', 'type', 'status', 'priority', 'weight',
            'base_url', 'api_key', 'models_text', 'is_free', 'is_user_custom'
        ];
        
        foreach ($requiredColumns as $col) {
            $results['total']++;
            if (in_array($col, $columnNames)) {
                printResult("字段 {$col}", true);
                $results['passed']++;
            } else {
                printResult("字段 {$col}", false, '缺失');
                $results['failed']++;
            }
        }
        
        // 检查渠道数量
        $count = $pdo->query("SELECT COUNT(*) FROM {$prefix}ai_channels")->fetchColumn();
        printInfo("当前渠道数量: {$count}");
        
        // 检查启用的渠道
        $enabledCount = $pdo->query("SELECT COUNT(*) FROM {$prefix}ai_channels WHERE status = 'enabled'")->fetchColumn();
        printInfo("启用渠道数量: {$enabledCount}");
        
        // 检查免费渠道
        $freeCount = $pdo->query("SELECT COUNT(*) FROM {$prefix}ai_channels WHERE is_free = 1 AND status = 'enabled'")->fetchColumn();
        printInfo("免费渠道数量: {$freeCount}");
        
    } else {
        printResult('ai_channels表存在', false);
        $results['failed']++;
    }
    } catch (Exception $e) {
        printResult('AI渠道表检查', false, $e->getMessage());
        $results['failed']++;
    }
}

// 2.2 检查模型价格表
printSection('2.2 模型价格表检查');
if (!$dbConnected) {
    printWarning('跳过数据库表检查', '数据库未连接');
    $results['warnings']++;
} else {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$prefix}ai_model_prices'");
    $tableExists = $stmt->fetch() !== false;
    $results['total']++;
    
    if ($tableExists) {
        printResult('ai_model_prices表存在', true);
        $results['passed']++;
        
        $count = $pdo->query("SELECT COUNT(*) FROM {$prefix}ai_model_prices")->fetchColumn();
        printInfo("价格配置数量: {$count}");
    } else {
        printResult('ai_model_prices表存在', false);
        $results['failed']++;
    }
    } catch (Exception $e) {
        printResult('模型价格表检查', false, $e->getMessage());
        $results['failed']++;
    }
}

// 2.3 检查后台控制器
printSection('2.3 后台控制器检查');
$adminControllerPath = APP_PATH . '/admin/controller/AIResourcesController.php';
$results['total']++;
if (file_exists($adminControllerPath)) {
    printResult('AIResourcesController存在', true);
    $results['passed']++;
    
    // 检查关键方法
    $content = file_get_contents($adminControllerPath);
    $methods = ['channels', 'checkModels', 'modelPrices', 'models', 'templates', 'agents'];
    
    foreach ($methods as $method) {
        $results['total']++;
        if (strpos($content, "function {$method}") !== false) {
            printResult("方法 {$method}()", true);
            $results['passed']++;
        } else {
            printResult("方法 {$method}()", false, '缺失');
            $results['failed']++;
        }
    }
} else {
    printResult('AIResourcesController存在', false);
    $results['failed']++;
}

// ============================================================
// 3. 前端API调用逻辑检查
// ============================================================
printHeader('3. 前端API调用逻辑检查');

// 3.1 检查NovelAIService
printSection('3.1 NovelAIService服务检查');
$novelAIServicePath = APP_PATH . '/services/NovelAIService.php';
$results['total']++;
if (file_exists($novelAIServicePath)) {
    printResult('NovelAIService存在', true);
    $results['passed']++;
    
    $content = file_get_contents($novelAIServicePath);
    $methods = ['generateText', 'streamText', 'callAI', 'continueWriting', 'rewrite', 'expand', 'polish'];
    
    foreach ($methods as $method) {
        $results['total']++;
        if (strpos($content, "function {$method}") !== false) {
            printResult("方法 {$method}()", true);
            $results['passed']++;
        } else {
            printResult("方法 {$method}()", false, '缺失');
            $results['failed']++;
        }
    }
    
    // 检查是否使用ChannelSelectorService
    $results['total']++;
    if (strpos($content, 'ChannelSelectorService::selectChannel') !== false) {
        printResult('使用ChannelSelectorService', true);
        $results['passed']++;
    } else {
        printResult('使用ChannelSelectorService', false, '未使用智能渠道选择');
        $results['failed']++;
    }
} else {
    printResult('NovelAIService存在', false);
    $results['failed']++;
}

// 3.2 检查ChannelSelectorService
printSection('3.2 ChannelSelectorService服务检查');
$channelSelectorPath = APP_PATH . '/services/ChannelSelectorService.php';
$results['total']++;
if (file_exists($channelSelectorPath)) {
    printResult('ChannelSelectorService存在', true);
    $results['passed']++;
    
    $content = file_get_contents($channelSelectorPath);
    $methods = ['selectChannel', 'selectFreeChannel', 'selectPaidChannel', 'failover', 'hasFreeQuota'];
    
    foreach ($methods as $method) {
        $results['total']++;
        if (strpos($content, "function {$method}") !== false) {
            printResult("方法 {$method}()", true);
            $results['passed']++;
        } else {
            printResult("方法 {$method}()", false, '缺失');
            $results['failed']++;
        }
    }
    
    // 检查关键逻辑
    $results['total']++;
    if (strpos($content, 'weightedRandom') !== false) {
        printResult('加权随机选择逻辑', true);
        $results['passed']++;
    } else {
        printResult('加权随机选择逻辑', false);
        $results['failed']++;
    }
    
    $results['total']++;
    if (strpos($content, 'filterByApiKeyPermissions') !== false) {
        printResult('API密钥权限过滤', true);
        $results['passed']++;
    } else {
        printResult('API密钥权限过滤', false);
        $results['failed']++;
    }
} else {
    printResult('ChannelSelectorService存在', false);
    $results['failed']++;
}

// 3.3 检查前端控制器
printSection('3.3 前端控制器检查');
$frontendControllers = [
    'NovelController.php' => ['aiContinue', 'aiRewrite', 'aiExpand', 'aiPolish', 'generateOutline'],
    'AiMusicController.php' => ['generate', 'autoMix'],
    'AnimeProductionController.php' => ['generate'],
];

foreach ($frontendControllers as $controller => $methods) {
    $controllerPath = APP_PATH . '/frontend/controller/' . $controller;
    $results['total']++;
    
    if (file_exists($controllerPath)) {
        printResult("{$controller}存在", true);
        $results['passed']++;
        
        $content = file_get_contents($controllerPath);
        foreach ($methods as $method) {
            $results['total']++;
            if (strpos($content, "function {$method}") !== false) {
                printResult("  方法 {$method}()", true);
                $results['passed']++;
            } else {
                printWarning("  方法 {$method}()", '可能不存在');
                $results['warnings']++;
            }
        }
    } else {
        printResult("{$controller}存在", false);
        $results['failed']++;
    }
}

// ============================================================
// 4. 权限控制机制检查
// ============================================================
printHeader('4. 权限控制机制检查');

// 4.1 检查BaseUserController
printSection('4.1 BaseUserController权限检查');
$baseUserControllerPath = APP_PATH . '/frontend/controller/BaseUserController.php';
$results['total']++;
if (file_exists($baseUserControllerPath)) {
    printResult('BaseUserController存在', true);
    $results['passed']++;
    
    $content = file_get_contents($baseUserControllerPath);
    
    // 检查认证方法
    $results['total']++;
    if (strpos($content, 'function checkAuth') !== false) {
        printResult('checkAuth方法', true);
        $results['passed']++;
    } else {
        printResult('checkAuth方法', false);
        $results['failed']++;
    }
    
    // 检查session验证
    $results['total']++;
    if (strpos($content, "SESSION['user_logged_in']") !== false) {
        printResult('Session登录验证', true);
        $results['passed']++;
    } else {
        printResult('Session登录验证', false);
        $results['failed']++;
    }
} else {
    printResult('BaseUserController存在', false);
    $results['failed']++;
}

// 4.2 检查API Key认证服务
printSection('4.2 API Key认证服务检查');
$apiKeyAuthPath = APP_PATH . '/services/ApiKeyAuthService.php';
$results['total']++;
if (file_exists($apiKeyAuthPath)) {
    printResult('ApiKeyAuthService存在', true);
    $results['passed']++;
    
    $content = file_get_contents($apiKeyAuthPath);
    $methods = ['validateApiKey', 'extractApiKeyFromRequest', 'checkModelAccess', 'checkRateLimit'];
    
    foreach ($methods as $method) {
        $results['total']++;
        if (strpos($content, "function {$method}") !== false) {
            printResult("方法 {$method}()", true);
            $results['passed']++;
        } else {
            printResult("方法 {$method}()", false, '缺失');
            $results['failed']++;
        }
    }
} else {
    printWarning('ApiKeyAuthService不存在', 'API Key认证功能可能未实现');
    $results['warnings']++;
}

// 4.3 检查用户限制表
printSection('4.3 用户限制检查');
if (!$dbConnected) {
    printWarning('跳过数据库表检查', '数据库未连接');
    $results['warnings']++;
} else {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$prefix}user_limits'");
    $tableExists = $stmt->fetch() !== false;
    $results['total']++;
    
    if ($tableExists) {
        printResult('user_limits表存在', true);
        $results['passed']++;
        
        // 检查每日字数限制字段
        $columns = $pdo->query("DESCRIBE {$prefix}user_limits")->fetchAll(PDO::FETCH_ASSOC);
        $columnNames = array_column($columns, 'Field');
        
        $results['total']++;
        if (in_array('daily_word_limit', $columnNames)) {
            printResult('daily_word_limit字段', true);
            $results['passed']++;
        } else {
            printResult('daily_word_limit字段', false);
            $results['failed']++;
        }
    } else {
        printResult('user_limits表存在', false);
        $results['failed']++;
    }
    } catch (Exception $e) {
        printResult('用户限制表检查', false, $e->getMessage());
        $results['failed']++;
    }
}

// 4.4 检查每日使用量表
printSection('4.4 每日使用量检查');
if (!$dbConnected) {
    printWarning('跳过数据库表检查', '数据库未连接');
    $results['warnings']++;
} else {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$prefix}user_ai_daily_usage'");
    $tableExists = $stmt->fetch() !== false;
    $results['total']++;
    
    if ($tableExists) {
        printResult('user_ai_daily_usage表存在', true);
        $results['passed']++;
    } else {
        printResult('user_ai_daily_usage表存在', false);
        $results['failed']++;
    }
    } catch (Exception $e) {
        printResult('每日使用量表检查', false, $e->getMessage());
        $results['failed']++;
    }
}

// ============================================================
// 5. API生成/响应流程检查
// ============================================================
printHeader('5. API生成/响应流程检查');

// 5.1 检查AiModelApiClient
printSection('5.1 AiModelApiClient检查');
$aiModelApiClientPath = APP_PATH . '/services/Ai/AiModelApiClient.php';
$results['total']++;
if (file_exists($aiModelApiClientPath)) {
    printResult('AiModelApiClient存在', true);
    $results['passed']++;
    
    $content = file_get_contents($aiModelApiClientPath);
    
    // 检查listModels方法
    $results['total']++;
    if (strpos($content, 'function listModels') !== false) {
        printResult('listModels方法', true);
        $results['passed']++;
    } else {
        printResult('listModels方法', false);
        $results['failed']++;
    }
    
    // 检查curl调用
    $results['total']++;
    if (strpos($content, 'curl_init') !== false) {
        printResult('使用cURL', true);
        $results['passed']++;
    } else {
        printResult('使用cURL', false);
        $results['failed']++;
    }
    
    // 检查错误处理
    $results['total']++;
    if (strpos($content, 'ApiErrorHandler') !== false) {
        printResult('使用ApiErrorHandler', true);
        $results['passed']++;
    } else {
        printResult('使用ApiErrorHandler', false);
        $results['failed']++;
    }
} else {
    printResult('AiModelApiClient存在', false);
    $results['failed']++;
}

// 5.2 检查ApiErrorHandler
printSection('5.2 ApiErrorHandler检查');
$apiErrorHandlerPath = APP_PATH . '/services/Ai/ApiErrorHandler.php';
$results['total']++;
if (file_exists($apiErrorHandlerPath)) {
    printResult('ApiErrorHandler存在', true);
    $results['passed']++;
    
    $content = file_get_contents($apiErrorHandlerPath);
    $methods = ['error', 'success', 'parseErrorResponse'];
    
    foreach ($methods as $method) {
        $results['total']++;
        if (strpos($content, "function {$method}") !== false) {
            printResult("方法 {$method}()", true);
            $results['passed']++;
        } else {
            printResult("方法 {$method}()", false, '缺失');
            $results['failed']++;
        }
    }
} else {
    printResult('ApiErrorHandler存在', false);
    $results['failed']++;
}

// 5.3 检查调用日志表
printSection('5.3 调用日志检查');
if (!$dbConnected) {
    printWarning('跳过数据库表检查', '数据库未连接');
    $results['warnings']++;
} else {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$prefix}ai_channel_call_logs'");
    $tableExists = $stmt->fetch() !== false;
    $results['total']++;
    
    if ($tableExists) {
        printResult('ai_channel_call_logs表存在', true);
        $results['passed']++;
        
        // 检查最近的调用记录
        $count = $pdo->query("SELECT COUNT(*) FROM {$prefix}ai_channel_call_logs")->fetchColumn();
        printInfo("调用日志数量: {$count}");
        
        // 检查成功率
        if ($count > 0) {
            $successCount = $pdo->query("SELECT COUNT(*) FROM {$prefix}ai_channel_call_logs WHERE success = 1")->fetchColumn();
            $successRate = round(($successCount / $count) * 100, 2);
            printInfo("调用成功率: {$successRate}%");
        }
    } else {
        printResult('ai_channel_call_logs表存在', false);
        $results['failed']++;
    }
    } catch (Exception $e) {
        printResult('调用日志表检查', false, $e->getMessage());
        $results['failed']++;
    }
}

// ============================================================
// 6. 计费逻辑检查
// ============================================================
printHeader('6. 计费逻辑检查');

// 6.1 检查用户代币余额表
printSection('6.1 用户代币余额检查');
if (!$dbConnected) {
    printWarning('跳过数据库表检查', '数据库未连接');
    $results['warnings']++;
} else {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '{$prefix}user_token_balances'");
    $tableExists = $stmt->fetch() !== false;
    $results['total']++;
    
    if ($tableExists) {
        printResult('user_token_balances表存在', true);
        $results['passed']++;
        
        // 检查UserTokenBalance模型
        $modelPath = APP_PATH . '/models/UserTokenBalance.php';
        $results['total']++;
        if (file_exists($modelPath)) {
            printResult('UserTokenBalance模型存在', true);
            $results['passed']++;
            
            $content = file_get_contents($modelPath);
            $methods = ['getByUserId', 'consumeTokens', 'addTokens'];
            
            foreach ($methods as $method) {
                $results['total']++;
                if (strpos($content, "function {$method}") !== false) {
                    printResult("  方法 {$method}()", true);
                    $results['passed']++;
                } else {
                    printWarning("  方法 {$method}()", '可能不存在');
                    $results['warnings']++;
                }
            }
        } else {
            printResult('UserTokenBalance模型存在', false);
            $results['failed']++;
        }
    } else {
        printResult('user_token_balances表存在', false);
        $results['failed']++;
    }
    } catch (Exception $e) {
        printResult('用户代币余额检查', false, $e->getMessage());
        $results['failed']++;
    }
}

// 6.2 检查计费逻辑
printSection('6.2 计费逻辑检查');
$novelAIServiceContent = file_get_contents($novelAIServicePath ?? '');

$results['total']++;
if (strpos($novelAIServiceContent, 'calculateCoinsCost') !== false) {
    printResult('calculateCoinsCost方法', true);
    $results['passed']++;
} else {
    printResult('calculateCoinsCost方法', false, '缺失');
    $results['failed']++;
}

$results['total']++;
if (strpos($novelAIServiceContent, 'applyFreeQuota') !== false) {
    printResult('applyFreeQuota方法', true);
    $results['passed']++;
} else {
    printResult('applyFreeQuota方法', false, '缺失');
    $results['failed']++;
}

$results['total']++;
if (strpos($novelAIServiceContent, 'consumeTokens') !== false) {
    printResult('代币消耗逻辑', true);
    $results['passed']++;
} else {
    printResult('代币消耗逻辑', false, '缺失');
    $results['failed']++;
}

// ============================================================
// 7. 路由配置检查
// ============================================================
printHeader('7. 路由配置检查');

// 检查多个可能的路由配置文件
$routesFiles = [
    ROOT_PATH . '/public/index.php',
    ROOT_PATH . '/config/routes.php',
];

$routesContent = '';
$routesFileFound = false;
foreach ($routesFiles as $routesPath) {
    if (file_exists($routesPath)) {
        $routesContent = file_get_contents($routesPath);
        $routesFileFound = true;
        break;
    }
}

$results['total']++;
if ($routesFileFound) {
    printResult('路由配置文件存在', true);
    $results['passed']++;
    
    // 检查后台路由（支持多种路径格式）
    $adminRoutes = [
        ['/ai/channels', 'ai/channels', 'AI渠道管理'],
        ['/ai/models', 'ai/models', 'AI模型管理'],
        ['/ai/model-prices', 'ai/model-prices', '模型价格管理'],
    ];
    
    foreach ($adminRoutes as $routeInfo) {
        $results['total']++;
        $route = $routeInfo[0];
        $routeAlt = $routeInfo[1];
        $desc = $routeInfo[2];
        
        if (strpos($routesContent, $route) !== false || 
            strpos($routesContent, $routeAlt) !== false ||
            strpos($routesContent, 'AIResourcesController') !== false) {
            printResult("路由 {$route}", true, $desc);
            $results['passed']++;
        } else {
            printWarning("路由 {$route}", '可能未配置');
            $results['warnings']++;
        }
    }
    
    // 检查前端路由
    $frontendRoutes = [
        ['/novel', 'NovelController', '小说创作'],
        ['/ai-music', 'AiMusicController', 'AI音乐'],
        ['/anime', 'AnimeProductionController', '动漫制作'],
    ];
    
    foreach ($frontendRoutes as $routeInfo) {
        $results['total']++;
        $route = $routeInfo[0];
        $controller = $routeInfo[1];
        $desc = $routeInfo[2];
        
        if (strpos($routesContent, $route) !== false || 
            strpos($routesContent, $controller) !== false) {
            printResult("路由 {$route}", true, $desc);
            $results['passed']++;
        } else {
            printWarning("路由 {$route}", '可能未配置');
            $results['warnings']++;
        }
    }
} else {
    printResult('路由配置文件存在', false);
    $results['failed']++;
}

// ============================================================
// 8. 总结报告
// ============================================================
printHeader('8. 检查总结报告');

echo "\n";
echo "  检查项目总数: {$results['total']}\n";
echo "  ✅ 通过: {$results['passed']}\n";
echo "  ❌ 失败: {$results['failed']}\n";
echo "  ⚠️  警告: {$results['warnings']}\n";
echo "\n";

$passRate = $results['total'] > 0 ? round(($results['passed'] / $results['total']) * 100, 2) : 0;
echo "  通过率: {$passRate}%\n";
echo "\n";

if ($results['failed'] === 0) {
    echo "  🎉 所有检查项目均已通过！API调用逻辑完整。\n";
} elseif ($results['failed'] <= 5) {
    echo "  ⚠️  存在少量问题，建议修复后再部署。\n";
} else {
    echo "  ❌ 存在较多问题，请仔细检查并修复。\n";
}

echo "\n";

// 输出建议
if ($results['failed'] > 0 || $results['warnings'] > 0) {
    echo str_repeat('-', 60) . "\n";
    echo "  修复建议:\n";
    echo str_repeat('-', 60) . "\n";
    
    if ($results['failed'] > 0) {
        echo "  1. 检查数据库迁移是否完整执行\n";
        echo "  2. 确认所有必需的表和字段都已创建\n";
        echo "  3. 验证控制器和服务类的方法完整性\n";
        echo "  4. 检查权限控制逻辑是否正确实现\n";
    }
    
    if ($results['warnings'] > 0) {
        echo "  5. 审查警告项目，确认是否需要修复\n";
        echo "  6. 检查路由配置是否完整\n";
    }
    
    echo "\n";
}

echo str_repeat('=', 60) . "\n";
echo "  检查完成！\n";
echo str_repeat('=', 60) . "\n\n";
