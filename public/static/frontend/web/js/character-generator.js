;(function () {
  var root = document.getElementById('aiCharacterGenerator');
  if (!root) return;

  var form = document.getElementById('characterGeneratorForm');
  var generateBtn = document.getElementById('characterGenerateBtn');
  var streamOutput = document.getElementById('streamOutput');
  var streamStatus = document.getElementById('streamStatus');
  var copyBtn = document.getElementById('copyStreamBtn');
  var saveToLibraryBtn = document.getElementById('saveToLibraryBtn');
  var storyBackgroundTextarea = document.querySelector('textarea[name="story_background"]');

  // 模式切换相关元素
  var modeSingleBtn = document.getElementById('modeSingle');
  var modeBatchBtn = document.getElementById('modeBatch');
  var batchConfig = document.getElementById('batchConfig');
  var generationMode = document.getElementById('generationMode');
  var batchResultsPanel = document.getElementById('batchResultsPanel');
  var charDetailPanel = document.getElementById('charDetailPanel');
  var batchResultsList = document.getElementById('batchResultsList');
  var batchCountBadge = document.getElementById('batchCountBadge');
  var rightPanelTitle = document.getElementById('rightPanelTitle');
  var rightPanelHint = document.getElementById('rightPanelHint');
  var editCharBtn = document.getElementById('editCharBtn');
  var backToBatchBtn = document.getElementById('backToBatchBtn');

  // 批量生成配置
  var batchCountInput = document.getElementById('batchCount');
  var countBtns = document.querySelectorAll('.count-btn');

  // 进度条元素
  var progressBarContainer = document.getElementById('progressBarContainer');
  var progressBarFill = document.getElementById('progressBarFill');
  var progressText = document.getElementById('progressText');

  var currentMode = 'single';
  var batchCharacters = [];
  var currentBatchIndex = -1;
  var lastCharacterData = null;

  function setStatus(text, className) {
    if (!streamStatus) return;
    streamStatus.textContent = text;
    streamStatus.className = 'stream-status' + (className ? ' ' + className : '');
  }

  // 更新进度条
  function updateProgress(current, total) {
    if (!progressBarContainer || !progressBarFill || !progressText) return;
    
    if (total > 0) {
      // 批量模式：显示 "当前/总数"
      var percentage = Math.min(100, Math.max(0, (current / total) * 100));
      progressBarFill.style.width = percentage + '%';
      progressText.textContent = current + '/' + total;
      
      // 显示进度条
      if (progressBarContainer.style.display === 'none') {
        progressBarContainer.style.display = 'block';
      }
    } else {
      // 隐藏进度条
      progressBarContainer.style.display = 'none';
    }
  }

  // 更新单角色生成进度（基于实际内容长度）
  var singleProgressTotalLength = 0;
  function updateSingleProgress(contentLength, totalLength) {
    if (!progressBarContainer || !progressBarFill || !progressText) return;
    
    // 显示进度条
    if (progressBarContainer.style.display === 'none') {
      progressBarContainer.style.display = 'block';
    }
    
    // 如果提供了总长度，使用总长度；否则基于内容估算
    if (totalLength && totalLength > 0) {
      singleProgressTotalLength = totalLength;
      var percentage = Math.min(100, Math.max(0, (contentLength / totalLength) * 100));
      progressBarFill.style.width = percentage + '%';
      progressText.textContent = Math.round(percentage) + '%';
    } else {
      // 估算进度：基于内容长度（假设完整角色描述约2000-3000字符）
      var estimatedLength = 2500;
      var percentage = Math.min(99, Math.max(5, (contentLength / estimatedLength) * 100));
      progressBarFill.style.width = percentage + '%';
      progressText.textContent = Math.round(percentage) + '%';
    }
  }

  // 完成单角色进度（确保正好100%）
  function completeSingleProgress() {
    if (!progressBarContainer || !progressBarFill || !progressText) return;
    progressBarFill.style.width = '100%';
    progressText.textContent = '100%';
    // 添加完成类，隐藏光标
    if (streamOutput) {
      streamOutput.classList.add('typing-complete');
    }
  }

  // 显示单角色进度条（初始化）
  function showSingleProgress() {
    if (!progressBarContainer || !progressBarFill || !progressText) return;
    if (progressBarContainer.style.display === 'none') {
      progressBarContainer.style.display = 'block';
    }
    progressBarFill.style.width = '5%';
    progressText.textContent = '生成中...';
  }

  // 重置进度条
  function resetProgress() {
    if (progressBarContainer) {
      // 不隐藏进度条，只是重置状态
      progressBarContainer.style.display = 'block';
    }
    if (progressBarFill) {
      progressBarFill.style.width = '0%';
    }
    if (progressText) {
      progressText.textContent = '等待中';
    }
  }

  function resetOutput() {
    if (!streamOutput) return;
    streamOutput.textContent = '';
    streamOutput.classList.remove('placeholder', 'typing-complete');
    if (copyBtn) copyBtn.style.display = 'none';
    lastCharacterData = null;
    clearCharInfoPanel();
    resetProgress();
    // 重置打字机效果相关变量
    if (typeof displayedText !== 'undefined') displayedText = '';
    if (typeof typewriterTimer !== 'undefined' && typewriterTimer) {
      clearTimeout(typewriterTimer);
      typewriterTimer = null;
    }
  }

  function setCharInfo(id, text) {
    var el = document.getElementById(id);
    if (!el) return;
    var isEmpty = !text || text === '—' || text.trim() === '';
    el.textContent = text || '—';
    el.classList.toggle('empty', isEmpty);
    
    // 更新父卡片状态
    var card = el.closest('.char-info-card');
    if (card) {
      card.classList.toggle('empty', isEmpty);
    }
  }

  function clearCharInfoPanel() {
    setCharInfo('charInfoName', '—');
    setCharInfo('charInfoRoleType', '—');
    setCharInfo('charInfoAgeGender', '—');
    setCharInfo('charInfoAppearance', '—');
    setCharInfo('charInfoPersonality', '—');
    setCharInfo('charInfoBackground', '—');
    setCharInfo('charInfoAbilities', '—');
    setCharInfo('charInfoMotivation', '—');
    setCharInfo('charInfoImagePromptPositive', '—');
    setCharInfo('charInfoImagePromptNegative', '—');
    var actions = document.getElementById('charInfoActions');
    if (actions) actions.style.display = 'none';
  }

  function roleTypeLabel(v) {
    return v === 'protagonist'
      ? '主角'
      : v === 'supporting'
      ? '配角'
      : v === 'antagonist'
      ? '反派'
      : '其他';
  }

  function genderLabel(v) {
    return v === 'male' ? '男' : v === 'female' ? '女' : '未知';
  }

  function fillCharInfoPanel(data) {
    if (!data) return;
    lastCharacterData = data;
    var name = data.name || data['姓名'] || '';
    var roleType = data.role_type || data['角色类型'] || '';
    var age = data.age != null ? data.age : data['年龄'] != null ? data['年龄'] : '';
    var gender = data.gender || data['性别'] || '';
    var appearance = data.appearance || data['外貌描写'] || data['外貌'] || '';
    var personality = data.personality;
    if (Array.isArray(personality)) personality = personality.join('、');
    else if (personality == null) personality = data['性格特点'] || data['性格'] || '';
    var background = data.background || data['背景故事'] || data['背景'] || '';
    var abilities = data.abilities || data['能力特长'] || data['能力'] || '';
    var motivation = data.motivation || data['核心动机'] || data['动机'] || '';
    var imagePromptPositive =
      data.image_prompt_positive ||
      data['正向提示词'] ||
      data['图片正向提示词'] ||
      data.image_prompt ||
      '';
    var imagePromptNegative =
      data.image_prompt_negative || data['反向提示词'] || data['图片反向提示词'] || '';

    setCharInfo('charInfoName', name);
    setCharInfo('charInfoRoleType', roleTypeLabel(roleType) || roleType || '—');
    setCharInfo(
      'charInfoAgeGender',
      [age ? age + '岁' : '', gender ? genderLabel(gender) : ''].filter(Boolean).join(' / ') ||
        '—'
    );
    setCharInfo('charInfoAppearance', appearance);
    setCharInfo('charInfoPersonality', personality);
    setCharInfo('charInfoBackground', background);
    setCharInfo('charInfoAbilities', abilities);
    setCharInfo('charInfoMotivation', motivation);
    setCharInfo('charInfoImagePromptPositive', imagePromptPositive);
    setCharInfo('charInfoImagePromptNegative', imagePromptNegative);

    var actions = document.getElementById('charInfoActions');
    if (actions) actions.style.display = 'block';
  }

  function tryParseCharacterFromContent(content) {
    if (!content || typeof content !== 'string') return null;
    var trimmed = content.trim();
    var data = null;
    try {
      var first = trimmed.indexOf('{');
      if (first !== -1) {
        var last = trimmed.lastIndexOf('}');
        if (last > first) data = JSON.parse(trimmed.substring(first, last + 1));
      }
    } catch (e) {}
    if (data && typeof data === 'object') return data;
    data = {};
    var m;
    if ((m = /姓名[：:]\s*([^\n]+)/.exec(trimmed))) data.name = m[1].trim();
    if ((m = /年龄[：:]\s*(\d+)/.exec(trimmed))) data.age = parseInt(m[1], 10);
    if ((m = /性别[：:]\s*([^\n]+)/.exec(trimmed))) {
      var g = m[1].trim();
      data.gender = /男|male/i.test(g) ? 'male' : /女|female/i.test(g) ? 'female' : 'unknown';
    }
    if ((m = /外貌[^：:]*[：:]\s*([\s\S]+?)(?=\n[^\s]|$)/.exec(trimmed))) data.appearance = m[1].trim();
    if ((m = /性格[^：:]*[：:]\s*([\s\S]+?)(?=\n[^\s]|$)/.exec(trimmed))) data.personality = m[1].trim();
    if ((m = /背景[^：:]*[：:]\s*([\s\S]+?)(?=\n[^\s]|$)/.exec(trimmed))) data.background = m[1].trim();
    if ((m = /能力[^：:]*[：:]\s*([\s\S]+?)(?=\n[^\s]|$)/.exec(trimmed))) data.abilities = m[1].trim();
    if ((m = /动机[^：:]*[：:]\s*([\s\S]+?)(?=\n[^\s]|$)/.exec(trimmed))) data.motivation = m[1].trim();
    if (
      (m = /正向提示词[^：:]*[：:]\s*([\s\S]+?)(?=\n(?:反向|负向)|$)/.exec(trimmed))
    )
      data.image_prompt_positive = m[1].trim();
    if (
      (m = /(?:反向|负向)提示词[^：:]*[：:]\s*([\s\S]+?)(?=\n[^\s]|$)/.exec(trimmed))
    )
      data.image_prompt_negative = m[1].trim();
    return Object.keys(data).length ? data : null;
  }

  // 解析大纲数据（由 data-outlines 提供）
  var outlineMap = {};
  try {
    var rawOutlines = root.getAttribute('data-outlines') || '[]';
    var arr = JSON.parse(rawOutlines);
    if (Array.isArray(arr)) {
      arr.forEach(function (o) {
        if (!o || typeof o.id === 'undefined') return;
        outlineMap[o.id] = {
          id: o.id,
          title: o.title || ('大纲 #' + o.id),
          content: o.content || ''
        };
      });
    }
  } catch (e) {}

  // 大纲预览面板元素
  var outlinePreviewPanel = document.getElementById('outlinePreviewPanel');
  var outlinePreviewTitle = document.getElementById('outlinePreviewTitle');
  var outlinePreviewContent = document.getElementById('outlinePreviewContent');
  var outlinePreviewClose = document.getElementById('outlinePreviewClose');
  var outlineUseBtn = document.getElementById('outlineUseBtn');
  var outlineExtractBtn = document.getElementById('outlineExtractBtn');
  var selectedOutlineId = null;

  // 大纲联动增强：预览面板显示/隐藏
  function showOutlinePreview(outlineId) {
    if (!outlineMap[outlineId]) return;
    selectedOutlineId = outlineId;
    var o = outlineMap[outlineId];
    if (outlinePreviewTitle) outlinePreviewTitle.textContent = '大纲预览：' + o.title;
    if (outlinePreviewContent) {
      var content = o.content || '（暂无内容）';
      // 截取前500字符并添加省略号
      if (content.length > 500) {
        content = content.substring(0, 500) + '...';
      }
      outlinePreviewContent.textContent = content;
    }
    if (outlinePreviewPanel) outlinePreviewPanel.style.display = 'block';
  }

  function hideOutlinePreview() {
    if (outlinePreviewPanel) outlinePreviewPanel.style.display = 'none';
    selectedOutlineId = null;
  }

  // 提取角色要素（智能分析大纲内容）
  function extractCharacterElements(outlineId) {
    if (!outlineMap[outlineId]) return null;
    var content = outlineMap[outlineId].content || '';
    var elements = {
      worldSetting: '',
      characterHints: [],
      theme: ''
    };
    
    // 提取世界设定相关关键词
    var worldKeywords = ['世界', '大陆', '帝国', '王国', '时代', '时期', '背景', '设定'];
    var lines = content.split('\n');
    lines.forEach(function(line) {
      worldKeywords.forEach(function(kw) {
        if (line.indexOf(kw) !== -1 && line.length < 100) {
          elements.worldSetting += line + '\n';
        }
      });
    });
    
    // 提取可能的角色相关描述
    var charKeywords = ['主角', '人物', '角色', '英雄', '反派', '配角'];
    lines.forEach(function(line) {
      charKeywords.forEach(function(kw) {
        if (line.indexOf(kw) !== -1 && line.length < 80) {
          elements.characterHints.push(line.trim());
        }
      });
    });
    
    return elements;
  }

  // 初始化所有自定义下拉框（确保DOM已加载）
  function initAllSelects() {
    if (!window.AICustomSelect) return;

    // 初始化自定义下拉：模型
    var modelSelectRoot = document.getElementById('modelSelect');
    if (modelSelectRoot) {
      window.AICustomSelect.init({
        rootId: 'modelSelect',
        inputId: 'modelInput',
        storageKey: 'ai_gen_last_model',
        placeholder: '请选择模型'
      });
    }

    // 初始化自定义下拉：大纲（联动故事背景）
    var outlineInputHidden = document.getElementById('outlineInputHidden');
    var outlineSelectRoot = document.getElementById('outlineSelect');
    if (outlineSelectRoot) {
      window.AICustomSelect.init({
        rootId: 'outlineSelect',
        inputId: 'outlineInput',
        placeholder: '不关联大纲',
        onChange: function (id, text) {
          // 同步到隐藏字段
          if (outlineInputHidden) {
            outlineInputHidden.value = id || '';
          }
          
          if (!id || !outlineMap[id]) {
            hideOutlinePreview();
            return;
          }
          showOutlinePreview(id);
        }
      });
    }

    // 初始化自定义下拉：角色类型
    var roleTypeSelectRoot = document.getElementById('roleTypeSelect');
    if (roleTypeSelectRoot) {
      window.AICustomSelect.init({
        rootId: 'roleTypeSelect',
        inputId: 'roleTypeInput',
        placeholder: '主角',
        onChange: function (value, text) {
          // 角色类型已通过隐藏字段同步
        }
      });
    }

    // 初始化自定义下拉：批量生成策略
    var batchStrategySelectRoot = document.getElementById('batchStrategySelect');
    if (batchStrategySelectRoot) {
      window.AICustomSelect.init({
        rootId: 'batchStrategySelect',
        inputId: 'batchStrategyInput',
        placeholder: '多样化（性格、背景各异）',
        onChange: function (value, text) {
          // 策略已通过隐藏字段同步
        }
      });
    }
  }

  // 初始化所有下拉框
  function initDropdowns() {
    if (typeof window.AICustomSelect === 'undefined') return;
    initAllSelects();
  }

  // 确保在脚本加载后初始化
  setTimeout(function() {
    initDropdowns();
  }, 300);

  // 大纲预览面板关闭按钮
  if (outlinePreviewClose) {
    outlinePreviewClose.addEventListener('click', hideOutlinePreview);
  }

  // 使用此大纲按钮
  if (outlineUseBtn) {
    outlineUseBtn.addEventListener('click', function() {
      if (!selectedOutlineId || !outlineMap[selectedOutlineId]) return;
      var o = outlineMap[selectedOutlineId];
      var base = storyBackgroundTextarea.value.trim();
      var block = '【关联大纲】' + o.title + '\n' + (o.content || '');
      if (storyBackgroundTextarea) {
        storyBackgroundTextarea.value = base ? base + '\n\n' + block : block;
      }
      hideOutlinePreview();
      alert('已将大纲内容添加到故事背景');
    });
  }

  // 提取角色要素按钮
  if (outlineExtractBtn) {
    outlineExtractBtn.addEventListener('click', function() {
      if (!selectedOutlineId) return;
      var elements = extractCharacterElements(selectedOutlineId);
      if (elements && storyBackgroundTextarea) {
        var extracted = '【大纲角色要素提取】\n';
        if (elements.worldSetting) {
          extracted += '世界设定：\n' + elements.worldSetting + '\n';
        }
        if (elements.characterHints.length > 0) {
          extracted += '角色提示：\n' + elements.characterHints.slice(0, 3).join('\n');
        }
        var base = storyBackgroundTextarea.value.trim();
        storyBackgroundTextarea.value = base ? base + '\n\n' + extracted : extracted;
        hideOutlinePreview();
        alert('已提取角色要素到故事背景');
      }
    });
  }

  // 批量生成模式切换功能
  function switchMode(mode) {
    currentMode = mode;
    if (generationMode) generationMode.value = mode;
    
    if (mode === 'single') {
      // 单角色模式
      if (modeSingleBtn) modeSingleBtn.classList.add('active');
      if (modeBatchBtn) modeBatchBtn.classList.remove('active');
      if (batchConfig) batchConfig.style.display = 'none';
      if (batchResultsPanel) batchResultsPanel.style.display = 'none';
      if (charDetailPanel) charDetailPanel.style.display = 'flex';
      if (rightPanelTitle) rightPanelTitle.textContent = '角色基础信息';
      if (rightPanelHint) rightPanelHint.textContent = '生成完成后将自动解析并填充下方字段';
      if (generateBtn) generateBtn.textContent = '开始生成角色档案';
      
      // 隐藏批量相关按钮
      if (editCharBtn) editCharBtn.style.display = 'none';
      if (backToBatchBtn) backToBatchBtn.style.display = 'none';
      // 单角色模式也显示进度条，但会在生成时显示
      resetProgress();
    } else {
      // 批量生成模式
      if (modeSingleBtn) modeSingleBtn.classList.remove('active');
      if (modeBatchBtn) modeBatchBtn.classList.add('active');
      if (batchConfig) batchConfig.style.display = 'block';
      if (generateBtn) generateBtn.textContent = '开始批量生成角色';
      
      // 重置批量结果
      batchCharacters = [];
      currentBatchIndex = -1;
      updateBatchResultsPanel();
      resetProgress();
    }
  }

  // 批量数量控制按钮
  countBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
      var action = btn.getAttribute('data-action');
      var current = parseInt(batchCountInput.value, 10) || 3;
      if (action === 'minus' && current > 2) {
        batchCountInput.value = current - 1;
      } else if (action === 'plus' && current < 10) {
        batchCountInput.value = current + 1;
      }
      updateBatchCountBadge();
    });
  });

  function updateBatchCountBadge() {
    if (batchCountBadge) {
      var count = batchCountInput ? (parseInt(batchCountInput.value, 10) || 3) : 3;
      batchCountBadge.textContent = batchCharacters.length + '/' + count;
    }
  }

  // 更新批量生成结果面板
  function updateBatchResultsPanel() {
    if (!batchResultsList) return;
    
    batchResultsList.innerHTML = '';
    
    if (batchCharacters.length === 0) {
      batchResultsList.innerHTML = '<div class="batch-empty-hint">点击生成按钮开始批量创建角色</div>';
    } else {
      batchCharacters.forEach(function(char, index) {
        var card = document.createElement('div');
        card.className = 'batch-char-card' + (index === currentBatchIndex ? ' active' : '');
        card.innerHTML = '<div class="batch-char-name">' + (char.name || '角色 ' + (index + 1)) + '</div>' +
                        '<div class="batch-char-type">' + roleTypeLabel(char.role_type || char['角色类型']) + '</div>';
        card.addEventListener('click', function() {
          showBatchCharacterDetail(index);
        });
        batchResultsList.appendChild(card);
      });
    }
    
    updateBatchCountBadge();
  }

  // 显示批量生成的角色详情
  function showBatchCharacterDetail(index) {
    if (index < 0 || index >= batchCharacters.length) return;
    currentBatchIndex = index;
    var char = batchCharacters[index];
    
    // 切换到详情面板
    if (batchResultsPanel) batchResultsPanel.style.display = 'none';
    if (charDetailPanel) charDetailPanel.style.display = 'flex';
    if (rightPanelTitle) rightPanelTitle.textContent = '角色详情 #' + (index + 1);
    if (rightPanelHint) rightPanelHint.textContent = '来自批量生成的角色方案';
    
    // 显示返回按钮
    if (editCharBtn) editCharBtn.style.display = 'inline-flex';
    if (backToBatchBtn) backToBatchBtn.style.display = 'inline-flex';
    
    // 填充角色信息
    fillCharInfoPanel(char);
    updateBatchResultsPanel();
  }

  // 返回批量结果列表
  function backToBatchList() {
    if (batchResultsPanel) batchResultsPanel.style.display = 'block';
    if (charDetailPanel) charDetailPanel.style.display = 'none';
    currentBatchIndex = -1;
    updateBatchResultsPanel();
  }

  // 模式切换事件绑定
  if (modeSingleBtn) {
    modeSingleBtn.addEventListener('click', function() { switchMode('single'); });
  }
  if (modeBatchBtn) {
    modeBatchBtn.addEventListener('click', function() { switchMode('batch'); });
  }
  if (backToBatchBtn) {
    backToBatchBtn.addEventListener('click', backToBatchList);
  }

  // 解析批量生成结果
  function parseBatchResults(content) {
    var results = [];
    
    // 方法1：按分隔符解析（=== 角色 #1/3 (主角) ===）
    var separatorPattern = /=== 角色 #(\d+)\/(\d+) \((.+?)\) ===\s*([\s\S]*?)(?=== 角色 #|$)/g;
    var match;
    var lastIndex = 0;
    
    while ((match = separatorPattern.exec(content)) !== null) {
      var roleContent = match[4];
      var data = tryParseCharacterFromContent(roleContent);
      if (data) {
        // 从分隔符中提取角色类型
        var roleTypeText = match[3];
        if (roleTypeText.indexOf('主角') !== -1) data.role_type = 'protagonist';
        else if (roleTypeText.indexOf('配角') !== -1) data.role_type = 'supporting';
        else if (roleTypeText.indexOf('反派') !== -1) data.role_type = 'antagonist';
        else data.role_type = data.role_type || 'other';
        
        results.push(data);
      }
      lastIndex = match.index + match[0].length;
    }
    
    // 方法2：如果分隔符解析失败，尝试按"角色#"模式解析
    if (results.length === 0) {
      var rolePattern = /[角色#]*(\d+)[\s:：]*([\s\S]*?)(?=[角色#]*\d+[\s:：]|$)/g;
      while ((match = rolePattern.exec(content)) !== null) {
        var roleContent = match[2];
        var data = tryParseCharacterFromContent(roleContent);
        if (data) {
          results.push(data);
        }
      }
    }
    
    // 方法3：如果仍然失败，尝试整体解析为单个角色
    if (results.length === 0) {
      var singleData = tryParseCharacterFromContent(content);
      if (singleData) results.push(singleData);
    }
    
    return results;
  }

  // 处理提交（流式输出）
  if (form && generateBtn && streamOutput) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var formData = new FormData(form);

      // 将"角色定位 / 标签"合并进故事背景，增强可控性
      (function enhanceStoryBackground() {
        var roleTag = formData.get('role_tag') || '';
        var background = formData.get('story_background') || '';
        if (roleTag) {
          background = '【角色定位】' + roleTag + '\n' + background;
          formData.set('story_background', background);
        }
      })();

      // 添加模式参数
      formData.set('mode', currentMode);
      
      // 批量生成模式参数
      if (currentMode === 'batch') {
        var batchCount = batchCountInput ? (parseInt(batchCountInput.value, 10) || 3) : 3;
        formData.set('batch_count', batchCount);
        var batchStrategy = form.querySelector('[name="batch_strategy"]');
        if (batchStrategy) {
          formData.set('batch_strategy', batchStrategy.value || 'diverse');
        }
      }

      // 大纲联动：添加大纲ID
      var outlineInputHidden = document.getElementById('outlineInputHidden');
      var outlineInput = document.getElementById('outlineInput');
      if (outlineInputHidden && outlineInput) {
        var outlineId = outlineInput.value || '';
        if (outlineId) {
          formData.set('outline_id', outlineId);
        }
      }

      resetOutput();
      
      // 批量生成模式初始化
      var batchCount = 1;
      if (currentMode === 'batch') {
        batchCount = batchCountInput ? (parseInt(batchCountInput.value, 10) || 3) : 3;
        batchCharacters = [];
        currentBatchIndex = -1;
        if (batchResultsPanel) batchResultsPanel.style.display = 'block';
        if (charDetailPanel) charDetailPanel.style.display = 'none';
        updateBatchResultsPanel();
        // 初始化进度条
        updateProgress(0, batchCount);
      } else {
        // 单角色模式：显示进度条
        showSingleProgress();
      }
      
      setStatus(currentMode === 'batch' ? '正在批量生成角色...' : '正在生成（流式输出中）...', 'running');
      generateBtn.disabled = true;

      var url = form.getAttribute('action');
      var fullText = '';
      var displayedText = ''; // 已显示的文字（用于打字机效果）
      var currentCharacterText = '';
      var characterSeparator = /=== 角色 #(\d+)\/(\d+) \((.+?)\) ===/g;
      var currentCharIndex = -1;
      var totalChars = batchCount;
      var typewriterSpeed = 10; // 打字机速度（毫秒）
      var typewriterTimer = null;

      fetch(url, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
      })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('网络错误：' + response.status);
          }
          var reader = response.body.getReader();
          var decoder = new TextDecoder('utf-8');

          function read() {
            return reader.read().then(function (result) {
              if (result.done) {
                // 等待打字机效果完成
                function waitForTypewriter() {
                  if (displayedText.length < fullText.length) {
                    // 加速打字机效果，快速完成剩余内容
                    if (typewriterSpeed > 2) {
                      typewriterSpeed = 2;
                    }
                    setTimeout(waitForTypewriter, 50);
                  } else {
                    // 确保所有内容都已显示（过滤代码块）
                    if (streamOutput) {
                      // 过滤代码块
                      function filterCodeBlocks(text) {
                        if (!text || typeof text !== 'string') return text;
                        var filtered = text;
                        filtered = filtered.replace(/```[\w]*\s*\n?/gi, '');
                        filtered = filtered.replace(/```\s*\n?/g, '');
                        filtered = filtered.replace(/\{[^{}]*"[\w]+"\s*:\s*"[^"]*"[^{}]*\}/g, function(match) {
                          if (/[\u4e00-\u9fa5]/.test(match)) {
                            var values = match.match(/:\s*"([^"]+)"/g);
                            if (values) {
                              return values.map(function(v) {
                                return v.replace(/:\s*"/, '').replace(/"$/, '');
                              }).join('\n');
                            }
                            return match;
                          }
                          return '';
                        });
                        var lines = filtered.split('\n');
                        var filteredLines = [];
                        for (var i = 0; i < lines.length; i++) {
                          var line = lines[i].trim();
                          if (!line) {
                            filteredLines.push(lines[i]);
                            continue;
                          }
                          if (line.match(/^[\s]*[{\[].*[}\]]\s*$/) && 
                              !line.match(/[\u4e00-\u9fa5]/) && 
                              line.length > 10 &&
                              (line.includes('"') || line.includes("'"))) {
                            continue;
                          }
                          if (line.match(/^(```|```json|```javascript|```typescript|```python|```markdown)/i)) {
                            continue;
                          }
                          filteredLines.push(lines[i]);
                        }
                        return filteredLines.join('\n');
                      }
                      var filteredFullText = filterCodeBlocks(fullText);
                      streamOutput.textContent = filteredFullText;
                      streamOutput.classList.add('typing-complete');
                    }
                    if (typewriterTimer) {
                      clearTimeout(typewriterTimer);
                      typewriterTimer = null;
                    }
                    
                    setStatus('生成完成', null);
                    if (copyBtn) copyBtn.style.display = fullText ? 'inline-block' : 'none';
                    
                    // 继续处理完成后的逻辑
                    processCompletion();
                  }
                }
                
                function processCompletion() {
                  // 批量模式解析
                  if (currentMode === 'batch') {
                  // 处理最后一个角色的文本
                  if (currentCharacterText && currentCharIndex >= 0) {
                    var parsed = tryParseCharacterFromContent(currentCharacterText);
                    if (parsed) {
                      parsed.role_type = parsed.role_type || 'other';
                      batchCharacters.push(parsed);
                    }
                    // 更新进度条（最后一个角色完成）
                    updateProgress(currentCharIndex + 1, totalChars);
                  } else if (totalChars > 0) {
                    // 如果没有找到分隔符，尝试整体解析
                    var parsedChars = parseBatchResults(fullText);
                    if (parsedChars.length > 0) {
                      batchCharacters = parsedChars;
                      updateProgress(batchCharacters.length, totalChars);
                    }
                  }
                  
                  // 如果解析失败，尝试整体解析
                  if (batchCharacters.length === 0) {
                    batchCharacters = parseBatchResults(fullText);
                    if (batchCharacters.length > 0) {
                      updateProgress(batchCharacters.length, totalChars);
                    }
                  }
                  
                  updateBatchResultsPanel();
                  if (batchCharacters.length > 0) {
                    // 显示第一个角色详情
                    showBatchCharacterDetail(0);
                    // 完成进度条（确保正好100%）
                    updateProgress(totalChars, totalChars);
                  } else {
                    setStatus('批量生成完成，但未能解析出角色数据', 'warning');
                    // 即使解析失败，也要完成进度条
                    if (totalChars > 0) {
                      updateProgress(totalChars, totalChars);
                    }
                  }
                } else {
                  // 单角色模式：确保进度条正好100%（基于实际内容长度）
                  var actualLength = fullText.length;
                  if (actualLength > 0 && progressBarFill && progressText) {
                    // 确保进度条正好100%（基于实际内容长度）
                    progressBarFill.style.width = '100%';
                    progressText.textContent = '100%';
                  }
                  completeSingleProgress();
                  
                  // 最终解析角色信息
                  var parsed = tryParseCharacterFromContent(fullText);
                  if (parsed) fillCharInfoPanel(parsed);
                  
                  // 延迟隐藏进度条，让用户看到100%
                  setTimeout(function() {
                    resetProgress();
                  }, 1500);
                  }
                }
                
                waitForTypewriter();
                return;
              }
              var chunk = decoder.decode(result.value, { stream: true });
              if (chunk) {
                fullText += chunk;
                
                // 过滤代码块和JSON标记的函数
                function filterCodeBlocks(text) {
                  if (!text || typeof text !== 'string') return text;
                  
                  var filtered = text;
                  
                  // 移除markdown代码块标记
                  filtered = filtered.replace(/```[\w]*\s*\n?/gi, '');
                  filtered = filtered.replace(/```\s*\n?/g, '');
                  
                  // 移除JSON代码块（保留有意义的文本内容）
                  // 匹配完整的JSON对象（但保留包含中文的行）
                  filtered = filtered.replace(/\{[^{}]*"[\w]+"\s*:\s*"[^"]*"[^{}]*\}/g, function(match) {
                    // 如果JSON中包含中文，保留；否则移除
                    if (/[\u4e00-\u9fa5]/.test(match)) {
                      // 提取JSON中的值部分
                      var values = match.match(/:\s*"([^"]+)"/g);
                      if (values) {
                        return values.map(function(v) {
                          return v.replace(/:\s*"/, '').replace(/"$/, '');
                        }).join('\n');
                      }
                      return match;
                    }
                    return ''; // 纯JSON，移除
                  });
                  
                  // 移除纯JSON结构行（不包含中文的）
                  var lines = filtered.split('\n');
                  var filteredLines = [];
                  
                  for (var i = 0; i < lines.length; i++) {
                    var line = lines[i].trim();
                    
                    // 跳过空行
                    if (!line) {
                      filteredLines.push(lines[i]);
                      continue;
                    }
                    
                    // 跳过纯JSON结构行（不包含中文）
                    if (line.match(/^[\s]*[{\[].*[}\]]\s*$/) && 
                        !line.match(/[\u4e00-\u9fa5]/) && 
                        line.length > 10 &&
                        (line.includes('"') || line.includes("'"))) {
                      continue; // 跳过纯JSON行
                    }
                    
                    // 跳过明显的代码标记
                    if (line.match(/^(```|```json|```javascript|```typescript|```python|```markdown)/i)) {
                      continue;
                    }
                    
                    filteredLines.push(lines[i]);
                  }
                  
                  return filteredLines.join('\n');
                }
                
                // 打字机效果：使用定时器逐字显示
                if (!typewriterTimer) {
                  function typeNextChar() {
                    if (displayedText.length < fullText.length) {
                      // 每次显示多个字符以提高流畅度（但保持打字机效果）
                      var charsToAdd = Math.min(3, fullText.length - displayedText.length);
                      displayedText += fullText.substring(displayedText.length, displayedText.length + charsToAdd);
                      
                      if (streamOutput) {
                        // 过滤代码块后显示
                        var filteredText = filterCodeBlocks(displayedText);
                        streamOutput.textContent = filteredText;
                        streamOutput.scrollTop = streamOutput.scrollHeight;
                      }
                      
                      // 更新进度条（基于已显示的内容长度）
                      if (currentMode === 'single' && fullText.length > 0) {
                        var progress = (displayedText.length / fullText.length) * 100;
                        if (progressBarFill) progressBarFill.style.width = Math.min(99, progress) + '%';
                        if (progressText) progressText.textContent = Math.round(Math.min(99, progress)) + '%';
                      }
                      
                      typewriterTimer = setTimeout(typeNextChar, typewriterSpeed);
                    } else {
                      // 打字机效果完成
                      if (streamOutput) {
                        // 最终过滤
                        var finalFiltered = filterCodeBlocks(displayedText);
                        streamOutput.textContent = finalFiltered;
                        streamOutput.classList.add('typing-complete');
                      }
                      typewriterTimer = null;
                    }
                  }
                  
                  // 启动打字机效果
                  typeNextChar();
                }
                
                // 单角色模式：实时解析并更新角色信息面板
                if (currentMode === 'single') {
                  var parsed = parseCharacterIncremental(fullText);
                  if (parsed) {
                    fillCharInfoPanel(parsed);
                  }
                  
                  // 进度条更新在打字机效果中处理，这里只做实时解析
                }
                
                // 批量模式：实时解析角色分隔符
                if (currentMode === 'batch') {
                  var match;
                  var lastIndex = 0;
                  characterSeparator.lastIndex = 0;
                  
                  while ((match = characterSeparator.exec(fullText)) !== null) {
                    var charIndex = parseInt(match[1], 10) - 1;
                    totalChars = parseInt(match[2], 10);
                    
                    // 保存上一个角色的文本
                    if (currentCharIndex >= 0 && currentCharacterText) {
                      var parsed = tryParseCharacterFromContent(currentCharacterText);
                      if (parsed) {
                        parsed.role_type = parsed.role_type || 'other';
                        batchCharacters.push(parsed);
                        updateBatchResultsPanel();
                        // 更新进度条（上一个角色已完成）
                        updateProgress(currentCharIndex + 1, totalChars);
                      }
                    }
                    
                    // 开始新角色
                    currentCharIndex = charIndex;
                    currentCharacterText = '';
                    lastIndex = match.index + match[0].length;
                    
                    // 更新状态和进度条
                    setStatus('正在生成角色 ' + (charIndex + 1) + '/' + totalChars + '...', 'running');
                    updateProgress(charIndex, totalChars);
                  }
                  
                  // 更新当前角色的文本（从最后一个分隔符之后的内容）
                  if (currentCharIndex >= 0) {
                    var lastSeparatorIndex = fullText.lastIndexOf('===');
                    if (lastSeparatorIndex >= 0) {
                      var afterSeparator = fullText.substring(lastSeparatorIndex);
                      var separatorMatch = afterSeparator.match(/=== 角色 #\d+\/\d+ .+? ===\s*/);
                      if (separatorMatch) {
                        currentCharacterText = afterSeparator.substring(separatorMatch[0].length);
                      } else {
                        currentCharacterText = afterSeparator;
                      }
                    }
                    
                    // 实时解析当前角色并更新信息面板
                    if (currentCharacterText) {
                      var parsed = parseCharacterIncremental(currentCharacterText);
                      if (parsed) {
                        fillCharInfoPanel(parsed);
                      }
                    }
                  }
                }
              }
              return read();
            });
          }

          return read();
        })
        .catch(function (err) {
          streamOutput.textContent =
            '请求异常：' + (err && err.message ? err.message : '未知错误');
          streamOutput.classList.remove('placeholder');
          setStatus('生成失败', 'error');
          // 生成失败时隐藏进度条
          resetProgress();
        })
        .finally(function () {
          generateBtn.disabled = false;
        });
    });
  }

  // 复制输出
  if (copyBtn && streamOutput) {
    copyBtn.addEventListener('click', function () {
      var text = streamOutput.textContent || '';
      if (!text) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
          alert('已复制到剪贴板');
        });
      } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        try {
          document.execCommand('copy');
        } catch (e) {}
        document.body.removeChild(ta);
        alert('已复制到剪贴板');
      }
    });
  }

  // 保存到角色库：把 lastCharacterData 存进 sessionStorage
  if (saveToLibraryBtn) {
    saveToLibraryBtn.addEventListener('click', function (e) {
      if (!lastCharacterData) return;
      e.preventDefault();
      var d = lastCharacterData;
      var imgPos =
        d.image_prompt_positive ||
        d['正向提示词'] ||
        d['图片正向提示词'] ||
        d.image_prompt ||
        '';
      var imgNeg =
        d.image_prompt_negative || d['反向提示词'] || d['图片反向提示词'] || '';
      var appearance = d.appearance || d['外貌描写'] || d['外貌'] || '';
      if (imgPos || imgNeg) {
        appearance =
          appearance +
          (appearance ? '\n\n' : '') +
          '【AI图片生成】\n正向提示词：' +
          (imgPos || '—') +
          '\n反向提示词：' +
          (imgNeg || '—');
      }
      var normalized = {
        name: d.name || d['姓名'] || '',
        role_type: d.role_type || d['角色类型'] || '',
        age: d.age != null ? d.age : d['年龄'] != null ? d['年龄'] : null,
        gender: d.gender || d['性别'] || 'unknown',
        appearance: appearance,
        personality: Array.isArray(d.personality)
          ? d.personality.join('、')
          : d.personality || d['性格特点'] || d['性格'] || '',
        background: d.background || d['背景故事'] || d['背景'] || '',
        abilities: d.abilities || d['能力特长'] || d['能力'] || '',
        motivation: d.motivation || d['核心动机'] || d['动机'] || ''
      };
      try {
        sessionStorage.setItem('ai_gen_character_data', JSON.stringify(normalized));
      } catch (err) {}
      window.location.href = saveToLibraryBtn.getAttribute('href');
    });
  }

  // 三栏大小可拖动调整
  (function initResizable() {
    var left = root.querySelector('.ai-gen-left');
    var center = root.querySelector('.ai-gen-center');
    var right = root.querySelector('.ai-gen-right');
    var resizers = root.querySelectorAll('.ai-gen-resizer');
    if (!left || !center || !right || !resizers.length) return;

    function setupResizer(resizer, paneA, paneB) {
      if (!resizer || !paneA || !paneB) return;
      var startX, startWidthA, startWidthB;

      function onMouseMove(e) {
        var dx = e.clientX - startX;
        var newWidthA = startWidthA + dx;
        var newWidthB = startWidthB - dx;
        var minA = 220;
        var minB = 260;
        if (newWidthA < minA || newWidthB < minB) return;
        paneA.style.width = newWidthA + 'px';
        paneB.style.width = newWidthB + 'px';
      }

      function onMouseUp() {
        document.removeEventListener('mousemove', onMouseMove);
        document.removeEventListener('mouseup', onMouseUp);
      }

      resizer.addEventListener('mousedown', function (e) {
        e.preventDefault();
        startX = e.clientX;
        startWidthA = paneA.getBoundingClientRect().width;
        startWidthB = paneB.getBoundingClientRect().width;
        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', onMouseUp);
      });
    }

    var leftResizer = root.querySelector('[data-resizer="left-center"]');
    var rightResizer = root.querySelector('[data-resizer="center-right"]');
    setupResizer(leftResizer, left, center);
    setupResizer(rightResizer, center, right);
  })();
})();

