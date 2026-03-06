<?php
/**
 * AI绘画 - 文生图主页面
 */
?>
<!-- AI绘画主界面 -->
<div class="ai-painting-container">
    <!-- 左侧工具栏 -->
    <aside class="painting-sidebar">
        <nav class="painting-nav">
            <a href="/painting" class="painting-nav-item active">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
                <span>文生图</span>
            </a>
            <a href="/painting/img2img" class="painting-nav-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <path d="M3 9h18"/>
                    <path d="M9 21V9"/>
                </svg>
                <span>图生图</span>
            </a>
            <a href="/painting/edit" class="painting-nav-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                <span>图像编辑</span>
            </a>
            <a href="/painting/gallery" class="painting-nav-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"/>
                    <rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/>
                    <rect x="3" y="14" width="7" height="7"/>
                </svg>
                <span>作品库</span>
            </a>
        </nav>
    </aside>

    <!-- 中央创作区 -->
    <main class="painting-main">
        <!-- 提示词输入区 -->
        <div class="prompt-section">
            <div class="prompt-input-wrapper">
                <label class="prompt-label">画面描述</label>
                <textarea 
                    id="prompt-input" 
                    class="prompt-textarea" 
                    placeholder="描述您想要生成的画面，例如：一只可爱的猫咪坐在樱花树下，阳光透过花瓣洒下斑驳光影，宫崎骏动画风格..."
                    rows="3"
                ></textarea>
                <div class="prompt-actions">
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-optimize-prompt">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                            <path d="M2 17l10 5 10-5"/>
                            <path d="M2 12l10 5 10-5"/>
                        </svg>
                        智能优化
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-translate-prompt">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="2" y1="12" x2="22" y2="12"/>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                        </svg>
                        翻译
                    </button>
                </div>
            </div>

            <div class="prompt-input-wrapper">
                <label class="prompt-label">
                    负面提示词
                    <span class="label-hint">（不希望出现的元素）</span>
                </label>
                <textarea 
                    id="negative-prompt-input" 
                    class="prompt-textarea negative" 
                    placeholder="例如：模糊、低质量、变形的手指、多余的肢体..."
                    rows="2"
                ></textarea>
            </div>
        </div>

        <!-- 参数设置区 -->
        <div class="params-section">
            <div class="params-grid">
                <!-- 风格选择 -->
                <div class="param-item">
                    <label class="param-label">绘画风格</label>
                    <select id="style-select" class="param-select">
                        <option value="default">默认风格</option>
                        <option value="anime">日系动漫</option>
                        <option value="realistic">写实风格</option>
                        <option value="oil">油画风格</option>
                        <option value="watercolor">水彩风格</option>
                        <option value="cyberpunk">赛博朋克</option>
                        <option value="chinese">中国风</option>
                        <option value="mj">Midjourney风格</option>
                    </select>
                </div>

                <!-- 图像尺寸 -->
                <div class="param-item">
                    <label class="param-label">图像尺寸</label>
                    <select id="size-select" class="param-select">
                        <option value="512x512">512 x 512 (1:1)</option>
                        <option value="512x768">512 x 768 (2:3)</option>
                        <option value="768x512">768 x 512 (3:2)</option>
                        <option value="768x1024">768 x 1024 (3:4)</option>
                        <option value="1024x768" selected>1024 x 768 (4:3)</option>
                        <option value="1024x1024">1024 x 1024 (1:1)</option>
                    </select>
                </div>

                <!-- 生成数量 -->
                <div class="param-item">
                    <label class="param-label">生成数量</label>
                    <div class="param-range-wrapper">
                        <input type="range" id="num-images" min="1" max="4" value="1" class="param-range">
                        <span class="range-value">1</span>
                    </div>
                </div>

                <!-- 采样步数 -->
                <div class="param-item">
                    <label class="param-label">
                        采样步数
                        <span class="param-hint" title="步数越高，生成质量越好但耗时更长">?</span>
                    </label>
                    <div class="param-range-wrapper">
                        <input type="range" id="sampling-steps" min="10" max="50" value="25" class="param-range">
                        <span class="range-value">25</span>
                    </div>
                </div>

                <!-- CFG Scale -->
                <div class="param-item">
                    <label class="param-label">
                        引导系数
                        <span class="param-hint" title="值越高，生成结果越贴近提示词">?</span>
                    </label>
                    <div class="param-range-wrapper">
                        <input type="range" id="cfg-scale" min="1" max="20" value="7" class="param-range">
                        <span class="range-value">7</span>
                    </div>
                </div>

                <!-- 随机种子 -->
                <div class="param-item">
                    <label class="param-label">随机种子</label>
                    <div class="seed-input-wrapper">
                        <input type="number" id="random-seed" class="param-input" placeholder="随机">
                        <button type="button" class="btn btn-icon" id="btn-random-seed" title="随机生成">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="23 4 23 10 17 10"/>
                                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 生成按钮 -->
        <div class="generate-section">
            <button type="button" class="btn btn-primary btn-generate" id="btn-generate">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                </svg>
                开始生成
                <span class="cost-hint">消耗 2 星夜币/张</span>
            </button>
        </div>

        <!-- 生成结果区 -->
        <div class="result-section" id="result-section" style="display: none;">
            <div class="result-header">
                <h3 class="result-title">生成结果</h3>
                <div class="result-actions">
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-download-all">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        下载全部
                    </button>
                </div>
            </div>
            <div class="result-grid" id="result-grid">
                <!-- 生成的图片将显示在这里 -->
            </div>
        </div>
    </main>

    <!-- 右侧面板 -->
    <aside class="painting-rightbar">
        <!-- 提示词模板 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                    <polyline points="10 9 9 9 8 9"/>
                </svg>
                提示词模板
            </h4>
            <div class="template-list">
                <button type="button" class="template-item" data-template="风景">
                    <span class="template-icon">🏞️</span>
                    <span class="template-name">风景</span>
                </button>
                <button type="button" class="template-item" data-template="人物">
                    <span class="template-icon">👤</span>
                    <span class="template-name">人物</span>
                </button>
                <button type="button" class="template-item" data-template="动物">
                    <span class="template-icon">🐱</span>
                    <span class="template-name">动物</span>
                </button>
                <button type="button" class="template-item" data-template="建筑">
                    <span class="template-icon">🏛️</span>
                    <span class="template-name">建筑</span>
                </button>
                <button type="button" class="template-item" data-template="科幻">
                    <span class="template-icon">🚀</span>
                    <span class="template-name">科幻</span>
                </button>
                <button type="button" class="template-item" data-template="美食">
                    <span class="template-icon">🍜</span>
                    <span class="template-name">美食</span>
                </button>
            </div>
        </div>

        <!-- 历史记录 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                历史记录
            </h4>
            <div class="history-list" id="history-list">
                <div class="history-empty">暂无历史记录</div>
            </div>
        </div>
    </aside>
