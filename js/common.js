/* ========== 记工 H5 公共脚本 ========== */
(function () {
  'use strict';

  window.$ = function (id) { return document.getElementById(id); };

  window.escapeHtml = function (str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  /* ---------- Toast ---------- */
  var toastTimer = null;
  window.toast = function (msg) {
    var el = document.getElementById('toast');
    if (!el) { return; }
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('show'); }, 1800);
  };

  /* ---------- 自定义确认弹窗 ---------- */
  var confirmResolver = null;
  window.confirmDialog = function (text, opt) {
    opt = opt || {};
    var mask = document.getElementById('confirmMask');
    if (!mask) { return Promise.resolve(window.confirm(text)); }
    document.getElementById('confirmTitle').textContent = opt.title || '提示';
    document.getElementById('confirmText').textContent = text;
    var ok = document.getElementById('confirmOk');
    var cancel = document.getElementById('confirmCancel');
    ok.textContent = opt.okText || '确定';
    cancel.textContent = opt.cancelText || '取消';
    ok.className = 'dlg-btn ' + (opt.danger ? 'danger' : 'primary');
    mask.classList.add('show');
    return new Promise(function (resolve) {
      confirmResolver = resolve;
    });
  };
  document.addEventListener('click', function (e) {
    var mask = document.getElementById('confirmMask');
    if (!mask) { return; }
    if (e.target.id === 'confirmOk' || e.target.id === 'confirmCancel' || e.target === mask) {
      var ok = e.target.id === 'confirmOk';
      mask.classList.remove('show');
      if (confirmResolver) {
        confirmResolver(ok);
        confirmResolver = null;
      }
    }
  });

  /* ---------- 请求 ---------- */
  window.apiGet = function (url) {
    return fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.code === 2) {
          location.href = 'login.php';
          return Promise.reject(res);
        }
        return res;
      });
  };

  window.apiPost = function (url, data) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data || {})
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.code === 2) {
          location.href = 'login.php';
          return Promise.reject(res);
        }
        return res;
      });
  };

  /* ---------- 数值格式 ---------- */
  window.numText = function (n) {
    n = Math.round((Number(n) || 0) * 100) / 100;
    return String(parseFloat(n.toFixed(2)));
  };
  window.money = function (n) {
    return (Number(n) || 0).toFixed(1);
  };

  /* ---------- 底部弹层 ---------- */
  window.openSheet = function (id) {
    var el = document.getElementById(id);
    if (el) { el.classList.add('show'); }
  };
  window.closeSheet = function (id) {
    var el = document.getElementById(id);
    if (el) { el.classList.remove('show'); }
  };
  document.addEventListener('click', function (e) {
    var closeId = e.target.getAttribute && e.target.getAttribute('data-close');
    if (closeId) { closeSheet(closeId); }
    var mask = e.target.classList && e.target.classList.contains('mask') ? e.target : null;
    if (mask && mask.id !== 'confirmMask') { mask.classList.remove('show'); }
  });

  /* ---------- 回车逐项跳转（最后一项执行保存） ---------- */
  function fieldList() {
    return Array.prototype.slice.call(document.querySelectorAll('.js-field')).filter(function (el) {
      return !el.disabled && !el.readOnly && el.offsetParent !== null && el.type !== 'hidden';
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') { return; }
    var el = e.target;
    if (!el.classList || !el.classList.contains('js-field')) { return; }
    if (el.tagName === 'TEXTAREA' && e.shiftKey) { return; }
    e.preventDefault();
    var list = fieldList();
    var idx = list.indexOf(el);
    if (idx === -1) { return; }
    if (idx < list.length - 1) {
      var next = list[idx + 1];
      next.focus();
      if (next.select) { try { next.select(); } catch (err) {} }
    } else {
      if (typeof window.onFieldEnterLast === 'function') {
        window.onFieldEnterLast();
      } else {
        el.blur();
      }
    }
  });

  /* ---------- 返回：有站内历史则后退，否则跳兜底页 ---------- */
  window.goBack = function (fallback) {
    var ref = document.referrer || '';
    var sameOrigin = ref.indexOf(location.origin + '/') === 0;
    if (sameOrigin && window.history.length > 1) {
      window.history.back();
    } else {
      location.href = fallback || 'index.php';
    }
    return false;
  };

  /* ---------- 图片预览 ---------- */
  window.previewImage = function (src) {
    var mask = document.createElement('div');
    mask.className = 'img-viewer show';
    mask.innerHTML = '<img src="' + escapeHtml(src) + '" alt="">';
    mask.addEventListener('click', function () { mask.remove(); });
    document.body.appendChild(mask);
  };
})();
