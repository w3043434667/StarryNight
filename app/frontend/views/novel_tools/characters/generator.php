<?php
use app\services\ThemeManager;
use app\config\FrontendConfig;

$title = $title ?? 'AI角色生成 - 星夜阁';
$novel_id = $novel_id ?? 0;
$available_models = $available_models ?? [];
$outlines = $outlines ?? [];

$themeManager = new ThemeManager();
$activeThemeId = $themeManager->getActiveThemeId('web') ?? FrontendConfig::THEME_DEFAULT;
$cssPath = FrontendConfig::getThemeCssUrl('pages/novel-creation.css', $activeThemeId);
$basePath = FrontendConfig::getThemeCssUrl('base.css', $activeThemeId);
$charCssPath = FrontendConfig::getThemeCssUrl('pages/character-generator.css', $activeThemeId);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="<?= $basePath ?>">
    <link rel="stylesheet" href="<?= $cssPath ?>">
    <link rel="stylesheet" href="<?= $charCssPath ?>">
    <style>
        /* 确保进度条和角色信息样式生效 */
        .progress-bar-container {
            display: none !important; /* 默认不显示，仅生成中显示 */
            width: 100% !important;
            max-width: none !important;
            margin: 10px 0 0 0 !important;
        }
        .progress-bar {
            height: 12px !important;
            background: rgba(255, 255, 255, 0.15) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.3) !important;
        }
        .progress-bar-fill {
            height: 100% !important;
            box-shadow: 0 0 12px rgba(99, 102, 241, 0.6) !important;
        }
        .progress-text {
            font-size: 0.875rem !important;
            font-weight: 600 !important;
            min-width: 70px !important;
            color: rgba(255, 255, 255, 0.95) !important;
        }
        .char-info-card .value {
            font-size: 0.9375rem !important;
            line-height: 1.8 !important;
            color: #e2e8f0 !important;
        }
        .char-info-card .label {
            font-size: 0.75rem !important;
            color: rgba(255, 255, 255, 0.7) !important;
        }
        .char-info-card {
            padding: 16px !important;
            margin-bottom: 12px !important;
        }
    </style>
