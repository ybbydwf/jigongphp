/* 消息 */
(function () {
  'use strict';

  var rows = [];
  var batch = false;
  var checked = {};

  function render() {
    if (!rows.length) {
      $('msgList').innerHTML = '';
      $('msgEmpty').style.display = '';
      return;
    }
    $('msgEmpty').style.display = 'none';
    $('msgList').innerHTML = rows.map(function (m) {
      return '<div class="msg-item" data-id="' + m.id + '">' +
        (batch ? '<input type="checkbox" data-check="' + m.id + '"' + (checked[m.id] ? ' checked' : '') + ' style="margin-top:4px">'
               : '<span class="msg-dot' + (m.is_read ? ' read' : '') + '"></span>') +
        '<div class="msg-main">' +
          '<div class="msg-title">' + escapeHtml(m.title) + '</div>' +
          '<div class="msg-text">' + escapeHtml(m.content) + '</div>' +
          '<div class="msg-time">' + escapeHtml(m.created_at) + '</div>' +
        '</div>' +
      '</div>';
    }).join('');
  }

  function load() {
    apiGet('admin/message_api.php?action=list').then(function (res) {
      rows = (res.code === 0 && res.data) || [];
      render();
    });
  }

  $('msgList').addEventListener('click', function (e) {
    var check = e.target.closest('[data-check]');
    if (check) {
      checked[check.getAttribute('data-check')] = check.checked;
      return;
    }
    if (batch) { return; }
    var item = e.target.closest('[data-id]');
    if (!item) { return; }
    apiPost('admin/message_api.php?action=read', { id: Number(item.getAttribute('data-id')) }).then(function () {
      load();
    });
  });

  $('btnBatch').addEventListener('click', function () {
    batch = !batch;
    checked = {};
    this.textContent = batch ? '完成' : '批量删除';
    $('batchBar').style.display = batch ? 'flex' : 'none';
    render();
  });

  $('btnBatchCancel').addEventListener('click', function () {
    batch = false;
    checked = {};
    $('btnBatch').textContent = '批量删除';
    $('batchBar').style.display = 'none';
    render();
  });

  $('btnBatchDelete').addEventListener('click', function () {
    var ids = Object.keys(checked).filter(function (k) { return checked[k]; }).map(Number);
    if (!ids.length) { toast('请先勾选消息'); return; }
    confirmDialog('确定删除选中的 ' + ids.length + ' 条消息吗？', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/message_api.php?action=delete', { ids: ids }).then(function () {
        toast('已删除');
        batch = false;
        checked = {};
        $('btnBatch').textContent = '批量删除';
        $('batchBar').style.display = 'none';
        load();
      });
    });
  });

  load();
})();
