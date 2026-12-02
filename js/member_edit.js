/* 添加 / 修改成员 */
(function () {
  'use strict';

  var ID = window.MEMBER_ID || 0;
  var current = null;
  var photos = { bank_card_photo: '', id_card_front: '', id_card_back: '' };
  var docKey = '';

  apiGet('admin/job_api.php?action=list').then(function (res) {
    var jobs = (res.code === 0 && res.data) || [];
    var sel = $('memberJob');
    jobs.forEach(function (j) {
      var opt = document.createElement('option');
      opt.value = j.name;
      opt.textContent = j.name + '（' + numText(j.wage) + '元/天）';
      sel.appendChild(opt);
    });
    if (!jobs.length) { $('jobHint').textContent = '还没有工种，请先去「工资管理」添加工种和日工资。'; }
    if (ID) { loadMember(); }
  });

  function fillJob(jobType) {
    var sel = $('memberJob');
    var found = false;
    Array.prototype.forEach.call(sel.options, function (o) {
      if (o.value === jobType) { found = true; }
    });
    if (jobType && !found) {
      var opt = document.createElement('option');
      opt.value = jobType;
      opt.textContent = jobType;
      sel.appendChild(opt);
    }
    sel.value = jobType || '';
  }

  function loadMember() {
    apiGet('admin/member_api.php?action=get&id=' + ID).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '成员不存在'); return; }
      current = res.data;
      $('memberName').value = current.name || '';
      $('memberPhone').value = current.phone || '';
      fillJob(current.jobType || '');
      $('idCard').value = current.idCard || '';
      $('bankCard').value = current.bankCard || '';
      $('bankName').value = current.bankName || '';
      $('bankCode').value = current.bankCode || '';
      photos.bank_card_photo = current.bankCardPhoto || '';
      photos.id_card_front = current.idCardFront || '';
      photos.id_card_back = current.idCardBack || '';
      renderPhoto('bank_card_photo');
      renderPhoto('id_card_front');
      renderPhoto('id_card_back');
      if (current.avatar) {
        $('avatarImg').src = current.avatar;
        $('avatarImg').style.display = '';
        $('avatarChar').style.display = 'none';
      }
      if (!current.isDefault) {
        $('deleteWrap').style.display = '';
      }
    });
  }

  /* 银行卡 / 身份证照片 */
  function renderPhoto(key) {
    var img = $('img_' + key);
    var box = document.querySelector('.doc-box[data-key="' + key + '"]');
    if (!img || !box) { return; }
    var add = box.querySelector('.doc-add');
    var del = document.querySelector('.doc-del[data-clear="' + key + '"]');
    if (photos[key]) {
      img.src = photos[key];
      img.style.display = '';
      if (add) { add.style.display = 'none'; }
      if (del) { del.style.display = ''; }
    } else {
      img.removeAttribute('src');
      img.style.display = 'none';
      if (add) { add.style.display = ''; }
      if (del) { del.style.display = 'none'; }
    }
  }

  document.querySelectorAll('.doc-box').forEach(function (box) {
    box.addEventListener('click', function () {
      docKey = box.getAttribute('data-key');
      $('docFile').value = '';
      $('docFile').click();
    });
  });

  $('docFile').addEventListener('change', function () {
    var file = this.files && this.files[0];
    this.value = '';
    if (!file || !docKey) { return; }
    var fd = new FormData();
    fd.append('photo', file);
    fd.append('key', docKey);
    fd.append('prev', photos[docKey] || '');
    if (ID) { fd.append('id', ID); }
    fetch('admin/member_api.php?action=upload_photo', {
      method: 'POST', credentials: 'same-origin', body: fd
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '上传失败'); return; }
      photos[docKey] = res.data.path;
      renderPhoto(docKey);
      toast('照片已上传，记得点保存');
    }).catch(function () { toast('网络异常'); });
  });

  document.querySelectorAll('.doc-del').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var key = btn.getAttribute('data-clear');
      photos[key] = '';
      renderPhoto(key);
    });
  });

  /* 头像上传 */
  $('avatarBox').addEventListener('click', function () {
    if (!ID) { toast('请先保存成员，再设置头像'); return; }
    $('avatarFile').click();
  });

  $('avatarFile').addEventListener('change', function () {
    var file = this.files && this.files[0];
    this.value = '';
    if (!file) { return; }
    var fd = new FormData();
    fd.append('avatar', file);
    fetch('admin/member_api.php?action=upload_avatar&id=' + ID, {
      method: 'POST', credentials: 'same-origin', body: fd
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '上传失败'); return; }
      $('avatarImg').src = res.data.avatar;
      $('avatarImg').style.display = '';
      $('avatarChar').style.display = 'none';
      toast('头像已更新');
    }).catch(function () { toast('网络异常'); });
  });

  /* 保存 */
  function save() {
    var name = $('memberName').value.trim();
    var phone = $('memberPhone').value.trim();
    var job = $('memberJob').value;
    if (!name) { toast('请输入姓名'); $('memberName').focus(); return; }
    if (phone && !/^\d{11}$/.test(phone)) { toast('手机号需为 11 位'); $('memberPhone').focus(); return; }

    var url = ID ? 'admin/member_api.php?action=update' : 'admin/member_api.php?action=add';
    var data = {
      name: name, phone: phone, job_type: job,
      bank_card: $('bankCard').value.trim(),
      id_card: $('idCard').value.trim(),
      bank_name: $('bankName').value.trim(),
      bank_code: $('bankCode').value.trim(),
      bank_card_photo: photos.bank_card_photo,
      id_card_front: photos.id_card_front,
      id_card_back: photos.id_card_back
    };
    if (ID) { data.id = ID; }
    apiPost(url, data).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      toast('已保存');
      setTimeout(backToMembers, 400);
    });
  }

  /* 保存 / 删除后返回成员列表：优先回退，避免重复堆叠「成员管理」历史记录 */
  function backToMembers() {
    try {
      if (history.length > 1 && document.referrer && document.referrer.indexOf(location.origin) === 0 &&
          document.referrer.indexOf('members.php') !== -1) {
        history.back();
        return;
      }
    } catch (e) {}
    location.replace('members.php');
  }

  $('btnSave').addEventListener('click', save);
  window.onFieldEnterLast = save;

  $('btnDelete').addEventListener('click', function () {
    confirmDialog('删除后该成员不再出现在记工列表，确定删除吗？', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/member_api.php?action=delete', { id: ID }).then(function (res) {
        if (res.code === 0) {
          toast('已删除');
          setTimeout(backToMembers, 400);
        } else {
          toast(res.msg || '删除失败');
        }
      });
    });
  });
})();