</head>
<body class="page-ai-generator">
    <div class="ai-gen-wrap" id="aiCharacterGenerator" data-novel-id="<?= (int)$novel_id ?>" data-outlines='<?= json_encode($outlines, JSON_UNESCAPED_UNICODE) ?>'>
        <header class="ai-gen-header">
            <h1>AI 角色生成</h1>
            <a href="/novel_creation/character_manager?novel_id=<?= (int)$novel_id ?>" class="back-link">← 返回角色库</a>
        </header>
        <div class="ai-gen-body">
            <!-- 左侧：用户填写 -->
            <aside class="ai-gen-left">
                <!-- 模式切换 -->
                <div class="mode-toggle-bar">
                    <button type="button" class="mode-btn active" data-mode="single" id="modeSingle">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        单角色生成
                    </button>
                    <button type="button" class="mode-btn" data-mode="batch" id="modeBatch">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        批量生成
                    </button>
                </div>

                <form id="characterGeneratorForm" action="/novel_creation/character_generator_stream" method="post">
                    <input type="hidden" name="novel_id" value="<?= (int)$novel_id ?>">
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="mode" id="generationMode" value="single">
                    <input type="hidden" name="outline_id" id="outlineInputHidden">

                    <!-- 批量生成配置（默认隐藏） -->
                    <div class="batch-config" id="batchConfig" style="display: none;">
                        <div class="form-group">
                            <label>批量生成数量</label>
                            <div class="batch-count-control">
                                <button type="button" class="count-btn" data-action="minus">−</button>
                                <input type="number" name="batch_count" id="batchCount" value="3" min="2" max="10">
                                <button type="button" class="count-btn" data-action="plus">+</button>
                            </div>
                            <span class="batch-hint">一次生成 2-10 个角色供选择</span>
                        </div>
                        <div class="form-group">
                            <label>批量生成策略</label>
                            <div class="model-select-row">
                                <input type="hidden" name="batch_strategy" id="batchStrategyInput" value="diverse">
                                <div class="model-select" id="batchStrategySelect">
                                    <div class="model-select-display" id="batchStrategySelectDisplay">
                                        <span class="model-select-label" id="batchStrategySelectLabel">多样化（性格、背景各异）</span>
                                    </div>
                                    <div class="model-select-dropdown" id="batchStrategySelectDropdown">
                                        <div class="model-select-list" id="batchStrategySelectList">
                                            <div class="model-select-item" data-value="diverse">
                                                <span class="model-select-item-id">多样化（性格、背景各异）</span>
                                            </div>
                                            <div class="model-select-item" data-value="similar">
                                                <span class="model-select-item-id">相似型（同一类型微调）</span>
                                            </div>
                                            <div class="model-select-item" data-value="progressive">
                                                <span class="model-select-item-id">进阶型（从弱到强）</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="required">模型选择</label>
                        <div class="model-select-row">
                            <input type="hidden" name="model" id="modelInput">
                            <div class="model-select" id="modelSelect">
                                <div class="model-select-display" id="modelSelectDisplay">
                                    <span class="model-select-label" id="modelSelectLabel">请选择模型</span>
                                </div>
                                <div class="model-select-dropdown" id="modelSelectDropdown">
                                    <div class="model-select-search">
                                        <input type="text" id="modelSearchInput" placeholder="输入关键字筛选模型…">
                                    </div>
                                    <div class="model-select-list" id="modelSelectList">
                                        <?php if (empty($available_models ?? [])): ?>
                                            <div class="model-select-item disabled" data-value="" style="pointer-events: none; opacity: 0.55;">
                                                <span class="model-select-item-id">暂无可用模型（请先在后台配置/启用 AI渠道）</span>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($available_models as $m): ?>
                                                <div class="model-select-item" data-value="<?= htmlspecialchars((string)$m) ?>">
                                                    <span class="model-select-item-id"><?= htmlspecialchars((string)$m) ?></span>
                                                    <span class="model-select-item-tag">TEXT</span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>关联大纲（可选）</label>
                        <div class="model-select-row">
                            <input type="hidden" id="outlineInput">
                            <div class="model-select" id="outlineSelect">
                                <div class="model-select-display" id="outlineSelectDisplay">
                                    <span class="model-select-label" id="outlineSelectLabel">不关联大纲</span>
                                </div>
                                <div class="model-select-dropdown" id="outlineSelectDropdown">
                                    <div class="model-select-search">
                                        <input
                                            type="text"
                                            id="outlineSearchInput"
                                            placeholder="<?= $novel_id > 0 ? '输入关键字筛选大纲…' : '请先选择/创建小说后再筛选…' ?>"
                                            <?= $novel_id > 0 ? '' : 'disabled' ?>
                                        >
                                    </div>
                                    <div class="model-select-list" id="outlineSelectList">
                                        <div class="model-select-item" data-value="">
                                            <span class="model-select-item-id">不关联大纲</span>
                                        </div>
                                        <?php if ($novel_id <= 0): ?>
                                            <div class="model-select-item disabled" data-value="" style="pointer-events: none; opacity: 0.55;">
                                                <span class="model-select-item-id">请先选择或创建小说以关联大纲</span>
                                            </div>
                                        <?php elseif (!empty($outlines ?? [])): ?>
                                            <?php foreach ($outlines as $outline): ?>
                                                <div class="model-select-item" data-value="<?= (int)$outline['id'] ?>">
                                                    <span class="model-select-item-id">
                                                        <?= htmlspecialchars((string)($outline['title'] ?: ('大纲 #'.$outline['id']))) ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="model-select-item disabled" data-value="" style="pointer-events: none; opacity: 0.55;">
                                                <span class="model-select-item-id">当前小说暂无大纲</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if ($novel_id > 0 && !empty($outlines ?? [])): ?>
                        <!-- 大纲预览面板 -->
                        <div class="outline-preview-panel" id="outlinePreviewPanel" style="display: none;">
                            <div class="outline-preview-header">
                                <span class="outline-preview-title" id="outlinePreviewTitle">大纲预览</span>
                                <button type="button" class="outline-preview-close" id="outlinePreviewClose">×</button>
                            </div>
                            <div class="outline-preview-content" id="outlinePreviewContent"></div>
                            <div class="outline-preview-actions">
                                <button type="button" class="outline-action-btn" id="outlineUseBtn">使用此大纲</button>
                                <button type="button" class="outline-action-btn outline-extract-btn" id="outlineExtractBtn">提取角色要素</button>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($novel_id > 0 && empty($outlines ?? [])): ?>
                        <p style="font-size: 0.75rem; color: rgba(255, 255, 255, 0.5); margin: 8px 0 0 0;">
                            当前小说暂无大纲，请先<a href="/novel_creation/outline_generator?novel_id=<?= (int)$novel_id ?>" target="_blank" style="color: #6366f1; text-decoration: underline;">生成大纲</a>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>角色类型</label>
                        <div class="model-select-row">
                            <input type="hidden" name="role_type" id="roleTypeInput" value="protagonist">
                            <div class="model-select" id="roleTypeSelect">
                                <div class="model-select-display" id="roleTypeSelectDisplay">
                                    <span class="model-select-label" id="roleTypeSelectLabel">主角</span>
                                </div>
                                <div class="model-select-dropdown" id="roleTypeSelectDropdown">
                                    <div class="model-select-list" id="roleTypeSelectList">
                                        <div class="model-select-item" data-value="protagonist">
                                            <span class="model-select-item-id">主角</span>
                                        </div>
                                        <div class="model-select-item" data-value="supporting">
                                            <span class="model-select-item-id">配角</span>
                                        </div>
                                        <div class="model-select-item" data-value="antagonist">
                                            <span class="model-select-item-id">反派</span>
                                        </div>
                                        <div class="model-select-item" data-value="other">
                                            <span class="model-select-item-id">其他</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="required">角色定位 / 标签</label>
                        <input type="text" name="role_tag" placeholder="如：腹黑仙尊、元气少女">
                    </div>
                    <div class="form-group">
                        <label class="required">故事背景</label>
                        <textarea name="story_background" rows="3" placeholder="故事背景、世界观、时代环境等"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="required">性格特点提示</label>
                        <textarea name="personality_hints" rows="2" placeholder="勇敢但冲动、冷静睿智等"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="required">故事作用 / 核心需求</label>
                        <textarea name="story_function" rows="2" placeholder="在故事中的作用、与主角/反派的关系"></textarea>
                    </div>
                    <button type="submit" class="btn-primary" id="characterGenerateBtn">开始生成角色档案</button>
                </form>
            </aside>
            <!-- 左侧调整条 -->
            <div class="ai-gen-resizer" id="leftResizer"></div>
            <!-- 中间：实时输出 -->
            <main class="ai-gen-center">
                <div class="stream-box">
                    <div class="stream-box-header">
                        <div class="stream-header-left">
                            <span class="stream-box-title">生成结果（实时输出）</span>
                        </div>
                        <span class="stream-status" id="streamStatus">等待生成...</span>
                    </div>
                    <div class="stream-output placeholder" id="streamOutput">在左侧填写信息并点击「开始生成角色档案」，此处将实时显示 AI 输出。</div>
                    <div class="stream-actions">
                        <!-- 进度条（放在复制按钮区域；仅生成中显示百分比） -->
                        <div class="progress-bar-container" id="progressBarContainer" style="display:none;">
                            <div class="progress-bar-wrapper">
                                <div class="progress-bar" id="progressBar">
                                    <div class="progress-bar-fill" id="progressBarFill"></div>
                                </div>
                                <span class="progress-text" id="progressText">0%</span>
                            </div>
                        </div>
                        <button type="button" class="btn-ghost" id="copyStreamBtn" style="display: none;">复制内容</button>
                    </div>
                </div>
            </main>
            <!-- 右侧调整条 -->
            <div class="ai-gen-resizer" id="rightResizer"></div>
            <!-- 右侧：角色基础信息（根据生成内容自动填写） -->
            <aside class="ai-gen-right">
                <!-- 批量生成结果列表（仅批量模式显示） -->
                <div class="batch-results-panel" id="batchResultsPanel" style="display: none;">
                    <div class="ai-gen-panel-title">
                        <span>批量生成结果</span>
                        <span class="batch-count-badge" id="batchCountBadge">0/3</span>
                    </div>
                    <p style="font-size: 12px; color: #64748b; margin: 0 0 12px;">点击角色卡片可查看详情并编辑保存</p>
                    <div class="batch-results-list" id="batchResultsList"></div>
                </div>

                <!-- 单角色/详情信息面板 -->
                <div class="char-detail-panel" id="charDetailPanel">
                    <div class="ai-gen-panel-title" id="rightPanelTitle">角色基础信息</div>
                    <p style="font-size: 12px; color: #64748b; margin: 0 0 12px;" id="rightPanelHint">生成完成后将自动解析并填充下方字段</p>
                    <div class="char-info-scroll" id="charInfoScroll">
                        <div class="char-info-card">
                            <div class="label">姓名</div>
                            <div class="value empty" id="charInfoName">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">角色类型</div>
                            <div class="value empty" id="charInfoRoleType">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">年龄 / 性别</div>
                            <div class="value empty" id="charInfoAgeGender">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">外貌描写</div>
                            <div class="value empty" id="charInfoAppearance">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">性格特点</div>
                            <div class="value empty" id="charInfoPersonality">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">背景故事</div>
                            <div class="value empty" id="charInfoBackground">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">能力特长</div>
                            <div class="value empty" id="charInfoAbilities">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">核心动机</div>
                            <div class="value empty" id="charInfoMotivation">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">角色图片生成 · 通用正向提示词</div>
                            <div class="value empty" id="charInfoImagePromptPositive">—</div>
                        </div>
                        <div class="char-info-card">
                            <div class="label">角色图片生成 · 通用反向提示词</div>
                            <div class="value empty" id="charInfoImagePromptNegative">—</div>
                        </div>
                    </div>
                    <div class="char-info-actions" id="charInfoActions" style="display: none;">
                        <a href="/novel_creation/character_manager?novel_id=<?= (int)$novel_id ?>" class="btn btn-primary" id="saveToLibraryBtn">保存到角色库</a>
                        <button type="button" class="btn btn-secondary" id="editCharBtn" style="display: none;">编辑角色</button>
                        <button type="button" class="btn btn-secondary" id="backToBatchBtn" style="display: none;">返回列表</button>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <!-- 加版本号强制刷新缓存，避免浏览器继续使用旧 JS 导致“点击无反应” -->
    <script src="<?= asset('/static/frontend/web/js/components/custom-select.js') ?>"></script>
    <script src="<?= asset('/static/frontend/web/js/components/character-generator.js') ?>"></script>
</body>
</html>
