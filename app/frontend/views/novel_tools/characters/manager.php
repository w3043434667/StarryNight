<?php
$title = $title ?? '角色库 - 星夜阁';
$novels = $novels ?? [];
$novel_id = $novel_id ?? 0;
$characters = $characters ?? [];
$relationships = $relationships ?? [];
$outlines = $outlines ?? [];

// 获取当前主题CSS路径
use app\services\ThemeManager;
use app\config\FrontendConfig;
$themeManager = new ThemeManager();
$activeThemeId = $themeManager->getActiveThemeId('web') ?? FrontendConfig::THEME_DEFAULT;
$themeBasePath = FrontendConfig::getThemePath($activeThemeId);
$cssPath = FrontendConfig::getThemeCssUrl('pages/novel-creation.css', $activeThemeId);

/**
 * 将 personality 字段安全格式化为字符串（兼容 JSON 数组 / 逗号分隔字符串 / 空值）
 */
function formatPersonality($value): string {
    if ($value === null || $value === '') return '';
    if (is_array($value)) {
        $arr = array_values(array_filter(array_map('trim', $value), fn($v) => $v !== ''));
        return implode('、', $arr);
    }
    $raw = (string)$value;
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $arr = array_values(array_filter(array_map('trim', $decoded), fn($v) => $v !== ''));
        return implode('、', $arr);
    }
    $arr = preg_split('/[,\x{FF0C}\n\r]+/u', $raw) ?: [];
    $arr = array_values(array_filter(array_map('trim', $arr), fn($v) => $v !== ''));
    return implode('、', $arr);
}

function roleLabel(string $roleType): string {
    return $roleType === 'protagonist' ? '主角'
        : ($roleType === 'supporting' ? '配角'
        : ($roleType === 'antagonist' ? '反派' : '其他'));
}

