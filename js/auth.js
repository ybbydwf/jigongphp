/* 登录 / 注册 */
(function () {
  'use strict';

  var btnLogin = $('btnLogin');
  var btnReg = $('btnRegister');

  function loading(btn, on) {
    if (!btn) { return; }
    btn.disabled = on;
    if (on) {
      btn.setAttribute('data-text', btn.textContent);
      btn.textContent = '请稍候…';
    } else if (btn.getAttribute('data-text')) {
      btn.textContent = btn.getAttribute('data-text');
    }
  }

  if (btnLogin) {
    btnLogin.addEventListener('click', function () {
      var account = $('account').value.trim();
      var password = $('password').value;
      if (!account) { toast('请输入手机号或用户名'); $('account').focus(); return; }
      if (!password) { toast('请输入密码'); $('password').focus(); return; }
      loading(btnLogin, true);
      apiPost('admin/auth_api.php?action=login', { account: account, password: password })
        .then(function (res) {
          loading(btnLogin, false);
          if (res.code === 0) {
            toast('登录成功');
            setTimeout(function () { location.href = 'index.php'; }, 300);
          } else {
            toast(res.msg || '登录失败');
          }
        })
        .catch(function () { loading(btnLogin, false); toast('网络异常'); });
    });
  }

  if (btnReg) {
    var captchaImg = $('captchaImg');
    if (captchaImg) {
      captchaImg.addEventListener('click', function () {
        captchaImg.src = 'admin/captcha.php?t=' + Date.now();
      });
    }
    btnReg.addEventListener('click', function () {
      var username = $('username').value.trim();
      var phone = $('phone').value.trim();
      var password = $('password').value;
      var captcha = $('captcha').value.trim();
      if (!username) { toast('请输入用户名'); $('username').focus(); return; }
      if (!/^1[3-9]\d{9}$/.test(phone)) { toast('请输入正确的 11 位手机号'); $('phone').focus(); return; }
      if (password.length < 6) { toast('密码至少 6 位'); $('password').focus(); return; }
      if (!captcha) { toast('请输入验证码'); $('captcha').focus(); return; }
      loading(btnReg, true);
      apiPost('admin/auth_api.php?action=register', {
        username: username, phone: phone, password: password, captcha: captcha
      }).then(function (res) {
        loading(btnReg, false);
        if (res.code === 0) {
          toast('注册成功');
          setTimeout(function () { location.href = 'index.php'; }, 300);
        } else {
          toast(res.msg || '注册失败');
          captchaImg.src = 'admin/captcha.php?t=' + Date.now();
        }
      }).catch(function () { loading(btnReg, false); toast('网络异常'); });
    });
  }
})();
