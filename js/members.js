/* 成员管理 */
(function () {
  'use strict';

  var members = [];
  var keyword = '';
  var selected = {};

  function render() {
    var list = members.filter(function (m) {
      if (!keyword) { return true; }
      var k = keyword.toLowerCase();
      return (m.name || '').toLowerCase().indexOf(k) !== -1 || (m.phone || '').indexOf(k) !== -1;
    });
    if (!list.length) {
      $('memberList').innerHTML = '';
      $('memberEmpty').style.display = '';
      $('memberEmpty').textContent = keyword ? '没有找到匹配的成员' : '还没有成员';
      return;
    }
    $('memberEmpty').style.display = 'none';
    $('memberList').innerHTML = list.map(function (m) {
      var avatar = m.avatar
        ? '<img src="' + escapeHtml(m.avatar) + '" alt="">'
        : escapeHtml((m.name || '记').slice(0, 1));
      var tag = m.jobType
        ? '<div class="m-tag"><b>' + escapeHtml(m.jobType) + '</b><span>' + (Number(m.wage) > 0 ? numText(m.wage) + '元/天' : '未设工资') + '</span></div>'
        : '<div class="m-tag"><span>未设工种</span></div>';
      var phone = (m.phone || '').trim();
      var tel = phone ? 'tel:' + escapeHtml(phone) : '';
      var nameHtml = tel
        ? '<a class="m-name m-tel" href="' + tel + '">' + escapeHtml(m.name) + (m.isDefault ? ' <span class="tag" style="font-size:10px">本人</span>' : '') + '</a>'
        : '<span class="m-name">' + escapeHtml(m.name) + (m.isDefault ? ' <span class="tag" style="font-size:10px">本人</span>' : '') + '</span>';
      var phoneHtml = tel
        ? '<a class="m-phone m-tel" href="' + tel + '">' + escapeHtml(phone) + '</a>'
        : '<span class="m-phone">未填手机号</span>';
      return '<div class="member-cell">' +
        '<span class="cell-avatar">' + avatar + '</span>' +
        '<span class="m-info">' + nameHtml + phoneHtml + '</span>' + tag +
        '<a class="chev-link" href="member_edit.php?id=' + m.id + '" aria-label="修改"><i class="chev"></i></a>' +
      '</div>';
    }).join('');
  }

  apiGet('admin/member_api.php?action=list').then(function (res) {
    if (res.code === 0) { members = res.data || []; render(); }
  });

  $('searchInput').addEventListener('input', function () {
    keyword = this.value.trim();
    render();
  });

  $('btnExport').addEventListener('click', function () {
    if (!members.length) { toast('还没有成员可以导出'); return; }
    selected = {};
    members.forEach(function (m) { selected[m.id] = true; });
    renderExportList();
    openSheet('sheetExport');
  });

  function selectedIds() {
    return members.filter(function (m) { return selected[m.id]; }).map(function (m) { return m.id; });
  }

  function syncExportTools() {
    var ids = selectedIds();
    $('exportCount').textContent = '已选 ' + ids.length + ' / ' + members.length + ' 人';
    $('exportAll').checked = ids.length === members.length;
    Array.prototype.forEach.call(document.querySelectorAll('#sheetExport .export-formats .btn'), function (b) {
      b.disabled = ids.length === 0;
    });
  }

  function renderExportList() {
    $('exportList').innerHTML = members.map(function (m) {
      return '<label class="export-item">' +
        '<input type="checkbox" data-id="' + m.id + '"' + (selected[m.id] ? ' checked' : '') + '>' +
        '<span class="e-name">' + escapeHtml(m.name) + (m.isDefault ? ' <span class="tag" style="font-size:10px">本人</span>' : '') + '</span>' +
        '<span class="e-sub">' + escapeHtml(m.phone || '未填手机号') + '</span>' +
      '</label>';
    }).join('');
    syncExportTools();
  }

  $('exportList').addEventListener('change', function (e) {
    var el = e.target;
    if (!el || el.type !== 'checkbox' || !el.getAttribute('data-id')) { return; }
    selected[el.getAttribute('data-id')] = el.checked;
    syncExportTools();
  });

  $('exportAll').addEventListener('change', function () {
    var on = this.checked;
    members.forEach(function (m) { selected[m.id] = on; });
    renderExportList();
  });

  document.querySelectorAll('#sheetExport .export-formats .btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var ids = selectedIds();
      if (!ids.length) { toast('请先选择要导出的成员'); return; }
      window.location.href = 'admin/member_export.php?format=' + btn.getAttribute('data-format') + '&ids=' + ids.join(',');
    });
  });
})();
