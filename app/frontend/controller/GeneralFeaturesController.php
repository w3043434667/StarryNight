<?php

namespace app\frontend\controller;

use app\config\FrontendConfig;

/**
 * 通用功能控制器
 */
class GeneralFeaturesController extends BaseUserController
{
    protected $currentPage = 'general_features';

    /**
     * 通用功能首页（已废弃）
     * 说明：通用功能默认页改为“角色库”，因此这里直接跳转到角色库页面。
     */
    public function index()
    {
        try {
            $this->checkAuth();
            header('Location: ' . FrontendConfig::ROUTE_NOVEL_CREATION . '/character_manager');
            exit;
        } catch (\Exception $e) {
            error_log('通用功能页面错误: ' . $e->getMessage());
            \app\services\ErrorHandler::handleServerError($e);
        }
    }
}

