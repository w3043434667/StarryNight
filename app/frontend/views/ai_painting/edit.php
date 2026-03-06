<?php
/**
 * AI绘画 - 图像编辑页面
 */
?>
<!-- AI绘画 - 图像编辑界面 -->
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
            <a href="/painting/img2img" class="painting-nav-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <path d="M3 9h18"/>
                    <path d="M9 21V9"/>
                </svg>
                <span>图生图</span>
            </a>
            <a href="/painting/edit" class="painting-nav-item active">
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
            <label class="prompt-label">上传需要编辑的图片</label>
            <div id="upload-area" style="border: 2px dashed var(--border-subtle); border-radius: var(--radius-lg); padding: var(--space-8); text-align: center; cursor: pointer; transition: all var(--duration-fast);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin-bottom: var(--space-3);">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <p style="color: var(--text-muted); margin-bottom: var(--space-2);">点击或拖拽上传图片</p>
                <p style="color: var(--text-muted); font-size: var(--text-xs);">支持 JPG、PNG 格式</p>
                <input type="file" id="image-upload" accept="image/*" style="display: none;">
            </div>
            <div id="editor-container" style="display: none; margin-top: var(--space-4);">
                <div style="position: relative; display: inline-block; max-width: 100%;">
                    <img id="image-preview" style="max-width: 100%; max-height: 400px; border-radius: var(--radius-lg);" alt="编辑图片">
                    <canvas id="edit-canvas" style="position: absolute; top: 0; left: 0; cursor: crosshair; border-radius: var(--radius-lg);"></canvas>
                </div>
                <div style="margin-top: var(--space-3); display: flex; gap: var(--space-2);">
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-clear-mask">
                        清除选区
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-remove-image">
                        重新上传
                    </button>
                </div>
                <p style="font-size: var(--text-xs); color: var(--text-muted); margin-top: var(--space-2);">
                    在图片上涂抹选择需要编辑的区域
                </p>
            </div>
        </div>

        <!-- 编辑模式选择 -->
        <div class="params-section" id="edit-modes" style="display: none;">
            <label class="prompt-label">编辑模式</label>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--space-3); margin-bottom: var(--space-4);">
                <div class="edit-mode-item active" data-mode="inpaint" style="padding: var(--space-3); border: 2px solid var(--primary-400); border-radius: var(--radius-lg); cursor: pointer; text-align: center; transition: all var(--duration-fast);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin: 0 auto var(--space-2);">
                        <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                        <path d="M2 17l10 5 10-5"/>
                        <path d="M2 12l10 5 10-5"/>
                    </svg>
                    <div style="font-weight: 500; font-size: var(--text-sm);">局部重绘</div>
                    <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: var(--space-1);">涂抹选区重新生成</div>
                </div>
                <div class="edit-mode-item" data-mode="outpaint" style="padding: var(--space-3); border: 2px solid var(--border-subtle); border-radius: var(--radius-lg); cursor: pointer; text-align: center; transition: all var(--duration-fast);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin: 0 auto var(--space-2);">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <path d="M3 9h18"/>
                        <path d="M9 21V9"/>
                    </svg>
                    <div style="font-weight: 500; font-size: var(--text-sm);">智能扩图</div>
                    <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: var(--space-1);">扩展画面边界</div>
                </div>
                <div class="edit-mode-item" data-mode="upscale" style="padding: var(--space-3); border: 2px solid var(--border-subtle); border-radius: var(--radius-lg); cursor: pointer; text-align: center; transition: all var(--duration-fast);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin: 0 auto var(--space-2);">
                        <polyline points="15 3 21 3 21 9"/>
                        <polyline points="9 21 3 21 3 15"/>
                        <line x1="21" y1="3" x2="14" y2="10"/>
                        <line x1="3" y1="21" x2="10" y2="14"/>
                    </svg>
                    <div style="font-weight: 500; font-size: var(--text-sm);">高清放大</div>
                    <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: var(--space-1);">2倍/4倍超分辨率</div>
                </div>
            </div>
        </div>

        <!-- 提示词输入区 -->
        <div class="prompt-section" id="prompt-section" style="display: none;">
            <div class="prompt-input-wrapper">
                <label class="prompt-label">编辑描述</label>
                <textarea 
                    id="prompt-input" 
                    class="prompt-textarea" 
                    placeholder="描述您想要的效果，例如：将选区内的猫咪换成狗狗，保持风格一致..."
                    rows="3"
                ></textarea>
            </div>
        </div>

        <!-- 参数设置区 -->
        <div class="params-section" id="params-section" style="display: none;">
            <div class="params-grid">
                <div class="param-item">
                    <label class="param-label">重绘幅度</label>
                    <div class="param-range-wrapper">
                        <input type="range" id="strength-range" class="param-range" min="0" max="100" value="75">
                        <span class="range-value" id="strength-value">0.75</span>
                    </div>
                </div>

                <div class="param-item">
                    <label class="param-label">生成数量</label>
                    <select id="num-images" class="param-select">
                        <option value="1">1 张</option>
                        <option value="2">2 张</option>
                        <option value="4">4 张</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- 生成按钮 -->
        <div class="generate-section" id="generate-section" style="display: none;">
            <button type="button" class="btn btn-primary btn-lg btn-generate" id="btn-generate">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                应用编辑
                <span class="cost-hint">（消耗 6 积分/张）</span>
            </button>
        </div>

        <!-- 结果展示区 -->
        <div class="result-section" id="result-section" style="display: none;">
            <div class="result-header">
                <h3 class="result-title">编辑结果</h3>
            </div>
            <div class="result-grid" id="result-grid">
            </div>
        </div>
    </main>

    <!-- 右侧面板 -->
    <aside class="painting-rightbar">
        <!-- 编辑工具 -->
        <div class="sidebar-card" id="tools-card" style="display: none;">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 19l7-7 3 3-7 7-3-3z"/>
                    <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/>
                    <path d="M2 2l7.586 7.586"/>
                    <circle cx="11" cy="11" r="2"/>
                </svg>
                画笔设置
            </h4>
            <div style="display: flex; flex-direction: column; gap: var(--space-3);">
                <div>
                    <label style="font-size: var(--text-xs); color: var(--text-secondary); display: block; margin-bottom: var(--space-1);">画笔大小</label>
                    <div class="param-range-wrapper">
                        <input type="range" id="brush-size" class="param-range" min="5" max="100" value="20">
                        <span class="range-value" id="brush-value">20</span>
                    </div>
                </div>
                <div>
                    <label style="font-size: var(--text-xs); color: var(--text-secondary); display: block; margin-bottom: var(--space-1);">画笔透明度</label>
                    <div class="param-range-wrapper">
                        <input type="range" id="brush-opacity" class="param-range" min="10" max="100" value="50">
                        <span class="range-value" id="opacity-value">50%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 编辑提示 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                使用提示
            </h4>
            <ul style="font-size: var(--text-sm); color: var(--text-secondary); padding-left: var(--space-4); line-height: 1.8;">
                <li>涂抹想要修改的区域</li>
                <li>精确选区可获得更好效果</li>
                <li>描述要替换的内容而非不要的内容</li>
                <li>重绘幅度建议0.6-0.8</li>
            </ul>
        </div>
    </aside>
