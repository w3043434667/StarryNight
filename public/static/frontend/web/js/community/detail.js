/**
 * 星夜阁社区 - 帖子详情页脚本 (优化版)
 * Community Post Detail Page JavaScript
 */

(function() {
    'use strict';

    // 状态管理
    const state = {
        replyPage: 1,
        isLoadingReplies: false,
        hasMoreReplies: true,
        isLiked: false,
        isFavorited: false
    };

    // DOM 元素缓存
    const elements = {
        replyInput: document.getElementById('replyInput'),
        repliesList: document.getElementById('repliesList'),
        postId: document.querySelector('.post-detail-card')?.dataset?.postId
            || document.querySelector('.page-community-detail')?.dataset?.postId,
        likeBtn: document.querySelector('.like-btn'),
        favoriteBtn: document.querySelector('.favorite-btn')
    };

    /**
     * 初始化
     */
    function init() {
        if (!elements.postId) {
            console.error('无法获取帖子ID');
            return;
        }

        initReplyInput();
        initLikeStatus();
        initFavoriteStatus();
        initInfiniteScroll();
        initKeyboardShortcuts();
        initMarkdownPreview();
    }

    /**
     * 初始化回复输入框
     */
    function initReplyInput() {
        if (!elements.replyInput) return;

        // Ctrl+Enter 提交
        elements.replyInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.ctrlKey) {
                e.preventDefault();
                submitReply();
            }
        });

        // 自动调整高度
        elements.replyInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 200) + 'px';
        });

        // @提及自动补全
        initMentionAutocomplete();
    }

    /**
     * @提及自动补全
     */
    function initMentionAutocomplete() {
        if (!elements.replyInput) return;

        let mentionDropdown = null;

        elements.replyInput.addEventListener('input', function(e) {
            const cursorPos = this.selectionStart;
            const textBeforeCursor = this.value.substring(0, cursorPos);
            const match = textBeforeCursor.match(/@(\w*)$/);

            if (match) {
                const query = match[1];
                fetchMentionUsers(query, cursorPos);
            } else {
                hideMentionDropdown();
            }
        });

        function fetchMentionUsers(query, cursorPos) {
            fetch(`/api/community/mention-users?keyword=${encodeURIComponent(query)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.data.length > 0) {
                        showMentionDropdown(data.data, cursorPos);
                    }
                })
                .catch(() => {});
        }

        function showMentionDropdown(users, cursorPos) {
            hideMentionDropdown();

            mentionDropdown = document.createElement('div');
            mentionDropdown.className = 'mention-dropdown';
            mentionDropdown.style.cssText = `
                position: absolute;
                background: rgba(15, 23, 42, 0.98);
                border: 1px solid rgba(94, 234, 212, 0.3);
                border-radius: 8px;
                padding: 8px 0;
                min-width: 200px;
                max-height: 200px;
                overflow-y: auto;
                z-index: 100;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            `;

            users.forEach((user, index) => {
                const item = document.createElement('div');
                item.className = 'mention-item';
                item.style.cssText = `
                    padding: 8px 12px;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    ${index === 0 ? 'background: rgba(94, 234, 212, 0.1);' : ''}
                `;
                item.innerHTML = `
                    <img src="${user.avatar || '/static/admin/img/default-avatar.png'}" style="width: 24px; height: 24px; border-radius: 50%;">
                    <span>${user.username}</span>
                    ${user.is_friend ? '<span style="color: #5eead4; font-size: 0.75rem;">好友</span>' : ''}
                `;
                item.addEventListener('click', () => {
                    insertMention(user.username, cursorPos);
                    hideMentionDropdown();
                });
                mentionDropdown.appendChild(item);
            });

            const wrapper = elements.replyInput.parentElement;
            wrapper.style.position = 'relative';
            wrapper.appendChild(mentionDropdown);
        }

        function hideMentionDropdown() {
            if (mentionDropdown) {
                mentionDropdown.remove();
                mentionDropdown = null;
            }
        }

        function insertMention(username, cursorPos) {
            const text = elements.replyInput.value;
            const before = text.substring(0, cursorPos).replace(/@\w*$/, '@' + username + ' ');
            const after = text.substring(cursorPos);
            elements.replyInput.value = before + after;
            elements.replyInput.focus();
            elements.replyInput.selectionStart = elements.replyInput.selectionEnd = before.length;
        }

        // 点击其他地方关闭下拉
        document.addEventListener('click', function(e) {
            if (mentionDropdown && !mentionDropdown.contains(e.target) && e.target !== elements.replyInput) {
                hideMentionDropdown();
            }
        });
    }

    /**
     * 初始化点赞状态
     */
    function initLikeStatus() {
        if (!elements.postId) return;

        fetch(`/api/community/posts/${elements.postId}/check-like`)
            .then(r => r.json())
            .then(data => {
                if (data.success && data.liked) {
                    state.isLiked = true;
                    updateLikeButton(true);
                }
            })
            .catch(() => {});
    }

    /**
     * 初始化收藏状态
     */
    function initFavoriteStatus() {
        // 可以添加检查收藏状态的逻辑
    }

    /**
     * 无限滚动加载回复
     */
    function initInfiniteScroll() {
        let scrollTimeout;
        const scrollThreshold = 300;

        window.addEventListener('scroll', function() {
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                if (state.isLoadingReplies || !state.hasMoreReplies) return;

                const loadMoreBtn = document.querySelector('.load-more-replies');
                if (!loadMoreBtn) return;

                const rect = loadMoreBtn.getBoundingClientRect();
                if (rect.top < window.innerHeight + scrollThreshold) {
                    loadMoreReplies();
                }
            }, 100);
        });
    }

    /**
     * 键盘快捷键
     */
    function initKeyboardShortcuts() {
        document.addEventListener('keydown', function(e) {
            // L 点赞
            if (e.key === 'l' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                if (elements.postId) {
                    toggleLike(elements.postId);
                }
            }

            // F 收藏
            if (e.key === 'f' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                if (elements.postId) {
                    toggleFavorite(elements.postId);
                }
            }

            // R 回复
            if (e.key === 'r' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                if (elements.replyInput) {
                    elements.replyInput.focus();
                }
            }
        });
    }

    /**
     * Markdown 预览
     */
    function initMarkdownPreview() {
        // 为帖子内容添加 Markdown 样式
        const contentEl = document.querySelector('.post-detail-content');
        if (contentEl) {
            // 处理代码块
            contentEl.querySelectorAll('pre, code').forEach(el => {
                el.style.cssText = `
                    background: rgba(0, 0, 0, 0.3);
                    padding: 12px;
                    border-radius: 8px;
                    font-family: 'Fira Code', monospace;
                    font-size: 0.9rem;
                    overflow-x: auto;
                `;
            });
        }
    }

    /**
     * 更新点赞按钮状态
     */
    function updateLikeButton(liked) {
        if (!elements.likeBtn) return;

        if (liked) {
            elements.likeBtn.style.background = 'rgba(94, 234, 212, 0.2)';
            elements.likeBtn.style.color = '#5eead4';
            elements.likeBtn.style.borderColor = 'rgba(94, 234, 212, 0.4)';
        } else {
            elements.likeBtn.style.background = '';
            elements.likeBtn.style.color = '';
            elements.likeBtn.style.borderColor = '';
        }
    }

    /**
     * 点赞/取消点赞
     */
    window.toggleLike = function(postId) {
        fetch('/api/community/like', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `post_id=${postId}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                state.isLiked = data.liked;
                updateLikeButton(data.liked);
                showToast(data.liked ? '已点赞 👍' : '已取消点赞', 'success');

                // 更新点赞数显示
                const countEl = elements.likeBtn?.querySelector('.action-count');
                if (countEl) {
                    let count = parseInt(countEl.textContent.replace(/,/g, '')) || 0;
                    count = data.liked ? count + 1 : Math.max(0, count - 1);
                    countEl.textContent = formatNumber(count);
                }
            }
        })
        .catch(err => {
            console.error('点赞失败:', err);
            showToast('操作失败', 'error');
        });
    };

    /**
     * 收藏/取消收藏
     */
    window.toggleFavorite = function(postId) {
        fetch('/api/community/favorite', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `post_id=${postId}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                state.isFavorited = data.favorited;
                showToast(data.favorited ? '已收藏 ⭐' : '已取消收藏', 'success');

                // 更新收藏按钮样式
                if (elements.favoriteBtn) {
                    if (data.favorited) {
                        elements.favoriteBtn.style.background = 'rgba(251, 191, 36, 0.2)';
                        elements.favoriteBtn.style.color = '#fbbf24';
                        elements.favoriteBtn.style.borderColor = 'rgba(251, 191, 36, 0.4)';
                    } else {
                        elements.favoriteBtn.style.background = '';
                        elements.favoriteBtn.style.color = '';
                        elements.favoriteBtn.style.borderColor = '';
                    }
                }
            }
        })
        .catch(err => showToast('操作失败', 'error'));
    };

    /**
     * 提交回复
     */
    window.submitReply = function() {
        if (!elements.replyInput || !elements.postId) return;

        const content = elements.replyInput.value.trim();
        if (!content || content.length < 2) {
            showToast('回复内容至少2个字符', 'warning');
            elements.replyInput.focus();
            return;
        }

        const submitBtn = document.querySelector('.reply-input-wrapper .btn-primary');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner" style="display: inline-block; width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: spin 0.8s linear infinite;"></span> 发送中...';
        }

        const formData = new FormData();
        formData.append('post_id', elements.postId);
        formData.append('content', content);

        fetch('/api/community/reply', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('回复成功 ✓', 'success');
                elements.replyInput.value = '';
                elements.replyInput.style.height = 'auto';

                // 添加新回复到列表
                const newReply = createReplyElement({
                    id: data.data.id,
                    user_id: window.currentUserId,
                    user_name: window.currentUserName || '我',
                    user_avatar: window.currentUserAvatar || '/static/admin/img/default-avatar.png',
                    content: content,
                    created_at: new Date().toISOString(),
                    like_count: 0
                }, true);

                const emptyReplies = elements.repliesList?.querySelector('.replies-empty');
                if (emptyReplies) {
                    emptyReplies.remove();
                }

                elements.repliesList?.insertAdjacentHTML('afterbegin', newReply);

                // 更新回复数
                const countEl = document.querySelector('.replies-count');
                if (countEl) {
                    const current = parseInt(countEl.textContent.replace(/[()]/g, '')) || 0;
                    countEl.textContent = `(${current + 1})`;
                }
            } else {
                showToast(data.message || '回复失败', 'error');
            }
        })
        .catch(err => {
            console.error('回复失败:', err);
            showToast('回复失败', 'error');
        })
        .finally(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = '发布回复';
            }
        });
    };

    /**
     * 创建回复元素 HTML
     */
    function createReplyElement(reply, isNew = false) {
        const isAuthor = reply.user_id === parseInt(elements.postId); // 简化判断
        const animationClass = isNew ? 'animation: fadeIn 0.5s;' : '';

        return `
            <div class="reply-item ${isNew ? 'reply-new' : ''}" data-reply-id="${reply.id}" style="${animationClass}">
                <div class="reply-avatar">
                    <img src="${escapeHtml(reply.user_avatar)}" alt="">
                </div>
                <div class="reply-content">
                    <div class="reply-header">
                        <a href="/community/userProfile/${reply.user_id}" class="reply-author">
                            ${escapeHtml(reply.user_name)}
                        </a>
                        ${isAuthor ? '<span class="author-badge">楼主</span>' : ''}
                        <span class="reply-time">刚刚</span>
                    </div>
                    <div class="reply-body">
                        ${escapeHtml(reply.content).replace(/@(\w+)/g, '<span style="color: #5eead4;">@$1</span>')}
                    </div>
                    <div class="reply-footer">
                        <button class="reply-action-btn" onclick="likeReply(${reply.id})">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                            0
                        </button>
                        <button class="reply-action-btn" onclick="replyTo(${reply.id}, '${escapeHtml(reply.user_name)}')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            回复
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * 回复某人
     */
    window.replyTo = function(replyId, authorName) {
        if (!elements.replyInput) return;

        const currentValue = elements.replyInput.value.trim();
        const mention = `@${authorName} `;

        if (!currentValue.includes(mention)) {
            elements.replyInput.value = currentValue ? currentValue + ' ' + mention : mention;
        }

        elements.replyInput.focus();
        elements.replyInput.setSelectionRange(elements.replyInput.value.length, elements.replyInput.value.length);
    };

    /**
     * 插入@提及
     */
    window.insertMention = function() {
        if (!elements.replyInput) return;

        const cursorPos = elements.replyInput.selectionStart;
        const textBefore = elements.replyInput.value.substring(0, cursorPos);
        const textAfter = elements.replyInput.value.substring(cursorPos);
        elements.replyInput.value = textBefore + '@' + textAfter;
        elements.replyInput.selectionStart = cursorPos + 1;
        elements.replyInput.selectionEnd = cursorPos + 1;
        elements.replyInput.focus();
    };

    /**
     * 删除回复
     */
    window.deleteReply = function(replyId) {
        if (!confirm('确定要删除这条回复吗？')) return;

        fetch('/api/community/delete-reply', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${replyId}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('已删除', 'success');
                const replyEl = document.querySelector(`[data-reply-id="${replyId}"]`);
                if (replyEl) {
                    replyEl.style.transition = 'opacity 0.3s, transform 0.3s';
                    replyEl.style.opacity = '0';
                    replyEl.style.transform = 'translateX(-20px)';
                    setTimeout(() => replyEl.remove(), 300);
                }

                // 更新回复数
                const countEl = document.querySelector('.replies-count');
                if (countEl) {
                    const current = parseInt(countEl.textContent.replace(/[()]/g, '')) || 0;
                    countEl.textContent = `(${Math.max(0, current - 1)})`;
                }
            } else {
                showToast(data.message || '删除失败', 'error');
            }
        })
        .catch(err => showToast('删除失败', 'error'));
    };

    /**
     * 点赞回复
     */
    window.likeReply = function(replyId) {
        fetch('/api/community/like-reply', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `reply_id=${replyId}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const btn = document.querySelector(`[data-reply-id="${replyId}"] .reply-action-btn`);
                if (btn) {
                    const svg = btn.querySelector('svg');
                    if (data.liked) {
                        btn.style.color = '#5eead4';
                        svg.setAttribute('fill', 'currentColor');
                    } else {
                        btn.style.color = '';
                        svg.setAttribute('fill', 'none');
                    }
                }
            }
        })
        .catch(() => {});
    };

    /**
     * 添加好友
     */
    window.addFriend = function(userId) {
        fetch('/friend/request', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `user_id=${userId}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('好友请求已发送 ✓', 'success');
            } else {
                showToast(data.message || '发送失败', 'warning');
            }
        })
        .catch(() => showToast('发送失败', 'error'));
    };

    /**
     * 分享帖子
     */
    window.sharePost = function(postId) {
        const url = window.location.origin + '/community/detail/' + postId;

        if (navigator.share) {
            navigator.share({
                title: document.title,
                text: '看看这篇帖子',
                url: url
            }).catch(() => {});
        } else if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(() => {
                showToast('链接已复制到剪贴板 ✓', 'success');
            });
        } else {
            showToast(url);
        }
    };

    /**
     * 加载更多回复
     */
    window.loadMoreReplies = function() {
        if (state.isLoadingReplies || !state.hasMoreReplies) return;

        state.isLoadingReplies = true;
        state.replyPage++;

        const loadMoreBtn = document.querySelector('.load-more-replies button');
        if (loadMoreBtn) {
            loadMoreBtn.disabled = true;
            loadMoreBtn.innerHTML = '<span class="spinner"></span> 加载中...';
        }

        fetch(`/api/community/replies?post_id=${elements.postId}&page=${state.replyPage}`)
            .then(r => r.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    // 渲染新回复
                    data.data.forEach(reply => {
                        const replyHtml = createReplyElement(reply);
                        elements.repliesList?.insertAdjacentHTML('beforeend', replyHtml);
                    });

                    if (data.data.length < 20) {
                        state.hasMoreReplies = false;
                        const container = document.querySelector('.load-more-replies');
                        if (container) container.innerHTML = '<span style="color: var(--text-secondary);">没有更多回复了</span>';
                    }
                } else {
                    state.hasMoreReplies = false;
                    const container = document.querySelector('.load-more-replies');
                    if (container) container.innerHTML = '<span style="color: var(--text-secondary);">没有更多回复了</span>';
                }
            })
            .catch(err => {
                console.error('加载回复失败:', err);
                showToast('加载失败', 'error');
                state.replyPage--;
            })
            .finally(() => {
                state.isLoadingReplies = false;
                if (loadMoreBtn && state.hasMoreReplies) {
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.textContent = '加载更多回复';
                }
            });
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
            bottom: 100px;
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
     * 工具函数：数字格式化
     */
    function formatNumber(num) {
        if (num >= 10000) return (num / 10000).toFixed(1) + 'w';
        if (num >= 1000) return (num / 1000).toFixed(1) + 'k';
        return num.toString();
    }

    // DOM 加载完成后初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
