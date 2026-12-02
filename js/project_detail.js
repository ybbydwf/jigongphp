/* 项目详情 */
(function () {
  'use strict';

  var P = window.PROJECT || { id: 0 };
  var textMode = 'name';

  function openText(mode) {
    textMode = mode;
    if (mode === 'name') {
      $('textTitle').textContent = '修改项目名称';
      $('textValue').value = P.name;
    } else {
      $('textTitle').textContent = '转让班组长';
      $('textValue').value = P.leader;
    }
    openSheet('sheetText');
    setTimeout(function () { $('textValue').focus(); $('textValue').select(); }, 100);
  }

  $('rowName').addEventListener('click', function () { openText('name'); });
  $('btnEditName').addEventListener('click', function () { openText('name'); });
  $('rowLeader').addEventListener('click', function () { openText('leader'); });

  $('btnTextOk').addEventListener('click', function () {
    var val = $('textValue').value.trim();
    if (!val) { toast(textMode === 'name' ? '请输入项目名称' : '请输入班组长姓名'); return; }
    var url = textMode === 'name' ? 'admin/project_api.php?action=update' : 'admin/project_api.php?action=transfer';
    var data = textMode === 'name' ? { id: P.id, name: val } : { id: P.id, leader: val };
    apiPost(url, data).then(function (res) {
      if (res.code !== 0) { toast(res.msg || '保存失败'); return; }
      closeSheet('sheetText');
      toast('已保存');
      setTimeout(function () { location.reload(); }, 400);
    });
  });

  $('swRemind').addEventListener('click', function () {
    var on = !this.classList.contains('on');
    apiPost('admin/project_api.php?action=setting', { id: P.id, remind: on ? 1 : 0 }).then(function (res) {
      if (res.code === 0) {
        $('swRemind').classList.toggle('on', on);
        toast(on ? '已开启记工提醒' : '已关闭记工提醒');
      }
    });
  });

  $('swHidden').addEventListener('click', function () {
    var on = !this.classList.contains('on');
    apiPost('admin/project_api.php?action=setting', { id: P.id, hidden: on ? 1 : 0 }).then(function (res) {
      if (res.code === 0) {
        $('swHidden').classList.toggle('on', on);
        toast(on ? '项目已隐藏' : '项目已取消隐藏');
      }
    });
  });

  var btnFinish = $('btnFinish');
  if (btnFinish) {
    btnFinish.addEventListener('click', function () {
      confirmDialog('确定将该项目的状态设为「已完工」吗？').then(function (ok) {
        if (!ok) { return; }
        apiPost('admin/project_api.php?action=finish', { id: P.id }).then(function (res) {
          if (res.code === 0) { toast('已设为完工'); setTimeout(function () { location.href = 'project.php'; }, 400); }
        });
      });
    });
  }

  var btnRestore = $('btnRestore');
  if (btnRestore) {
    btnRestore.addEventListener('click', function () {
      apiPost('admin/project_api.php?action=restore', { id: P.id }).then(function (res) {
        if (res.code === 0) { toast('已恢复在建'); setTimeout(function () { location.reload(); }, 400); }
      });
    });
  }

  $('btnDelete').addEventListener('click', function () {
    confirmDialog('删除后该项目的记工与付款记录将无法查看，确定删除吗？', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/project_api.php?action=delete', { id: P.id }).then(function (res) {
        if (res.code === 0) { toast('项目已删除'); setTimeout(function () { location.href = 'project.php'; }, 400); }
        else { toast(res.msg || '删除失败'); }
      });
    });
  });

  window.onFieldEnterLast = function () { $('btnTextOk').click(); };
})();
