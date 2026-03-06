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

  // 进度条（仅生成中显示）
  var progressBarContainer = document.getElementById('progressBarContainer');
  var progressBarFill = document.getElementById('progressBarFill');
  var progressText = document.getElementById('progressText');

  // 调整大小相关
  var leftResizer = document.getElementById('leftResizer');
  var rightResizer = document.getElementById('rightResizer');
  var leftPane = root.querySelector('.ai-gen-left');
  var centerPane = root.querySelector('.ai-gen-center');
  var rightPane = root.querySelector('.ai-gen-right');

  var currentMode = 'single';
  var batchCharacters = [];
  var currentBatchIndex = -1;
  var lastCharacterData = null;
  var modelInput = document.getElementById('modelInput');
  var modelSelectRoot = document.getElementById('modelSelect');
  var roleTypeInput = document.getElementById('roleTypeInput');
  var batchStrategyInput = document.getElementById('batchStrategyInput');
  var roleTagInput = document.querySelector('input[name="role_tag"]');
  var personalityHintsTextarea = document.querySelector('textarea[name="personality_hints"]');
  var storyFunctionTextarea = document.querySelector('textarea[name="story_function"]');

  function setStatus(text, className) {
    if (!streamStatus) return;
    streamStatus.textContent = text;
    streamStatus.className = 'stream-status' + (className ? ' ' + className : '');
  }

  function setInvalid(el, invalid) {
    if (!el) return;
    el.classList.toggle('is-invalid', !!invalid);
  }

  function getMissingRequiredFields() {
    var missing = [];

    var modelVal = modelInput ? (modelInput.value || '').trim() : '';
    if (!modelVal) missing.push({ key: 'model', label: '模型选择', el: modelSelectRoot });

    var roleTypeVal = roleTypeInput ? (roleTypeInput.value || '').trim() : '';
    if (!roleTypeVal) {
      var roleRoot = document.getElementById('roleTypeSelect');
      missing.push({ key: 'role_type', label: '角色类型', el: roleRoot });
    }

    var roleTagVal = roleTagInput ? (roleTagInput.value || '').trim() : '';
    if (!roleTagVal) missing.push({ key: 'role_tag', label: '角色定位 / 标签', el: roleTagInput });

    var bgVal = storyBackgroundTextarea ? (storyBackgroundTextarea.value || '').trim() : '';
    if (!bgVal) missing.push({ key: 'story_background', label: '故事背景', el: storyBackgroundTextarea });

    var phVal = personalityHintsTextarea ? (personalityHintsTextarea.value || '').trim() : '';
    if (!phVal) missing.push({ key: 'personality_hints', label: '性格特点提示', el: personalityHintsTextarea });

    var sfVal = storyFunctionTextarea ? (storyFunctionTextarea.value || '').trim() : '';
    if (!sfVal) missing.push({ key: 'story_function', label: '故事作用 / 核心需求', el: storyFunctionTextarea });

    if (currentMode === 'batch') {
      var bc = batchCountInput ? parseInt(batchCountInput.value || '0', 10) : 0;
      if (!(bc >= 2)) missing.push({ key: 'batch_count', label: '批量生成数量', el: batchCountInput });

      var bsVal = batchStrategyInput ? (batchStrategyInput.value || '').trim() : '';
      if (!bsVal) {
        var bsRoot = document.getElementById('batchStrategySelect');
        missing.push({ key: 'batch_strategy', label: '批量生成策略', el: bsRoot });
      }
    }

    return missing;
  }

  function updateRequiredState() {
    var ok = true;

    // 模型（必填）
    var modelVal = modelInput ? (modelInput.value || '').trim() : '';
    var modelOk = !!modelVal;
    ok = ok && modelOk;
    setInvalid(modelSelectRoot, !modelOk);

    // 角色类型（必填：默认有值，但仍校验）
    var roleTypeVal = roleTypeInput ? (roleTypeInput.value || '').trim() : '';
    var roleTypeOk = !!roleTypeVal;
    ok = ok && roleTypeOk;

    // 角色定位/标签（必填）
    var roleTagVal = roleTagInput ? (roleTagInput.value || '').trim() : '';
    var roleTagOk = !!roleTagVal;
    ok = ok && roleTagOk;
    if (roleTagInput) roleTagInput.classList.toggle('is-invalid', !roleTagOk);

    // 故事背景（必填）
    var bgVal = storyBackgroundTextarea ? (storyBackgroundTextarea.value || '').trim() : '';
    var bgOk = !!bgVal;
    ok = ok && bgOk;
    if (storyBackgroundTextarea) storyBackgroundTextarea.classList.toggle('is-invalid', !bgOk);

    // 性格特点提示（必填）
    var phVal = personalityHintsTextarea ? (personalityHintsTextarea.value || '').trim() : '';
    var phOk = !!phVal;
    ok = ok && phOk;
    if (personalityHintsTextarea) personalityHintsTextarea.classList.toggle('is-invalid', !phOk);

    // 故事作用/核心需求（必填）
    var sfVal = storyFunctionTextarea ? (storyFunctionTextarea.value || '').trim() : '';
    var sfOk = !!sfVal;
    ok = ok && sfOk;
    if (storyFunctionTextarea) storyFunctionTextarea.classList.toggle('is-invalid', !sfOk);

    // 批量模式额外必填：数量与策略
    if (currentMode === 'batch') {
      var bc = batchCountInput ? parseInt(batchCountInput.value || '0', 10) : 0;
      var bcOk = bc >= 2;
      ok = ok && bcOk;
      if (batchCountInput) batchCountInput.classList.toggle('is-invalid', !bcOk);

      var bsVal = batchStrategyInput ? (batchStrategyInput.value || '').trim() : '';
      var bsOk = !!bsVal;
      ok = ok && bsOk;
    }

    if (generateBtn) generateBtn.disabled = !ok;
    return ok;
  }

  function scrollToEl(el) {
    if (!el) return;
    try {
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } catch (e) {}
  }

  function bindRequiredListeners() {
    function onAnyChange() {
      updateRequiredState();
    }

    if (roleTagInput) roleTagInput.addEventListener('input', onAnyChange);
    if (storyBackgroundTextarea) storyBackgroundTextarea.addEventListener('input', onAnyChange);
    if (personalityHintsTextarea) personalityHintsTextarea.addEventListener('input', onAnyChange);
    if (storyFunctionTextarea) storyFunctionTextarea.addEventListener('input', onAnyChange);
    if (batchCountInput) batchCountInput.addEventListener('input', onAnyChange);
    if (batchCountInput) batchCountInput.addEventListener('change', onAnyChange);
  }

  function cleanTextForDisplay(text) {
    if (!text) return '';
    var t = String(text);
    // 移除 ```xxx ... ``` 代码块（含 json）
    t = t.replace(/```[\s\S]*?```/g, '');
    // 移除常见“以下是JSON/JSON格式”提示句（尽量不伤及正常描述）
    t = t.replace(/以下是[^\n]*JSON[^\n]*\n?/gi, '');
    // 清理多余空行
    t = t.replace(/\n{3,}/g, '\n\n').trim();
    return t;
  }

  function resetOutput() {
    if (!streamOutput) return;
    streamOutput.textContent = '';
    streamOutput.classList.remove('placeholder');
    if (copyBtn) copyBtn.style.display = 'none';
    lastCharacterData = null;
    clearCharInfoPanel();
    hideProgress();
  }

  function showProgress() {
    if (!progressBarContainer) return;
    progressBarContainer.style.display = 'block';
  }

  function hideProgress() {
    if (!progressBarContainer) return;
    progressBarContainer.style.display = 'none';
    if (progressBarFill) progressBarFill.style.width = '0%';
    if (progressText) progressText.textContent = '';
  }

  function setProgressPercent(pct) {
    if (!progressBarContainer || !progressBarFill || !progressText) return;
    var p = Math.min(100, Math.max(0, pct));
    showProgress();
    progressBarFill.style.width = p.toFixed(1).replace(/\.0$/, '') + '%';
    progressText.textContent = Math.round(p) + '%';
  }

  function updateStreamingProgress(charLen) {
    // 估算长度，避免太早到 100；结束时再强制 100%
    var estimatedTotal = currentMode === 'batch' ? 9000 : 2500;
    var p = (charLen / estimatedTotal) * 100;
    if (p < 2) p = 2;
    if (p > 99) p = 99;
    setProgressPercent(p);
  }

  function setCharInfo(id, text) {
    var el = document.getElementById(id);
    if (!el) return;
    el.textContent = text || '—';
    el.classList.toggle('empty', !text || text === '—');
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

  function normalizeGender(v) {
    if (!v) return '';
    var s = String(v).trim();
    if (/^(男|男性)$/i.test(s) || /male/i.test(s)) return 'male';
    if (/^(女|女性)$/i.test(s) || /female/i.test(s)) return 'female';
    if (/未知|unknown/i.test(s)) return 'unknown';
    return s;
  }

  function pick(obj, keys) {
    if (!obj || typeof obj !== 'object') return undefined;
    for (var i = 0; i < keys.length; i++) {
      var k = keys[i];
      if (obj[k] != null && obj[k] !== '') return obj[k];
    }
    return undefined;
  }

  // 支持“扁平字段”与“角色档案/基本信息/外貌描写...”多层结构的统一抽取
  function normalizeCharacterData(raw) {
    if (!raw || typeof raw !== 'object') return null;

    // 兼容：最外层 { "角色档案": {...} }
    var doc = raw['角色档案'] || raw.character_profile || raw.profile || raw;
    if (!doc || typeof doc !== 'object') doc = raw;

    var base = doc['基本信息'] || doc.basic_info || doc.base || doc;
    var appearanceObj = doc['外貌描写'] || doc.appearance || {};
    var personalityObj = doc['性格特征'] || doc.personality || {};
    var backgroundObj = doc['背景故事'] || doc.background || {};
    var abilitiesObj = doc['能力特长'] || doc.abilities || {};
    var motivationObj = doc['人物动机'] || doc.motivation || {};

    var name = pick(raw, ['name', '姓名']) || pick(base, ['name', '姓名']) || pick(doc, ['name', '姓名']);
    var age = pick(raw, ['age', '年龄']);
    if (age == null) age = pick(base, ['age', '年龄']);

    var gender = pick(raw, ['gender', '性别']);
    if (gender == null) gender = pick(base, ['gender', '性别']);
    gender = normalizeGender(gender);

    var roleType = pick(raw, ['role_type', '角色类型']) || pick(base, ['role_type', '角色类型']);
    if (!roleType) roleType = pick(base, ['职业', '职业/身份', '身份']);

    var appearance =
      pick(raw, ['appearance', '外貌描写', '外貌']) ||
      pick(appearanceObj, ['整体形象', '外貌', '面部特征', '发型与着装', '标志性物品']);
    if (appearanceObj && typeof appearanceObj === 'object' && !pick(raw, ['appearance', '外貌描写', '外貌'])) {
      var parts = [];
      if (appearanceObj['整体形象']) parts.push('整体形象：' + appearanceObj['整体形象']);
      if (appearanceObj['面部特征']) parts.push('面部特征：' + appearanceObj['面部特征']);
      if (appearanceObj['发型与着装']) parts.push('发型与着装：' + appearanceObj['发型与着装']);
      if (appearanceObj['标志性物品']) parts.push('标志性物品：' + appearanceObj['标志性物品']);
      if (parts.length) appearance = parts.join('\n');
    }

    var personality = pick(raw, ['personality', '性格特点', '性格']) || '';
    if (personalityObj && typeof personalityObj === 'object' && !pick(raw, ['personality', '性格特点', '性格'])) {
      var p = [];
      if (Array.isArray(personalityObj['优点']) && personalityObj['优点'].length)
        p.push('优点：' + personalityObj['优点'].join('；'));
      if (Array.isArray(personalityObj['缺点']) && personalityObj['缺点'].length)
        p.push('缺点：' + personalityObj['缺点'].join('；'));
      if (personalityObj['矛盾点']) p.push('矛盾点：' + personalityObj['矛盾点']);
      if (p.length) personality = p.join('\n');
    }

    var background = pick(raw, ['background', '背景故事', '背景']) || '';
    if (backgroundObj && typeof backgroundObj === 'object' && !pick(raw, ['background', '背景故事', '背景'])) {
      var b = [];
      if (backgroundObj['成长经历']) b.push('成长经历：' + backgroundObj['成长经历']);
      if (backgroundObj['关键事件']) b.push('关键事件：' + backgroundObj['关键事件']);
      if (b.length) background = b.join('\n');
    }

    var abilities = pick(raw, ['abilities', '能力特长', '能力']) || '';
    if (abilitiesObj && typeof abilitiesObj === 'object' && !pick(raw, ['abilities', '能力特长', '能力'])) {
      var a = [];
      if (Array.isArray(abilitiesObj['擅长']) && abilitiesObj['擅长'].length)
        a.push('擅长：' + abilitiesObj['擅长'].join('；'));
      if (Array.isArray(abilitiesObj['弱点']) && abilitiesObj['弱点'].length)
        a.push('弱点：' + abilitiesObj['弱点'].join('；'));
      if (a.length) abilities = a.join('\n');
    }

    var motivation = pick(raw, ['motivation', '核心动机', '动机']) || '';
    if (motivationObj && typeof motivationObj === 'object' && !pick(raw, ['motivation', '核心动机', '动机'])) {
      var m = [];
      if (motivationObj['核心追求']) m.push('核心追求：' + motivationObj['核心追求']);
      if (motivationObj['深层恐惧']) m.push('深层恐惧：' + motivationObj['深层恐惧']);
      if (motivationObj['价值观']) m.push('价值观：' + motivationObj['价值观']);
      if (m.length) motivation = m.join('\n');
    }

    var imagePromptPositive =
      pick(raw, ['image_prompt_positive', '正向提示词', '图片正向提示词', 'image_prompt']) || '';
    var imagePromptNegative =
      pick(raw, ['image_prompt_negative', '反向提示词', '图片反向提示词']) || '';

    var out = {
      name: name || '',
      role_type: roleType || '',
      age: age != null && age !== '' ? Number(age) : null,
      gender: gender || '',
      appearance: appearance || '',
      personality: personality || '',
      background: background || '',
      abilities: abilities || '',
      motivation: motivation || '',
      image_prompt_positive: imagePromptPositive || '',
      image_prompt_negative: imagePromptNegative || ''
    };

    if (
      !out.name &&
      !out.appearance &&
      !out.personality &&
      !out.background &&
      !out.abilities &&
      !out.motivation
    ) {
      return null;
    }
    return out;
  }

  function fillCharInfoPanel(data) {
    if (!data) return;
    var normalized = normalizeCharacterData(data);
    if (!normalized) return;
    lastCharacterData = normalized;
    var name = normalized.name || '';
    var roleType = normalized.role_type || '';
    var age = normalized.age != null ? normalized.age : '';
    var gender = normalized.gender || '';
    var appearance = normalized.appearance || '';
    var personality = normalized.personality;
    if (Array.isArray(personality)) personality = personality.join('、');
    else if (personality == null) personality = '';
    var background = normalized.background || '';
    var abilities = normalized.abilities || '';
    var motivation = normalized.motivation || '';
    var imagePromptPositive =
      normalized.image_prompt_positive || normalized.image_prompt || '';
    var imagePromptNegative =
      normalized.image_prompt_negative || '';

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

  function displayFromFullText(fullText) {
    var cleaned = cleanTextForDisplay(fullText);
    if (cleaned && cleaned.length > 20) return cleaned;

    var parsed = tryParseCharacterFromContent(fullText);
    var normalized = parsed ? normalizeCharacterData(parsed) : null;
    if (!normalized) return cleaned || '';

    var lines = [];
    if (normalized.name) lines.push('姓名：' + normalized.name);
    if (normalized.age != null || normalized.gender) {
      var ag = [];
      if (normalized.age != null) ag.push(normalized.age + '岁');
      if (normalized.gender) ag.push(genderLabel(normalized.gender));
      if (ag.length) lines.push('年龄/性别：' + ag.join(' / '));
    }
    if (normalized.role_type) lines.push('角色类型/职业：' + normalized.role_type);
    if (normalized.appearance) lines.push('\n【外貌描写】\n' + normalized.appearance);
    if (normalized.personality) lines.push('\n【性格特征】\n' + normalized.personality);
    if (normalized.background) lines.push('\n【背景故事】\n' + normalized.background);
    if (normalized.abilities) lines.push('\n【能力特长】\n' + normalized.abilities);
    if (normalized.motivation) lines.push('\n【人物动机】\n' + normalized.motivation);
    return lines.join('\n');
  }

  // 初始化自定义下拉：模型
  if (window.AICustomSelect) {
    window.AICustomSelect.init({
      rootId: 'modelSelect',
      inputId: 'modelInput',
      storageKey: 'ai_gen_last_model',
      placeholder: '请选择模型',
      onChange: function () {
        updateRequiredState();
      }
    });
  }

  // 首次进入页面：根据 storage/默认值同步必填状态
  updateRequiredState();

  if (modelInput) {
    modelInput.addEventListener('change', function () {
      updateRequiredState();
    });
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
    
    var worldKeywords = ['世界', '大陆', '帝国', '王国', '时代', '时期', '背景', '设定'];
    var lines = content.split('\n');
    lines.forEach(function(line) {
      worldKeywords.forEach(function(kw) {
        if (line.indexOf(kw) !== -1 && line.length < 100) {
          elements.worldSetting += line + '\n';
        }
      });
    });
    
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

  // 初始化自定义下拉：大纲（始终初始化：即使没有大纲也要能点开看到“不关联大纲/暂无大纲”）
  var outlineInputHidden = document.getElementById('outlineInputHidden'); // 表单提交用 outline_id
  var outlineSelectRoot = document.getElementById('outlineSelect');
  if (outlineSelectRoot && window.AICustomSelect) {
    window.AICustomSelect.init({
      rootId: 'outlineSelect',
      inputId: 'outlineInput', // 组件内部使用的隐藏input
      placeholder: '不关联大纲',
      onChange: function (id) {
        // 同步到表单字段（后端读取 outline_id）
        if (outlineInputHidden) outlineInputHidden.value = id || '';

        if (!id || !outlineMap[id]) {
          hideOutlinePreview();
          return;
        }
        showOutlinePreview(id);
      }
    });
  }

  // 初始化自定义下拉：角色类型（之前没初始化，导致点击无反应）
  var roleTypeSelectRoot = document.getElementById('roleTypeSelect');
  if (roleTypeSelectRoot && window.AICustomSelect) {
    window.AICustomSelect.init({
      rootId: 'roleTypeSelect',
      inputId: 'roleTypeInput',
      placeholder: '主角',
      onChange: function () {
        updateRequiredState();
      }
    });
  }

  // 初始化自定义下拉：批量生成策略（之前没初始化，导致点击无反应）
  var batchStrategySelectRoot = document.getElementById('batchStrategySelect');
  if (batchStrategySelectRoot && window.AICustomSelect) {
    window.AICustomSelect.init({
      rootId: 'batchStrategySelect',
      inputId: 'batchStrategyInput',
      placeholder: '多样化（性格、背景各异）',
      onChange: function () {
        updateRequiredState();
      }
    });
  }

  // 大纲预览面板事件绑定
  if (outlinePreviewClose) {
    outlinePreviewClose.addEventListener('click', hideOutlinePreview);
  }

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
      if (modeSingleBtn) modeSingleBtn.classList.add('active');
      if (modeBatchBtn) modeBatchBtn.classList.remove('active');
      if (batchConfig) batchConfig.style.display = 'none';
      if (batchResultsPanel) batchResultsPanel.style.display = 'none';
      if (charDetailPanel) charDetailPanel.style.display = 'flex';
      if (rightPanelTitle) rightPanelTitle.textContent = '角色基础信息';
      if (rightPanelHint) rightPanelHint.textContent = '生成完成后将自动解析并填充下方字段';
      if (generateBtn) generateBtn.textContent = '开始生成角色档案';
      if (editCharBtn) editCharBtn.style.display = 'none';
      if (backToBatchBtn) backToBatchBtn.style.display = 'none';
    } else {
      if (modeSingleBtn) modeSingleBtn.classList.remove('active');
      if (modeBatchBtn) modeBatchBtn.classList.add('active');
      if (batchConfig) batchConfig.style.display = 'block';
      if (generateBtn) generateBtn.textContent = '开始批量生成角色';
      batchCharacters = [];
      currentBatchIndex = -1;
      updateBatchResultsPanel();
    }
    updateRequiredState();
  }

  // 表单必填校验：未选模型不允许提交
  if (form) {
    form.addEventListener('submit', function (e) {
      var ok = updateRequiredState();
      if (!ok) {
        e.preventDefault();
        var missing = getMissingRequiredFields();
        var msg =
          missing && missing.length
            ? '请先填写必填项：' + missing.map(function (m) { return m.label; }).join('、')
            : '请先填写所有必填项';
        setStatus(msg, 'error');
        if (missing && missing[0] && missing[0].el) scrollToEl(missing[0].el);
      }
    });
  }

  // 绑定必填项实时校验
  bindRequiredListeners();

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

  function showBatchCharacterDetail(index) {
    if (index < 0 || index >= batchCharacters.length) return;
    currentBatchIndex = index;
    var char = batchCharacters[index];
    if (batchResultsPanel) batchResultsPanel.style.display = 'none';
    if (charDetailPanel) charDetailPanel.style.display = 'flex';
    if (rightPanelTitle) rightPanelTitle.textContent = '角色详情 #' + (index + 1);
    if (rightPanelHint) rightPanelHint.textContent = '来自批量生成的角色方案';
    if (editCharBtn) editCharBtn.style.display = 'inline-flex';
    if (backToBatchBtn) backToBatchBtn.style.display = 'inline-flex';
    fillCharInfoPanel(char);
    updateBatchResultsPanel();
  }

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

  function parseBatchResults(content) {
    var results = [];
    var rolePattern = /[角色#]*(\d+)[\s:：]*([\s\S]*?)(?=[角色#]*\d+[\s:：]|$)/g;
    var match;
    while ((match = rolePattern.exec(content)) !== null) {
      var roleContent = match[2];
      var data = tryParseCharacterFromContent(roleContent);
      if (data) results.push(data);
    }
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

      (function enhanceStoryBackground() {
        var roleTag = formData.get('role_tag') || '';
        var background = formData.get('story_background') || '';
        if (roleTag) {
          background = '【角色定位】' + roleTag + '\n' + background;
          formData.set('story_background', background);
        }
      })();

      resetOutput();
      // 仅生成中显示进度
      setProgressPercent(2);
      
      if (currentMode === 'batch') {
        batchCharacters = [];
        currentBatchIndex = -1;
        if (batchResultsPanel) batchResultsPanel.style.display = 'block';
        if (charDetailPanel) charDetailPanel.style.display = 'none';
        updateBatchResultsPanel();
      }
      
      setStatus(currentMode === 'batch' ? '正在批量生成角色...' : '正在生成（流式输出中）...', 'running');
      generateBtn.disabled = true;

      var url = form.getAttribute('action');
      var fullText = '';
      var lastFillAt = 0;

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
                setStatus('生成完成', null);
                if (copyBtn) copyBtn.style.display = fullText ? 'inline-block' : 'none';
                setProgressPercent(100);
                // 完成后不需要显示任何东西：短暂展示 100% 后隐藏
                setTimeout(hideProgress, 300);
                if (currentMode === 'batch') {
                  batchCharacters = parseBatchResults(fullText);
                  updateBatchResultsPanel();
                  if (batchCharacters.length > 0) {
                    showBatchCharacterDetail(0);
                  }
                } else {
                  var parsed = tryParseCharacterFromContent(fullText);
                  if (parsed) fillCharInfoPanel(parsed);
                }
                return;
              }
              var chunk = decoder.decode(result.value, { stream: true });
              if (chunk) {
                fullText += chunk;
                streamOutput.textContent = displayFromFullText(fullText);
                streamOutput.scrollTop = streamOutput.scrollHeight;
                updateStreamingProgress(fullText.length);

                // 实时自动填充（节流）
                var now = Date.now();
                if (now - lastFillAt > 250) {
                  lastFillAt = now;
                  var parsed = tryParseCharacterFromContent(fullText);
                  var normalized = parsed ? normalizeCharacterData(parsed) : null;
                  if (normalized) fillCharInfoPanel(normalized);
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
          hideProgress();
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

  // 保存到角色库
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

  // 三栏大小可拖动调整 - 改进版
  function initResizable() {
    if (!leftPane || !centerPane || !rightPane) return;

    var minLeftWidth = 280;
    var minCenterWidth = 300;
    var minRightWidth = 320;
    var containerWidth = root.querySelector('.ai-gen-body').offsetWidth;

    function setupResizer(resizer, leftPane, rightPane, minLeft, minRight) {
      if (!resizer) return;
      
      var startX, startLeftWidth, startRightWidth;
      var isResizing = false;

      function onMouseMove(e) {
        if (!isResizing) return;
        var dx = e.clientX - startX;
        var newLeftWidth = startLeftWidth + dx;
        var newRightWidth = startRightWidth - dx;
        
        if (newLeftWidth < minLeft) {
          newLeftWidth = minLeft;
          newRightWidth = startLeftWidth + startRightWidth - minLeft;
        }
        if (newRightWidth < minRight) {
          newRightWidth = minRight;
          newLeftWidth = startLeftWidth + startRightWidth - minRight;
        }
        
        leftPane.style.width = newLeftWidth + 'px';
        leftPane.style.flex = 'none';
        rightPane.style.width = newRightWidth + 'px';
        rightPane.style.flex = 'none';
      }

      function onMouseUp() {
        isResizing = false;
        document.body.style.cursor = '';
        document.body.style.userSelect = '';
        document.removeEventListener('mousemove', onMouseMove);
        document.removeEventListener('mouseup', onMouseUp);
      }

      resizer.addEventListener('mousedown', function (e) {
        e.preventDefault();
        isResizing = true;
        startX = e.clientX;
        startLeftWidth = leftPane.getBoundingClientRect().width;
        startRightWidth = rightPane.getBoundingClientRect().width;
        document.body.style.cursor = 'col-resize';
        document.body.style.userSelect = 'none';
        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', onMouseUp);
      });
    }

    // 左侧调整器：调整左栏和中间栏
    if (leftResizer) {
      setupResizer(leftResizer, leftPane, centerPane, minLeftWidth, minCenterWidth);
    }
    
    // 右侧调整器：调整中间栏和右栏  
    if (rightResizer) {
      setupResizer(rightResizer, centerPane, rightPane, minCenterWidth, minRightWidth);
    }
  }

  // 延迟初始化以确保DOM完全渲染
  setTimeout(initResizable, 100);
})();
