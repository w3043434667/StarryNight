<?php
/**
 * AI绘画 - 图生图页面
 */
?>
<!-- AI绘画 - 图生图界面 -->
<div class="ai-painting-container">
    <!-- 左侧工具栏 -->
    <aside class="painting-sidebar">
        <nav class="painting-nav">
            <a href="/painting" class="painting-nav-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
                <span>文生图</span>
            </a>
            <a href="/painting/img2img" class="painting-nav-item active">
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
        <!-- 图片上传区 -->
        <div class="upload-section" style="margin-bottom: var(--space-6);">
            <label class="prompt-label">上传参考图片</label>
            <div id="upload-area" style="border: 2px dashed var(--border-subtle); border-radius: var(--radius-lg); padding: var(--space-8); text-align: center; cursor: pointer; transition: all var(--duration-fast);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin-bottom: var(--space-3);">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <p style="color: var(--text-muted); margin-bottom: var(--space-2);">点击或拖拽上传图片</p>
                <p style="color: var(--text-muted); font-size: var(--text-xs);">支持 JPG、PNG 格式，最大 10MB</p>
                <input type="file" id="image-upload" accept="image/*" style="display: none;">
            </div>
            <div id="preview-container" style="display: none; margin-top: var(--space-4);">
                <img id="image-preview" style="max-width: 100%; max-height: 300px; border-radius: var(--radius-lg);" alt="预览">
                <button type="button" class="btn btn-secondary btn-sm" id="btn-remove-image" style="margin-top: var(--space-2);">
                    移除图片
                </button>
            </div>
        </div>

        <!-- 提示词输入区 -->
        <div class="prompt-section">
            <div class="prompt-input-wrapper">
                <label class="prompt-label">画面描述</label>
                <textarea 
                    id="prompt-input" 
                    class="prompt-textarea" 
                    placeholder="描述您想要生成的画面效果，例如：将这张风景照片转换为宫崎骏动画风格..."
                    rows="3"
                ></textarea>
            </div>

            <div class="prompt-input-wrapper">
                <label class="prompt-label">
                    负面提示词
                    <span class="label-hint">（不希望出现的元素）</span>
                </label>
                <textarea 
                    id="negative-prompt-input" 
                    class="prompt-textarea negative" 
                    placeholder="例如：模糊、低质量、变形..."
                    rows="2"
                ></textarea>
            </div>
        </div>

        <!-- 参数设置区 -->
        <div class="params-section">
            <div class="params-grid">
                <div class="param-item">
                    <label class="param-label">绘画风格</label>
                    <select id="style-select" class="param-select">
                        <option value="default">保持原风格</option>
                        <option value="anime">日系动漫</option>
                        <option value="oil">油画风格</option>
                        <option value="watercolor">水彩风格</option>
                        <option value="sketch">铅笔素描</option>
                        <option value="cyberpunk">赛博朋克</option>
                    </select>
                </div>

                <div class="param-item">
                    <label class="param-label">重绘幅度</label>
                    <div class="param-range-wrapper">
                        <input type="range" id="denoise-range" class="param-range" min="0" max="100" value="75">
                        <span class="range-value" id="denoise-value">0.75</span>
                    </div>
                </div>

                <div class="param-item">
                    <label class="param-label">图片尺寸</label>
                    <select id="size-select" class="param-select">
                        <option value="512x512">512 × 512</option>
                        <option value="512x768">512 × 768</option>
                        <option value="768x512">768 × 512</option>
                        <option value="768x1024">768 × 1024</option>
                        <option value="1024x768">1024 × 768</option>
                        <option value="1024x1024">1024 × 1024</option>
                    </select>
                </div>

                <div class="param-item">
                    <label class="param-label">
                        生成数量
                        <span class="param-hint" title="每次生成消耗相应积分">?</span>
                    </label>
                    <select id="num-images" class="param-select">
                        <option value="1">1 张</option>
                        <option value="2">2 张</option>
                        <option value="4">4 张</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- 生成按钮 -->
        <div class="generate-section">
            <button type="button" class="btn btn-primary btn-lg btn-generate" id="btn-generate" disabled>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                </svg>
                开始生成
                <span class="cost-hint">（消耗 8 积分/张）</span>
            </button>
        </div>

        <!-- 结果展示区 -->
        <div class="result-section" id="result-section" style="display: none;">
            <div class="result-header">
                <h3 class="result-title">生成结果</h3>
            </div>
            <div class="result-grid" id="result-grid">
            </div>
        </div>
    </main>

    <!-- 右侧面板 -->
    <aside class="painting-rightbar">
        <!-- 提示词模板 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                    <path d="M2 17l10 5 10-5"/>
                    <path d="M2 12l10 5 10-5"/>
                </svg>
                风格模板
            </h4>
            <div class="template-list">
                <div class="template-item" data-template="anime">
                    <span class="template-icon">🎨</span>
                    <span class="template-name">转动漫</span>
                </div>
                <div class="template-item" data-template="oil">
                    <span class="template-icon">🖼️</span>
                    <span class="template-name">转油画</span>
                </div>
                <div class="template-item" data-template="3d">
                    <span class="template-icon">🎭</span>
                    <span class="template-name">转3D</span>
                </div>
                <div class="template-item" data-template="pixel">
                    <span class="template-icon">👾</span>
                    <span class="template-name">转像素</span>
                </div>
            </div>
        </div>

        <!-- 生成历史 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                最近生成
            </h4>
            <div class="history-list" id="history-list">
                <div class="history-empty">暂无记录</div>
            </div>
        </div>
    </aside>