</div>

<!-- 生成中弹窗 -->
<div class="generating-modal" id="generating-modal" style="display: none;">
    <div class="generating-content">
        <div class="generating-spinner"></div>
        <p class="generating-text">正在编辑中...</p>
        <p class="generating-subtext">预计需要 10-30 秒</p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const uploadArea = document.getElementById('upload-area');
    const imageUpload = document.getElementById('image-upload');
    const editorContainer = document.getElementById('editor-container');
    const imagePreview = document.getElementById('image-preview');
    const canvas = document.getElementById('edit-canvas');
    const ctx = canvas.getContext('2d');
    const btnClearMask = document.getElementById('btn-clear-mask');
    const btnRemoveImage = document.getElementById('btn-remove-image');
    const btnGenerate = document.getElementById('btn-generate');
    const brushSizeInput = document.getElementById('brush-size');
    const brushOpacityInput = document.getElementById('brush-opacity');
    let isDrawing = false;

    // 上传
    uploadArea.addEventListener('click', () => imageUpload.click());

    imageUpload.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) handleFile(file);
    });

    function handleFile(file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            imagePreview.src = e.target.result;
            imagePreview.onload = function() {
                canvas.width = imagePreview.naturalWidth;
                canvas.height = imagePreview.naturalHeight;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            };
            editorContainer.style.display = 'block';
            uploadArea.style.display = 'none';
            document.getElementById('edit-modes').style.display = 'block';
            document.getElementById('prompt-section').style.display = 'block';
            document.getElementById('params-section').style.display = 'block';
            document.getElementById('generate-section').style.display = 'flex';
            document.getElementById('tools-card').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }

    // 画布绘制
    canvas.addEventListener('mousedown', (e) => {
        isDrawing = true;
        draw(e);
    });

    canvas.addEventListener('mousemove', (e) => {
        if (isDrawing) draw(e);
    });

    canvas.addEventListener('mouseup', () => isDrawing = false);
    canvas.addEventListener('mouseleave', () => isDrawing = false);

    function draw(e) {
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        const x = (e.clientX - rect.left) * scaleX;
        const y = (e.clientY - rect.top) * scaleY;
        const size = parseInt(brushSizeInput.value);
        const opacity = parseInt(brushOpacityInput.value) / 100;

        ctx.globalCompositeOperation = 'source-over';
        ctx.fillStyle = `rgba(255, 255, 255, ${opacity})`;
        ctx.beginPath();
        ctx.arc(x, y, size / 2, 0, Math.PI * 2);
        ctx.fill();
    }

    // 清除选区
    btnClearMask.addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    });

    // 重新上传
    btnRemoveImage.addEventListener('click', () => {
        imagePreview.src = '';
        editorContainer.style.display = 'none';
        uploadArea.style.display = 'block';
        imageUpload.value = '';
        document.getElementById('edit-modes').style.display = 'none';
        document.getElementById('prompt-section').style.display = 'none';
        document.getElementById('params-section').style.display = 'none';
        document.getElementById('generate-section').style.display = 'none';
        document.getElementById('tools-card').style.display = 'none';
    });

    // 画笔设置
    brushSizeInput.addEventListener('input', function() {
        document.getElementById('brush-value').textContent = this.value;
    });

    brushOpacityInput.addEventListener('input', function() {
        document.getElementById('opacity-value').textContent = this.value + '%';
    });

    // 编辑模式切换
    document.querySelectorAll('.edit-mode-item').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.edit-mode-item').forEach(i => {
                i.classList.remove('active');
                i.style.borderColor = 'var(--border-subtle)';
            });
            this.classList.add('active');
            this.style.borderColor = 'var(--primary-400)';
        });
    });

    // 生成按钮
    btnGenerate.addEventListener('click', function() {
        const prompt = document.getElementById('prompt-input').value.trim();
        if (!prompt) {
            alert('请输入编辑描述');
            return;
        }

        document.getElementById('generating-modal').style.display = 'flex';

        setTimeout(() => {
            document.getElementById('generating-modal').style.display = 'none';
            document.getElementById('result-section').style.display = 'block';
            
            const resultGrid = document.getElementById('result-grid');
            resultGrid.innerHTML = `
                <div class="result-item">
                    <div class="result-image-wrapper">
                        <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                            ✨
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
