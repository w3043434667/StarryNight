<?php

namespace app\frontend\controller;

use app\models\User;
use app\models\MembershipLevel;
use app\models\UserConsistencyConfig;
use app\models\UserTokenBalance;
use app\models\UserLimit;
use app\models\Setting;
use app\models\UserCustomModel;
use app\models\AIChannel;
use app\models\ApiKey;
use app\services\Database;
use app\services\UserAssetStorage;

/**
 * 用户中心控制器
 */
class UserCenterController
{
    private $viewPath;

    public function __construct()
    {
        $this->viewPath = dirname(__DIR__) . '/views';
    }

    /**
     * 检查用户登录状态
     */
    private function checkAuth()
    {
        if (!isset($_SESSION['user_logged_in']) || !$_SESSION['user_logged_in']) {
            header('Location: /login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
        return $_SESSION['user_id'];
    }

    /**
     * 渲染视图
     */
    private function render(string $view, array $data = [])
    {
        $viewFile = $this->viewPath . '/user_center/' . $view . '.php';
        if (!file_exists($viewFile)) {
            \app\services\ErrorHandler::handleNotFound('视图文件不存在');
            return;
        }
        extract($data);
        ob_start();
        include $viewFile;
        $content = ob_get_clean();
        
        // 使用用户中心后台风格布局
        $title = $data['title'] ?? '用户中心';
        $currentPage = $data['currentPage'] ?? 'dashboard';
        $user = $data['user'] ?? null;
        
        // 为头像下拉框准备数据（当用户已登录时）
        $dropdownMembership = $data['membership'] ?? null;
        $dropdownWallet = $data['wallet'] ?? null;
        $dropdownTokenBalance = $data['tokenBalance'] ?? null;
        if ($user && $user['id']) {
            if ($dropdownMembership === null) {
                try {
                    $pdo = Database::pdo();
                    $prefix = Database::prefix();
                    $stmt = $pdo->prepare("SELECT m.*, ml.name as level_name FROM `{$prefix}user_memberships` m LEFT JOIN `{$prefix}membership_levels` ml ON m.level_id = ml.id WHERE m.user_id = :user_id AND m.status = 'active'");
                    $stmt->execute([':user_id' => $user['id']]);
                    $dropdownMembership = $stmt->fetch(\PDO::FETCH_ASSOC);
                } catch (\Throwable $e) { $dropdownMembership = null; }
            }
            if ($dropdownWallet === null) {
                try {
                    $pdo = Database::pdo();
                    $prefix = Database::prefix();
                    $stmt = $pdo->prepare("SELECT balance FROM `{$prefix}user_wallets` WHERE user_id = :user_id");
                    $stmt->execute([':user_id' => $user['id']]);
                    $dropdownWallet = $stmt->fetch(\PDO::FETCH_ASSOC);
                } catch (\Throwable $e) { $dropdownWallet = null; }
            }
            if ($dropdownTokenBalance === null) {
                $dropdownTokenBalance = UserTokenBalance::getByUserId((int)$user['id']);
            }
        }
        $dropdownLimits = [];
        if ($user && $user['id']) {
            try {
                $dropdownLimits = UserLimit::getLimitsByUserId((int)$user['id']);
            } catch (\Throwable $e) {
                $dropdownLimits = ['daily_word_limit' => 10000];
            }
        }
        $dropdownTodayConsumed = 0;
        if ($user && $user['id']) {
            try {
                // 从 user_ai_daily_usage 表获取今日免费额度使用量（免费渠道的使用）
                $today = \app\services\AIFreeQuotaService::getQuotaDate();
                $usage = \app\models\UserAIDailyUsage::getByUserAndDate((int)$user['id'], $today);
                $dropdownTodayConsumed = $usage ? (int)($usage['free_used_chars'] ?? 0) : 0;
            } catch (\Throwable $e) { 
                $dropdownTodayConsumed = 0; 
            }
        }
        
        include $this->viewPath . '/user_center_layout.php';
    }

    /**
     * 用户中心首页
     */
    public function index()
    {
        try {
            $userId = $this->checkAuth();
            $user = User::find($userId);
            
            if (!$user) {
                header('Location: /login');
                exit;
            }

            // 获取用户的会员信息
            $membership = null;
            $wallet = null;
            $stats = [];
            
            try {
                $pdo = Database::pdo();
                $prefix = Database::prefix();
                
                // 获取会员信息
                $membershipSql = "SELECT m.*, ml.name as level_name, ml.description as level_description 
                                 FROM `{$prefix}user_memberships` m 
                                 LEFT JOIN `{$prefix}membership_levels` ml ON m.level_id = ml.id 
                                 WHERE m.user_id = :user_id AND m.status = 'active'";
                $stmt = $pdo->prepare($membershipSql);
                $stmt->execute([':user_id' => $userId]);
                $membership = $stmt->fetch(\PDO::FETCH_ASSOC);

                // 获取用户钱包信息
                $walletSql = "SELECT balance FROM `{$prefix}user_wallets` WHERE user_id = :user_id";
                $walletStmt = $pdo->prepare($walletSql);
                $walletStmt->execute([':user_id' => $userId]);
                $wallet = $walletStmt->fetch(\PDO::FETCH_ASSOC);
                
                // 获取用户创作统计
                $stats = $this->getUserStats($userId, $pdo, $prefix);
            } catch (\Exception $e) {
                // 如果数据库表不存在，使用默认值
                error_log('用户中心获取会员/钱包信息失败: ' . $e->getMessage());
            }

            $this->render('index', [
                'title' => '用户中心',
                'currentPage' => 'dashboard',
                'user' => $user,
                'membership' => $membership,
                'wallet' => $wallet,
                'stats' => $stats
            ]);
        } catch (\Exception $e) {
            error_log('用户中心页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }

    /**
     * 星夜创作引擎配置页面
     */
    public function starryNightConfig()
    {
        $userId = $this->checkAuth();
        $user = User::find($userId);
        
        if (!$user) {
            header('Location: /login');
            exit;
        }

        // 获取用户的会员等级
        $pdo = Database::pdo();
        $prefix = Database::prefix();
        $membershipSql = "SELECT m.level_id, ml.name as level_name 
                         FROM `{$prefix}user_memberships` m 
                         LEFT JOIN `{$prefix}membership_levels` ml ON m.level_id = ml.id 
                         WHERE m.user_id = :user_id AND m.status = 'active'";
        $stmt = $pdo->prepare($membershipSql);
        $stmt->execute([':user_id' => $userId]);
        $membership = $stmt->fetch(\PDO::FETCH_ASSOC);
        $membershipLevelId = $membership ? $membership['level_id'] : null;

        // 获取用户可用的引擎版本（根据后台配置）
        require_once __DIR__ . '/../../services/StarryNightPermissionService.php';
        $permissionService = new \app\services\StarryNightPermissionService();
        $availableVersions = $permissionService->getAvailableVersions($userId, $membershipLevelId);

        // 获取用户自定义配置
        $userConfigSql = "SELECT * FROM `{$prefix}user_starry_night_configs` WHERE user_id = :user_id";
        $userConfigStmt = $pdo->prepare($userConfigSql);
        $userConfigStmt->execute([':user_id' => $userId]);
        $userConfigs = [];
        while ($row = $userConfigStmt->fetch(\PDO::FETCH_ASSOC)) {
            $userConfigs[$row['engine_version']] = $row;
        }

        $this->render('starry_night_config', [
            'title' => '星夜创作引擎配置',
            'currentPage' => 'starry_night_config',
            'user' => $user,
            'membership' => $membership,
            'available_versions' => $availableVersions,
            'user_configs' => $userConfigs
        ]);
    }

    /**
     * 个人中心页面
     */
    public function profile()
    {
        $userId = $this->checkAuth();
        $user = User::find($userId);
        
        if (!$user) {
            header('Location: /login');
            exit;
        }

        $error = $error ?? null;

        // 处理表单提交
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'email' => $_POST['email'] ?? null,
                'nickname' => $_POST['nickname'] ?? null,
                'password' => !empty($_POST['password']) ? $_POST['password'] : null,
                'real_name' => $_POST['real_name'] ?? null,
                'gender' => $_POST['gender'] ?? null,
                'birthdate' => $_POST['birthdate'] ?? null,
                'bio' => $_POST['bio'] ?? null,
            ];

            // 处理头像上传
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                try {
                    $saved = UserAssetStorage::saveUploadedFile(
                        (int)$userId,
                        'avatars',
                        $_FILES['avatar'],
                        false,
                        'avatar'
                    );
                    $data['avatar'] = $saved['url'];
                } catch (\Throwable $e) {
                    // 头像上传失败不阻塞资料更新，但记录日志
                    error_log('头像上传失败: ' . $e->getMessage());
                }
            }

            if (User::update($userId, $data)) {
                header('Location: /user_center/profile?success=1');
                exit;
            } else {
                $error = "更新失败，请重试";
            }
        }

        // 星夜币 / 站内货币展示数据（名称由后台基础设置控制）
        $currencyName = Setting::get('currency_name') ?? '星夜币';
        if ($currencyName === '') {
            $currencyName = '星夜币';
        }
        $tokenBalance = ['balance' => 0];
        try {
            $tokenBalance = UserTokenBalance::getByUserId($userId);
        } catch (\Throwable $e) {
            $tokenBalance = ['balance' => 0];
        }

        $this->render('profile', [
            'title' => '个人中心',
            'currentPage' => 'profile',
            'user' => $user,
            'error' => $error,
            'success' => isset($_GET['success']),
            'currencyName' => $currencyName,
            'tokenBalance' => $tokenBalance,
        ]);
    }

    /**
     * 保存用户自定义配置
     */
    public function saveStarryNightConfig()
    {
        $userId = $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '不支持的请求方法']);
            exit;
        }

