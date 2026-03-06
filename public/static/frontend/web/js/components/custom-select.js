;(function (global) {
  function init(config) {
    if (!config || !config.rootId) return null;
    var root = document.getElementById(config.rootId);
    if (!root) return null;

    var hiddenInput = config.inputId ? document.getElementById(config.inputId) : null;
    var display = root.querySelector('.model-select-display');
    var label = root.querySelector('.model-select-label');
    var dropdown = root.querySelector('.model-select-dropdown');
    var list = root.querySelector('.model-select-list');
    var searchInput = root.querySelector('.model-select-search input');

    if (!display || !label || !dropdown || !list) return null;

    // dropdown portal：打开时挂到 body，避免被父容器 overflow/transform/stacking context 影响导致定位跑偏
    var portalState = {
      active: false,
      originalParent: null,
      nextSibling: null
    };

    function portalMount() {
      if (portalState.active) return;
      portalState.originalParent = dropdown.parentNode;
      portalState.nextSibling = dropdown.nextSibling;
      try {
        document.body.appendChild(dropdown);
        portalState.active = true;
      } catch (e) {}
    }

    function portalUnmount() {
      if (!portalState.active) return;
      try {
        if (portalState.originalParent) {
          if (portalState.nextSibling) {
            portalState.originalParent.insertBefore(dropdown, portalState.nextSibling);
          } else {
            portalState.originalParent.appendChild(dropdown);
          }
        }
      } catch (e) {}
      portalState.active = false;
      portalState.originalParent = null;
      portalState.nextSibling = null;
    }

    function setValue(value, text) {
      if (hiddenInput) {
        hiddenInput.value = value || '';
        try {
          hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (e) {}
      }

      var items = list.querySelectorAll('.model-select-item');
      items.forEach(function (item) {
        item.classList.toggle('active', item.getAttribute('data-value') === value);
      });

      if (text) {
        label.textContent = text;
      } else if (config.placeholder) {
        label.textContent = config.placeholder;
      }

      if (typeof config.onChange === 'function') {
        config.onChange(value || '', text || '');
      }
    }

    // 从 storage 恢复
    if (config.storageKey && hiddenInput && global.localStorage) {
      try {
        var last = global.localStorage.getItem(config.storageKey);
        if (last) {
          var item = list.querySelector('.model-select-item[data-value="' + last + '"]');
          if (item) {
            var text = item.querySelector('.model-select-item-id').textContent || last;
            setValue(last, text);
          }
        }
      } catch (e) {}
    }

    // 展开 / 收起
    function placeDropdown() {
      // portal + fixed：彻底规避容器裁切/定位参考系异常
      try {
        portalMount();
        var rect = display.getBoundingClientRect();
        var gap = 6;
        dropdown.style.position = 'fixed';
        dropdown.style.left = rect.left + 'px';
        dropdown.style.top = rect.bottom + gap + 'px';
        dropdown.style.width = rect.width + 'px';
        dropdown.style.right = 'auto';
        dropdown.style.zIndex = '99999';

        // 视口内自适应最大高度（不要固定上限，完全随窗口剩余空间变化）
        var vh = Math.max(document.documentElement.clientHeight || 0, window.innerHeight || 0);
        var maxH = Math.max(160, vh - (rect.bottom + gap) - 16);
        dropdown.style.maxHeight = maxH + 'px';
      } catch (e) {}
    }

    function clearDropdownPlacement() {
      dropdown.style.position = '';
      dropdown.style.left = '';
      dropdown.style.top = '';
      dropdown.style.width = '';
      dropdown.style.right = '';
      dropdown.style.zIndex = '';
      dropdown.style.maxHeight = '';
      portalUnmount();
    }

    display.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var open = dropdown.classList.contains('open');
      // 关闭其他所有下拉框
      document.querySelectorAll('.model-select-dropdown.open').forEach(function (el) {
        if (el !== dropdown) {
          el.classList.remove('open');
        }
      });
      // 切换当前下拉框
      if (open) {
        dropdown.classList.remove('open');
        clearDropdownPlacement();
      } else {
        dropdown.classList.add('open');
        placeDropdown();
        if (searchInput) {
          searchInput.value = '';
          setTimeout(function() {
            if (searchInput) searchInput.focus();
          }, 10);
        }
        list.querySelectorAll('.model-select-item').forEach(function (item) {
          item.style.display = '';
        });
      }
    });

    // 选项点击
    list.addEventListener('click', function (e) {
      e.stopPropagation();
      var item = e.target.closest('.model-select-item');
      if (!item) return;
      // 检查是否被禁用
      if (item.style.pointerEvents === 'none' || item.classList.contains('disabled')) {
        return;
      }
      var value = item.getAttribute('data-value') || '';
      var textEl = item.querySelector('.model-select-item-id');
      var text = textEl ? textEl.textContent : (value || config.placeholder || '');
      setValue(value, text);
      dropdown.classList.remove('open');
      clearDropdownPlacement();
      if (config.storageKey && value && global.localStorage) {
        try {
          global.localStorage.setItem(config.storageKey, value);
        } catch (err) {}
      }
    });

    // 搜索过滤
    if (searchInput) {
      searchInput.addEventListener('input', function () {
        var q = (this.value || '').toLowerCase();
        list.querySelectorAll('.model-select-item').forEach(function (item) {
          var id = (item.getAttribute('data-value') || '').toLowerCase();
          var textEl = item.querySelector('.model-select-item-id');
          var text = textEl ? (textEl.textContent || '').toLowerCase() : '';
          item.style.display = !q || id.indexOf(q) !== -1 || text.indexOf(q) !== -1 ? '' : 'none';
        });
      });
    }

    // 点击空白处关闭（延迟执行，避免与点击事件冲突）
    var clickHandler = function (e) {
      if (!root.contains(e.target)) {
        dropdown.classList.remove('open');
        clearDropdownPlacement();
      }
    };
    // 使用 setTimeout 确保在其他点击事件之后执行
    setTimeout(function() {
      document.addEventListener('click', clickHandler);
    }, 0);

    return {
      setValue: setValue
    };
  }

  global.AICustomSelect = {
    init: init
  };
})(window);
