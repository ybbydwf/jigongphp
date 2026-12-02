/* 流水列表：按成员每人一条 */
(function () {
  'use strict';

  var flows = [];
  var pays = [];
  var keyword = '';
  var batchMode = false;
  var checked = {};

  function attText(f) {
    var q = Number(f.work_qty);
    if (f.work_type === 'hour' || f.attendance === 'hour') { return numText(q) + '小时'; }
    if (q === 1) { return '1个工'; }
    if (q === 0.5) { return '0.5个工'; }
    if (q === 0) { return '休息'; }
    return numText(q) + '个工';
  }

  function typeText(t) {
    return { point: '点工', hour: '小时工', piece: '计量/件', short: '短工' }[t] || '点工';
  }

  function keyOf(f) { return f.record_id + '_' + f.member_id; }

  function match(f) {
    if (!keyword) { return true; }
    var k = keyword.toLowerCase();
    if ((f.member_name || '').toLowerCase().indexOf(k) !== -1) { return true; }
    return (f.project_name || '').toLowerCase().indexOf(k) !== -1;
  }

  function render() {
    var groups = {};
    flows.forEach(function (f) {
      if (!match(f)) { return; }
      (groups[f.work_date] = groups[f.work_date] || []).push({ kind: 'work', data: f });
    });
    pays.forEach(function (p) {
      if (keyword) {
        var k = keyword.toLowerCase();
        if ((p.member_name || '').toLowerCase().indexOf(k) === -1 &&
            (p.project_name || '').toLowerCase().indexOf(k) === -1) { return; }
      }
      (groups[p.pay_date] = groups[p.pay_date] || []).push({ kind: 'pay', data: p });
    });
    var dates = Object.keys(groups).sort().reverse();
    if (!dates.length) {
      $('flowList').innerHTML = '';
      $('flowEmpty').style.display = '';
      return;
    }
    $('flowEmpty').style.display = 'none';

    var html = '';
    dates.forEach(function (date) {
      var dayTotal = 0;
      var dayPay = 0;
      groups[date].sort(function (a, b) { return (a.kind === 'pay' ? 1 : 0) - (b.kind === 'pay' ? 1 : 0); });
      var rows = groups[date].map(function (entry) {
        if (entry.kind === 'pay') {
          var p = entry.data;
          dayPay += Number(p.amount) || 0;
          var psub = [p.project_name || '未选项目', p.item_name, p.pay_method, p.remark].filter(Boolean).join(' · ');
          return '<div class="flow-item flow-pay" data-pay="' + p.id + '">' +
            '<div class="flow-main">' +
              '<div class="flow-title"><span class="pay-tag">付款</span>' + escapeHtml(p.member_name || '成员已删除') + '</div>' +
              '<div class="flow-sub">' + escapeHtml(psub) + '</div>' +
            '</div>' +
            '<div class="flow-amount" style="color:var(--red)">-' + money(p.amount) + '</div>' +
          '</div>';
        }
        var f = entry.data;
        dayTotal += Number(f.amount) || 0;
        var sub = typeText(f.work_type) + ' · 上班：' + attText(f) +
          ' · 加班：' + numText(f.overtime) + '小时 · ' + (f.project_name || '');
        var k = keyOf(f);
        return '<div class="flow-item" data-record="' + f.record_id + '" data-member="' + f.member_id + '">' +
          (batchMode ? '<input class="flow-check" type="checkbox" data-check="' + k + '"' + (checked[k] ? ' checked' : '') + '>' : '') +
          '<div class="flow-main">' +
            '<div class="flow-title">' + escapeHtml(f.member_name || '') + '</div>' +
            '<div class="flow-sub">' + escapeHtml(sub) + '</div>' +
          '</div>' +
          '<div class="flow-amount">' + money(f.amount) + '</div>' +
        '</div>';
      }).join('');

      html += '<div class="flow-group">' +
        '<div class="flow-date"><span>' + date + '</span><span>合计 ' + money(dayTotal) +
        (dayPay > 0 ? ' · <em style="font-style:normal;color:var(--red)">付款 -' + money(dayPay) + '</em>' : '') +
        '</span></div>' +
        rows + '</div>';
    });
    $('flowList').innerHTML = html;
  }

  function openPayDetail(id) {
    var p = pays.filter(function (x) { return Number(x.id) === id; })[0];
    if (!p) { return; }
    var rows = [
      ['金额', money(p.amount) + ' 元'],
      ['姓名', p.member_name || '成员已删除'],
      ['项目', p.project_name || '未选项目'],
      ['付款日期', p.pay_date],
      ['名目', p.item_name || '工资'],
      ['方式', p.pay_method || '无'],
      ['备注', p.remark || '无'],
      ['记录时间', p.created_at || '']
    ];
    $('flowPayDetailBody').innerHTML = rows.map(function (x) {
      return '<div class="pay-detail-row"><span>' + escapeHtml(x[0]) + '</span><b>' + escapeHtml(String(x[1])) + '</b></div>';
    }).join('');
    openSheet('sheetFlowPayDetail');
  }

  function load() {
    Promise.all([
      apiGet('admin/record_api.php?action=flow_list&limit=200'),
      apiGet('admin/stat_api.php?action=payment_records')
    ]).then(function (res) {
      if (res[0].code !== 0) { toast(res[0].msg || '加载失败'); return; }
      flows = res[0].data || [];
      pays = (res[1].code === 0) ? (res[1].data || []) : [];
      render();
    });
  }

  $('searchInput').addEventListener('input', function () {
    keyword = this.value.trim();
    render();
  });

  $('flowList').addEventListener('click', function (e) {
    var check = e.target.closest('[data-check]');
    if (check) {
      checked[check.getAttribute('data-check')] = check.checked;
      return;
    }
    if (batchMode) { return; }
    var pay = e.target.closest('[data-pay]');
    if (pay) { openPayDetail(Number(pay.getAttribute('data-pay'))); return; }
    var item = e.target.closest('[data-record]');
    if (!item) { return; }
    location.href = 'flow_detail.php?record_id=' + item.getAttribute('data-record') +
      '&member_id=' + item.getAttribute('data-member');
  });

  $('btnBatch').addEventListener('click', function () {
    batchMode = !batchMode;
    checked = {};
    this.textContent = batchMode ? '完成' : '批量删除';
    $('batchBar').style.display = batchMode ? 'flex' : 'none';
    render();
  });

  $('btnBatchCancel').addEventListener('click', function () {
    batchMode = false;
    checked = {};
    $('btnBatch').textContent = '批量删除';
    $('batchBar').style.display = 'none';
    render();
  });

  $('btnBatchDelete').addEventListener('click', function () {
    var targets = flows.filter(function (f) { return checked[keyOf(f)]; });
    if (!targets.length) { toast('请先勾选流水'); return; }
    confirmDialog('确定删除选中的 ' + targets.length + ' 条流水吗？删除后不可恢复。', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      var i = 0;
      function next() {
        if (i >= targets.length) {
          toast('已删除');
          batchMode = false;
          checked = {};
          $('btnBatch').textContent = '批量删除';
          $('batchBar').style.display = 'none';
          load();
          return;
        }
        var f = targets[i];
        i++;
        apiPost('admin/record_api.php?action=delete', { id: f.record_id, member_id: f.member_id })
          .then(next, next);
      }
      next();
    });
  });

  load();
})();
