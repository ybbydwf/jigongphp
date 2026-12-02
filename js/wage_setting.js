/* 工种工资设置 */
(function () {
  'use strict';

  var ID = window.JOB_ID || 0;

  if (ID) {
    apiGet('admin/job_api.php?action=get&id=' + ID).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '工种不存在'); return; }
      $('jobName').value = res.data.name;
      $('jobWage').value = numText(res.data.wage);
      $('jobHours').value = numText(res.data.hours || 10);
      $('deleteWrap').style.display = '';
    });
  } else {
    $('jobHours').value = '10';
  }

  function save() {
    var name = $('jobName').value.trim();
    var wage = parseFloat($('jobWage').value);
    var hours = parseFloat($('jobHours').value);
    if (!name) { toast('请输入工种名称'); $('jobName').focus(); return; }
    if (isNaN(wage) || wage < 0) { toast('请输入每天工资'); $('jobWage').focus(); return; }
    if (isNaN(hours) || hours <= 0 || hours > 24) { toast('计工时长需在 1~24 小时之间'); $('jobHours').focus(); return; }

    var url = ID ? 'admin/job_api.php?action=update' : 'admin/job_api.php?action=add';
    var data = { name: name, wage: wage, hours: hours };
    if (ID) { data.id = ID; }
    apiPost(url, data).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      toast('已保存');
      setTimeout(function () { location.replace('wage.php'); }, 400);
    });
  }

  $('btnSave').addEventListener('click', save);
  window.onFieldEnterLast = save;

  $('btnDelete').addEventListener('click', function () {
    confirmDialog('删除该工种后，使用该工种的成员将变为未设工种，确定删除吗？', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/job_api.php?action=delete', { id: ID }).then(function (res) {
        if (res.code === 0) {
          toast('已删除');
          setTimeout(function () { location.replace('wage.php'); }, 400);
        } else {
          toast(res.msg || '删除失败');
        }
      });
    });
  });
})();