</div>

<!-- 生成中弹窗 -->
<div class="generating-modal" id="generating-modal" style="display: none;">
    <div class="generating-content">
        <div class="generating-spinner"></div>
        <p class="generating-text">正在生成中...</p>
        <p class="generating-subtext">预计需要 10-30 秒</p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const uploadArea = document.getElementById('upload-area');
    const imageUpload = document.getElementById('image-upload');
    const previewContainer = document.getElementById('preview-container');
    const imagePreview = document.getElementById('image-preview');
    const btnRemoveImage = document.getElementById('btn-remove-image');
    const btnGenerate = document.getElementById('btn-generate');
    const denoiseRange = document.getElementById('denoise-range');
    const denoiseValue = document.getElementById('denoise-value');

    // 上传区域点击
    uploadArea.addEventListener('click', () => imageUpload.click());

    // 文件选择
    imageUpload.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) handleFile(file);
    });

    // 拖拽上传
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.style.borderColor = 'var(--primary-400)';
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.style.borderColor = 'var(--border-subtle)';
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.style.borderColor = 'var(--border-subtle)';
        const file = e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) {
            handleFile(file);
        }
    });

    function handleFile(file) {
        if (file.size > 10 * 1024 * 1024) {
            alert('图片大小不能超过10MB');
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            imagePreview.src = e.target.result;
            previewContainer.style.display = 'block';
            uploadArea.style.display = 'none';
            btnGenerate.disabled = false;
        };
        reader.readAsDataURL(file);
    }

    // 移除图片
    btnRemoveImage.addEventListener('click', function() {
        imagePreview.src = '';
        previewContainer.style.display = 'none';
        uploadArea.style.display = 'block';
        imageUpload.value = '';
        btnGenerate.disabled = true;
    });

    // 重绘幅度滑块
    denoiseRange.addEventListener('input', function() {
        denoiseValue.textContent = (this.value / 100).toFixed(2);
    });

    // 生成按钮
    btnGenerate.addEventListener('click', function() {
        const prompt = document.getElementById('prompt-input').value.trim();
        if (!prompt) {
            alert('请输入画面描述');
            return;
        }

        document.getElementById('generating-modal').style.display = 'flex';

        // TODO: 调用API
        setTimeout(() => {
            document.getElementById('generating-modal').style.display = 'none';
            document.getElementById('result-section').style.display = 'block';
            
            const resultGrid = document.getElementById('result-grid');
            resultGrid.innerHTML = `
                <div class="result-item">
                    <div class="result-image-wrapper">
                        <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                            🎨
                        </div>
                        <div class="result-overlay">
                            <button class="btn btn-primary btn-sm">查看</button>
                            <button class="btn btn-secondary btn-sm">下载</button>
                        </div>
                    </div>
                </div>
            `;
        }, 2000);
    });
});
</script>
