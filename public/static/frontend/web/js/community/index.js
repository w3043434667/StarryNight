/**
 * 星夜阁社区 - 首页脚本 (优化版)
 * Community Index Page JavaScript
 */

(function() {
    'use strict';

    // 状态管理
    const state = {
        currentPage: 1,
        isLoading: false,
        hasMore: true,
        sort: 'new',
        type: null,
        tag: null,
        search: ''
    };

    // DOM 元素
    const elements = {
        postsContainer: document.getElementById('postsContainer'),
        loadMoreBtn: document.getElementById('loadMoreBtn'),
        loadMoreContainer: document.getElementById('loadMoreContainer'),
        searchInput: document.getElementById('communitySearch'),
        filterBtns: document.querySelectorAll('.community-filter-btn')
    };

    /**
     * 初始化
     */
    function init() {
        // 从 DOM 读取初始状态
        if (elements.postsContainer) {
            state.sort = elements.postsContainer.dataset.sort || 'new';
            state.type = elements.postsContainer.dataset.type || null;
            state.tag = elements.postsContainer.dataset.tag || null;
            state.search = elements.postsContainer.dataset.search || '';
        }

        initSearch();
        initFilters();
        initLoadMore();
        initInfiniteScroll();
        initKeyboardShortcuts();
    }

    /**
     * 搜索功能
     */
    function initSearch() {
        if (!elements.searchInput) return;

        let searchTimeout;
        elements.searchInput.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();

            searchTimeout = setTimeout(() => {
                if (query) {
                    performSearch(query);
                } else if (state.search) {
                    clearSearch();
                }
            }, 500);
        });

        // 回车直接搜索
        elements.searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const query = e.target.value.trim();
                if (query) {
                    performSearch(query);
                }
            }
        });
    }

    /**
     * 执行搜索
     */
    function performSearch(query) {
        state.search = query;
        state.currentPage = 1;
        state.hasMore = true;

        // 构建 URL
        const params = new URLSearchParams();
        if (query) params.set('search', query);
        if (state.sort) params.set('sort', state.sort);
        if (state.type) params.set('type', state.type);
        if (state.tag) params.set('tag', state.tag);

        // 跳转到搜索结果页
        window.location.href = '/community?' + params.toString();
    }

    /**
     * 清除搜索
     */
    function clearSearch() {
        state.search = '';
        const params = new URLSearchParams(window.location.search);
        params.delete('search');
        window.location.href = '/community?' + params.toString();
    }

    /**
     * 筛选按钮
     */
    function initFilters() {
        elements.filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const sort = this.dataset.sort;
                if (sort && sort !== state.sort) {
                    state.sort = sort;
                    state.currentPage = 1;
                    state.hasMore = true;

                    // 更新按钮状态
                    elements.filterBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');

                    // 构建 URL 并跳转
                    const params = new URLSearchParams(window.location.search);
                    params.set('sort', sort);
                    window.location.href = '/community?' + params.toString();
                }
            });
        });
    }

    /**
     * 加载更多按钮
     */
    function initLoadMore() {
        if (!elements.loadMoreBtn) return;

        elements.loadMoreBtn.addEventListener('click', function() {
            if (state.isLoading || !state.hasMore) return;
            loadMorePosts();
        });
    }

    /**
     * 无限滚动
     */
    function initInfiniteScroll() {
        let scrollTimeout;
        const scrollThreshold = 200;

        window.addEventListener('scroll', function() {
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                if (state.isLoading || !state.hasMore) return;

                const scrollHeight = document.documentElement.scrollHeight;
                const scrollTop = window.scrollY || document.documentElement.scrollTop;
                const clientHeight = window.innerHeight;

                if (scrollHeight - scrollTop - clientHeight < scrollThreshold) {
                    loadMorePosts();
                }
            }, 100);
        });
    }

    /**
     * 加载更多帖子
     */
    async function loadMorePosts() {
        if (state.isLoading || !state.hasMore) return;

        state.isLoading = true;
        state.currentPage++;

        // 显示加载状态
        showLoadingState();

        try {
            const params = new URLSearchParams({
                page: state.currentPage,
                sort: state.sort,
                ajax: '1'
            });
            if (state.type) params.set('type', state.type);
            if (state.tag) params.set('tag', state.tag);
            if (state.search) params.set('search', state.search);

            const response = await fetch('/community/posts?' + params.toString());
            const data = await response.json();

            if (data.success && data.data.data.length > 0) {
                // 渲染新帖子
                renderPosts(data.data.data);

                // 检查是否还有更多
                if (data.data.data.length < 20 || state.currentPage >= data.data.totalPages) {
                    state.hasMore = false;
                    hideLoadMore();
                }
            } else {
                state.hasMore = false;
                hideLoadMore();
            }
        } catch (error) {
            console.error('加载帖子失败:', error);
            showToast('加载失败，请稍后重试');
            state.currentPage--; // 回滚页码
        } finally {
            state.isLoading = false;
            hideLoadingState();
        }
    }

    /**
     * 显示加载状态
     */
    function showLoadingState() {
        if (elements.loadMoreBtn) {
            elements.loadMoreBtn.querySelector('.btn-text').style.display = 'none';
            elements.loadMoreBtn.querySelector('.loading-spinner').style.display = 'inline-flex';
            elements.loadMoreBtn.disabled = true;
        }
    }

    /**
     * 隐藏加载状态
     */
    function hideLoadingState() {
        if (elements.loadMoreBtn) {
            elements.loadMoreBtn.querySelector('.btn-text').style.display = 'inline';
            elements.loadMoreBtn.querySelector('.loading-spinner').style.display = 'none';
            elements.loadMoreBtn.disabled = false;
        }
    }

    /**
     * 隐藏加载更多按钮
     */
    function hideLoadMore() {
        if (elements.loadMoreContainer) {
            elements.loadMoreContainer.innerHTML = '<span style="color: var(--text-secondary); font-size: 0.9rem;">没有更多内容了</span>';
        }
    }

    /**
     * 渲染帖子
     */
    function renderPosts(posts) {
        const container = elements.postsContainer;
        if (!container) return;

        posts.forEach(post => {
            const postCard = createPostCard(post);
            container.insertAdjacentHTML('beforeend', postCard);
        });
    }

    /**
     * 创建帖子卡片 HTML
     */
    function createPostCard(post) {
        const typeLabels = {
            question: '问答',
            discussion: '讨论',
            tutorial: '教程',
            showcase: '展示'
        };

        const typeClass = post.type ? `type-${post.type}` : '';
        const isPinned = post.is_pinned ? 'is-pinned' : '';
        const isEssence = post.is_essence ? 'is-essence' : '';

        const tagsHtml = post.tags && Array.isArray(post.tags)
            ? post.tags.map(tag => `<a href="/community?tag=${encodeURIComponent(tag)}" class="post-tag">#${escapeHtml(tag)}</a>`).join('')
            : '';

        return `
            <div class="community-post-card dashboard-card-v2 ${isPinned} ${isEssence}" data-post-id="${post.id}">
                <div class="post-header">
                    <a href="/community/userProfile/${post.user_id}" class="post-avatar-link">
                        <img src="${escapeHtml(post.user_avatar || '/static/admin/img/default-avatar.png')}" alt="" class="post-avatar">
                    </a>
                    <div class="post-meta">
                        <a href="/community/userProfile/${post.user_id}" class="post-author">
                            ${escapeHtml(post.user_name || '匿名用户')}
                        </a>
                        <span class="post-time">${timeAgo(post.created_at)}</span>
                    </div>
                    ${post.type ? `<span class="post-type-badge ${typeClass}">${typeLabels[post.type] || '其他'}</span>` : ''}
                </div>
                <a href="/community/detail/${post.id}" class="post-title-link">
                    <h3 class="post-title">${escapeHtml(post.title)}</h3>
                </a>
                <a href="/community/detail/${post.id}" class="post-excerpt-link">
                    <p class="post-excerpt">${escapeHtml(stripTags(post.content).substring(0, 150))}${post.content.length > 150 ? '...' : ''}</p>
                </a>
                ${tagsHtml ? `<div class="post-tags">${tagsHtml}</div>` : ''}
                <div class="post-footer">
                    <div class="post-stats">
                        <span class="stat-item" title="浏览">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            ${formatNumber(post.view_count || 0)}
                        </span>
                        <span class="stat-item" title="点赞">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                            ${formatNumber(post.like_count || 0)}
                        </span>
                        <span class="stat-item" title="回复">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            ${formatNumber(post.reply_count || 0)}
                        </span>
                    </div>
                    <div class="post-actions">
                        <button class="action-btn share-btn" onclick="sharePost(${post.id})" title="分享">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="18" cy="5" r="3"></circle>
                                <circle cx="6" cy="12" r="3"></circle>
                                <circle cx="18" cy="19" r="3"></circle>
                                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * 分享帖子
     */
    window.sharePost = function(postId) {
        const url = window.location.origin + '/community/detail/' + postId;

        if (navigator.share) {
            navigator.share({
                title: '星夜社区',
                text: '看看这篇帖子',
                url: url
            }).catch(() => {});
        } else if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(() => {
                showToast('链接已复制到剪贴板');
            });
        } else {
            showToast('分享链接: ' + url);
        }
    };

    /**
     * 键盘快捷键
     */
    function initKeyboardShortcuts() {
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K 聚焦搜索
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                if (elements.searchInput) {
                    elements.searchInput.focus();
                }
            }

            // / 聚焦搜索
            if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                if (elements.searchInput) {
                    elements.searchInput.focus();
                }
            }

            // N 新建帖子
            if (e.key === 'n' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                window.location.href = '/community/create';
            }
        });
    }

    /**
     * 显示提示
     */
    window.showToast = function(message, type = 'success') {
        const existing = document.querySelector('.toast-notification');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.textContent = message;

        const colors = {
            success: '#5eead4',
            error: '#f87171',
            warning: '#fbbf24'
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
    };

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
     * 工具函数：去除 HTML 标签
     */
    function stripTags(html) {
        if (!html) return '';
        return html.replace(/<[^>]*>/g, '');
    }

    /**
     * 工具函数：时间格式化
     */
    function timeAgo(time) {
        const date = new Date(time);
        const now = new Date();
        const diff = Math.floor((now - date) / 1000);

        if (diff < 60) return '刚刚';
        if (diff < 3600) return Math.floor(diff / 60) + '分钟前';
        if (diff < 86400) return Math.floor(diff / 3600) + '小时前';
        if (diff < 604800) return Math.floor(diff / 86400) + '天前';

        return date.toLocaleDateString('zh-CN');
    }

    /**
     * 工具函数：数字格式化
     */
    function formatNumber(num) {
        if (num >= 10000) {
            return (num / 10000).toFixed(1) + 'w';
        }
        if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'k';
        }
        return num.toString();
    }

    // DOM 加载完成后初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
