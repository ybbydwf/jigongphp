/* 成员报名（免登录） */
(function () {
  'use strict';

  var code = '';
  var photos = { bank_card_photo: '', id_card_front: '', id_card_back: '' };
  var currentKey = '';
  try { code = new URLSearchParams(location.search).get('code') || ''; } catch (e) {}

  /* ---------- 证件照片 ---------- */
  function setPhoto(key, path) {
    photos[key] = path || '';
    var img = $('img_' + key);
    if (!img) { return; }
    if (path) {
      img.src = path;
      img.style.display = '';
    } else {
      img.removeAttribute('src');
      img.style.display = 'none';
    }
  }

  document.querySelectorAll('.doc-box').forEach(function (box) {
    box.addEventListener('click', function () {
      currentKey = box.getAttribute('data-key') || '';
      $('docFile').value = '';
      $('docFile').click();
    });
  });

  document.querySelectorAll('[data-clear]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setPhoto(btn.getAttribute('data-clear'), '');
    });
  });

  $('docFile').addEventListener('change', function () {
    var file = this.files && this.files[0];
    if (!file || !currentKey) { return; }
    var key = currentKey;
    var fd = new FormData();
    fd.append('photo', file);
    fd.append('key', key);
    fd.append('prev', photos[key] || '');
    toast('上传中...');
    fetch('admin/member_join_api.php?action=upload_photo&code=' + encodeURIComponent(code), {
      method: 'POST', body: fd, credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '上传失败'); return; }
      setPhoto(key, res.data.path);
      toast('已上传');
    }).catch(function () { toast('上传失败，请重试'); });
  });

  function loadInfo() {
    apiGet('admin/member_join_api.php?action=info&code=' + encodeURIComponent(code)).then(function (res) {
      if (res.code !== 0) {
        $('joinProject').textContent = '链接无效';
        $('joinOwner').textContent = res.msg || '链接无效或已失效';
        $('btnSubmit').disabled = true;
        return;
      }
      var d = res.data || {};
      $('joinProject').textContent = d.project_name || '项目报名';
      $('joinOwner').textContent = (d.owner_name ? d.owner_name + ' 邀请你加入，' : '') + '请填写资料，提交后由班组长确认。';
      var jobs = d.jobs || [];
      $('memberJob').innerHTML = '<option value="">请选择工种</option>' + jobs.map(function (j) {
        return '<option value="' + escapeHtml(j) + '">' + escapeHtml(j) + '</option>';
      }).join('');
    });
  }

  function submit() {
    var name = $('memberName').value.trim();
    var phone = $('memberPhone').value.trim();
    if (!name) { toast('请输入姓名'); $('memberName').focus(); return; }
    if (phone && !/^\d{11}$/.test(phone)) { toast('手机号需为 11 位'); $('memberPhone').focus(); return; }
    $('btnSubmit').disabled = true;
    apiPost('admin/member_join_api.php?action=submit', {
      code: code,
      name: name,
      phone: phone,
      job_type: $('memberJob').value,
      id_card: $('idCard').value.trim(),
      bank_card: $('bankCard').value.trim(),
      bank_name: $('bankName').value.trim(),
      bank_code: $('bankCode').value.trim(),
      bank_card_photo: photos.bank_card_photo,
      id_card_front: photos.id_card_front,
      id_card_back: photos.id_card_back
    }).then(function (res) {
      $('btnSubmit').disabled = false;
      if (res.code !== 0) { toast(res.msg || '提交失败'); return; }
      $('joinForm').style.display = 'none';
      $('joinDone').style.display = '';
      $('joinDone').textContent = res.msg || '已提交，等待班组长确认';
    });
  }

  $('btnSubmit').addEventListener('click', submit);
  window.onFieldEnterLast = submit;

  loadInfo();
})();