        $engineVersion = $_POST['engine_version'] ?? '';
        $customConfig = $_POST['custom_config'] ?? '{}';
        $isEnabled = isset($_POST['is_enabled']) ? (int)$_POST['is_enabled'] : 1;

        if (empty($engineVersion)) {
            echo json_encode(['success' => false, 'error' => '引擎版本不能为空']);
            exit;
        }

        // 验证JSON格式
        $configArray = json_decode($customConfig, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(['success' => false, 'error' => '配置格式错误']);
            exit;
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            // 检查是否已存在
            $checkSql = "SELECT id FROM `{$prefix}user_starry_night_configs` WHERE user_id = :user_id AND engine_version = :version";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([':user_id' => $userId, ':version' => $engineVersion]);
            $exists = $checkStmt->fetch(\PDO::FETCH_ASSOC);

            if ($exists) {
                // 更新
                $updateSql = "UPDATE `{$prefix}user_starry_night_configs` 
                             SET custom_config = :config, is_enabled = :enabled, updated_at = NOW() 
                             WHERE id = :id";
                $updateStmt = $pdo->prepare($updateSql);
                $updateStmt->execute([
                    ':id' => $exists['id'],
                    ':config' => $customConfig,
                    ':enabled' => $isEnabled
                ]);
            } else {
                // 插入
                $insertSql = "INSERT INTO `{$prefix}user_starry_night_configs` 
                             (user_id, engine_version, custom_config, is_enabled) 
                             VALUES (:user_id, :version, :config, :enabled)";
                $insertStmt = $pdo->prepare($insertSql);
                $insertStmt->execute([
                    ':user_id' => $userId,
                    ':version' => $engineVersion,
                    ':config' => $customConfig,
                    ':enabled' => $isEnabled
                ]);
            }

            echo json_encode(['success' => true, 'message' => '配置已保存']);
        } catch (\Exception $e) {
            error_log('保存星夜创作引擎配置失败: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => '保存失败，请重试']);
        }
    }

