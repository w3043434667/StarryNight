<?php

namespace app\admin\controller;

use app\models\AIChannel;
use app\models\AIModelPrice;
use app\models\AIPromptTemplate;
use app\models\AIAgent;
use app\models\AIResourceAudit;
use app\models\AIEmbeddingModel;
use app\models\AIModel;
use app\services\AIChannelStatsService;
use app\services\Database;
use Exception;

class AIResourcesController extends BaseController
{
    private function tableExists(string $table): bool
    {
        $prefix = Database::prefix();
        $full = $prefix . $table;
        $pdo = Database::pdo();
        $stmt = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($full));
        return $stmt->fetch() !== false;
    }
    public function index()
    {
        try {
            $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');
            header("Location: /{$adminPrefix}/ai/channels");
            exit;
        } catch (Exception $e) {
            // 记录错误日志
            error_log('Controller Error in AIResourcesController::index: ' . $e->getMessage());
            
            // 返回友好的错误信息
            $isDebug = get_env('APP_DEBUG', 'false') === 'true';
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                return json_encode([
                    'success' => false,
                    'message' => '操作失败，请稍后重试',
                    'error' => $isDebug ? $e->getMessage() : '系统内部错误'
                ]);
            } else {
                // 对于普通请求，显示错误页面
                http_response_code(500);
                echo '<h1>系统错误</h1><p>抱歉，系统遇到了一些问题，请稍后重试。</p>';
                if ($isDebug) {
                    echo '<p>错误详情: ' . htmlspecialchars($e->getMessage()) . '</p>';
                }
                exit;
            }
        }
    }

    public function channels()
    {
        try {
            $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');
            
            // 检查是否是 check-models 请求（优先处理，必须在所有其他逻辑之前）
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            $path = parse_url($requestUri, PHP_URL_PATH) ?: '';
            
            // 如果路径包含 check-models 且是 POST 请求，直接调用 checkModels
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (strpos($path, '/check-models') !== false || 
                    strpos($requestUri, '/check-models') !== false ||
                    strpos($path, 'check-models') !== false) {
                    error_log('channels() - Redirecting to checkModels()');
                    $this->checkModels();
                    return;
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $action = $_POST['action'] ?? '';
                if ($action === 'save') {
                    $id = (int)($_POST['id'] ?? 0);
                    $data = [
                        // 简化配置：URL / KEY / 模型名称（可多行/可分类）
                        'name' => trim((string)($_POST['name'] ?? '')) ?: '默认配置',
                        'type' => trim((string)($_POST['type'] ?? 'custom')),
                        'model_group' => trim((string)($_POST['model_group'] ?? '')),
                        'status' => ($_POST['status'] ?? 'enabled') === 'disabled' ? 'disabled' : 'enabled',
                        'base_url' => trim((string)($_POST['base_url'] ?? '')),
                        'api_key' => trim((string)($_POST['api_key'] ?? '')),
                        'models_text' => (string)($_POST['models_text'] ?? ''),

                        // 高级字段：没填就用默认
                        'priority' => (int)($_POST['priority'] ?? 0),
                        'weight' => (int)($_POST['weight'] ?? 100),
                        'config_json' => trim((string)($_POST['config_json'] ?? '')),
                        'concurrency_limit' => (int)($_POST['concurrency_limit'] ?? 0),
                        'is_free' => isset($_POST['is_free']) ? 1 : 0,
                        'is_user_custom' => isset($_POST['is_user_custom']) ? 1 : 0,

                        // 调度/容灾字段
                        'proxy' => trim((string)($_POST['proxy'] ?? '')),
                        'auto_disable' => isset($_POST['auto_disable']) ? 1 : 0,
                        'max_retries' => (int)($_POST['max_retries'] ?? 3),
                    ];
                    AIChannel::save($id, $data);
                } elseif ($action === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    if ($id > 0) {
                        AIChannel::delete($id);
                    }
                }

                header("Location: /{$adminPrefix}/ai/channels");
                exit;
            }

            $channels = AIChannel::all();
            $group = trim((string)($_GET['group'] ?? ''));
            $q = trim((string)($_GET['q'] ?? ''));
            $status = trim((string)($_GET['status'] ?? ''));
            $type = trim((string)($_GET['type'] ?? ''));
            $isFree = trim((string)($_GET['is_free'] ?? ''));
            $isUserCustom = trim((string)($_GET['is_user_custom'] ?? ''));
            if ($group !== '') {
                $channels = array_values(array_filter($channels, function ($c) use ($group) {
                    return (string)($c['model_group'] ?? '') === $group;
                }));
            }
            if ($q !== '') {
                $qLower = mb_strtolower($q, 'UTF-8');
                $channels = array_values(array_filter($channels, function ($c) use ($qLower) {
                    $hay = implode("\n", [
                        (string)($c['name'] ?? ''),
                        (string)($c['base_url'] ?? ''),
                        (string)($c['model_group'] ?? ''),
                        (string)($c['models_text'] ?? ''),
                    ]);
                    return mb_strpos(mb_strtolower($hay, 'UTF-8'), $qLower) !== false;
                }));
            }
            if ($status !== '' && in_array($status, ['enabled', 'disabled'], true)) {
                $channels = array_values(array_filter($channels, function ($c) use ($status) {
                    return (string)($c['status'] ?? 'enabled') === $status;
                }));
            }
            if ($type !== '') {
                $channels = array_values(array_filter($channels, function ($c) use ($type) {
                    return (string)($c['type'] ?? '') === $type;
                }));
            }
            if ($isFree !== '' && in_array($isFree, ['0', '1'], true)) {
                $channels = array_values(array_filter($channels, function ($c) use ($isFree) {
                    return (int)($c['is_free'] ?? 0) === (int)$isFree;
                }));
            }
            if ($isUserCustom !== '' && in_array($isUserCustom, ['0', '1'], true)) {
                $channels = array_values(array_filter($channels, function ($c) use ($isUserCustom) {
                    return (int)($c['is_user_custom'] ?? 0) === (int)$isUserCustom;
                }));
            }
            $editId = (int)($_GET['edit'] ?? 0);
            $edit = $editId > 0 ? AIChannel::find($editId) : null;
            $title = 'AI 渠道管理';
            $currentPage = 'ai-channels';

            ob_start();
            require __DIR__ . '/../views/ai_resources/channels.php';
            $content = ob_get_clean();
            require __DIR__ . '/../views/layout.php';
        } catch (Exception $e) {
            // 记录错误日志
            error_log('Controller Error in AIResourcesController::channels: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            
            // 返回友好的错误信息
            $isDebug = get_env('APP_DEBUG', 'false') === 'true';
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => '操作失败，请稍后重试',
                    'error' => $isDebug ? $e->getMessage() : '系统内部错误'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            } else {
                // 对于普通请求，显示错误页面
                http_response_code(500);
                echo '<h1>系统错误</h1><p>抱歉，系统遇到了一些问题，请稍后重试。</p>';
                if ($isDebug) {
                    echo '<p>错误详情: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
                }
                exit;
            }
        }
    }

    public function checkModels()
    {
        // 允许跨域（如果需要）
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST');
        header('Access-Control-Allow-Headers: Content-Type');
        
        // 调试信息（生产环境可移除）
        error_log('checkModels called - REQUEST_URI: ' . ($_SERVER['REQUEST_URI'] ?? 'N/A'));
        error_log('checkModels called - REQUEST_METHOD: ' . ($_SERVER['REQUEST_METHOD'] ?? 'N/A'));
        
        try {
            // 支持 POST 和 GET（调试用）
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $rawInput = file_get_contents('php://input');
                $input = json_decode($rawInput, true);
                if (!$input && !empty($_POST)) {
                    $input = $_POST;
                }
                if (!$input) {
                    error_log('checkModels - No input data received');
                }
            } else {
                $input = $_GET;
            }
            
            $baseUrl = trim((string)($input['base_url'] ?? ''));
            $apiKey = trim((string)($input['api_key'] ?? ''));
            $proxy = trim((string)($input['proxy'] ?? ''));
            
            if (empty($baseUrl) || empty($apiKey)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Base URL 和 API Key 不能为空'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // 标准化 Base URL：确保格式正确
            // 使用统一的 AI 模型 API 客户端
            $models = \app\services\Ai\AiModelApiClient::listModels($baseUrl, $apiKey, $proxy ?: null);

            if (empty($models)) {
                echo json_encode([
                    'success' => false,
                    'message' => '未找到可用模型'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'models' => $models,
                'message' => '成功获取 ' . count($models) . ' 个模型'
            ], JSON_UNESCAPED_UNICODE);
            
        } catch (Exception $e) {
            error_log('AIResourcesController::checkModels error: ' . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => '检查失败：' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    
    public function monitor()
    {
        $title = '渠道监控';
        // 将监控页面归类到运营仪表盘，而不是 AI 资源配置导航
        $currentPage = 'operations';
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');

        $channelId = (int)($_GET['channel_id'] ?? 0);
        $hours = (int)($_GET['hours'] ?? 24);
        $hours = max(1, min(168, $hours));

        $channels = AIChannel::all();
        $stats = AIChannel::stats($channelId, $hours);
        $recentErrors = AIChannel::recentErrors($channelId, 50);

        // 多维度统计
        $channelStats = AIChannelStatsService::getChannelStats($hours, $channelId > 0 ? $channelId : null);
        $modelStats = AIChannelStatsService::getModelStats($hours, $channelId > 0 ? $channelId : null);
        $timeSeries = AIChannelStatsService::getTimeSeriesStats($hours, $channelId > 0 ? $channelId : null, $hours <= 24 ? 'hour' : 'day');
        $userStats = AIChannelStatsService::getUserStats($hours, 10);
        $costSummary = AIChannelStatsService::getCostSummary($hours);

        ob_start();
        require __DIR__ . '/../views/ai_resources/monitor.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }

    public function modelPrices()
    {
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    'channel_id' => (int)($_POST['channel_id'] ?? 0),
                    'model_name' => trim((string)($_POST['model_name'] ?? '')),
                    'input_coin_per_1k' => (string)($_POST['input_coin_per_1k'] ?? '0'),
                    'output_coin_per_1k' => (string)($_POST['output_coin_per_1k'] ?? '0'),
                    'profit_percent' => (string)($_POST['profit_percent'] ?? '0'),
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                ];
                AIModelPrice::save($id, $data);
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    AIModelPrice::delete($id);
                }
            } elseif ($action === 'sync_from_channels') {
                // 一键同步价格：根据现有渠道和模型自动生成/更新价格
                $created = \app\services\ModelPriceService::syncPricesFromChannels();
                $_SESSION['flash_message'] = '已根据渠道模型自动生成/更新 ' . (int)$created . ' 条定价记录，请检查并按需调整盈利百分比。';
            } elseif ($action === 'batch_set_profit') {
                // 批量设置盈利百分比
                $percent = (float)($_POST['batch_profit_percent'] ?? 0);
                $percent = max(0.0, min(100.0, $percent));
                if ($percent >= 0) {
                    $pdo = Database::pdo();
                    $prefix = Database::prefix();
                    $stmt = $pdo->prepare("UPDATE `{$prefix}ai_model_prices` SET profit_percent = :percent");
                    $stmt->execute([':percent' => (string)$percent]);
                    $_SESSION['flash_message'] = '已将所有模型的盈利百分比统一设置为 ' . $percent . '%';
                }
            }

            header("Location: /{$adminPrefix}/ai/model-prices");
            exit;
        }

        $channels = AIChannel::all();
        $items = AIModelPrice::allWithChannel();
        $editId = (int)($_GET['edit'] ?? 0);
        $edit = $editId > 0 ? AIModelPrice::find($editId) : null;
        $title = '模型价格管理';
        $currentPage = 'ai-model-prices';

        ob_start();
        require __DIR__ . '/../views/ai_resources/model_prices.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }

    public function models()
    {
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');

        // 缺表兜底：避免直接 500
        if (!$this->tableExists('ai_models')) {
            $title = '模型管理';
            $currentPage = 'ai-models';
            $message = '数据库缺少表 ai_models，请先执行迁移：database/migrations/029_ai_models.sql';
            ob_start();
            require __DIR__ . '/../views/system_config/message.php';
            $content = ob_get_clean();
            require __DIR__ . '/../views/layout.php';
            return;
        }

        // 每次进入模型管理页前，自动从现有渠道/定价同步一次真实模型ID
        AIModel::syncFromExistingSources();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    'model_id' => trim((string)($_POST['model_id'] ?? '')),
                    'display_name' => trim((string)($_POST['display_name'] ?? '')),
                    'description' => trim((string)($_POST['description'] ?? '')),
                    'type' => trim((string)($_POST['type'] ?? 'text')),
                    'provider' => trim((string)($_POST['provider'] ?? 'custom')),
                    'default_channel_id' => (int)($_POST['default_channel_id'] ?? 0),
                    'status' => ($_POST['status'] ?? 'enabled') === 'disabled' ? 'disabled' : 'enabled',
                ];
                AIModel::save($id, $data);
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    AIModel::delete($id);
                }
            }

            header("Location: /{$adminPrefix}/ai/models");
            exit;
        }

        $channels = AIChannel::all();
        $items = AIModel::allWithChannel();

        // 按类型过滤（用于后台“按分类切换”）
        $typeFilter = trim((string)($_GET['type'] ?? ''));
        if ($typeFilter !== '') {
            $items = array_values(array_filter($items, function ($it) use ($typeFilter) {
                return (string)($it['type'] ?? '') === $typeFilter;
            }));
        }
        $editId = (int)($_GET['edit'] ?? 0);
        $edit = $editId > 0 ? AIModel::find($editId) : null;
        $title = '模型管理';
        $currentPage = 'ai-models';

        ob_start();
        require __DIR__ . '/../views/ai_resources/models.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }


    public function templates()
    {
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    'name' => trim((string)($_POST['name'] ?? '')),
                    'description' => trim((string)($_POST['description'] ?? '')),
                    'feature' => trim((string)($_POST['feature'] ?? '')),
                    'category' => trim((string)($_POST['category'] ?? '')),
                    'is_public' => isset($_POST['is_public']) ? 1 : 0,
                    'price_coin' => (string)($_POST['price_coin'] ?? '0'),
                    'status' => $_POST['status'] ?? 'draft',
                    'content' => (string)($_POST['content'] ?? ''),
                ];
                AIPromptTemplate::saveWithNewVersion($id, $data);
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    AIPromptTemplate::delete($id);
                }
            }

            header("Location: /{$adminPrefix}/ai/templates");
            exit;
        }

        $editId = (int)($_GET['edit'] ?? 0);
        $edit = $editId > 0 ? AIPromptTemplate::findWithCurrentVersion($editId) : null;
        $items = AIPromptTemplate::allWithCurrentVersion();
        $title = '通用提示词模板';
        $currentPage = 'ai-templates';

        ob_start();
        require __DIR__ . '/../views/ai_resources/templates.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }

    public function agents()
    {
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    'name' => trim((string)($_POST['name'] ?? '')),
                    'role' => trim((string)($_POST['role'] ?? '')),
                    'abilities_json' => (string)($_POST['abilities_json'] ?? ''),
                    'prompt' => (string)($_POST['prompt'] ?? ''),
                    'available_models_json' => (string)($_POST['available_models_json'] ?? ''),
                    'status' => $_POST['status'] ?? 'draft',
                    'is_public' => isset($_POST['is_public']) ? 1 : 0,
                    'price_coin' => (string)($_POST['price_coin'] ?? '0'),
                ];
                AIAgent::save($id, $data);
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    AIAgent::delete($id);
                }
            }

            header("Location: /{$adminPrefix}/ai/agents");
            exit;
        }

        $items = AIAgent::all();
        $editId = (int)($_GET['edit'] ?? 0);
        $edit = $editId > 0 ? AIAgent::find($editId) : null;
        $title = '通用智能体管理';
        $currentPage = 'ai-agents';

        ob_start();
        require __DIR__ . '/../views/ai_resources/agents.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }

    public function audits()
    {
        $page = (int)($_GET['page'] ?? 1);
        $status = (string)($_GET['status'] ?? '');
        $type = (string)($_GET['resource_type'] ?? '');

        $filters = array_filter([
            'status' => $status,
            'resource_type' => $type,
        ]);

        $data = AIResourceAudit::getQueue($page, 15, $filters);

        $title = '资源审核';
        $currentPage = 'ai-audits';
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');

        ob_start();
        require __DIR__ . '/../views/ai_resources/audits.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }

    public function auditDetails($id)
    {
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');
        $item = AIResourceAudit::find((int)$id);
        if (!$item) {
            header("Location: /{$adminPrefix}/ai/audits");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            $comment = $_POST['comment'] ?? '';
            $reviewerId = $_SESSION['admin_user']['id'] ?? 0;
            AIResourceAudit::review((int)$id, (int)$reviewerId, (string)$action, (string)$comment);
            header("Location: /{$adminPrefix}/ai/audits/details/{$id}");
            exit;
        }

        $title = '资源审核详情';
        $currentPage = 'ai-audits';

        ob_start();
        require __DIR__ . '/../views/ai_resources/audit_details.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }

    public function embeddings()
    {
        $adminPrefix = trim((string)get_env('ADMIN_PATH', 'admin'), '/');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    'name' => trim((string)($_POST['name'] ?? '')),
                    'description' => trim((string)($_POST['description'] ?? '')),
                    'type' => trim((string)($_POST['type'] ?? 'openai')),
                    'base_url' => trim((string)($_POST['base_url'] ?? '')),
                    'api_key' => trim((string)($_POST['api_key'] ?? '')),
                    'config_json' => (string)($_POST['config_json'] ?? ''),
                    'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
                    'is_user_customizable' => isset($_POST['is_user_customizable']) ? 1 : 0,
                ];
                AIEmbeddingModel::save($id, $data);
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    AIEmbeddingModel::delete($id);
                }
            }

            header("Location: /{$adminPrefix}/ai/embeddings");
            exit;
        }

        $items = AIEmbeddingModel::all();
        $editId = (int)($_GET['edit'] ?? 0);
        $edit = $editId > 0 ? AIEmbeddingModel::find($editId) : null;
        $title = '嵌入式模型管理';
        $currentPage = 'ai-embeddings';

        ob_start();
        require __DIR__ . '/../views/ai_resources/embeddings.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout.php';
    }
}

