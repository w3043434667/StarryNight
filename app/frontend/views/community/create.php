<?php
/** @var int $user_id */
/** @var array $user */
/** @var array $post */
/** @var array $popularTags */
$isEdit = !empty($post);

// 注册CSS到布局
$GLOBALS['page_css'][] = '/web/default/assets/css/pages/community/create.css';
?>
<div class="page-creation-center page-community-create">
    <!-- 顶部区域 -->
    <div class="page-header">
        <div class="container center-header-row">
            <div class="header-nav">
                <a href="<?= $isEdit ? '/community/detail/' . $post['id'] : '/community' ?>" class="back-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    <?= $isEdit ? '返回帖子' : '返回社区' ?>
                </a>
            </div>
            <div class="header-title">
                <h1><?= $isEdit ? '编辑帖子' : '发布帖子' ?></h1>
            </div>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="submitPost()">
                    <?= $isEdit ? '保存修改' : '发布帖子' ?>
                </button>
            </div>
        </div>
    </div>

    <div class="create-hero-shell">
        <div class="container create-hero-card">
            <div class="create-hero-copy">
                <span class="create-hero-badge"><?= $isEdit ? '编辑模式' : '创作发布' ?></span>
                <h2><?= $isEdit ? '完善内容，让你的帖子更有价值' : '发布你的灵感、问题与作品' ?></h2>
                <p>支持 Markdown、标签组织与好友提及。结构清晰的内容更容易被社区发现并参与讨论。</p>
            </div>
            <div class="create-hero-stats">
                <div class="create-stat-item">
                    <strong>1</strong>
                    <span>选择帖子类型</span>
                </div>
                <div class="create-stat-item">
                    <strong>2</strong>
                    <span>写清上下文与目标</span>
                </div>
                <div class="create-stat-item">
                    <strong>3</strong>
                    <span>添加标签精准分发</span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="create-form-container">
            <!-- 主编辑区域 -->
            <div class="main-editor">
                <!-- 帖子类型选择 -->
                <div class="form-section">
                    <label class="form-label">帖子类型</label>
                    <div class="type-selector">
                        <label class="type-option <?= (!$isEdit || $post['type'] === 'discussion') ? 'active' : '' ?>">
                            <input type="radio" name="post_type" value="discussion" <?= (!$isEdit || $post['type'] === 'discussion') ? 'checked' : '' ?>>
                            <span class="type-icon">💬</span>
                            <span class="type-name">讨论</span>
                        </label>
                        <label class="type-option <?= ($isEdit && $post['type'] === 'question') ? 'active' : '' ?>">
                            <input type="radio" name="post_type" value="question" <?= ($isEdit && $post['type'] === 'question') ? 'checked' : '' ?>>
                            <span class="type-icon">❓</span>
                            <span class="type-name">问答</span>
                        </label>
                        <label class="type-option <?= ($isEdit && $post['type'] === 'tutorial') ? 'active' : '' ?>">
                            <input type="radio" name="post_type" value="tutorial" <?= ($isEdit && $post['type'] === 'tutorial') ? 'checked' : '' ?>>
                            <span class="type-icon">📚</span>
                            <span class="type-name">教程</span>
                        </label>
                        <label class="type-option <?= ($isEdit && $post['type'] === 'showcase') ? 'active' : '' ?>">
                            <input type="radio" name="post_type" value="showcase" <?= ($isEdit && $post['type'] === 'showcase') ? 'checked' : '' ?>>
                            <span class="type-icon">🎨</span>
                            <span class="type-name">展示</span>
                        </label>
                    </div>
                </div>

                <!-- 标题输入 -->
                <div class="form-section">
                    <label class="form-label">标题 <span class="required">*</span></label>
                    <input type="text" id="postTitle" class="form-input" placeholder="请输入标题（至少5个字符）"
                           value="<?= $isEdit ? htmlspecialchars($post['title']) : '' ?>">
                    <span class="input-hint">好的标题能让更多人看到你的帖子</span>
                </div>

                <!-- 内容编辑器 -->
                <div class="form-section">
                    <label class="form-label">内容 <span class="required">*</span></label>
                    <div class="editor-container">
                        <div class="editor-toolbar">
                            <div class="toolbar-group">
                                <button type="button" class="toolbar-btn" onclick="insertMarkdown('**', '**')" title="粗体">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M6 4h8a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"></path>
                                        <path d="M6 12h9a4 4 0 0 1 4 4 4 4 0 0 1-4 4H6z"></path>
                                    </svg>
                                </button>
                                <button type="button" class="toolbar-btn" onclick="insertMarkdown('*', '*')" title="斜体">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="19" y1="4" x2="10" y2="4"></line>
                                        <line x1="14" y1="20" x2="5" y2="20"></line>
                                        <line x1="15" y1="4" x2="9" y2="20"></line>
                                    </svg>
                                </button>
                                <button type="button" class="toolbar-btn" onclick="insertMarkdown('~~', '~~')" title="删除线">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M17.3 19c-1.4 1.4-3.4 2-5.3 2s-3.9-.6-5.3-2"></path>
                                        <path d="M6.7 5C8.1 3.6 10.1 3 12 3s3.9.6 5.3 2"></path>
                                        <line x1="4" y1="12" x2="20" y2="12"></line>
                                    </svg>
                                </button>
                            </div>
                            <div class="toolbar-divider"></div>
                            <div class="toolbar-group">
                                <button type="button" class="toolbar-btn" onclick="insertMarkdown('### ', '')" title="标题">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M4 12h8M4 18V6M12 18V6M17 12h3m0 0v6m0-6l-4-4"></path>
                                    </svg>
                                </button>
                                <button type="button" class="toolbar-btn" onclick="insertMarkdown('- ', '')" title="列表">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="8" y1="6" x2="21" y2="6"></line>
                                        <line x1="8" y1="12" x2="21" y2="12"></line>
                                        <line x1="8" y1="18" x2="21" y2="18"></line>
                                        <line x1="3" y1="6" x2="3.01" y2="6"></line>
                                        <line x1="3" y1="12" x2="3.01" y2="12"></line>
                                        <line x1="3" y1="18" x2="3.01" y2="18"></line>
                                    </svg>
                                </button>
                                <button type="button" class="toolbar-btn" onclick="insertMarkdown('> ', '')" title="引用">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"></path>
                                        <path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"></path>
                                    </svg>
                                </button>
                            </div>
                            <div class="toolbar-divider"></div>
                            <div class="toolbar-group">
                                <button type="button" class="toolbar-btn" onclick="insertMarkdown('```\n', '\n```')" title="代码块">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="16 18 22 12 16 6"></polyline>
                                        <polyline points="8 6 2 12 8 18"></polyline>
                                    </svg>
                                </button>
                                <button type="button" class="toolbar-btn" onclick="insertLink()" title="链接">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                                    </svg>
                                </button>
                                <button type="button" class="toolbar-btn" onclick="insertMention()" title="@提及">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="4"></circle>
                                        <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <textarea id="postContent" class="editor-textarea" placeholder="请输入内容（至少10个字符），支持 Markdown 格式..." rows="15"><?= $isEdit ? htmlspecialchars($post['content']) : '' ?></textarea>
                    </div>
                    <span class="input-hint">支持 Markdown 格式，可以插入代码块、链接等</span>
                </div>
            </div>

            <!-- 侧边设置 -->
            <div class="sidebar-settings">
                <!-- 标签选择 -->
                <div class="dashboard-card-v2 settings-card">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-essence">🏷️</span>
                        <h3>添加标签</h3>
                    </div>
                    <div class="settings-body">
                        <div class="tags-input-container" id="tagsContainer">
                            <?php if ($isEdit && !empty($post['tags']) && is_array($post['tags'])): ?>
                                <?php foreach ($post['tags'] as $tag): ?>
                                <span class="tag-chip">
                                    <?= htmlspecialchars($tag) ?>
                                    <button type="button" onclick="removeTag(this)">×</button>
                                </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <input type="text" id="tagInput" class="tag-input" placeholder="添加标签..." maxlength="20">
                        </div>
                        <div class="popular-tags-section">
                            <span class="section-label">热门标签：</span>
                            <div class="popular-tags-list">
                                <?php foreach (array_slice($popularTags, 0, 10) as $tag): ?>
                                <button type="button" class="popular-tag" onclick="addTag('<?= htmlspecialchars($tag['tag']) ?>')">
                                    <?= htmlspecialchars($tag['tag']) ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 发布设置 -->
                <div class="dashboard-card-v2 settings-card">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-system">⚙️</span>
                        <h3>发布设置</h3>
                    </div>
                    <div class="settings-body">
                        <div class="setting-item">
                            <label class="setting-checkbox">
                                <input type="checkbox" id="notifyFriends" checked>
                                <span class="checkbox-text">通知好友</span>
                            </label>
                        </div>
                        <div class="setting-hint">
                            发布后会通知你的好友查看
                        </div>
                    </div>
                </div>

                <!-- 帮助提示 -->
                <div class="dashboard-card-v2 settings-card help-card">
                    <div class="card-header">
                        <span class="card-icon-v2 bg-tutorial">💡</span>
                        <h3>发帖提示</h3>
                    </div>
                    <div class="settings-body">
                        <ul class="help-list">
                            <li>标题简洁明了，准确描述问题</li>
                            <li>内容详细，提供必要信息</li>
                            <li>使用 Markdown 格式化内容</li>
                            <li>@提及好友邀请他们参与</li>
                            <li>添加合适标签便于搜索</li>
                        </ul>
                    </div>
                </div>

                <!-- 底部按钮 -->
                <div class="form-actions">
                    <button class="btn btn-primary btn-block" onclick="submitPost()">
                        <?= $isEdit ? '保存修改' : '发布帖子' ?>
                    </button>
                    <?php if ($isEdit): ?>
                    <button class="btn btn-secondary btn-block" onclick="deletePost(<?= $post['id'] ?>)">
                        删除帖子
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
// 当前标签列表
let currentTags = <?= $isEdit && !empty($post['tags']) ? json_encode($post['tags']) : '[]' ?>;

