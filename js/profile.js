/* 编辑资料 / 修改密码 */
(function () {
  'use strict';

  function save() {
    var username = $('username').value.trim();
    var phone = $('phone').value.trim();
    if (!username) { toast('请输入用户名'); $('username').focus(); return; }
    if (!/^1[3-9]\d{9}$/.test(phone)) { toast('请输入正确的 11 位手机号'); $('phone').focus(); return; }
    apiPost('admin/profile_api.php?action=update', { username: username, phone: phone }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      toast('已保存');
      setTimeout(function () { location.href = 'mine.php'; }, 400);
    });
  }

  $('btnSave').addEventListener('click', save);
  window.onFieldEnterLast = save;

  $('btnPwd').addEventListener('click', function () {
    var mask = document.createElement('div');
    mask.className = 'mask show';
    mask.innerHTML = '<div class="dialog">' +
      '<div class="dialog-title">修改密码</div>' +
      '<div style="padding:4px 0 2px;display:flex;flex-direction:column;gap:8px">' +
        '<input class="js-field" type="password" id="pwdOld" placeholder="原密码" style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none">' +
        '<input class="js-field" type="password" id="pwdNew" placeholder="新密码（至少 6 位）" style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none">' +
      '</div>' +
      '<div class="dialog-actions">' +
        '<button class="dlg-btn" type="button" data-cancel>取消</button>' +
        '<button class="dlg-btn primary" type="button" data-ok>确定</button>' +
      '</div></div>';
    document.body.appendChild(mask);

    mask.querySelector('[data-cancel]').addEventListener('click', function () { mask.remove(); });
    mask.querySelector('[data-ok]').addEventListener('click', function () {
      var oldPwd = mask.querySelector('#pwdOld').value;
      var newPwd = mask.querySelector('#pwdNew').value;
      if (!oldPwd || !newPwd) { toast('请填写原密码和新密码'); return; }
      apiPost('admin/profile_api.php?action=password', { old: oldPwd, new: newPwd }).then(function (res) {
        if (res.code !== 0) { toast(res.msg || '修改失败'); return; }
        mask.remove();
        toast('密码已修改');
      });
    });
  });
})();
