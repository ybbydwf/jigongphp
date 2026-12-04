/* 成员管理 */
(function () {
  'use strict';

  var members = [];
  var keyword = '';
  var selected = {};
  var tab = 'list';
  var applications = [];

  function render() {
    if (tab === 'pending') {
      $('memberList').innerHTML = '';
      $('memberEmpty').style.display = 'none';
      renderApply();
      return;
    }
    $('applyList').innerHTML = '';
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

  function renderApply() {
    if (!applications.length) {
      $('applyList').innerHTML = '<div class="empty">暂无待确认报名</div>';
      return;
    }
    $('applyList').innerHTML = applications.map(function (a) {
      var photoHtml = '';
      ['bank_card_photo', 'id_card_front', 'id_card_back'].forEach(function (k) {
        if (a[k]) { photoHtml += '<img class="apply-photo" src="' + escapeHtml(a[k]) + '" alt="">'; }
      });
      return '<div class="pending-card">' +
        '<div class="pending-head"><span>' + escapeHtml(a.name) + '</span><span>' + escapeHtml(a.job_type || '未选工种') + '</span></div>' +
        '<div class="pending-sub">来源项目：' + escapeHtml(a.project_name || '') + ' · ' + escapeHtml(a.created_at || '') + '</div>' +
        '<div class="pending-items">手机号：' + escapeHtml(a.phone || '未填') +
          (a.id_card ? '<br>身份证：' + escapeHtml(a.id_card) : '') +
          (a.bank_card ? '<br>银行卡：' + escapeHtml(a.bank_card) : '') + '</div>' +
          (photoHtml ? '<div class="apply-photos">' + photoHtml + '</div>' : '') +
        '<div class="pending-actions">' +
          '<button type="button" data-reject="' + a.id + '">驳回</button>' +
          '<button type="button" class="solid" data-approve="' + a.id + '">确认为成员</button>' +
        '</div></div>';
    }).join('');
  }

  function loadApply() {
    apiGet('admin/member_api.php?action=applications&status=0').then(function (res) {
      applications = (res.code === 0 && res.data) || [];
      $('applyNum').textContent = applications.length ? String(applications.length) : '';
      if (tab === 'pending') { renderApply(); }
    });
  }

  function loadMembers() {
    apiGet('admin/member_api.php?action=list').then(function (res) {
      if (res.code === 0) { members = res.data || []; render(); }
    });
  }

  loadMembers();
  loadApply();

  $('memberTabs').addEventListener('click', function (e) {
    var b = e.target.closest('[data-tab]');
    if (!b) { return; }
    tab = b.getAttribute('data-tab');
    Array.prototype.forEach.call($('memberTabs').children, function (c) { c.classList.remove('active'); });
    b.classList.add('active');
    render();
  });

  $('applyList').addEventListener('click', function (e) {
    var okBtn = e.target.closest('[data-approve]');
    if (okBtn) {
      apiPost('admin/member_api.php?action=approve', { id: Number(okBtn.getAttribute('data-approve')) }).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
        toast('已确认为正式成员');
        loadApply();
        loadMembers();
      });
      return;
    }
    var rjBtn = e.target.closest('[data-reject]');
    if (rjBtn) {
      confirmDialog('确定驳回这条报名吗？对方可修改后重新提交。', { danger: true, okText: '驳回' }).then(function (ok) {
        if (!ok) { return; }
        apiPost('admin/member_api.php?action=reject', { id: Number(rjBtn.getAttribute('data-reject')) }).then(function (res) {
          if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
          toast('已驳回');
          loadApply();
        });
      });
    }
  });

  /* ---------- 生成填写链接 ---------- */
  $('btnInvite').addEventListener('click', function () {
    $('inviteUrl').value = '';
    $('btnCopyUrl').style.display = 'none';
    apiGet('admin/project_api.php?action=list&status=1').then(function (res) {
      var list = ((res.code === 0 && res.data) || []).filter(function (p) { return Number(p.owner) !== 0; });
      $('inviteProject').innerHTML = list.map(function (p) {
        return '<option value="' + p.id + '">' + escapeHtml(p.name) + '</option>';
      }).join('') || '<option value="">暂无项目</option>';
      openSheet('sheetInvite');
    });
  });

  $('btnGenUrl').addEventListener('click', function () {
    var pid = Number($('inviteProject').value);
    if (!pid) { toast('请先在「项目管理」创建项目'); return; }
    apiPost('admin/member_api.php?action=invite_create', { project_id: pid }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '生成失败'); return; }
      var url = res.data.url;
      try { url = new URL(url, location.href).href; } catch (e) {}
      $('inviteUrl').value = url;
      $('btnCopyUrl').style.display = '';
      toast('链接已生成，复制发给工友');
    });
  });

  $('btnCopyUrl').addEventListener('click', function () {
    var url = $('inviteUrl').value;
    if (!url) { return; }
    function done() { toast('已复制'); }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(done, function () { fallback(); });
    } else { fallback(); }
    function fallback() {
      $('inviteUrl').focus();
      $('inviteUrl').select();
      try { document.execCommand('copy'); done(); } catch (e) { toast('请长按链接手动复制'); }
    }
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