// 插入 Markdown
function insertMarkdown(before, after) {
    const textarea = document.getElementById('postContent');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    const selected = text.substring(start, end);

    textarea.value = text.substring(0, start) + before + selected + after + text.substring(end);

    const newCursor = start + before.length + selected.length + after.length;
    textarea.selectionStart = newCursor;
    textarea.selectionEnd = newCursor;
    textarea.focus();
}

// 插入链接
function insertLink() {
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
}

// 插入@提及
function insertMention() {
    const textarea = document.getElementById('postContent');
    const cursorPos = textarea.selectionStart;
    const textBefore = textarea.value.substring(0, cursorPos);
    const textAfter = textarea.value.substring(cursorPos);

    // 显示好友选择器（简化版）
    const username = prompt('请输入要@的用户名:');
    if (username) {
        textarea.value = textBefore + '@' + username + ' ' + textAfter;
        const newPos = cursorPos + username.length + 2;
        textarea.selectionStart = newPos;
        textarea.selectionEnd = newPos;
    }
    textarea.focus();
}

// 添加标签
function addTag(tag) {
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
}

// 移除标签
function removeTag(btn) {
    const chip = btn.parentElement;
    const tagText = chip.textContent.replace('×', '').trim();
    currentTags = currentTags.filter(t => t !== tagText);
    renderTags();
}

