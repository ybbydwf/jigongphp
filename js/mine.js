/* 我的 */
(function () {
  'use strict';

  var DOCS = {
    privacy: {
      title: '隐私政策',
      body: '我们仅收集为你提供记工服务所必需的信息（账号、手机号、你主动填写的成员与记工数据）。你的数据按登录账号隔离，不会向其他用户展示，也不会用于与服务无关的用途。你可以随时退出登录；如需删除数据，请联系客服。'
    },
    terms: {
      title: '用户协议',
      body: '使用本产品即表示你同意：妥善保管账号密码；录入的数据应真实、合法；不得利用本产品从事违法活动。因你自身操作导致的数据丢失，平台将尽力协助恢复，但不承担由此产生的间接损失。'
    }
  };

  document.querySelectorAll('[data-doc]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var doc = DOCS[btn.getAttribute('data-doc')];
      if (!doc) { return; }
      $('docTitle').textContent = doc.title;
      $('docBody').textContent = doc.body;
      openSheet('sheetDoc');
    });
  });

  $('btnLogout').addEventListener('click', function () {
    confirmDialog('确定退出当前账号吗？').then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/auth_api.php?action=logout', {}).then(function () {
        location.href = 'login.php';
      });
    });
  });

  $('btnCloseAccount').addEventListener('click', function () {
    confirmDialog('注销后账号将无法登录，历史数据不再展示。确定继续吗？', { danger: true, okText: '确定注销' }).then(function (ok) {
      if (!ok) { return; }
      toast('如需注销，请联系客服处理');
    });
  });

  $('rowFeedback').addEventListener('click', function () {
    $('feedbackText').value = '';
    openSheet('sheetFeedback');
    setTimeout(function () { $('feedbackText').focus(); }, 100);
  });

  $('btnFeedbackSubmit').addEventListener('click', function () {
    var text = $('feedbackText').value.trim();
    if (!text) { toast('请输入反馈内容'); return; }
    apiPost('admin/message_api.php?action=feedback', { content: text }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '提交失败'); return; }
      closeSheet('sheetFeedback');
      toast('感谢你的反馈');
    });
  });

  /* 饼图数据开始日期（本地保存） */
  var key = 'jg_pie_start';
  var saved = localStorage.getItem(key) || '';
  function refreshStart() {
    $('calStartText').textContent = saved || '全部数据';
  }
  refreshStart();

  $('rowCalendarStart').addEventListener('click', function () {
    $('calStartInput').value = saved || '';
    openSheet('sheetCalStart');
  });

  $('calStartSave').addEventListener('click', function () {
    saved = $('calStartInput').value;
    try { localStorage.setItem(key, saved); } catch (e) {}
    refreshStart();
    closeSheet('sheetCalStart');
    toast('已保存');
  });

  $('calStartClear').addEventListener('click', function () {
    saved = '';
    try { localStorage.removeItem(key); } catch (e) {}
    refreshStart();
    closeSheet('sheetCalStart');
  });

  /* 更换头像 */
  var avatarEl = $('mineAvatar');
  var avatarFile = $('avatarFile');
  avatarEl.addEventListener('click', function () {
    avatarFile.click();
  });
  avatarFile.addEventListener('change', function () {
    var file = avatarFile.files && avatarFile.files[0];
    if (!file) { return; }
    if (!/^image\//.test(file.type)) { toast('请选择图片文件'); avatarFile.value = ''; return; }
    if (file.size > 5 * 1024 * 1024) { toast('图片不能超过 5MB'); avatarFile.value = ''; return; }
    var fd = new FormData();
    fd.append('avatar', file);
    avatarEl.style.opacity = '0.6';
    fetch('admin/profile_api.php?action=upload_avatar', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json();
    }).then(function (res) {
      avatarEl.style.opacity = '';
      avatarFile.value = '';
      if (res.code === 2) { location.href = 'login.php'; return; }
      if (res.code !== 0) { toast(res.msg || '上传失败'); return; }
      var p = res.data && res.data.avatar ? res.data.avatar : '';
      if (p) { avatarEl.innerHTML = '<img src="' + p + '" alt="">'; }
      toast('头像已更新');
    }).catch(function () {
      avatarEl.style.opacity = '';
      avatarFile.value = '';
      toast('上传失败');
    });
  });
})();
