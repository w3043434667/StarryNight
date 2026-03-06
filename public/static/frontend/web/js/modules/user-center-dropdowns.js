document.addEventListener('DOMContentLoaded', function() {
    console.log('[Dropdown] DOMContentLoaded fired (user-center-dropdowns)');

    var sidebarTrigger = document.getElementById('sidebarUserTrigger');
    var sidebarPanel = document.getElementById('sidebarUserDropdownPanel');

    // 统一关闭所有下拉框的函数
    function closeAllDropdowns(excludeId) {
        function hidePanel(panelId, triggerId) {
            var panel = document.getElementById(panelId);
            if (panel && panel.id !== excludeId) {
                panel.classList.remove('visible');
                panel.style.visibility = 'hidden';
                panel.style.opacity = '0';
                panel.setAttribute('aria-hidden', 'true');
                if (triggerId) {
                    var trigger = document.getElementById(triggerId);
                    if (trigger) {
                        trigger.setAttribute('aria-expanded', 'false');
                    }
                }
            }
        }

        hidePanel('sidebarUserDropdownPanel', 'sidebarUserTrigger');
        hidePanel('topBarUserDropdownPanel', 'topBarUserTrigger');
        hidePanel('topBarSettingsDropdownPanel', null);
        hidePanel('userActionsMoreDropdownPanel', null);
        hidePanel('modeSwitchMenu', null);
    }

    // 侧边栏用户下拉
    if (sidebarTrigger && sidebarPanel) {
        function toggleSidebar(e) {
            if (e) { e.preventDefault(); e.stopPropagation(); }
            var open = sidebarPanel.classList.toggle('visible');
            sidebarPanel.style.visibility = open ? 'visible' : 'hidden';
            sidebarPanel.style.opacity = open ? '1' : '0';
            sidebarTrigger.setAttribute('aria-expanded', open);
            sidebarPanel.setAttribute('aria-hidden', String(!open));
            if (open) {
                closeAllDropdowns('sidebarUserDropdownPanel');
            }
        }
        function closeSidebar() {
            sidebarPanel.classList.remove('visible');
            sidebarPanel.style.visibility = 'hidden';
            sidebarPanel.style.opacity = '0';
            sidebarTrigger.setAttribute('aria-expanded', 'false');
            sidebarPanel.setAttribute('aria-hidden', 'true');
        }
        sidebarTrigger.addEventListener('click', toggleSidebar);
        sidebarTrigger.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleSidebar();
            }
        });
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#sidebarUserDropdown')) closeSidebar();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllDropdowns();
            }
        });
    }

    // 顶部栏个人信息下拉
    var topBarTrigger = document.getElementById('topBarUserTrigger');
    var topBarPanel = document.getElementById('topBarUserDropdownPanel');

    if (topBarTrigger && topBarPanel) {
        function toggleTopBar(e) {
            if (e) { e.preventDefault(); e.stopPropagation(); }
            var open = topBarPanel.classList.toggle('visible');
            topBarPanel.style.visibility = open ? 'visible' : 'hidden';
            topBarPanel.style.opacity = open ? '1' : '0';
            topBarTrigger.setAttribute('aria-expanded', open);
            topBarPanel.setAttribute('aria-hidden', String(!open));
            if (open) {
                closeAllDropdowns('topBarUserDropdownPanel');
            }
        }
        function closeTopBar() {
            topBarPanel.classList.remove('visible');
            topBarPanel.style.visibility = 'hidden';
            topBarPanel.style.opacity = '0';
            topBarTrigger.setAttribute('aria-expanded', 'false');
            topBarPanel.setAttribute('aria-hidden', 'true');
        }
        topBarTrigger.addEventListener('click', toggleTopBar);
        topBarTrigger.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleTopBar();
            }
        });
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#topBarUserDropdown') && !e.target.closest('#topBarSettingsDropdown')) {
                closeTopBar();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllDropdowns();
            }
        });
    }

    // 设置下拉
    (function initSettingsDropdown() {
        var settingsBtn = document.getElementById('topBarSettingsBtn');
        var settingsPanel = document.getElementById('topBarSettingsDropdownPanel');
        if (!settingsBtn || !settingsPanel) return;

        function toggleSettingsMenu(e) {
            if (e) { e.preventDefault(); e.stopPropagation(); }
            var open = settingsPanel.classList.toggle('visible');
            settingsPanel.style.visibility = open ? 'visible' : 'hidden';
            settingsPanel.style.opacity = open ? '1' : '0';
            settingsPanel.setAttribute('aria-hidden', String(!open));
            if (open) {
                closeAllDropdowns('topBarSettingsDropdownPanel');
            }
        }

        function closeSettingsMenu() {
            settingsPanel.classList.remove('visible');
            settingsPanel.style.visibility = 'hidden';
            settingsPanel.style.opacity = '0';
            settingsPanel.setAttribute('aria-hidden', 'true');
        }

        settingsBtn.addEventListener('click', toggleSettingsMenu);
        settingsBtn.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleSettingsMenu();
            }
        });
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#topBarSettingsDropdown')) {
                closeSettingsMenu();
            }
        });
    })();

    // 顶部“更多”按钮（移动端）
    (function initUserActionsMoreDropdown() {
        var moreBtn = document.getElementById('userActionsMoreBtn');
        var morePanel = document.getElementById('userActionsMoreDropdownPanel');
        if (!moreBtn || !morePanel) return;

        function toggleMoreMenu(e) {
            if (e) { e.preventDefault(); e.stopPropagation(); }
            var open = morePanel.classList.toggle('visible');
            morePanel.style.visibility = open ? 'visible' : 'hidden';
            morePanel.style.opacity = open ? '1' : '0';
            morePanel.setAttribute('aria-hidden', String(!open));
            if (open) {
                closeAllDropdowns('userActionsMoreDropdownPanel');
            }
        }

        function closeMoreMenu() {
            morePanel.classList.remove('visible');
            morePanel.style.visibility = 'hidden';
            morePanel.style.opacity = '0';
            morePanel.setAttribute('aria-hidden', 'true');
        }

        moreBtn.addEventListener('click', toggleMoreMenu);
        moreBtn.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleMoreMenu();
            }
        });
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#userActionsMore')) {
                closeMoreMenu();
            }
        });
    })();

    // 顶部“创作模式”下拉
    var modeToggle = document.getElementById('topBarModeToggle');
    var modeMenu = document.getElementById('modeSwitchMenu');

    if (modeToggle && modeMenu) {
        function toggleModeMenu(e) {
            if (e) { e.preventDefault(); e.stopPropagation(); }
            var open = modeMenu.classList.toggle('visible');
            modeMenu.style.visibility = open ? 'visible' : 'hidden';
            modeMenu.style.opacity = open ? '1' : '0';
            modeMenu.setAttribute('aria-hidden', String(!open));
            if (open) {
                closeAllDropdowns('modeSwitchMenu');
            }
        }
        function closeModeMenu() {
            modeMenu.classList.remove('visible');
            modeMenu.style.visibility = 'hidden';
            modeMenu.style.opacity = '0';
            modeMenu.setAttribute('aria-hidden', 'true');
        }
        modeToggle.addEventListener('click', toggleModeMenu);
        modeToggle.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleModeMenu();
            }
        });
        document.addEventListener('click', function(e) {
            var isToggle = e.target.closest('#topBarModeToggle');
            var isMenu = e.target.closest('#modeSwitchMenu');
            if (!isToggle && !isMenu) {
                closeModeMenu();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAllDropdowns();
            }
        });
    }
});

