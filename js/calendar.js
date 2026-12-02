/* 日历 */
(function () {
  'use strict';

  var CAL = window.CAL || { month: '', days: {} };
  var month = CAL.month;
  var days = CAL.days;
  var view = 'month';
  var stat = localStorage.getItem('jg_cal_stat') || 'qty';
  var selectedDay = 0;
  var payMap = {};
  var dayDate = '';

  function pad(n) { return n < 10 ? '0' + n : '' + n; }

  function loadMonth(cb) {
    apiGet('admin/record_api.php?action=day_summary&month=' + month).then(function (res) {
      days = (res.code === 0 && res.data) ? res.data : {};
      if (cb) { cb(); }
    });
  }

  function renderDayDetail(key) {
    $('dayDetail').style.display = '';
    $('dayDetail').innerHTML = '<div class="card card-pad"><div style="color:#b0b0b7;font-size:13px">加载中…</div></div>';
    apiGet('admin/record_api.php?action=day_detail&date=' + key).then(function (res) {
      if (res.code !== 0) {
        $('dayDetail').innerHTML = '<div class="card card-pad"><div style="color:#b0b0b7;font-size:13px">' + escapeHtml(res.msg || '加载失败') + '</div></div>';
        return;
      }
      var d = res.data || {};
      var items = d.items || [];
      var expenses = d.expenses || [];
      var pays = d.payments || [];
      dayDate = d.date || key;
      payMap = {};
      pays.forEach(function (p) { payMap[Number(p.id)] = p; });
      var html = '<div class="card day-detail">';
      html += '<div class="day-detail-head">' + key +
        '<span class="sub">' + d.cnt + ' 笔记录 · ' + numText(d.qty) + ' 个工 · 记工 ' + money(d.total) + ' 元' +
        (Number(d.paid) > 0 ? ' · 付款 ' + money(d.paid) + ' 元' : '') + '</span></div>';

      if (!items.length && !pays.length) {
        html += '<div class="day-empty">当天没有记工（休）</div>';
      } else {
        items.forEach(function (it) {
          var sub = (it.project_name || '未选项目') + ' · ' + numText(it.work_qty) + ' 个工';
          if (Number(it.overtime_qty) > 0) { sub += ' · 加班 ' + numText(it.overtime_qty) + ' 小时'; }
          html += '<div class="day-row" data-record="' + it.record_id + '" data-member="' + it.member_id + '">' +
            '<div class="name">' + escapeHtml(it.member_name || '成员已删除') + '<span class="sub">' + escapeHtml(sub) + '</span></div>' +
            '<div class="amt">' + money(it.amount) + '</div></div>';
        });
        expenses.forEach(function (ex) {
          html += '<div class="day-row">' +
            '<div class="name">其他费用 · ' + escapeHtml(ex.name || '费用') + '<span class="sub">按每人计算</span></div>' +
            '<div class="amt" style="font-weight:400;color:#6b6b73">' + money(ex.amount) + '/人</div></div>';
        });
        if (pays.length) {
          html += '<div class="day-sec">当天付款</div>';
          pays.forEach(function (p) {
            var sub = [p.project_name || '未选项目', p.item_name, p.pay_method, p.remark].filter(Boolean).join(' · ');
            html += '<div class="day-row" data-pay="' + p.id + '">' +
              '<div class="name">' + escapeHtml(p.member_name || '成员已删除') + '<span class="sub">' + escapeHtml(sub) + '</span></div>' +
              '<div class="amt red">-' + money(p.amount) + '</div></div>';
          });
        }
      }
      html += '</div>';
      $('dayDetail').innerHTML = html;
    });
  }

  function openPayDetail(id) {
    var p = payMap[id];
    if (!p) { return; }
    var rows = [
      ['金额', money(p.amount) + ' 元'],
      ['姓名', p.member_name || '成员已删除'],
      ['项目', p.project_name || '未选项目'],
      ['付款日期', dayDate],
      ['名目', p.item_name || '工资'],
      ['方式', p.pay_method || '无'],
      ['备注', p.remark || '无']
    ];
    $('calPayDetailBody').innerHTML = rows.map(function (x) {
      return '<div class="pay-detail-row"><span>' + escapeHtml(x[0]) + '</span><b>' + escapeHtml(String(x[1])) + '</b></div>';
    }).join('');
    openSheet('sheetCalPayDetail');
  }

  $('dayDetail').addEventListener('click', function (e) {
    var pay = e.target.closest('[data-pay]');
    if (pay) { openPayDetail(Number(pay.getAttribute('data-pay'))); return; }
    var item = e.target.closest('[data-record]');
    if (item) {
      location.href = 'flow_detail.php?record_id=' + item.getAttribute('data-record') +
        '&member_id=' + item.getAttribute('data-member');
    }
  });

  function render() {
    $('calMonth').textContent = month;
    $('dayDetail').style.display = 'none';

    if (view === 'year') {
      var y = month.slice(0, 4);
      var html = '';
      for (var m = 1; m <= 12; m++) {
        html += '<button class="cal-day" data-month="' + y + '-' + pad(m) + '" style="min-height:64px">' +
          '<span class="d-num">' + m + '月</span></button>';
      }
      $('calGrid').innerHTML = html;
      return;
    }

    if (view === 'day') {
      var d = selectedDay || new Date().getDate();
      var key = month + '-' + pad(d);
      $('calGrid').innerHTML = '';
      renderDayDetail(key);
      return;
    }

    // 月视图
    var parts = month.split('-');
    var y2 = Number(parts[0]), m2 = Number(parts[1]);
    var firstDay = new Date(y2, m2 - 1, 1);
    var start = (firstDay.getDay() + 6) % 7;
    var total = new Date(y2, m2, 0).getDate();
    var todayStr = new Date().toISOString().slice(0, 10);

    var html2 = '';
    for (var i = 0; i < start; i++) { html2 += '<div class="cal-day empty"></div>'; }
    for (var dd = 1; dd <= total; dd++) {
      var ds = month + '-' + pad(dd);
      var inf = days[ds];
      var label = '';
      var marks = '';
      if (inf) {
        if (Number(inf.notes) > 0) { marks += '备'; }
        if (Number(inf.pays) > 0) { marks += '付'; }
        if (stat === 'amount') { label = '¥' + money(inf.point); }
        else if (stat === 'total') { label = '¥' + money(inf.amount); }
        else if (stat === 'paid') { label = '¥' + money(inf.paid); }
        else { label = numText(inf.qty) + '工'; }
      }
      html2 += '<div class="cal-day' + (inf ? ' has-record' : '') + (ds === todayStr ? ' today' : '') + '" data-day="' + dd + '">' +
        '<span class="d-num">' + dd + '</span>' +
        (marks ? '<span class="d-mark">' + marks + '</span>' : '') +
        (label ? '<span class="d-info">' + label + '</span>' : '') +
      '</div>';
    }
    $('calGrid').innerHTML = html2;
  }

  function changeMonth(delta) {
    var parts = month.split('-');
    var d = new Date(Number(parts[0]), Number(parts[1]) - 1 + delta, 1);
    month = d.getFullYear() + '-' + pad(d.getMonth() + 1);
    loadMonth(render);
  }

  $('calPrev').addEventListener('click', function () { changeMonth(-1); });
  $('calNext').addEventListener('click', function () { changeMonth(1); });

  $('calViews').addEventListener('click', function (e) {
    var b = e.target.closest('[data-view]');
    if (!b) { return; }
    view = b.getAttribute('data-view');
    Array.prototype.forEach.call($('calViews').children, function (c) { c.classList.remove('active'); });
    b.classList.add('active');
    render();
  });

  $('calGrid').addEventListener('click', function (e) {
    var monthBtn = e.target.closest('[data-month]');
    if (monthBtn) {
      month = monthBtn.getAttribute('data-month');
      loadMonth(render);
      return;
    }
    var cell = e.target.closest('[data-day]');
    if (!cell) { return; }
    selectedDay = Number(cell.getAttribute('data-day'));
    view = 'day';
    Array.prototype.forEach.call($('calViews').children, function (c) {
      c.classList.toggle('active', c.getAttribute('data-view') === 'day');
    });
    render();
  });

  /* 设置 */
  function renderStatOpts() {
    Array.prototype.forEach.call($('statOpts').children, function (el) {
      el.style.color = el.getAttribute('data-stat') === stat ? '#2f6be6' : '';
      el.style.fontWeight = el.getAttribute('data-stat') === stat ? '600' : '';
    });
  }

  $('btnCalSet').addEventListener('click', function () {
    renderStatOpts();
    openSheet('sheetCalSet');
  });

  $('statOpts').addEventListener('click', function (e) {
    var item = e.target.closest('[data-stat]');
    if (!item) { return; }
    stat = item.getAttribute('data-stat');
    renderStatOpts();
  });

  $('btnCalSetSave').addEventListener('click', function () {
    try { localStorage.setItem('jg_cal_stat', stat); } catch (e) {}
    closeSheet('sheetCalSet');
    render();
    toast('设置已保存');
  });

  loadMonth(render);
})();
