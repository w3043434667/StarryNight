/**
 * 星夜阁社区 - 用户主页脚本
 * Community User Profile Page JavaScript
 */

(function() {
    'use strict';

    /**
     * 发送好友请求
     */
    window.sendFriendRequest = function(userId) {
        fetch('/friend/request', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'user_id=' + userId
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('好友请求已发送');
                location.reload();
            } else {
                showToast(data.message || '发送失败');
            }
        })
        .catch(err => showToast('发送失败'));
    };

    /**
     * 接受好友请求
     */
    window.acceptFriendRequest = function(userId) {
        fetch('/friend/accept', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'user_id=' + userId
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('已成为好友');
                location.reload();
            } else {
                showToast(data.message || '操作失败');
            }
        })
        .catch(err => showToast('操作失败'));
    };

    /**
     * 邀请协作
     */
    window.inviteToCollaborate = function(userId) {
        showToast('邀请功能开发中...');
    };

    /**
     * 显示提示
     */
    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            bottom: 100px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(15, 23, 42, 0.9);
            color: #5eead4;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 0.9rem;
            z-index: 1000;
            animation: fadeIn 0.3s;
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }
})();
