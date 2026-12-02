/* 项目管理 */
(function () {
  'use strict';

  var status = 1;
  var list = [];
  var editingId = 0;
  var sortList = [];

  function render() {
    var box = $('projectList');
    if (!list.length) {
      box.innerHTML = '';
      $('projectEmpty').style.display = '';
      $('projectEmpty').textContent = status === 1 ? '还没有在建项目' : '还没有完工项目';
      return;
    }
    $('projectEmpty').style.display = 'none';
    box.innerHTML = list.map(function (p) {
      return '<a class="project-cell" href="project_detail.php?id=' + p.id + '">' +
        '<div class="p-main">' +
          '<div class="p-name">' + escapeHtml(p.name) + '</div>' +
          '<div class="p-sub">班组长：' + escapeHtml(p.leader || '--') + '</div>' +
        '</div>' +
        '<div class="p-amount">' + (status === 1 ? '未付 ' + money(p.unpaid) : '') + '</div>' +
      '</a>';
    }).join('');
  }

  function load() {
    apiGet('admin/project_api.php?action=list&status=' + status).then(function (res) {
      if (res.code === 0) { list = res.data || []; render(); }
    });
    if (status === 1) {
      apiGet('admin/project_api.php?action=list&status=1').then(function (res) {
        var n = (res.data || []).length;
        $('badge1').textContent = n || '';
        $('badge1').style.display = n ? '' : 'none';
      });
    }
  }

  $('statusTabs').addEventListener('click', function (e) {
    var tab = e.target.closest('[data-status]');
    if (!tab) { return; }
    status = Number(tab.getAttribute('data-status'));
    Array.prototype.forEach.call($('statusTabs').children, function (b) { b.classList.remove('active'); });
    tab.classList.add('active');
    load();
  });

  $('btnCreate').addEventListener('click', function () {
    editingId = 0;
    $('formTitle').textContent = '创建项目';
    $('formName').value = '';
    openSheet('sheetForm');
    setTimeout(function () { $('formName').focus(); }, 100);
  });

  $('btnFormSave').addEventListener('click', function () {
    var name = $('formName').value.trim();
    if (!name) { toast('请输入项目名称'); return; }
    var req = editingId
      ? apiPost('admin/project_api.php?action=update', { id: editingId, name: name })
      : apiPost('admin/project_api.php?action=add', { name: name });
    req.then(function (res) {
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      closeSheet('sheetForm');
      toast('已保存');
      load();
    });
  });

  /* 排序 */
  $('btnSort').addEventListener('click', function () {
    sortList = list.slice();
    renderSort();
    openSheet('sheetSort');
  });

  function renderSort() {
    $('sortList').innerHTML = sortList.map(function (p, i) {
      return '<div class="sheet-item" style="display:flex;align-items:center;justify-content:space-between">' +
        '<span>' + escapeHtml(p.name) + '</span>' +
        '<span>' +
          '<button type="button" data-up="' + i + '" style="padding:4px 8px;color:#2f6be6">↑</button>' +
          '<button type="button" data-down="' + i + '" style="padding:4px 8px;color:#2f6be6">↓</button>' +
        '</span>' +
      '</div>';
    }).join('');
  }

  $('sortList').addEventListener('click', function (e) {
    var up = e.target.closest('[data-up]');
    var down = e.target.closest('[data-down]');
    if (up) {
      var i = Number(up.getAttribute('data-up'));
      if (i > 0) { var t = sortList[i - 1]; sortList[i - 1] = sortList[i]; sortList[i] = t; renderSort(); }
    }
    if (down) {
      var j = Number(down.getAttribute('data-down'));
      if (j < sortList.length - 1) { var t2 = sortList[j + 1]; sortList[j + 1] = sortList[j]; sortList[j] = t2; renderSort(); }
    }
  });

  $('btnSortSave').addEventListener('click', function () {
    apiPost('admin/project_api.php?action=sort', { ids: sortList.map(function (p) { return p.id; }) }).then(function (res) {
      if (res.code === 0) { closeSheet('sheetSort'); toast('排序已保存'); load(); }
    });
  });

  window.onFieldEnterLast = function () { $('btnFormSave').click(); };

  load();
})();