function genderLabel(?string $gender): string {
    return $gender === 'male' ? '男' : ($gender === 'female' ? '女' : '未知');
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="<?= $cssPath ?>">
    <style>
        body { background: #020617; color: #f8fafc; }
        .page-character-manager { min-height: 100vh; background: #020617; }
        .manager-container { max-width: 1200px; margin: 0 auto; padding: 20px; }

        .add-button-container {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }

        .character-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
        .character-card { 
            background: rgba(255,255,255,0.05); 
            backdrop-filter: blur(40px) saturate(200%);
            -webkit-backdrop-filter: blur(40px) saturate(200%);
            border-radius: 14px; 
            padding: 18px; 
            border: 1px solid rgba(255,255,255,0.1); 
            transition: transform 150ms ease, box-shadow 150ms ease, background 150ms ease;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.15),
                        inset 0 1px 0 0 rgba(255, 255, 255, 0.3),
                        inset 0 -1px 0 0 rgba(255, 255, 255, 0.1);
        }
        .character-card:hover { 
            transform: translateY(-2px); 
            background: rgba(255,255,255,0.08);
            box-shadow: 0 10px 32px 0 rgba(0, 0, 0, 0.2),
                        inset 0 1px 0 0 rgba(255, 255, 255, 0.3),
                        inset 0 -1px 0 0 rgba(255, 255, 255, 0.1);
        }

        .character-image-container {
            width: 100%;
            height: 200px;
            margin-bottom: 16px;
            border-radius: 12px;
            overflow: hidden;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            position: relative;
        }
        .character-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .character-image-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.2), rgba(14, 165, 233, 0.05));
            color: rgba(255,255,255,0.6);
            font-size: 64px;
            font-weight: 300;
            border: 2px dashed rgba(255,255,255,0.1);
        }
        .character-card-header { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
        .character-avatar { 
            width: 52px; 
            height: 52px; 
            border-radius: 14px; 
            background: rgba(14, 165, 233, 0.2); 
            color: #0ea5e9; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 20px; 
            font-weight: 700; 
            border: 1px solid rgba(14, 165, 233, 0.3);
            flex-shrink: 0;
        }
        .character-info { flex: 1; min-width: 0; }
        .character-info h4 { margin: 0 0 6px 0; color: #f8fafc; font-size: 16px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .character-role { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 9999px; font-size: 12px; background: #0ea5e9; color: #fff; }
        .role-protagonist { background: #10b981; }
        .role-supporting { background: #0ea5e9; }
        .role-antagonist { background: #ef4444; }

        .character-meta { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
        .meta-chip { 
            font-size: 12px; 
            padding: 4px 8px; 
            border-radius: 9999px; 
            background: rgba(255,255,255,0.1); 
            color: rgba(255,255,255,0.9); 
            border: 1px solid rgba(255,255,255,0.1);
        }

        .character-detail { margin-bottom: 10px; }
        .character-detail label { display: block; font-weight: 600; color: rgba(255,255,255,0.7); font-size: 12px; }
        .character-detail p { margin: 6px 0 0 0; color: rgba(255,255,255,0.9); font-size: 13px; line-height: 1.5; }

        .character-actions { display: flex; gap: 10px; margin-top: 14px; padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.1); }
        .character-actions .btn { padding: 8px 12px; font-size: 13px; }
        .btn[disabled], .btn.disabled { opacity: 0.55; cursor: not-allowed; pointer-events: none; }

        .empty-characters { 
            text-align: center; 
            padding: 56px 18px; 
            color: rgba(255,255,255,0.7); 
            background: rgba(255,255,255,0.05); 
            backdrop-filter: blur(40px) saturate(200%);
            -webkit-backdrop-filter: blur(40px) saturate(200%);
            border: 1px dashed rgba(255,255,255,0.2); 
            border-radius: 14px; 
        }
        .empty-characters .btn { margin-top: 12px; }

        /* Modal: 本页自带最小实现，避免依赖其他页面 CSS */
        .modal { 
            display: none !important; 
            position: fixed !important; 
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: rgba(0, 0, 0, 0.75) !important; 
            backdrop-filter: blur(8px) !important;
            -webkit-backdrop-filter: blur(8px) !important;
            z-index: 2147483647 !important; /* 最高优先级，确保在所有元素之上 */
            padding: 20px !important; 
            overflow-y: auto !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 !important;
            /* 确保不受父容器限制 */
            transform: none !important;
            will-change: auto !important;
            contain: none !important;
            isolation: isolate !important;
        }
        .modal.active { 
            display: flex !important; 
        }
        .modal-content { 
            width: 100% !important; 
            max-width: 640px !important; 
            margin: auto !important;
            background: #1a1f3a !important; 
            border-radius: 14px !important; 
            border: 1px solid rgba(255,255,255,0.1) !important; 
            overflow: hidden !important; 
            max-height: calc(100vh - 40px) !important; 
            display: flex !important; 
            flex-direction: column !important; 
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.1) !important;
            position: relative !important;
            z-index: 2147483647 !important;
        }
        .modal-header { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .modal-header h3 { margin: 0; font-size: 16px; color: #f8fafc; }
        .modal-close { background: transparent; border: 0; font-size: 20px; line-height: 1; cursor: pointer; color: rgba(255,255,255,0.7); padding: 6px 10px; border-radius: 10px; transition: all 0.2s; }
        .modal-close:hover { background: rgba(255,255,255,0.1); color: #f8fafc; }
        .modal-body { padding: 16px; overflow: auto; }
        .modal-footer { display: flex; gap: 10px; justify-content: flex-end; padding: 14px 16px; border-top: 1px solid rgba(255,255,255,0.1); }

        /* 表单样式 */
        .form-group { margin-bottom: 16px; }
        .form-group label { 
            display: block; 
            margin-bottom: 6px; 
            font-size: 14px; 
            color: rgba(255,255,255,0.9);
            font-weight: 500;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 6px;
            color: #f8fafc;
            font-size: 14px;
        }
        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: rgba(255,255,255,0.4);
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #0ea5e9;
            background: rgba(255,255,255,0.15);
        }

        /* 按钮样式 */
        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
        }
        .btn-primary {
            background: #0ea5e9;
            color: #fff;
        }
        .btn-primary:hover {
            background: #0284c7;
        }
        .btn-secondary {
            background: rgba(255,255,255,0.1);
            color: #f8fafc;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .btn-secondary:hover {
            background: rgba(255,255,255,0.15);
        }
        .btn-danger {
            background: #ef4444;
            color: #fff;
        }
        .btn-danger:hover {
            background: #dc2626;
        }
        .btn-sm {
            padding: 6px 10px;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .manager-container { padding: 14px; }
            .character-grid { grid-template-columns: 1fr; }
            .character-image-container {
                height: 180px;
            }
            .character-image-placeholder {
                font-size: 48px;
            }
            .modal {
                padding: 10px;
            }
            .modal-content {
                max-width: 100%;
                max-height: calc(100vh - 20px);
            }
        }
    </style>
</head>
<body class="page-character-manager">
    <div class="manager-container">
        <!-- 新建按钮 -->
        <div class="add-button-container">
            <button class="btn btn-primary" onclick="showAddCharacterModal()">➕ 新建角色</button>
            <a href="/novel_creation/character_generator?novel_id=<?= (int)$novel_id ?>" class="btn btn-secondary">✨ AI生成角色</a>
            <?php if ($novel_id > 0 && !empty($characters)): ?>
            <button class="btn btn-secondary" onclick="toggleRelationshipGraph()" id="toggleGraphBtn">📊 显示关系谱图</button>
            <?php endif; ?>
        </div>
        
        <!-- 关系谱图容器 -->
        <?php if ($novel_id > 0 && !empty($characters)): ?>
        <div id="relationshipGraphContainer" style="display: none; margin-bottom: 20px;">
            <div style="background: rgba(255,255,255,0.05); backdrop-filter: blur(40px) saturate(200%); border-radius: 14px; padding: 20px; border: 1px solid rgba(255,255,255,0.1);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <h3 style="margin: 0; color: #f8fafc; font-size: 18px;">角色关系谱图</h3>
                    <button class="btn btn-secondary btn-sm" onclick="toggleRelationshipGraph()">关闭</button>
                </div>
                <div id="relationshipGraph" style="width: 100%; height: 600px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid rgba(255,255,255,0.1);"></div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- 角色卡片展示区 -->
        <?php if (!empty($characters)): ?>
        <div class="character-grid">
            <?php foreach ($characters as $char): 
                $personalityText = formatPersonality($char['personality'] ?? null);
                $name = (string)($char['name'] ?? '');
                $roleType = (string)($char['role_type'] ?? 'other');
                $avatarChar = $name !== '' ? mb_substr($name, 0, 1) : '？';
                $meta = [];
                if (!empty($char['age'])) $meta[] = ((int)$char['age']) . '岁';
                $meta[] = genderLabel($char['gender'] ?? null);
                if (!empty($char['abilities'])) $meta[] = (string)$char['abilities'];
            ?>
            <div class="character-card">
                <!-- 角色图片展示区 -->
                <div class="character-image-container">
                    <?php if (!empty($char['avatar_image'])): ?>
                        <img src="<?= htmlspecialchars($char['avatar_image']) ?>" alt="<?= htmlspecialchars($name ?: '角色') ?>" class="character-image" onerror="this.onerror=null; this.style.display='none'; this.parentElement.querySelector('.character-image-placeholder').style.display='flex';">
                        <div class="character-image-placeholder" style="display: none;">
                            <?= htmlspecialchars($avatarChar) ?>
                        </div>
                    <?php else: ?>
                        <div class="character-image-placeholder">
                            <?= htmlspecialchars($avatarChar) ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="character-card-header">
                    <div class="character-avatar"><?= htmlspecialchars($avatarChar) ?></div>
                    <div class="character-info">
                        <h4><?= htmlspecialchars($name ?: '未命名角色') ?></h4>
                        <span class="character-role role-<?= htmlspecialchars($roleType) ?>">
                            <?= htmlspecialchars(roleLabel($roleType)) ?>
                        </span>
                    </div>
                </div>
                
                <div class="character-meta">
                    <?php foreach ($meta as $chip): ?>
                        <span class="meta-chip"><?= htmlspecialchars($chip) ?></span>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($char['appearance']): ?>
                <div class="character-detail">
                    <label>外貌描写</label>
                    <p><?= htmlspecialchars(mb_substr($char['appearance'], 0, 100)) ?><?= mb_strlen($char['appearance']) > 100 ? '...' : '' ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($personalityText)): ?>
                <div class="character-detail">
                    <label>性格特点</label>
                    <p><?= htmlspecialchars($personalityText) ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($char['motivation']): ?>
                <div class="character-detail">
                    <label>核心动机</label>
                    <p><?= htmlspecialchars(mb_substr($char['motivation'], 0, 80)) ?><?= mb_strlen($char['motivation']) > 80 ? '...' : '' ?></p>
                </div>
                <?php endif; ?>
                
                <div class="character-actions">
                    <button class="btn btn-primary btn-sm" onclick="editCharacter(<?= (int)$char['id'] ?>)">编辑</button>
                    <button class="btn btn-secondary btn-sm" onclick="checkConsistency(<?= (int)$char['id'] ?>)">一致性检查</button>
                    <button class="btn btn-danger btn-sm" onclick="deleteCharacter(<?= (int)$char['id'] ?>)">删除</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-characters">
            <p style="font-size: 42px; margin-bottom: 10px;">🗂️</p>
            <p style="font-weight: 600; color: #f8fafc;">暂无角色卡片</p>
            <p style="margin-top: 6px; color: rgba(255,255,255,0.7);">点击"新建角色"开始创建你的第一张角色卡片。</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- 添加角色弹窗 -->
    <div class="modal" id="addCharacterModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>新建角色</h3>
                <button class="modal-close" onclick="closeModal('addCharacterModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="characterForm">
                    <input type="hidden" name="novel_id" value="<?= $novel_id ?>">
                    <div class="form-group">
                        <label>角色名称</label>
                        <input type="text" name="name" required placeholder="输入角色名称">
                    </div>
                    <div class="form-group">
                        <label>角色类型</label>
                        <select name="role_type" required>
                            <option value="protagonist">主角</option>
                            <option value="supporting">配角</option>
                            <option value="antagonist">反派</option>
                            <option value="other">其他</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>年龄</label>
                        <input type="number" name="age" placeholder="输入年龄">
                    </div>
                    <div class="form-group">
                        <label>性别</label>
                        <select name="gender">
                            <option value="unknown">未知</option>
                            <option value="male">男</option>
                            <option value="female">女</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>外貌描写</label>
                        <textarea name="appearance" rows="3" placeholder="描述角色的外貌特征"></textarea>
                    </div>
                    <div class="form-group">
                        <label>性格特点</label>
                        <textarea name="personality" rows="2" placeholder="描述角色的性格，用逗号分隔"></textarea>
                    </div>
                    <div class="form-group">
                        <label>背景故事</label>
                        <textarea name="background" rows="3" placeholder="角色的成长经历和关键事件"></textarea>
                    </div>
                    <div class="form-group">
                        <label>能力特长</label>
                        <input type="text" name="abilities" placeholder="角色的能力和弱点">
                    </div>
                    <div class="form-group">
                        <label>核心动机</label>
                        <textarea name="motivation" rows="2" placeholder="角色的核心追求和恐惧"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('addCharacterModal')">取消</button>
                <button class="btn btn-primary" onclick="saveCharacter()">保存</button>
            </div>
        </div>
    </div>

    <!-- 引入 vis-network 库用于关系谱图 -->
    <script type="text/javascript" src="https://unpkg.com/vis-network@latest/standalone/umd/vis-network.min.js"></script>
    
    <script>
        // 角色和关系数据
        const charactersData = <?= json_encode($characters, JSON_UNESCAPED_UNICODE) ?>;
        const relationshipsData = <?= json_encode($relationships, JSON_UNESCAPED_UNICODE) ?>;
        let relationshipNetwork = null;
        
        // 确保弹窗在body的直接子元素
        (function() {
            const modals = ['addCharacterModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (modal && modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
            });
        })();
        
        // 切换关系谱图显示
        function toggleRelationshipGraph() {
            const container = document.getElementById('relationshipGraphContainer');
            const btn = document.getElementById('toggleGraphBtn');
            if (!container) return;
            
            if (container.style.display === 'none') {
                container.style.display = 'block';
                if (btn) btn.textContent = '📊 隐藏关系谱图';
                initRelationshipGraph();
            } else {
                container.style.display = 'none';
                if (btn) btn.textContent = '📊 显示关系谱图';
                if (relationshipNetwork) {
                    relationshipNetwork.destroy();
                    relationshipNetwork = null;
                }
            }
        }
        
        // 初始化关系谱图
        function initRelationshipGraph() {
            const container = document.getElementById('relationshipGraph');
            if (!container || relationshipNetwork) return;
            
            // 创建节点数据
            const nodes = charactersData.map(char => {
                const roleColors = {
                    'protagonist': '#10b981',
                    'supporting': '#0ea5e9',
                    'antagonist': '#ef4444',
                    'other': '#6b7280'
                };
                const roleLabels = {
                    'protagonist': '主角',
                    'supporting': '配角',
                    'antagonist': '反派',
                    'other': '其他'
                };
                
                return {
                    id: char.id,
                    label: char.name || '未命名',
                    title: `${char.name || '未命名'}\n${roleLabels[char.role_type] || '其他'}\n${char.gender === 'male' ? '男' : (char.gender === 'female' ? '女' : '未知')}`,
                    color: {
                        background: roleColors[char.role_type] || '#6b7280',
                        border: '#ffffff',
                        highlight: {
                            background: roleColors[char.role_type] || '#6b7280',
                            border: '#0ea5e9'
                        }
                    },
                    shape: 'dot',
                    size: char.role_type === 'protagonist' ? 25 : 20,
                    font: {
                        color: '#ffffff',
                        size: 14,
                        face: 'Arial'
                    }
                };
            });
            
            // 创建边数据（关系）
            const edges = relationshipsData.map(rel => {
                const relationLabels = {
                    'friend': '朋友',
                    'enemy': '敌人',
                    'family': '家人',
                    'lover': '恋人',
                    'mentor': '导师',
                    'student': '学生',
                    'ally': '盟友',
                    'rival': '对手',
                    'other': '其他'
                };
                
                return {
                    from: rel.character_id,
                    to: rel.related_character_id,
                    label: relationLabels[rel.relation_type] || rel.relation_type || '关系',
                    title: rel.description || '',
                    color: {
                        color: '#0ea5e9',
                        highlight: '#10b981'
                    },
                    arrows: {
                        to: {
                            enabled: true,
                            scaleFactor: 0.8
                        }
                    },
                    font: {
                        color: '#ffffff',
                        size: 12,
                        align: 'middle'
                    },
                    smooth: {
                        type: 'continuous',
                        roundness: 0.5
                    }
                };
            });
            
            const data = {
                nodes: nodes,
                edges: edges
            };
            
            const options = {
                nodes: {
                    borderWidth: 2,
                    shadow: true,
                    font: {
                        color: '#ffffff'
                    }
                },
                edges: {
                    width: 2,
                    shadow: true,
                    font: {
                        color: '#ffffff',
                        strokeWidth: 3,
                        strokeColor: '#020617'
                    },
                    labelHighlightBold: false
                },
                physics: {
                    enabled: true,
                    stabilization: {
                        iterations: 200
                    },
                    barnesHut: {
                        gravitationalConstant: -2000,
                        centralGravity: 0.3,
                        springLength: 200,
                        springConstant: 0.04,
                        damping: 0.09,
                        avoidOverlap: 1
                    }
                },
                interaction: {
                    hover: true,
                    tooltipDelay: 100,
                    zoomView: true,
                    dragView: true
                },
                layout: {
                    improvedLayout: true
                }
            };
            
            relationshipNetwork = new vis.Network(container, data, options);
            
            // 添加点击事件，显示角色详情
            relationshipNetwork.on('click', function(params) {
                if (params.nodes.length > 0) {
                    const nodeId = params.nodes[0];
                    const char = charactersData.find(c => c.id == nodeId);
                    if (char) {
                        // 可以在这里添加显示角色详情的功能
                        console.log('点击角色:', char);
                    }
                }
            });
        }
        
        function showAddCharacterModal() {
            const modal = document.getElementById('addCharacterModal');
            // 确保弹窗在body的直接子元素
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
            modal.classList.add('active');
            // 防止背景滚动
            document.body.style.overflow = 'hidden';
            // 确保弹窗居中
            setTimeout(() => {
                modal.scrollTop = 0;
            }, 10);
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.classList.remove('active');
            // 恢复背景滚动
            document.body.style.overflow = '';
        }
        
        // 从 AI 角色生成页跳回时，若有暂存的角色数据则自动打开新建角色弹窗并填充
        document.addEventListener('DOMContentLoaded', function() {
            try {
                const raw = sessionStorage.getItem('ai_gen_character_data');
                if (raw) {
                    sessionStorage.removeItem('ai_gen_character_data');
                    const data = JSON.parse(raw);
                    if (data && typeof data === 'object') {
                        fillCharacterForm(data, null);
                        showAddCharacterModal();
                    }
                }
            } catch (e) {}
        });
        
        function fillCharacterForm(characterData, imagePrompt) {
            const form = document.getElementById('characterForm');
            if (form && characterData) {
                if (characterData.name) form.querySelector('[name="name"]').value = characterData.name;
                if (characterData.role_type) form.querySelector('[name="role_type"]').value = characterData.role_type;
                if (characterData.age) form.querySelector('[name="age"]').value = characterData.age;
                if (characterData.gender) form.querySelector('[name="gender"]').value = characterData.gender;
                if (characterData.appearance) form.querySelector('[name="appearance"]').value = characterData.appearance;
                if (characterData.personality) {
                    const personality = Array.isArray(characterData.personality) 
                        ? characterData.personality.join('、') 
                        : characterData.personality;
                    form.querySelector('[name="personality"]').value = personality;
                }
                if (characterData.background) form.querySelector('[name="background"]').value = characterData.background;
                if (characterData.abilities) form.querySelector('[name="abilities"]').value = characterData.abilities;
                if (characterData.motivation) form.querySelector('[name="motivation"]').value = characterData.motivation;
                
                // 如果有图片提示词，添加到外貌描述中
                if (imagePrompt && characterData.appearance) {
                    form.querySelector('[name="appearance"]').value += '\n\n【AI图片生成提示词】\n' + imagePrompt;
                }
            }
        }
        
        function saveCharacter() {
            const form = document.getElementById('characterForm');
            const formData = new FormData(form);
            const data = {
                novel_id: <?= $novel_id ?>,
                character_data: JSON.stringify({
                    name: formData.get('name'),
                    role_type: formData.get('role_type'),
                    age: formData.get('age') ? parseInt(formData.get('age')) : null,
                    gender: formData.get('gender'),
                    appearance: formData.get('appearance'),
                    personality: formData.get('personality'),
                    background: formData.get('background'),
                    abilities: formData.get('abilities'),
                    motivation: formData.get('motivation')
                })
            };
            
            fetch('/novel_creation/save-character', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams(data).toString()
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    closeModal('addCharacterModal');
                    window.location.reload();
                } else {
                    alert(data.error || '保存失败');
                }
            });
        }
        
        function editCharacter(id) {
            alert('编辑功能开发中');
        }
        
        function checkConsistency(id) {
            window.location.href = '/novel_creation/character_consistency?novel_id=<?= $novel_id ?>&character_id=' + id;
        }
        
        function deleteCharacter(id) {
            if (!confirm('确定要删除这个角色吗？')) return;
            
            fetch('/novel_creation/delete-character', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'character_id=' + id
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.error || '删除失败');
                }
            });
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
                // 恢复背景滚动
                document.body.style.overflow = '';
            }
        }
    </script>
</body>
</html>
