/**
 * 星夜阁社区 - 发布/编辑帖子页脚本 (优化版)
 * Community Post Create/Edit Page JavaScript
 */

(function() {
    'use strict';

    // 当前标签列表
    let currentTags = [];

    // DOM 元素
    const elements = {
        titleInput: document.getElementById('postTitle'),
        contentInput: document.getElementById('postContent'),
        previewPanel: document.getElementById('previewPanel'),
        tagsContainer: document.getElementById('tagsContainer'),
        tagInput: document.getElementById('tagInput'),
        submitBtn: document.querySelector('.form-actions .btn-primary'),
        charCount: document.getElementById('charCount'),
        autoSaveIndicator: document.getElementById('autoSaveIndicator')
    };

    // 自动保存草稿
    let autoSaveTimer = null;
    const DRAFT_KEY = 'community_draft_' + (window.location.pathname.includes('edit') ? 'edit_' + (new URLSearchParams(window.location.search).get('id') || 'new') : 'new');

    /**
     * 初始化
     */
    function init() {
        initTags();
        initTypeSelector();
        initTagInput();
        initPreview();
        initAutoSave();
        initKeyboardShortcuts();
        initDragDrop();
        loadDraft();

        // 显示字符统计
        updateCharCount();
    }

    /**
     * 初始化标签
     */
    function initTags() {
        if (!elements.tagsContainer) return;

        const existingTags = elements.tagsContainer.dataset.tags;
        if (existingTags) {
            try {
                currentTags = JSON.parse(existingTags);
                renderTags();
            } catch (e) {
                console.error('解析标签失败:', e);
            }
        }
    }

    /**
     * 实时预览
     */
    function initPreview() {
        if (!elements.contentInput || !elements.previewPanel) return;

        elements.contentInput.addEventListener('input', function() {
            updatePreview();
            updateCharCount();
            triggerAutoSave();
        });

        elements.titleInput?.addEventListener('input', function() {
            updatePreview();
            triggerAutoSave();
        });

        // 初始预览
        updatePreview();
    }

    /**
     * 更新预览
     */
    function updatePreview() {
        if (!elements.previewPanel) return;

        const title = elements.titleInput?.value.trim() || '无标题';
        const content = elements.contentInput?.value.trim() || '';

        const previewHtml = `
            <div class="preview-header">
                <h2>${escapeHtml(title)}</h2>
                <span class="preview-badge">实时预览</span>
            </div>
            <div class="preview-content markdown-body">
                ${content ? renderMarkdown(content) : '<p style="color: var(--text-secondary);">开始输入内容以查看预览...</p>'}
            </div>
        `;

        elements.previewPanel.innerHTML = previewHtml;
    }

    /**
     * 简单的 Markdown 渲染
     */
    function renderMarkdown(text) {
        return text
            // 代码块
            .replace(/```(\w+)?\n([\s\S]*?)```/g, '<pre><code class="language-$1">$2</code></pre>')
            // 行内代码
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            // 粗体
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/__(.+?)__/g, '<strong>$1</strong>')
            // 斜体
            .replace(/\*(.+?)\*/g, '<em>$1</em>')
            .replace(/_(.+?)_/g, '<em>$1</em>')
            // 删除线
            .replace(/~~(.+?)~~/g, '<del>$1</del>')
            // 标题
            .replace(/^### (.+)$/gm, '<h3>$1</h3>')
            .replace(/^## (.+)$/gm, '<h2>$1</h2>')
            .replace(/^# (.+)$/gm, '<h1>$1</h1>')
            // 引用
            .replace(/^> (.+)$/gm, '<blockquote>$1</blockquote>')
            // 列表
            .replace(/^- (.+)$/gm, '<li>$1</li>')
            // 链接
            .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank">$1</a>')
            // 换行
            .replace(/\n/g, '<br>');
    }

    /**
     * 更新字符统计
     */
    function updateCharCount() {
        if (!elements.charCount || !elements.contentInput) return;

        const count = elements.contentInput.value.length;
        const minRequired = 10;

        elements.charCount.textContent = `${count} 字符`;
        elements.charCount.style.color = count >= minRequired ? '#5eead4' : (count > 0 ? '#fbbf24' : 'var(--text-secondary)');
    }

    /**
     * 自动保存
     */
    function initAutoSave() {
        // 每30秒自动保存一次
        setInterval(() => {
            saveDraft();
        }, 30000);
    }

    /**
     * 触发自动保存
     */
    function triggerAutoSave() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(() => {
            saveDraft();
        }, 2000);
    }

    /**
     * 保存草稿
     */
    function saveDraft() {
        if (!elements.titleInput || !elements.contentInput) return;

        const draft = {
            title: elements.titleInput.value,
            content: elements.contentInput.value,
            type: document.querySelector('input[name="post_type"]:checked')?.value,
            tags: currentTags,
            savedAt: new Date().toISOString()
        };

        localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));

        // 显示保存指示
        if (elements.autoSaveIndicator) {
            elements.autoSaveIndicator.textContent = '已自动保存';
            elements.autoSaveIndicator.style.opacity = '1';
            setTimeout(() => {
                elements.autoSaveIndicator.style.opacity = '0.5';
            }, 2000);
        }
    }

    /**
     * 加载草稿
     */
    function loadDraft() {
        // 如果是编辑模式，不加载草稿
        if (window.location.pathname.includes('edit')) return;

        const draft = localStorage.getItem(DRAFT_KEY);
        if (!draft) return;

        try {
            const data = JSON.parse(draft);
            const savedTime = new Date(data.savedAt);
            const now = new Date();
            const hoursDiff = (now - savedTime) / (1000 * 60 * 60);

            // 只加载24小时内的草稿
            if (hoursDiff < 24 && (!elements.titleInput?.value && !elements.contentInput?.value)) {
                if (confirm(`检测到未保存的草稿（${savedTime.toLocaleString()}），是否恢复？`)) {
                    if (elements.titleInput) elements.titleInput.value = data.title || '';
                    if (elements.contentInput) elements.contentInput.value = data.content || '';

                    // 恢复类型
                    if (data.type) {
                        const typeRadio = document.querySelector(`input[name="post_type"][value="${data.type}"]`);
                        if (typeRadio) {
                            typeRadio.checked = true;
                            document.querySelectorAll('.type-option').forEach(opt => opt.classList.remove('active'));
                            typeRadio.closest('.type-option').classList.add('active');
                        }
                    }

                    // 恢复标签
                    if (data.tags && data.tags.length > 0) {
                        currentTags = data.tags;
                        renderTags();
                    }

                    updatePreview();
                    updateCharCount();
                } else {
                    // 用户选择不恢复，清除草稿
                    clearDraft();
                }
            } else {
                clearDraft();
            }
        } catch (e) {
            console.error('加载草稿失败:', e);
        }
    }

    /**
     * 清除草稿
     */
    function clearDraft() {
        localStorage.removeItem(DRAFT_KEY);
    }

    /**
     * 拖放上传图片
     */
    function initDragDrop() {
        if (!elements.contentInput) return;

        const editor = elements.contentInput.closest('.editor-container');
        if (!editor) return;

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            editor.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            editor.addEventListener(eventName, () => {
                editor.classList.add('drag-active');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            editor.addEventListener(eventName, () => {
                editor.classList.remove('drag-active');
            }, false);
        });

        editor.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                uploadImage(files[0]);
            }
        }
    }

    /**
     * 上传图片
     */
    function uploadImage(file) {
        if (!file.type.startsWith('image/')) {
            showToast('请上传图片文件', 'warning');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            showToast('图片大小不能超过 5MB', 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('image', file);

        showToast('正在上传图片...', 'info');

        fetch('/api/community/upload-image', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // 在光标位置插入图片链接
                const url = data.data.url;
                const markdown = `\n![${data.data.name || '图片'}](${url})\n`;
                insertAtCursor(markdown);
                updatePreview();
                showToast('图片上传成功 ✓', 'success');
            } else {
                showToast(data.message || '上传失败', 'error');
            }
        })
        .catch(() => showToast('上传失败', 'error'));
    }

    /**
     * 在光标位置插入文本
     */
    function insertAtCursor(text) {
        if (!elements.contentInput) return;

        const start = elements.contentInput.selectionStart;
        const end = elements.contentInput.selectionEnd;
        const value = elements.contentInput.value;

        elements.contentInput.value = value.substring(0, start) + text + value.substring(end);
        elements.contentInput.selectionStart = elements.contentInput.selectionEnd = start + text.length;
        elements.contentInput.focus();
    }

    /**
     * 键盘快捷键
     */
    function initKeyboardShortcuts() {
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + S 保存草稿
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveDraft();
                showToast('草稿已保存', 'success');
            }

            // Ctrl/Cmd + Enter 提交
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                submitPost();
            }

            // Esc 退出全屏预览（如果有）
            if (e.key === 'Escape') {
                document.querySelector('.preview-fullscreen')?.classList.remove('preview-fullscreen');
            }
        });
    }

    /**
     * 插入 Markdown
     */
    window.insertMarkdown = function(before, after) {
        const textarea = document.getElementById('postContent');
        if (!textarea) return;

        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;
        const selected = text.substring(start, end);

        textarea.value = text.substring(0, start) + before + selected + after + text.substring(end);

        const newCursor = start + before.length + selected.length + after.length;
        textarea.selectionStart = newCursor;
        textarea.selectionEnd = newCursor;
        textarea.focus();
    };

    /**
     * 插入链接
     */
    window.insertLink = function() {
        const url = prompt('请输入链接地址:', 'https://');
        if (url) {
            const textarea = document.getElementById('postContent');
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const text = textarea.value;
            const selected = text.substring(start, end) || '链接文字';

            const linkText = '[' + selected + '](' + url + ')';
            textarea.value = text.substring(0, start) + linkText + text.substring(end);
            textarea.focus();
        }
    };

    /**
     * 插入@提及
     */
    window.insertMention = function() {
        const textarea = document.getElementById('postContent');
        const cursorPos = textarea.selectionStart;
        const textBefore = textarea.value.substring(0, cursorPos);
        const textAfter = textarea.value.substring(cursorPos);

        const username = prompt('请输入要@的用户名:');
        if (username) {
            textarea.value = textBefore + '@' + username + ' ' + textAfter;
            const newPos = cursorPos + username.length + 2;
            textarea.selectionStart = newPos;
            textarea.selectionEnd = newPos;
        }
        textarea.focus();
    };

    /**
     * 添加标签
     */
    window.addTag = function(tag) {
        if (currentTags.includes(tag)) {
            showToast('标签已存在');
            return;
        }
        if (currentTags.length >= 5) {
            showToast('最多添加5个标签');
            return;
        }

        currentTags.push(tag);
        renderTags();
    };

    /**
     * 移除标签
     */
    window.removeTag = function(btn) {
        const chip = btn.parentElement;
        const tagText = chip.textContent.replace('×', '').trim();
        currentTags = currentTags.filter(t => t !== tagText);
        renderTags();
    };

    /**
     * 渲染标签
     */
    function renderTags() {
        const container = document.getElementById('tagsContainer');
        const input = container.querySelector('.tag-input');

        // 移除现有标签（保留输入框）
        container.querySelectorAll('.tag-chip').forEach(chip => chip.remove());

        // 添加标签
        currentTags.forEach(tag => {
            const chip = document.createElement('span');
            chip.className = 'tag-chip';
            chip.innerHTML = tag + '<button type="button" onclick="removeTag(this)">×</button>';
            container.insertBefore(chip, input);
        });
    }

    /**
     * 提交帖子
     */
    window.submitPost = function() {
        const title = document.getElementById('postTitle').value.trim();
        const content = document.getElementById('postContent').value.trim();
        const type = document.querySelector('input[name="post_type"]:checked')?.value;
        const postId = document.querySelector('.page-community-create')?.dataset?.postId;

        // 验证
        if (!title || title.length < 5) {
            showToast('标题至少需要5个字符');
            document.getElementById('postTitle').focus();
            return;
        }

        if (!content || content.length < 10) {
            showToast('内容至少需要10个字符');
            document.getElementById('postContent').focus();
            return;
        }

        // 构建数据
        const formData = new FormData();
        if (postId) formData.append('id', postId);
        formData.append('title', title);
        formData.append('content', content);
        formData.append('type', type);
        formData.append('tags', JSON.stringify(currentTags));

        // 发送请求
        const url = postId ? '/community/update' : '/community/store';

        fetch(url, {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(postId ? '保存成功' : '发布成功');
                setTimeout(() => {
                    location.href = '/community/detail/' + data.data.id;
                }, 500);
            } else {
                showToast(data.message || '操作失败');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('操作失败，请稍后重试');
        });
    };

    /**
     * 删除帖子
     */
    window.deletePost = function(postId) {
        if (!confirm('确定要删除这个帖子吗？此操作不可恢复。')) {
            return;
        }

        fetch('/community/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + postId
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('已删除');
                setTimeout(() => {
                    location.href = '/community';
                }, 500);
            } else {
                showToast(data.message || '删除失败');
            }
        })
        .catch(err => showToast('删除失败'));
    };

    /**
     * 显示提示
     */
    function showToast(message, type = 'success') {
        const existing = document.querySelector('.toast-notification');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.textContent = message;

        const colors = {
            success: '#5eead4',
            error: '#f87171',
            warning: '#fbbf24',
            info: '#60a5fa'
        };

        toast.style.cssText = `
            position: fixed;
            top: 100px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(15, 23, 42, 0.95);
            color: ${colors[type] || colors.success};
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 0.9rem;
            z-index: 1000;
            animation: fadeIn 0.3s;
            border: 1px solid ${colors[type] || colors.success}33;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }

    /**
     * 工具函数：HTML 转义
     */
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * 初始化
     */
    function init() {
        initTags();
        initTypeSelector();
        initTagInput();
        initPreview();
        initAutoSave();
        initKeyboardShortcuts();
        initDragDrop();
        loadDraft();
        updateCharCount();
    }

    // DOM加载完成后初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