</div>

<!-- 生成中弹窗 -->
<div class="generating-modal" id="generating-modal" style="display: none;">
    <div class="generating-content">
        <div class="generating-spinner"></div>
        <p class="generating-text">正在创作中...</p>
        <p class="generating-subtext">预计需要 10-30 秒</p>
    </div>
</div>

<script>
// AI绘画页面JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // 范围滑块值更新
    document.querySelectorAll('.param-range').forEach(range => {
        const valueDisplay = range.nextElementSibling;
        range.addEventListener('input', function() {
            valueDisplay.textContent = this.value;
        });
    });

    // 随机种子
    document.getElementById('btn-random-seed').addEventListener('click', function() {
        const seed = Math.floor(Math.random() * 2147483647);
        document.getElementById('random-seed').value = seed;
    });

    // 提示词模板点击
    document.querySelectorAll('.template-item').forEach(item => {
        item.addEventListener('click', function() {
            const template = this.dataset.template;
            const promptInput = document.getElementById('prompt-input');
            
            const templates = {
                '风景': '壮丽的山川风景，云雾缭绕，日出时分，金色的阳光洒在山顶，专业摄影，8K超高清',
                '人物': '一位优雅的东方女性，长发飘飘，穿着汉服，站在樱花树下，微笑，柔和的自然光，人像摄影',
                '动物': '一只可爱的小猫咪，橘色毛发，大眼睛，坐在窗台上，阳光照射，温馨治愈，高清细节',
                '建筑': '未来主义城市建筑，摩天大楼，霓虹灯光，赛博朋克风格，夜晚，雨后的街道倒影',
                '科幻': '太空飞船在星云中穿行，遥远的星系，蓝色和紫色的星云，科幻插画，电影级渲染',
                '美食': '精致的法式甜点，马卡龙和草莓塔，摆放在大理石桌面上，专业美食摄影，温暖的色调'
            };
            
            promptInput.value = templates[template] || '';
        });
    });

    // 生成按钮
    document.getElementById('btn-generate').addEventListener('click', async function() {
        const prompt = document.getElementById('prompt-input').value.trim();
        
        if (!prompt) {
            alert('请输入画面描述');
            return;
        }

        // 显示生成中弹窗
        document.getElementById('generating-modal').style.display = 'flex';

        try {
            const response = await fetch('/painting/api/text2img', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    prompt: prompt,
                    negative_prompt: document.getElementById('negative-prompt-input').value,
                    style: document.getElementById('style-select').value,
                    size: document.getElementById('size-select').value,
                    num_images: parseInt(document.getElementById('num-images').value),
                    sampling_steps: parseInt(document.getElementById('sampling-steps').value),
                    cfg_scale: parseInt(document.getElementById('cfg-scale').value),
                    seed: document.getElementById('random-seed').value || null
                })
            });

            const data = await response.json();

            if (data.success) {
                // 开始轮询任务状态
                pollTaskStatus(data.data.task_id);
            } else {
                alert(data.message || '生成失败');
                document.getElementById('generating-modal').style.display = 'none';
            }
        } catch (error) {
            console.error('生成错误:', error);
            alert('生成请求失败，请稍后重试');
            document.getElementById('generating-modal').style.display = 'none';
        }
    });

    // 轮询任务状态
    async function pollTaskStatus(taskId) {
        const maxAttempts = 60;
        let attempts = 0;

        const checkStatus = async () => {
            try {
                const response = await fetch(`/painting/api/task/${taskId}/status`);
                const data = await response.json();

                if (data.success && data.data.status === 'completed') {
                    // 生成完成
                    document.getElementById('generating-modal').style.display = 'none';
                    displayResults([data.data]);
                    return;
                }

                attempts++;
                if (attempts < maxAttempts) {
                    setTimeout(checkStatus, 2000);
                } else {
                    document.getElementById('generating-modal').style.display = 'none';
                    alert('生成超时，请稍后查看作品库');
                }
            } catch (error) {
                console.error('查询状态错误:', error);
                document.getElementById('generating-modal').style.display = 'none';
            }
        };

        checkStatus();
    }

    // 显示生成结果
    function displayResults(images) {
        const resultSection = document.getElementById('result-section');
        const resultGrid = document.getElementById('result-grid');
        
        resultGrid.innerHTML = images.map(img => `
            <div class="result-item">
                <div class="result-image-wrapper">
                    <img src="${img.image_url || '/web/default/assets/images/placeholder.jpg'}" alt="生成的图片" class="result-image">
                    <div class="result-overlay">
                        <button type="button" class="btn btn-icon btn-download" title="下载">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                        </button>
                        <button type="button" class="btn btn-icon btn-share" title="分享">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="18" cy="5" r="3"/>
                                <circle cx="6" cy="12" r="3"/>
                                <circle cx="18" cy="19" r="3"/>
                                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
        
        resultSection.style.display = 'block';
        resultSection.scrollIntoView({ behavior: 'smooth' });
    }
});
</script>