// 渲染标签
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

// 标签输入监听
document.getElementById('tagInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        const tag = this.value.trim();
        if (tag) {
            addTag(tag);
            this.value = '';
        }
    }
    if (e.key === 'Backspace' && !this.value && currentTags.length > 0) {
        currentTags.pop();
        renderTags();
    }
});

// 提交帖子
function submitPost() {
    const title = document.getElementById('postTitle').value.trim();
    const content = document.getElementById('postContent').value.trim();
    const type = document.querySelector('input[name="post_type"]:checked').value;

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
    <?php if ($isEdit): ?>
    formData.append('id', <?= $post['id'] ?>);
    <?php endif; ?>
    formData.append('title', title);
    formData.append('content', content);
    formData.append('type', type);
    formData.append('tags', JSON.stringify(currentTags));

    // 发送请求
    const url = <?= $isEdit ? '"/community/update"' : '"/community/store"' ?>;

    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(<?= $isEdit ? "'保存成功'" : "'发布成功'" ?>);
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
}

// 删除帖子
function deletePost(postId) {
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
}

// 显示提示
function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        top: 100px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(15, 23, 42, 0.95);
        color: #5eead4;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 0.9rem;
        z-index: 1000;
        animation: fadeIn 0.3s;
        border: 1px solid rgba(94, 234, 212, 0.3);
    `;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 2000);
}

// 类型选择监听
document.querySelectorAll('input[name="post_type"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.type-option').forEach(opt => opt.classList.remove('active'));
        this.closest('.type-option').classList.add('active');
    });
});
</script>
