/* 共享管理：邀请共享 / 加入共享 / 接受代班 / 受让代班 */
(function () {
  'use strict';

  var tab = window.SHARE_TAB || 'invite';
  var projects = [];
  var genType = 'invite';   // invite=邀请共享，sub=受让代班
  var joinMode = 'join';    // join=加入共享，accept_sub=接受代班

  function loadBase() {
    apiGet('admin/project_api.php?action=list&status=1').then(function (res) {
      var all = (res.code === 0 && res.data) || [];
      projects = all.filter(function (p) { return Number(p.owner) !== 0; });
      var sel = $('inviteProject');
      if (sel) {
        sel.innerHTML = projects.map(function (p) {
          return '<option value="' + p.id + '">' + escapeHtml(p.name) + '</option>';
        }).join('') || '<option value="">暂无项目</option>';
      }
    });
  }

  function statusText(type, r) {
    if (r.status === 'active') {
      var who = r.joiner_name ? escapeHtml(r.joiner_name) : '工友';
      return type === 'sub' ? '已接受：' + who : '已加入：' + who;
    }
    return '待加入';
  }

  function renderInvite() {
    $('shareBody').innerHTML = '<div class="card card-pad" style="margin-top:10px">' +
      '<p style="font-size:14px;color:#6b6b73;line-height:1.7">把项目共享给工友，对方输入邀请码即可加入，一起记工对账。</p>' +
      '<button class="btn btn-primary btn-block" style="margin-top:14px" type="button" id="btnOpenInvite">生成邀请码</button>' +
      '</div>' +
      '<div id="shareList"></div>';
    $('btnOpenInvite').addEventListener('click', function () {
      genType = 'invite';
      $('inviteTitle').textContent = '邀请共享';
      $('inviteCode').value = '';
      openSheet('sheetInvite');
    });
    loadList('invite');
  }

  function renderJoin() {
    $('shareBody').innerHTML = '<div class="card card-pad" style="margin-top:10px">' +
      '<p style="font-size:14px;color:#6b6b73;line-height:1.7">输入工友分享的邀请码，加入对方的项目。</p>' +
      '<button class="btn btn-primary btn-block" style="margin-top:14px" type="button" id="btnOpenJoin">输入邀请码</button>' +
      '</div>' +
      '<div id="joinedList"></div>';
    $('btnOpenJoin').addEventListener('click', function () {
      joinMode = 'join';
      $('joinTitle').textContent = '加入共享';
      $('btnJoin').textContent = '加入';
      $('joinCode').value = '';
      openSheet('sheetJoin');
      setTimeout(function () { $('joinCode').focus(); }, 100);
    });
    loadJoined();
  }

  function renderSub() {
    $('shareBody').innerHTML = '<div class="card card-pad" style="margin-top:10px">' +
      '<p style="font-size:14px;color:#6b6b73;line-height:1.7">生成代班邀请码，代班人接受后可以在你不在时帮你记工。</p>' +
      '<button class="btn btn-primary btn-block" style="margin-top:14px" type="button" id="btnOpenSub">生成代班邀请码</button>' +
      '</div>' +
      '<div id="shareList"></div>';
    $('btnOpenSub').addEventListener('click', function () {
      genType = 'sub';
      $('inviteTitle').textContent = '受让代班';
      $('inviteCode').value = '';
      openSheet('sheetInvite');
    });
    loadList('sub');
  }

  function renderAccept() {
    $('shareBody').innerHTML = '<div class="card card-pad" style="margin-top:10px">' +
      '<p style="font-size:14px;color:#6b6b73;line-height:1.7">输入工友发来的代班邀请码，接受后即可帮对方记工。</p>' +
      '<button class="btn btn-primary btn-block" style="margin-top:14px" type="button" id="btnOpenAccept">输入代班邀请码</button>' +
      '</div>';
    $('btnOpenAccept').addEventListener('click', function () {
      joinMode = 'accept_sub';
      $('joinTitle').textContent = '接受代班';
      $('btnJoin').textContent = '接受';
      $('joinCode').value = '';
      openSheet('sheetJoin');
      setTimeout(function () { $('joinCode').focus(); }, 100);
    });
  }

  function renderList(rows, type) {
    if (!rows.length) {
      return '<div class="empty">' + (type === 'sub' ? '还没有代班邀请' : '还没有邀请记录') + '</div>';
    }
    return rows.map(function (r) {
      return '<div class="stat-row">' +
        '<div class="s-main"><div class="s-name">' + escapeHtml(r.project_name || '') + '</div>' +
        '<div class="s-sub">' + (type === 'sub' ? '代班邀请码：' : '邀请码：') + escapeHtml(r.code) + '</div></div>' +
        '<div class="s-right"><b>' + statusText(type, r) + '</b></div>' +
        '</div>';
    }).join('');
  }

  function loadList(type) {
    apiGet('admin/share_api.php?action=list&type=' + type).then(function (res) {
      var box = $('shareList');
      if (!box) { return; }
      var rows = (res.code === 0 && res.data) || [];
      box.innerHTML = '<div class="card">' + renderList(rows, type) + '</div>';
    });
  }

  function loadJoined() {
    apiGet('admin/share_api.php?action=joined').then(function (res) {
      var box = $('joinedList');
      if (!box) { return; }
      var rows = (res.code === 0 && res.data) || [];
      if (!rows.length) {
        box.innerHTML = '<div class="empty">还没有加入任何共享项目</div>';
        return;
      }
      box.innerHTML = '<div class="card">' + rows.map(function (r) {
        return '<div class="stat-row">' +
          '<div class="s-main"><div class="s-name">' + escapeHtml(r.name) + '</div>' +
          '<div class="s-sub">' + (r.role === 'sub' ? '代班' : '共享') +
          (r.owner_name ? ' · 来自 ' + escapeHtml(r.owner_name) : '') + '</div></div>' +
          '<div class="s-right"><b>' + escapeHtml(r.leader || '') + '</b></div>' +
          '</div>';
      }).join('') + '</div>';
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
    apiPost('admin/share_api.php?action=invite', { project_id: pid, type: genType }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '生成失败'); return; }
      $('inviteCode').value = res.data.code;
      toast('邀请码已生成，长按复制发给工友');
      render();
    });
  });

  $('btnJoin').addEventListener('click', function () {
    var code = $('joinCode').value.trim();
    if (!code) { toast('请输入邀请码'); return; }
    apiPost('admin/share_api.php?action=' + joinMode, { code: code }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '操作失败'); return; }
      closeSheet('sheetJoin');
      toast(res.msg);
      render();
    });
  });

  window.onFieldEnterLast = function () { $('btnJoin').click(); };

  loadBase();
  render();
})();
