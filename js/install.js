(function () {
  var state = { step: 1, dbOk: false, busy: false };

  function $(id) { return document.getElementById(id); }

  function toast(msg) {
    var el = $('toast');
    if (!el) { return; }
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(el._timer);
    el._timer = setTimeout(function () { el.classList.remove('show'); }, 2600);
  }

  function post(action, data) {
    return fetch('admin/install_api.php?action=' + action, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data || {})
    }).then(function (r) { return r.json(); });
  }

  function showStep(n) {
    state.step = n;
    Array.prototype.forEach.call(document.querySelectorAll('.step-panel'), function (p) {
      p.hidden = (parseInt(p.getAttribute('data-step'), 10) !== n);
    });
    Array.prototype.forEach.call(document.querySelectorAll('.step-dot'), function (d) {
      var k = parseInt(d.getAttribute('data-dot'), 10);
      d.classList.toggle('active', k === n);
      d.classList.toggle('done', k < n);
    });
    window.scrollTo(0, 0);
  }

  function dbData() {
    return {
      db_host: $('dbHost').value.trim(),
      db_port: $('dbPort').value.trim(),
      db_name: $('dbName').value.trim(),
      db_user: $('dbUser').value.trim(),
      db_pass: $('dbPass').value
    };
  }

  function withBusy(btn, text, fn) {
    if (state.busy) { return; }
    state.busy = true;
    var old = btn.textContent;
    btn.disabled = true;
    btn.textContent = text;
    fn().then(function () {
      state.busy = false;
      btn.disabled = false;
      btn.textContent = old;
    }, function () {
      state.busy = false;
      btn.disabled = false;
      btn.textContent = old;
      toast('网络异常，请重试');
    });
  }

  function testDb(cb) {
    var d = dbData();
    if (!d.db_host || !d.db_port || !d.db_name || !d.db_user) {
      toast('请填写完整的数据库信息');
      return;
    }
    var btn = $('btnTest');
    var status = $('dbStatus');
    status.className = 'db-status';
    status.textContent = '正在连接…';
    withBusy(btn, '连接中…', function () {
      return post('testdb', d).then(function (res) {
        if (res.code === 0) {
          state.dbOk = true;
          $('btnNext2').disabled = false;
          status.className = 'db-status ok-text';
          status.textContent = res.data.exists
            ? '连接成功，数据库已存在（' + res.data.tables + ' 张表）'
            : '连接成功，安装时将自动创建数据库';
          toast('连接成功');
        } else {
          state.dbOk = false;
          $('btnNext2').disabled = true;
          status.className = 'db-status bad-text';
          status.textContent = res.msg || '连接失败';
          toast(res.msg || '连接失败');
        }
        if (cb) { cb(res.code === 0); }
      });
    });
  }

  function install() {
    var siteName = $('siteName').value.trim();
    var username = $('adminUser').value.trim();
    var phone = $('adminPhone').value.trim();
    var pass = $('adminPass').value;
    var confirm = $('adminConfirm').value;

    if (!siteName) { toast('请填写站点名称'); return; }
    if (username.length < 2 || username.length > 20) { toast('用户名请填写 2~20 个字'); return; }
    if (!/^1[3-9]\d{9}$/.test(phone)) { toast('请填写正确的 11 位手机号'); return; }
    if (pass.length < 6) { toast('密码至少 6 位'); return; }
    if (pass !== confirm) { toast('两次输入的密码不一致'); return; }

    var data = dbData();
    data.site_name = siteName;
    data.username = username;
    data.phone = phone;
    data.password = pass;
    data.confirm = confirm;

    var btn = $('btnInstall');
    withBusy(btn, '正在安装…', function () {
      return post('install', data).then(function (res) {
        if (res.code === 0) {
          Array.prototype.forEach.call(document.querySelectorAll('.step-panel'), function (p) { p.hidden = true; });
          var steps = document.querySelector('.steps');
          if (steps) { steps.style.display = 'none'; }
          $('donePanel').hidden = false;
          $('doneUser').textContent = res.data.username;
          toast('安装成功');
        } else {
          toast(res.msg || '安装失败');
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var btnNext1 = $('btnNext1');
    var btnTest = $('btnTest');
    var btnNext2 = $('btnNext2');
    var btnBack2 = $('btnBack2');
    var btnInstall = $('btnInstall');

    if (btnNext1) { btnNext1.addEventListener('click', function () { showStep(2); }); }
    if (btnTest) { btnTest.addEventListener('click', function () { testDb(); }); }
    if (btnNext2) { btnNext2.addEventListener('click', function () { if (state.dbOk) { showStep(3); } }); }
    if (btnBack2) { btnBack2.addEventListener('click', function () { showStep(2); }); }
    if (btnInstall) { btnInstall.addEventListener('click', install); }

    ['dbHost', 'dbPort', 'dbName', 'dbUser', 'dbPass'].forEach(function (id) {
      var el = $(id);
      if (!el) { return; }
      el.addEventListener('input', function () {
        state.dbOk = false;
        if (btnNext2) { btnNext2.disabled = true; }
        var status = $('dbStatus');
        if (status) { status.textContent = ''; status.className = 'db-status'; }
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') { return; }
      var el = e.target;
      if (!el || !el.classList || !el.classList.contains('js-field')) { return; }
      e.preventDefault();
      var panel = el.closest ? el.closest('.step-panel') : null;
      var fields = panel ? Array.prototype.filter.call(panel.querySelectorAll('.js-field'), function (x) {
        return x.offsetParent !== null;
      }) : [];
      var idx = fields.indexOf(el);
      if (idx >= 0 && idx < fields.length - 1) {
        fields[idx + 1].focus();
        if (fields[idx + 1].select) { fields[idx + 1].select(); }
        return;
      }
      if (state.step === 1 && btnNext1) { btnNext1.click(); }
      else if (state.step === 2) {
        if (!state.dbOk) { if (btnTest) { btnTest.click(); } }
        else if (btnNext2) { btnNext2.click(); }
      } else if (state.step === 3 && btnInstall) { btnInstall.click(); }
    });
  });
})();