    /**
     * 一致性检查配置页面
     */
    public function consistencyConfig()
    {
        $userId = $this->checkAuth();
        $user = User::find($userId);
        
        if (!$user) {
            header('Location: /login');
            exit;
        }

        $config = UserConsistencyConfig::getOrCreateByUserId($userId);
        $dbModeOptions = UserConsistencyConfig::getDbModeOptions();
        $checkFrequencyOptions = UserConsistencyConfig::getCheckFrequencyOptions();
        $checkScopeOptions = UserConsistencyConfig::getCheckScopeOptions();
        $embeddingModelOptions = UserConsistencyConfig::getEmbeddingModelOptions();

        $this->render('consistency_config', [
            'title' => '一致性检查配置 - 用户中心',
            'currentPage' => 'consistency_config',
            'user' => $user,
            'config' => $config,
            'dbModeOptions' => $dbModeOptions,
            'checkFrequencyOptions' => $checkFrequencyOptions,
            'checkScopeOptions' => $checkScopeOptions,
            'embeddingModelOptions' => $embeddingModelOptions,
        ]);
    }

    /**
     * 保存一致性检查配置
     */
    public function saveConsistencyConfig()
    {
        $userId = $this->checkAuth();

        $data = [
            'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
            'db_mode' => $_POST['db_mode'] ?? 'single',
            'embedding_model' => $_POST['embedding_model'] ?? 'openai',
            'custom_embedding_api_key' => $_POST['custom_embedding_api_key'] ?? null,
            'custom_embedding_base_url' => $_POST['custom_embedding_base_url'] ?? null,
            'custom_embedding_model_name' => $_POST['custom_embedding_model_name'] ?? null,
            'check_frequency' => $_POST['check_frequency'] ?? 'realtime',
            'check_scope' => $_POST['check_scope'] ?? 'chapter',
            'sensitivity' => floatval($_POST['sensitivity'] ?? 0.70),
        ];

        $validation = UserConsistencyConfig::validateConfig($data);
        if (!$validation['valid']) {
            echo json_encode(['success' => false, 'errors' => $validation['errors']]);
            exit;
        }

        $result = UserConsistencyConfig::updateByUserId($userId, $data);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => '配置已保存']);
        } else {
            echo json_encode(['success' => false, 'message' => '保存失败，请重试']);
        }
    }
    
    /**
     * 获取用户创作统计数据
     */
    private function getUserStats(int $userId, \PDO $pdo, string $prefix): array
    {
        $stats = [
            'novels' => 0,
            'novel_words' => 0,
            'music' => 0,
            'anime' => 0,
            'templates' => 0,
            'agents' => 0,
        ];
        
        try {
            // 获取小说统计
            $booksTable = $prefix . 'books';
            if ($this->tableExists($pdo, $booksTable)) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count, SUM(COALESCE(word_count, 0)) as words FROM `{$booksTable}` WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $stats['novels'] = (int)($result['count'] ?? 0);
                $stats['novel_words'] = (int)($result['words'] ?? 0);
            }
            
            // 获取音乐项目统计
            $musicTable = $prefix . 'music_tracks';
            if ($this->tableExists($pdo, $musicTable)) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `{$musicTable}` WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);
                $stats['music'] = (int)($stmt->fetchColumn() ?: 0);
            }
            
            // 获取动画项目统计
            $animeTable = $prefix . 'anime_projects';
            if ($this->tableExists($pdo, $animeTable)) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `{$animeTable}` WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);
                $stats['anime'] = (int)($stmt->fetchColumn() ?: 0);
            }
            
            // 获取模板统计
            $templatesTable = $prefix . 'templates';
            if ($this->tableExists($pdo, $templatesTable)) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `{$templatesTable}` WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);
                $stats['templates'] = (int)($stmt->fetchColumn() ?: 0);
            }
            
            // 获取智能体统计
            $agentsTable = $prefix . 'agents';
            if ($this->tableExists($pdo, $agentsTable)) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `{$agentsTable}` WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);
                $stats['agents'] = (int)($stmt->fetchColumn() ?: 0);
            }
        } catch (\Exception $e) {
            error_log('获取用户统计数据失败: ' . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * 检查表是否存在
     */
    private function tableExists(\PDO $pdo, string $tableName): bool
    {
        try {
            $stmt = $pdo->prepare("SHOW TABLES LIKE :table");
            $stmt->execute([':table' => $tableName]);
            return $stmt->rowCount() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * API设置页面
     */
    public function apiSettings()
    {
        $userId = $this->checkAuth();
        $user = User::find($userId);
        
        if (!$user) {
            header('Location: /login');
            exit;
        }

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        // 获取是否启用本站模型设置（存储在user_settings表或system_configs）
        $enableSiteModel = true;
        try {
            $stmt = $pdo->prepare("SELECT value FROM `{$prefix}user_settings` WHERE user_id = :user_id AND setting_key = 'enable_site_model'");
            $stmt->execute([':user_id' => $userId]);
            $setting = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($setting) {
                $enableSiteModel = (int)$setting['value'] === 1;
            }
        } catch (\Throwable $e) {
            // 表不存在或查询失败，使用默认值
        }

        // 获取用户的自定义模型
        $customModels = UserCustomModel::getByUserId($userId);

        // 获取可用的渠道类型（用于添加自定义模型）
        $availableChannels = AIChannel::all();
        $availableChannels = array_filter($availableChannels, function($ch) {
            // status: 1-启用 2-禁用 3-自动禁用
            // is_user_custom: 1-用户自定义渠道
            return ($ch['status'] ?? 0) == 1 && ($ch['is_user_custom'] ?? 0) == 1;
        });

        // 默认渠道：优先选择名称或类型中包含 openai 的用户自定义渠道，作为“OpenAI 通用”
        $defaultChannelId = 0;
        foreach ($availableChannels as $ch) {
            $id = (int)($ch['id'] ?? 0);
            $name = strtolower((string)($ch['name'] ?? ''));
            $type = strtolower((string)($ch['type'] ?? ''));
            if ($id > 0 && (str_contains($name, 'openai') || str_contains($type, 'openai'))) {
                $defaultChannelId = $id;
                break;
            }
        }

        $this->render('api_settings', [
            'title' => 'API设置',
            'currentPage' => 'api_settings',
            'user' => $user,
            'enableSiteModel' => $enableSiteModel,
            'customModels' => $customModels,
            'availableChannels' => $availableChannels,
            'defaultChannelId' => $defaultChannelId
        ]);
    }

    /**
     * 保存是否启用本站模型设置
     */
    public function saveEnableSiteModel()
    {
        $userId = $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '请求方法错误']);
            exit;
        }

        $enableSiteModel = !empty($_POST['enable_site_model']);

        $pdo = Database::pdo();
        $prefix = Database::prefix();

        try {
            // 检查user_settings表是否存在
            $stmt = $pdo->prepare("SHOW TABLES LIKE '{$prefix}user_settings'");
            $stmt->execute();
            $tableExists = $stmt->rowCount() > 0;

            if (!$tableExists) {
                // 创建user_settings表
                $pdo->exec("CREATE TABLE IF NOT EXISTS `{$prefix}user_settings` (
                    `id` INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                    `user_id` INT UNSIGNED NOT NULL,
                    `setting_key` VARCHAR(100) NOT NULL,
                    `value` TEXT,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY `uk_user_setting` (`user_id`, `setting_key`),
                    FOREIGN KEY (user_id) REFERENCES `{$prefix}users`(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }

            // 保存设置
            $stmt = $pdo->prepare("INSERT INTO `{$prefix}user_settings` (user_id, setting_key, value) 
                                   VALUES (:user_id, 'enable_site_model', :value)
                                   ON DUPLICATE KEY UPDATE value = :value2, updated_at = NOW()");
            $stmt->execute([
                ':user_id' => $userId,
                ':value' => $enableSiteModel ? '1' : '0',
                ':value2' => $enableSiteModel ? '1' : '0'
            ]);

            echo json_encode(['success' => true]);
        } catch (\Throwable $e) {
            error_log('保存启用本站模型设置失败: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => '保存失败']);
        }
    }

    /**
     * 创建自定义模型
     */
    public function createCustomModel()
    {
        $userId = $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '请求方法错误']);
            exit;
        }

        $channelId = (int)($_POST['channel_id'] ?? 0);
        $apiKey = trim($_POST['api_key'] ?? '');
        $baseUrl = trim($_POST['base_url'] ?? '');
        $config = trim($_POST['config'] ?? '');

        if (!$channelId || !$apiKey) {
            echo json_encode(['success' => false, 'error' => '渠道ID和API Key不能为空']);
            exit;
        }

        // 验证配置JSON格式
        $configArray = null;
        if ($config) {
            $configArray = json_decode($config, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['success' => false, 'error' => '配置格式错误，请输入有效的JSON格式']);
                exit;
            }
        }

        $data = [
            'user_id' => $userId,
            'channel_id' => $channelId,
            'api_key' => $apiKey,
            'base_url' => $baseUrl ?: null,
            'config' => $configArray,
            'status' => 2 // 待审核
        ];

        $id = UserCustomModel::create($data);
        
        if ($id > 0) {
            echo json_encode(['success' => true, 'id' => $id]);
        } else {
            echo json_encode(['success' => false, 'error' => '创建失败']);
        }
    }

    /**
     * 更新自定义模型
     */
    public function updateCustomModel($id)
    {
        $userId = $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '请求方法错误']);
            exit;
        }

        $model = UserCustomModel::find((int)$id);
        if (!$model || $model['user_id'] != $userId) {
            echo json_encode(['success' => false, 'error' => '模型不存在或无权限']);
            exit;
        }

        $apiKey = trim($_POST['api_key'] ?? '');
        $baseUrl = trim($_POST['base_url'] ?? '');
        $config = trim($_POST['config'] ?? '');

        $data = [];
        if ($apiKey) {
            $data['api_key'] = $apiKey;
        }
        if ($baseUrl !== '') {
            $data['base_url'] = $baseUrl ?: null;
        }
        if ($config !== '') {
            if ($config) {
                $configArray = json_decode($config, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    echo json_encode(['success' => false, 'error' => '配置格式错误']);
                    exit;
                }
                $data['config'] = $configArray;
            } else {
                $data['config'] = null;
            }
        }

        if (empty($data)) {
            echo json_encode(['success' => false, 'error' => '没有要更新的数据']);
            exit;
        }

        // 如果更新了API Key，需要重新审核
        if (isset($data['api_key'])) {
            $data['status'] = 2; // 待审核
        }

        $result = UserCustomModel::update((int)$id, $data);
        
        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => '更新失败']);
        }
    }

    /**
     * 获取自定义模型详情
     */
    public function getCustomModel($id)
    {
        $userId = $this->checkAuth();
        
        $model = UserCustomModel::find((int)$id);
        if (!$model || $model['user_id'] != $userId) {
            echo json_encode(['success' => false, 'error' => '模型不存在或无权限']);
            exit;
        }

        // 不返回API Key的完整值（安全考虑）
        $model['api_key'] = ApiKey::maskKey($model['api_key']);

        echo json_encode(['success' => true, 'model' => $model]);
    }

    /**
     * 删除自定义模型
     */
    public function deleteCustomModel($id)
    {
        $userId = $this->checkAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '请求方法错误']);
            exit;
        }

        $result = UserCustomModel::delete((int)$id, $userId);
        
        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => '删除失败']);
        }
    }

    /**
     * 检测用户自定义 Base URL 下的可用模型列表（调用 /v1/models）
     */
    public function checkCustomModels()
    {
        $this->checkAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => '请求方法错误']);
            return;
        }

        header('Content-Type: application/json; charset=utf-8');

        try {
            $baseUrl = trim((string)($_POST['base_url'] ?? ''));
            $apiKey = trim((string)($_POST['api_key'] ?? ''));
            $proxy = trim((string)($_POST['proxy'] ?? ''));

            if ($baseUrl === '' || $apiKey === '') {
                echo json_encode([
                    'success' => false,
                    'message' => 'Base URL 和 API Key 不能为空',
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $models = \app\services\Ai\AiModelApiClient::listModels($baseUrl, $apiKey, $proxy !== '' ? $proxy : null);

            if (empty($models)) {
                echo json_encode([
                    'success' => false,
                    'message' => '未找到可用模型',
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            echo json_encode([
                'success' => true,
                'models' => $models,
                'message' => '成功获取 ' . count($models) . ' 个模型',
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            error_log('UserCenterController::checkCustomModels error: ' . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => '检查失败：' . $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
