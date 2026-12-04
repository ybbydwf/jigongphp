/* 记一笔 */
(function () {
  'use strict';

  var DATA = window.RECORD_DATA || { projects: [], members: [], projectId: 0, today: '' };
  var ATT_QTY = { full: 1, half_am: 0.5, half_pm: 0.5, rest: 0 };
  var HOURS_PER_WORKDAY = Number(DATA.hoursPerWorkday) || 10; // 工地按 10 小时算 1 个工

  var state = {
    type: 'point',
    projectId: DATA.projectId || 0,
    dates: [DATA.today],
    dateMode: 'multi',
    attendance: 'full',
    customQty: 1,
    overtime: 0,
    customOt: 0,
    selected: {},
    expenses: [],
    images: [],
    saving: false
  };

  DATA.members.forEach(function (m) { state.selected[m.id] = true; });

  /* ---------- 项目 ---------- */
  function projectName(id) {
    for (var i = 0; i < DATA.projects.length; i++) {
      if (DATA.projects[i].id === id) { return DATA.projects[i].name; }
    }
    return '';
  }

  function renderProject() {
    $('projectText').textContent = projectName(state.projectId) || '请选择';
  }

  function renderProjectList() {
    var box = $('projectList');
    if (!DATA.projects.length) {
      box.innerHTML = '<div class="empty">还没有项目，点右上角创建</div>';
      return;
    }
    box.innerHTML = DATA.projects.map(function (p) {
      return '<div class="sheet-item" data-id="' + p.id + '" style="' +
        (p.id === state.projectId ? 'color:#2f6be6;font-weight:600' : '') + '">' + escapeHtml(p.name) + '</div>';
    }).join('');
  }

  $('rowProject').addEventListener('click', function () {
    renderProjectList();
    openSheet('sheetProject');
  });

  $('projectList').addEventListener('click', function (e) {
    var item = e.target.closest('[data-id]');
    if (!item) { return; }
    state.projectId = Number(item.getAttribute('data-id'));
    qtyCache = {};
    renderProject();
    closeSheet('sheetProject');
    loadProjectMembers(state.projectId);
  });

  $('btnCreateProject').addEventListener('click', function () {
    $('newProjectName').value = '';
    closeSheet('sheetProject');
    openSheet('sheetProjectForm');
    setTimeout(function () { $('newProjectName').focus(); }, 100);
  });

  $('btnSaveProject').addEventListener('click', function () {
    var name = $('newProjectName').value.trim();
    if (!name) { toast('请输入项目名称'); return; }
    apiPost('admin/project_api.php?action=add', { name: name }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '创建失败'); return; }
      DATA.projects.push({ id: res.data.id, name: res.data.name });
      state.projectId = res.data.id;
      qtyCache = {};
      renderProject();
      closeSheet('sheetProjectForm');
      loadProjectMembers(state.projectId);
      toast('项目已创建');
    });
  });

  /* ---------- 日期 ---------- */
  function fmtDate(d) {
    return d.getFullYear() + '年' + (d.getMonth() + 1) + '月' + d.getDate() + '日';
  }

  function renderDate() {
    if (state.dates.length === 1) {
      $('dateText').textContent = fmtDate(new Date(state.dates[0] + 'T00:00:00'));
    } else {
      $('dateText').textContent = state.dates.length + ' 天';
    }
  }

  var calYear = 0, calMonth = 0;
  var dayQty = {};
  var qtyCache = {};

  function monthKey() {
    return calYear + '-' + String(calMonth + 1).padStart(2, '0');
  }

  /* 读取当前项目当月每天的已记工数 */
  function loadDayQty(cb) {
    var key = monthKey();
    var pid = state.projectId;
    var cacheKey = pid + '|' + key;
    if (qtyCache[cacheKey]) {
      dayQty = qtyCache[cacheKey];
      if (cb) { cb(); }
      return;
    }
    apiGet('admin/record_api.php?action=day_summary&project_id=' + pid + '&month=' + key).then(function (res) {
      if (pid !== state.projectId || key !== monthKey()) { return; }
      var map = {};
      if (res.code === 0 && res.data) {
        Object.keys(res.data).forEach(function (d) { map[d] = Number(res.data[d].qty) || 0; });
      }
      qtyCache[cacheKey] = map;
      dayQty = map;
      if (cb) { cb(); }
    });
  }

  function renderCalendar() {
    var first = new Date(calYear, calMonth, 1);
    var startDay = (first.getDay() + 6) % 7; // 周一为 0
    var days = new Date(calYear, calMonth + 1, 0).getDate();
    $('calMonth').textContent = calYear + '年' + (calMonth + 1) + '月';

    var html = '';
    for (var i = 0; i < startDay; i++) {
      html += '<div class="cal-day empty"></div>';
    }
    for (var d = 1; d <= days; d++) {
      var ds = calYear + '-' + String(calMonth + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
      var on = state.dates.indexOf(ds) !== -1;
      var qty = Number(dayQty[ds]) || 0;
      html += '<div class="cal-day' + (on ? ' picked' : '') + (qty > 0 ? ' has-data' : '') + '" data-date="' + ds + '">' +
        '<span class="d-num">' + d + '</span>' +
        '<span class="d-info' + (qty > 0 ? '' : ' d-rest') + '">' + (qty > 0 ? numText(qty) + '个工' : '休') + '</span></div>';
    }
    $('calGrid').innerHTML = html;
    $('dateTip').textContent = '已选 ' + state.dates.length + ' 天';
  }

  $('rowDate').addEventListener('click', function () {
    var base = new Date(state.dates[0] + 'T00:00:00');
    calYear = base.getFullYear();
    calMonth = base.getMonth();
    renderCalendar();
    openSheet('sheetDate');
    loadDayQty(renderCalendar);
  });

  $('dateMode').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-mode]');
    if (!btn) { return; }
    state.dateMode = btn.getAttribute('data-mode');
    Array.prototype.forEach.call($('dateMode').children, function (b) { b.classList.remove('active'); });
    btn.classList.add('active');
  });

  $('calPrev').addEventListener('click', function () {
    calMonth--;
    if (calMonth < 0) { calMonth = 11; calYear--; }
    renderCalendar();
    loadDayQty(renderCalendar);
  });
  $('calNext').addEventListener('click', function () {
    calMonth++;
    if (calMonth > 11) { calMonth = 0; calYear++; }
    renderCalendar();
    loadDayQty(renderCalendar);
  });

  $('calGrid').addEventListener('click', function (e) {
    var cell = e.target.closest('[data-date]');
    if (!cell) { return; }
    var ds = cell.getAttribute('data-date');
    if (state.dateMode === 'single') {
      state.dates = [ds];
    } else {
      var idx = state.dates.indexOf(ds);
      if (idx === -1) { state.dates.push(ds); } else { state.dates.splice(idx, 1); }
    }
    renderDate();
    renderCalendar();
  });

  $('btnDateOk').addEventListener('click', function () {
    if (!state.dates.length) { toast('请至少选择一天'); return; }
    state.dates.sort();
    renderDate();
    closeSheet('sheetDate');
  });

  /* ---------- 成员 ---------- */
  // 切换项目后重新加载该项目的成员（共享项目显示项目所有者的成员）
  function loadProjectMembers(pid) {
    if (!pid) { return; }
    apiGet('admin/member_api.php?action=list&project_id=' + pid).then(function (res) {
      if (res.code !== 0 || pid !== state.projectId) { return; }
      DATA.members = (res.data || []).map(function (m) {
        return {
          id: m.id, name: m.name, avatar: m.avatar, jobType: m.jobType,
          wage: m.wage, hours: m.hours, isDefault: m.isDefault
        };
      });
      state.selected = {};
      DATA.members.forEach(function (m) { state.selected[m.id] = true; });
      renderMembers();
      syncCheckAll();
      updateTotal();
    });
  }

  function renderMembers() {
    var box = $('memberGrid');
    if (!DATA.members.length) {
      box.innerHTML = '<p style="font-size:13px;color:#b3b3ba">暂无成员，请点击「成员管理」添加</p>';
      return;
    }
    box.innerHTML = DATA.members.map(function (m) {
      var on = !!state.selected[m.id];
      return '<button class="member' + (on ? ' selected' : '') + '" type="button" data-id="' + m.id + '">' +
        '<span class="m-avatar">' + (m.avatar ? '<img src="' + escapeHtml(m.avatar) + '" alt="">' : escapeHtml(m.name.slice(0, 1))) + '</span>' +
        '<span class="m-badge">' + (on ? '✓' : '') + '</span>' +
        '<span class="m-name">' + escapeHtml(m.name) + '</span>' +
        '</button>';
    }).join('');
  }

  $('memberGrid').addEventListener('click', function (e) {
    var btn = e.target.closest('.member');
    if (!btn) { return; }
    var id = Number(btn.getAttribute('data-id'));
    state.selected[id] = !state.selected[id];
    renderMembers();
    syncCheckAll();
    updateTotal();
  });

  function syncCheckAll() {
    var all = DATA.members.length > 0 && DATA.members.every(function (m) { return !!state.selected[m.id]; });
    $('checkAll').checked = all;
  }

  $('checkAll').addEventListener('change', function () {
    var on = this.checked;
    state.selected = {};
    DATA.members.forEach(function (m) { state.selected[m.id] = on; });
    renderMembers();
    updateTotal();
  });

  $('checkLast').addEventListener('change', function () {
    if (!this.checked) { return; }
    state.selected = {};
    DATA.members.forEach(function (m) { state.selected[m.id] = true; });
    renderMembers();
    syncCheckAll();
    updateTotal();
  });

  function selectedMembers() {
    return DATA.members.filter(function (m) { return !!state.selected[m.id]; });
  }

  /* ---------- 上班 / 加班 ---------- */
  $('attGrid').addEventListener('click', function (e) {
    var btn = e.target.closest('.opt');
    if (!btn) { return; }
    var v = btn.getAttribute('data-value');
    if (v === 'custom') {
      openInput('输入工数', state.customQty, function (val) {
        state.attendance = 'custom';
        state.customQty = val;
        setActive($('attGrid'), '[data-value="custom"]');
        updateTotal();
      });
      return;
    }
    state.attendance = v;
    setActive($('attGrid'), '[data-value="' + v + '"]');
    updateTotal();
  });

  $('otGrid').addEventListener('click', function (e) {
    var btn = e.target.closest('.opt');
    if (!btn) { return; }
    var v = btn.getAttribute('data-hours');
    if (v === 'custom') {
      openInput('输入加班小时', state.customOt || 1, function (val) {
        state.overtime = 'custom';
        state.customOt = val;
        setActive($('otGrid'), '[data-hours="custom"]');
        updateTotal();
      });
      return;
    }
    state.overtime = Number(v);
    setActive($('otGrid'), '[data-hours="' + v + '"]');
    updateTotal();
  });

  function setActive(grid, selector) {
    Array.prototype.forEach.call(grid.querySelectorAll('.opt'), function (b) { b.classList.remove('active'); });
    var t = grid.querySelector(selector);
    if (t) { t.classList.add('active'); }
  }

  function qtyOf() {
    if (state.attendance === 'custom') { return state.customQty; }
    return ATT_QTY[state.attendance] || 0;
  }
  function otOf() {
    return state.overtime === 'custom' ? state.customOt : Number(state.overtime);
  }

  /* ---------- 输入弹窗 ---------- */
  var inputCb = null;
  function openInput(title, value, cb) {
    $('inputTitle').textContent = title;
    $('inputValue').value = value || '';
    inputCb = cb;
    openSheet('sheetInput');
    setTimeout(function () { $('inputValue').focus(); $('inputValue').select(); }, 100);
  }
  $('btnInputOk').addEventListener('click', function () {
    var val = parseFloat($('inputValue').value);
    if (isNaN(val) || val < 0) { toast('请输入正确的数字'); return; }
    closeSheet('sheetInput');
    if (inputCb) { inputCb(val); }
    inputCb = null;
  });

  /* ---------- 其他费用 ---------- */
  $('btnAddFee').addEventListener('click', function () {
    state.expenses.push({ title: '', amount: '' });
    renderFees();
    var inputs = document.querySelectorAll('.fee-title');
    if (inputs.length) { inputs[inputs.length - 1].focus(); }
  });

  function renderFees() {
    var html = '';
    state.expenses.forEach(function (fee, i) {
      html += '<div class="fee-item" data-index="' + i + '">' +
        '<input class="fee-title js-field" type="text" maxlength="20" placeholder="费用名称" value="' + escapeHtml(fee.title) + '">' +
        '<input class="fee-amount js-field" type="number" min="0" step="0.01" placeholder="0.00" value="' + escapeHtml(fee.amount) + '">' +
        '<button class="fee-del" type="button" data-del="' + i + '">&times;</button>' +
        '</div>';
    });
    $('feeList').innerHTML = html;
    updateTotal();
  }

  $('feeList').addEventListener('input', function (e) {
    var item = e.target.closest('.fee-item');
    if (!item) { return; }
    var i = Number(item.getAttribute('data-index'));
    if (e.target.classList.contains('fee-title')) { state.expenses[i].title = e.target.value; }
    if (e.target.classList.contains('fee-amount')) { state.expenses[i].amount = e.target.value; }
    updateTotal();
  });

  $('feeList').addEventListener('click', function (e) {
    var del = e.target.closest('[data-del]');
    if (!del) { return; }
    state.expenses.splice(Number(del.getAttribute('data-del')), 1);
    renderFees();
  });

  /* ---------- 合计 ---------- */
  function expenseTotal() {
    var sum = 0;
    state.expenses.forEach(function (f) { sum += Number(f.amount) || 0; });
    return sum;
  }

  function mHours(m) {
    var h = Number(m.hours);
    return h > 0 ? h : HOURS_PER_WORKDAY;
  }

  function calcTotal() {
    var list = selectedMembers();
    var fee = expenseTotal() * list.length; // 其他费用按每人计算
    var qty = qtyOf();
    var ot = otOf();
    var sum = 0;

    if (state.type === 'piece') {
      var price = parseFloat($('piecePrice').value) || 0;
      var num = parseFloat($('pieceQty').value) || 0;
      sum = price * num;
    } else if (state.type === 'short') {
      var sw = parseFloat($('shortWage').value) || 0;
      sum = sw * list.length;
    } else if (state.type === 'hour') {
      var hours = parseFloat($('hoursInput').value) || 0;
      list.forEach(function (m) { sum += hours * (Number(m.wage) || 0) / mHours(m); });
    } else {
      list.forEach(function (m) {
        var w = Number(m.wage) || 0;
        sum += qty * w + ot * w / mHours(m);
      });
    }
    return Math.round((sum + fee) * 100) / 100;
  }

  function updateTotal() {
    $('totalText').textContent = calcTotal().toFixed(1) + '元';
  }

  ['hoursInput', 'piecePrice', 'pieceQty', 'shortWage'].forEach(function (id) {
    var el = $(id);
    if (el) { el.addEventListener('input', updateTotal); }
  });

  /* ---------- 类型切换 ---------- */
  $('typeTabs').addEventListener('click', function (e) {
    var tab = e.target.closest('[data-type]');
    if (!tab) { return; }
    state.type = tab.getAttribute('data-type');
    Array.prototype.forEach.call($('typeTabs').children, function (b) { b.classList.remove('active'); });
    tab.classList.add('active');
    $('pointSection').style.display = state.type === 'point' ? '' : 'none';
    $('hourSection').style.display = state.type === 'hour' ? '' : 'none';
    $('pieceSection').style.display = state.type === 'piece' ? '' : 'none';
    $('shortSection').style.display = state.type === 'short' ? '' : 'none';
    updateTotal();
  });

  /* ---------- 备注图片 ---------- */
  function renderImages() {
    $('remarkImages').innerHTML = state.images.map(function (src, i) {
      return '<div class="remark-image"><img src="' + escapeHtml(src) + '" alt="">' +
        '<button class="remark-image-del" type="button" data-index="' + i + '">&times;</button></div>';
    }).join('');
  }

  $('btnAddImage').addEventListener('click', function () {
    if (state.images.length >= 9) { toast('最多上传 9 张图片'); return; }
    $('imageFile').click();
  });

  $('imageFile').addEventListener('change', function () {
    var files = Array.prototype.slice.call(this.files || []);
    this.value = '';
    if (!files.length) { return; }
    var remain = 9 - state.images.length;
    if (files.length > remain) { files = files.slice(0, remain); toast('最多上传 9 张图片'); }
    var i = 0;
    function next() {
      if (i >= files.length) { renderImages(); updateTotal(); return; }
      var fd = new FormData();
      fd.append('image', files[i]);
      i++;
      fetch('admin/record_api.php?action=upload', { method: 'POST', credentials: 'same-origin', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.code === 0) { state.images.push(res.data.path); renderImages(); }
          else { toast(res.msg || '图片上传失败'); }
          next();
        })
        .catch(function () { toast('网络异常'); next(); });
    }
    next();
  });

  $('remarkImages').addEventListener('click', function (e) {
    var del = e.target.closest('[data-index]');
    if (!del) { return; }
    state.images.splice(Number(del.getAttribute('data-index')), 1);
    renderImages();
  });

  /* ---------- 保存 ---------- */
  function payload() {
    var ids = Object.keys(state.selected).filter(function (k) { return state.selected[k]; }).map(Number);
    var expenses = state.expenses.filter(function (f) { return (f.title || '').trim() !== '' || Number(f.amount) > 0; });
    return {
      project_id: state.projectId,
      dates: state.dates.slice(),
      work_type: state.type,
      attendance: state.attendance,
      custom_qty: state.customQty,
      overtime: otOf(),
      hours: parseFloat($('hoursInput').value) || 0,
      piece_content: $('pieceContent').value.trim(),
      piece_price: parseFloat($('piecePrice').value) || 0,
      piece_qty: parseFloat($('pieceQty').value) || 0,
      short_wage: parseFloat($('shortWage').value) || 0,
      expenses: expenses,
      remark: $('remark').value.trim(),
      images: state.images.slice(),
      member_ids: ids
    };
  }

  function doSave(andContinue) {
    if (state.saving) { return; }
    if (!state.projectId) { toast('请选择项目'); return; }
    if (!state.dates.length) { toast('请选择日期'); return; }
    var ids = selectedMembers();
    if (!ids.length) { toast('请选择成员'); return; }
    if (state.type === 'piece' && (!($('piecePrice').value) || !($('pieceQty').value))) {
      toast('请填写单价和数量'); return;
    }
    if (state.type === 'short' && !($('shortWage').value)) { toast('请填写每人工资'); return; }
    if (state.type === 'hour' && !($('hoursInput').value)) { toast('请填写工数'); return; }

    state.saving = true;
    var btns = [$('btnSave'), $('btnSaveNext')];
    btns.forEach(function (b) { b.disabled = true; });

    apiPost('admin/record_api.php?action=save', payload()).then(function (res) {
      state.saving = false;
      btns.forEach(function (b) { b.disabled = false; });
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      toast('保存成功');
      if (andContinue) {
        $('remark').value = '';
        state.images = [];
        renderImages();
        updateTotal();
      } else {
        setTimeout(function () { location.href = 'flow.php'; }, 500);
      }
    }).catch(function () {
      state.saving = false;
      btns.forEach(function (b) { b.disabled = false; });
      toast('网络异常');
    });
  }

  $('btnSave').addEventListener('click', function () { doSave(false); });
  $('btnSaveNext').addEventListener('click', function () { doSave(true); });
  $('btnFlow').addEventListener('click', function () { location.href = 'flow.php'; });

  window.onFieldEnterLast = function () { doSave(false); };

  /* ---------- 初始化 ---------- */
  renderProject();
  renderDate();
  renderMembers();
  syncCheckAll();
  renderFees();
  updateTotal();
})();
