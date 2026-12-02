/* 共享管理 */
(function () {
  'use strict';

  var tab = window.SHARE_TAB || 'invite';
  var projects = [];
  var members = [];

  function loadBase() {
    apiGet('admin/project_api.php?action=list&status=1').then(function (res) {
      projects = (res.code === 0 && res.data) || [];
      var sel = $('inviteProject');
      if (sel) {
        sel.innerHTML = projects.map(function (p) {
          return '<option value="' + p.id + '">' + escapeHtml(p.name) + '</option>';
        }).join('') || '<option value="">暂无项目</option>';
      }
    });
    apiGet('admin/member_api.php?action=list').then(function (res) {
      members = (res.code === 0 && res.data) || [];
    });
  }

  function renderInvite() {
    $('shareBody').innerHTML = '<div class="card card-pad" style="margin-top:10px">' +
      '<p style="font-size:14px;color:#6b6b73;line-height:1.7">把项目共享给工友，对方输入邀请码即可加入，一起记工对账。</p>' +
      '<button class="btn btn-primary btn-block" style="margin-top:14px" type="button" id="btnOpenInvite">生成邀请码</button>' +
      '</div>' +
      '<div class="empty" id="shareEmpty">还没有邀请记录</div>';
    $('btnOpenInvite').addEventListener('click', function () {
      $('inviteCode').value = '';
      openSheet('sheetInvite');
    });
    loadList('invite');
  }

  function renderJoin() {
    $('shareBody').innerHTML = '<div class="card card-pad" style="margin-top:10px">' +
      '<p style="font-size:14px;color:#6b6b73;line-height:1.7">输入工友分享的邀请码，加入对方的项目。</p>' +
      '<button class="btn btn-primary btn-block" style="margin-top:14px" type="button" id="btnOpenJoin">输入邀请码</button>' +
      '</div>';
    $('btnOpenJoin').addEventListener('click', function () {
      $('joinCode').value = '';
      openSheet('sheetJoin');
      setTimeout(function () { $('joinCode').focus(); }, 100);
    });
  }

  function renderSub() {
    $('shareBody').innerHTML = '<div class="card card-pad" style="margin-top:10px">' +
      '<p style="font-size:14px;color:#6b6b73;line-height:1.7">设置代班后，代班人可以在你不在时帮你记工。</p>' +
      '<button class="btn btn-primary btn-block" style="margin-top:14px" type="button" id="btnOpenSub">添加代班</button>' +
      '</div>' +
      '<div class="empty" id="shareEmpty">还没有代班</div>';
    $('btnOpenSub').addEventListener('click', function () {
      $('subList').innerHTML = members.map(function (m) {
        return '<div class="sheet-item" data-member="' + m.id + '">' + escapeHtml(m.name) + '　<span style="color:#9a9aa0;font-size:13px">' + escapeHtml(m.jobType || '') + '</span></div>';
      }).join('') || '<div class="empty">还没有成员</div>';
      openSheet('sheetSub');
    });
    loadList('sub');
  }

  function renderAccept() {
    $('shareBody').innerHTML = '<div class="empty">暂无可接受的代班邀请</div>';
  }

  function loadList(type) {
    apiGet('admin/share_api.php?action=list&type=' + type).then(function (res) {
      var rows = (res.code === 0 && res.data) || [];
      var empty = $('shareEmpty');
      if (!rows.length) {
        if (empty) { empty.style.display = ''; }
        return;
      }
      if (empty) { empty.style.display = 'none'; }
      var html = rows.map(function (r) {
        return '<div class="stat-row">' +
          '<div class="s-main"><div class="s-name">' + escapeHtml(r.project_name || '全部项目') + '</div>' +
          '<div class="s-sub">' + (type === 'invite' ? '邀请码：' + escapeHtml(r.code) : '代班：' + escapeHtml(r.code)) + '</div></div>' +
          '<div class="s-right"><b>' + (r.status === 'active' ? '生效中' : '待加入') + '</b></div>' +
        '</div>';
      }).join('');
      $('shareBody').insertAdjacentHTML('beforeend', html);
    });
  }

  function render() {
    if (tab === 'invite') { renderInvite(); }
    else if (tab === 'join') { renderJoin(); }
    else if (tab === 'sub') { renderSub(); }
    else { renderAccept(); }
  }

  $('shareTabs').addEventListener('click', function (e) {
    var b = e.target.closest('[data-tab]');
    if (!b) { return; }
    tab = b.getAttribute('data-tab');
    Array.prototype.forEach.call($('shareTabs').children, function (c) { c.classList.remove('active'); });
    b.classList.add('active');
    render();
  });

  $('btnGenCode').addEventListener('click', function () {
    var pid = Number($('inviteProject').value);
    if (!pid) { toast('请先在「项目管理」创建项目'); return; }
    apiPost('admin/share_api.php?action=invite', { project_id: pid }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '生成失败'); return; }
      $('inviteCode').value = res.data.code;
      toast('邀请码已生成，长按复制发给工友');
    });
  });

  $('btnJoin').addEventListener('click', function () {
    var code = $('joinCode').value.trim();
    if (!code) { toast('请输入邀请码'); return; }
    apiPost('admin/share_api.php?action=join', { code: code }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '加入失败'); return; }
      closeSheet('sheetJoin');
      toast(res.msg);
    });
  });

  $('subList').addEventListener('click', function (e) {
    var item = e.target.closest('[data-member]');
    if (!item) { return; }
    var mid = Number(item.getAttribute('data-member'));
    var pid = projects.length ? projects[0].id : 0;
    apiPost('admin/share_api.php?action=substitute', { project_id: pid, member_id: mid }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '设置失败'); return; }
      closeSheet('sheetSub');
      toast('已设置代班');
      if (tab === 'sub') { render(); }
    });
  });

  window.onFieldEnterLast = function () { $('btnJoin').click(); };

  loadBase();
  render();
})();
