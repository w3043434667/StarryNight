<?php
/**
 * AI绘画 - 作品库页面
 */
?>
<!-- AI绘画 - 作品库界面 -->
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
            <a href="/painting/edit" class="painting-nav-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                <span>图像编辑</span>
            </a>
            <a href="/painting/gallery" class="painting-nav-item active">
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

    <!-- 中央内容区 -->
    <main class="painting-main">
        <!-- 页面标题 -->
        <div style="margin-bottom: var(--space-6);">
            <h2 style="font-size: var(--text-2xl); font-weight: 600; color: var(--text-base); margin-bottom: var(--space-2);">我的作品库</h2>
            <p style="color: var(--text-muted);">管理和查看您所有的AI绘画作品</p>
        </div>

        <!-- 筛选栏 -->
        <div style="display: flex; gap: var(--space-3); margin-bottom: var(--space-6); flex-wrap: wrap; align-items: center;">
            <div style="display: flex; gap: var(--space-2);">
                <button class="btn btn-primary btn-sm filter-btn active" data-filter="all">全部</button>
                <button class="btn btn-secondary btn-sm filter-btn" data-filter="text2img">文生图</button>
                <button class="btn btn-secondary btn-sm filter-btn" data-filter="img2img">图生图</button>
                <button class="btn btn-secondary btn-sm filter-btn" data-filter="edit">图像编辑</button>
            </div>
            <div style="margin-left: auto; display: flex; gap: var(--space-2); align-items: center;">
                <select id="sort-select" class="param-select" style="width: auto;">
                    <option value="newest">最新优先</option>
                    <option value="oldest">最早优先</option>
                </select>
                <div class="prompt-actions">
                    <button class="btn btn-secondary btn-sm" id="btn-batch-select">
                        批量选择
                    </button>
                </div>
            </div>
        </div>

        <!-- 作品网格 -->
        <div class="gallery-grid" id="gallery-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: var(--space-4);">
            <!-- 示例作品 -->
            <div class="gallery-item" data-type="text2img" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-xl); overflow: hidden; transition: transform var(--duration-fast) var(--ease-out);">
                <div style="position: relative; aspect-ratio: 1;">
                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                        🎨
                    </div>
                    <div class="gallery-overlay" style="position: absolute; inset: 0; background: rgba(0,0,0,0.6); opacity: 0; transition: opacity var(--duration-fast); display: flex; flex-direction: column; justify-content: flex-end; padding: var(--space-4);">
                        <div style="display: flex; gap: var(--space-2); margin-top: var(--space-2);">
                            <button class="btn btn-primary btn-sm" style="flex: 1;">查看</button>
                            <button class="btn btn-secondary btn-sm" style="flex: 1;">下载</button>
                        </div>
                    </div>
                    <input type="checkbox" class="gallery-checkbox" style="position: absolute; top: var(--space-2); left: var(--space-2); width: 20px; height: 20px; accent-color: var(--primary-400); display: none;">
                </div>
                <div style="padding: var(--space-3);">
                    <div style="font-weight: 500; color: var(--text-base); margin-bottom: var(--space-1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">梦幻星空下的城堡</div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: var(--text-xs); color: var(--text-muted);">
                        <span>文生图</span>
                        <span>2026-03-06</span>
                    </div>
                </div>
            </div>

            <div class="gallery-item" data-type="img2img" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-xl); overflow: hidden; transition: transform var(--duration-fast) var(--ease-out);">
                <div style="position: relative; aspect-ratio: 1;">
                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                        🖼️
                    </div>
                    <div class="gallery-overlay" style="position: absolute; inset: 0; background: rgba(0,0,0,0.6); opacity: 0; transition: opacity var(--duration-fast); display: flex; flex-direction: column; justify-content: flex-end; padding: var(--space-4);">
                        <div style="display: flex; gap: var(--space-2); margin-top: var(--space-2);">
                            <button class="btn btn-primary btn-sm" style="flex: 1;">查看</button>
                            <button class="btn btn-secondary btn-sm" style="flex: 1;">下载</button>
                        </div>
                    </div>
                    <input type="checkbox" class="gallery-checkbox" style="position: absolute; top: var(--space-2); left: var(--space-2); width: 20px; height: 20px; accent-color: var(--primary-400); display: none;">
                </div>
                <div style="padding: var(--space-3);">
                    <div style="font-weight: 500; color: var(--text-base); margin-bottom: var(--space-1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">动漫风格风景</div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: var(--text-xs); color: var(--text-muted);">
                        <span>图生图</span>
                        <span>2026-03-05</span>
                    </div>
                </div>
            </div>

            <div class="gallery-item" data-type="edit" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-xl); overflow: hidden; transition: transform var(--duration-fast) var(--ease-out);">
                <div style="position: relative; aspect-ratio: 1;">
                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                        ✨
                    </div>
                    <div class="gallery-overlay" style="position: absolute; inset: 0; background: rgba(0,0,0,0.6); opacity: 0; transition: opacity var(--duration-fast); display: flex; flex-direction: column; justify-content: flex-end; padding: var(--space-4);">
                        <div style="display: flex; gap: var(--space-2); margin-top: var(--space-2);">
                            <button class="btn btn-primary btn-sm" style="flex: 1;">查看</button>
                            <button class="btn btn-secondary btn-sm" style="flex: 1;">下载</button>
                        </div>
                    </div>
                    <input type="checkbox" class="gallery-checkbox" style="position: absolute; top: var(--space-2); left: var(--space-2); width: 20px; height: 20px; accent-color: var(--primary-400); display: none;">
                </div>
                <div style="padding: var(--space-3);">
                    <div style="font-weight: 500; color: var(--text-base); margin-bottom: var(--space-1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">智能扩图作品</div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: var(--text-xs); color: var(--text-muted);">
                        <span>图像编辑</span>
                        <span>2026-03-04</span>
                    </div>
                </div>
            </div>

            <!-- 空状态 -->
            <div id="empty-state" style="display: none; grid-column: 1 / -1; text-align: center; padding: var(--space-10);">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1" style="margin: 0 auto var(--space-4);">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
                <p style="color: var(--text-muted); font-size: var(--text-lg);">暂无作品</p>
                <p style="color: var(--text-muted); font-size: var(--text-sm); margin-top: var(--space-2);">开始创作您的第一幅AI画作吧</p>
                <a href="/painting" class="btn btn-primary" style="margin-top: var(--space-4);">开始创作</a>
            </div>
        </div>

        <!-- 分页 -->
        <div style="display: flex; justify-content: center; gap: var(--space-2); margin-top: var(--space-6);">
            <button class="btn btn-secondary btn-sm" disabled>上一页</button>
            <button class="btn btn-primary btn-sm">1</button>
            <button class="btn btn-secondary btn-sm">2</button>
            <button class="btn btn-secondary btn-sm">3</button>
            <button class="btn btn-secondary btn-sm">下一页</button>
        </div>
    </main>

    <!-- 右侧面板 -->
    <aside class="painting-rightbar">
        <!-- 统计信息 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="20" x2="18" y2="10"/>
                    <line x1="12" y1="20" x2="12" y2="4"/>
                    <line x1="6" y1="20" x2="6" y2="14"/>
                </svg>
                创作统计
            </h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-3);">
                <div style="text-align: center; padding: var(--space-3); background: var(--bg-subtle); border-radius: var(--radius-lg);">
                    <div style="font-size: var(--text-2xl); font-weight: 700; color: var(--primary-400);">128</div>
                    <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: var(--space-1);">总作品数</div>
                </div>
                <div style="text-align: center; padding: var(--space-3); background: var(--bg-subtle); border-radius: var(--radius-lg);">
                    <div style="font-size: var(--text-2xl); font-weight: 700; color: var(--primary-400);">12</div>
                    <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: var(--space-1);">本周新增</div>
                </div>
            </div>
        </div>

        <!-- 快速操作 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M12 1v6m0 6v6m4.22-10.22l4.24-4.24M6.34 6.34L2.1 2.1m17.8 17.8l-4.24-4.24M6.34 17.66l-4.24 4.24M23 12h-6m-6 0H1m20.24-4.24l-4.24 4.24M6.34 6.34l-4.24-4.24"/>
                </svg>
                快捷操作
            </h4>
            <div style="display: flex; flex-direction: column; gap: var(--space-2);">
                <a href="/painting" class="btn btn-primary btn-sm" style="justify-content: center;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    新建创作
                </a>
                <button class="btn btn-secondary btn-sm" id="btn-export-all" disabled>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    批量导出
                </button>
                <button class="btn btn-secondary btn-sm" id="btn-delete-selected" disabled style="color: var(--danger-500);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    删除选中
                </button>
            </div>
        </div>

        <!-- 存储空间 -->
        <div class="sidebar-card">
            <h4 class="sidebar-card-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                </svg>
                存储空间
            </h4>
            <div style="margin-bottom: var(--space-2);">
                <div style="display: flex; justify-content: space-between; font-size: var(--text-sm); margin-bottom: var(--space-2);">
                    <span style="color: var(--text-secondary);">已使用</span>
                    <span style="color: var(--text-base);">1.2 GB / 5 GB</span>
                </div>
                <div style="height: 8px; background: var(--bg-subtle); border-radius: var(--radius-full); overflow: hidden;">
                    <div style="width: 24%; height: 100%; background: var(--gradient-primary); border-radius: var(--radius-full);"></div>
                </div>
            </div>
            <p style="font-size: var(--text-xs); color: var(--text-muted);">升级会员可获得更多存储空间</p>
        </div>
    </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterBtns = document.querySelectorAll('.filter-btn');
    const galleryItems = document.querySelectorAll('.gallery-item');
    const btnBatchSelect = document.getElementById('btn-batch-select');
    const checkboxes = document.querySelectorAll('.gallery-checkbox');
    const btnDeleteSelected = document.getElementById('btn-delete-selected');
    const btnExportAll = document.getElementById('btn-export-all');
    let isBatchMode = false;

    // 筛选功能
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => {
                b.classList.remove('btn-primary', 'active');
                b.classList.add('btn-secondary');
            });
            this.classList.remove('btn-secondary');
            this.classList.add('btn-primary', 'active');

            const filter = this.dataset.filter;
            let visibleCount = 0;

            galleryItems.forEach(item => {
                if (filter === 'all' || item.dataset.type === filter) {
                    item.style.display = 'block';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            document.getElementById('empty-state').style.display = visibleCount === 0 ? 'block' : 'none';
        });
    });

    // 批量选择模式
    btnBatchSelect.addEventListener('click', function() {
        isBatchMode = !isBatchMode;
        this.textContent = isBatchMode ? '取消选择' : '批量选择';
        
        checkboxes.forEach(cb => {
            cb.style.display = isBatchMode ? 'block' : 'none';
            if (!isBatchMode) cb.checked = false;
        });

        updateBatchButtons();
    });

    // 复选框变化
    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateBatchButtons);
    });

    function updateBatchButtons() {
        const checkedCount = document.querySelectorAll('.gallery-checkbox:checked').length;
        btnDeleteSelected.disabled = checkedCount === 0;
        btnExportAll.disabled = checkedCount === 0;
        btnDeleteSelected.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
            </svg>
            删除选中 (${checkedCount})
        `;
    }

    // 悬停效果
    galleryItems.forEach(item => {
        const overlay = item.querySelector('.gallery-overlay');
        item.addEventListener('mouseenter', () => overlay.style.opacity = '1');
        item.addEventListener('mouseleave', () => overlay.style.opacity = '0');
    });

    // 删除选中
    btnDeleteSelected.addEventListener('click', function() {
        const checked = document.querySelectorAll('.gallery-checkbox:checked');
        if (checked.length === 0) return;
        
        if (confirm(`确定要删除选中的 ${checked.length} 个作品吗？`)) {
            checked.forEach(cb => {
                cb.closest('.gallery-item').remove();
            });
            updateBatchButtons();
            
            // 检查是否为空
            const visibleItems = document.querySelectorAll('.gallery-item:not([style*="display: none"])');
            if (visibleItems.length === 0) {
                document.getElementById('empty-state').style.display = 'block';
            }
        }
    });
});
</script>
