/* 付款 / 对账 / 考勤表 */
(function () {
  'use strict';

  var page = document.body.getAttribute('data-page');

  /* ================= 付款 ================= */
  if (page === 'payment') {
    var by = 'worker';
    var treeRows = [];
    var recordRows = [];
    var expanded = {};
    var payTarget = null;
    var detailId = 0;
    var builtinItems = ['工资', '生活费', '补贴', '奖励', '其他'];
    var customItems = [];
    var selectedItem = '工资';
    var methods = ['微信', '支付宝', '银行转账', '支票', '现金', '其他'];
    var selectedMethod = '银行转账';

    try { customItems = JSON.parse(localStorage.getItem('jg_pay_items') || '[]'); } catch (e) { customItems = []; }
    function saveCustom() { try { localStorage.setItem('jg_pay_items', JSON.stringify(customItems)); } catch (e) {} }

    function loadPay() {
      if (by === 'records') {
        apiGet('admin/stat_api.php?action=payment_records').then(function (res) {
          recordRows = (res.code === 0 && res.data) || [];
          var total = 0;
          recordRows.forEach(function (r) { total += Number(r.amount) || 0; });
          $('payTotal').textContent = money(total);
          $('payLabel').textContent = '已付合计';
          renderRecords();
        });
        return;
      }
      apiGet('admin/stat_api.php?action=payment_tree').then(function (res) {
        if (res.code !== 0) { toast(res.msg || '加载失败'); return; }
        treeRows = (res.data && res.data.rows) || [];
        $('payTotal').textContent = money((res.data && res.data.total_unpaid) || 0);
        $('payLabel').textContent = '未付';
        renderTree();
      });
    }

    function groupRows() {
      var groups = [];
      var map = {};
      treeRows.forEach(function (r) {
        if (by === 'project' && r.project_id === 0) { return; }
        var key = by === 'project' ? ('p' + r.project_id) : ('m' + r.member_id);
        if (!map[key]) {
          map[key] = { key: key, name: by === 'project' ? r.project_name : r.member_name, rows: [] };
          groups.push(map[key]);
        }
        map[key].rows.push(r);
      });
      return groups;
    }

    function renderTree() {
      var groups = groupRows();
      if (!groups.length) {
        $('payList').innerHTML = '';
        $('payEmpty').style.display = '';
        return;
      }
      $('payEmpty').style.display = 'none';
      $('payList').innerHTML = groups.map(function (g) {
        var earn = 0, paid = 0, unpaid = 0;
        g.rows.forEach(function (r) { earn += r.earn; paid += r.paid; unpaid += r.unpaid; });
        var open = !!expanded[g.key];
        var html = '<div class="pay-group">' +
          '<div class="pay-group-head" data-toggle="' + g.key + '">' +
            '<div class="g-main"><div class="g-name">' + escapeHtml(g.name) + '</div>' +
            '<div class="g-sub">工钱 ' + money(earn) + ' · 已付 ' + money(paid) + '</div></div>' +
            '<div class="g-right">' + money(unpaid) + '<small>未付</small></div>' +
            '<span class="g-arrow">' + (open ? '▴' : '▾') + '</span>' +
          '</div>';
        if (open) {
          g.rows.forEach(function (r) {
            var childName = by === 'project' ? r.member_name : r.project_name;
            var tail = '';
            if (r.unpaid > 0.005) {
              tail = '<div class="pay-btns">' +
                '<button type="button" data-partial="1" data-member="' + r.member_id + '" data-project="' + r.project_id +
                  '" data-name="' + escapeHtml(r.member_name) + '" data-pname="' + escapeHtml(r.project_name) + '" data-unpaid="' + r.unpaid + '">部分付/借支</button>' +
                '<button type="button" class="solid" data-full="1" data-member="' + r.member_id + '" data-project="' + r.project_id +
                  '" data-name="' + escapeHtml(r.member_name) + '" data-pname="' + escapeHtml(r.project_name) + '" data-unpaid="' + r.unpaid + '">全结清</button>' +
              '</div>';
            } else if (r.unpaid < -0.005) {
              tail = '<div class="c-paid over">多付 ' + money(-r.unpaid) + '</div>';
            } else {
              tail = '<div class="c-paid">已结清</div>';
            }
            html += '<div class="pay-child">' +
              '<div class="c-main"><div class="c-name">' + escapeHtml(childName) + '</div>' +
              '<div class="c-sub">工钱 ' + money(r.earn) + ' · 已付 ' + money(r.paid) + ' · 未付 ' + money(r.unpaid) + '</div></div>' +
              tail +
            '</div>';
          });
        }
        html += '</div>';
        return html;
      }).join('');
    }

    function renderRecords() {
      if (!recordRows.length) {
        $('payList').innerHTML = '';
        $('payEmpty').style.display = '';
        return;
      }
      $('payEmpty').style.display = 'none';
      $('payList').innerHTML = recordRows.map(function (r) {
        var sub = [r.pay_date, r.project_name || '未选项目', r.pay_method, r.remark].filter(Boolean).join(' · ');
        return '<div class="stat-row" data-pay="' + r.id + '">' +
          '<div class="s-main"><div class="s-name">' + escapeHtml(r.member_name || '') +
            ' <span class="pay-tag">' + escapeHtml(r.item_name || '工资') + '</span></div>' +
          '<div class="s-sub">' + escapeHtml(sub) + '</div></div>' +
          '<div class="s-right"><b>' + money(r.amount) + '</b>已付</div>' +
        '</div>';
      }).join('');
    }

    $('payTabs').addEventListener('click', function (e) {
      var tab = e.target.closest('[data-by]');
      if (!tab) { return; }
      by = tab.getAttribute('data-by');
      expanded = {};
      Array.prototype.forEach.call($('payTabs').children, function (b) { b.classList.remove('active'); });
      tab.classList.add('active');
      loadPay();
    });

    $('payList').addEventListener('click', function (e) {
      var btn = e.target.closest('[data-partial],[data-full]');
      if (btn) {
        payTarget = {
          memberId: Number(btn.getAttribute('data-member')),
          memberName: btn.getAttribute('data-name'),
          projectId: Number(btn.getAttribute('data-project')),
          projectName: btn.getAttribute('data-pname'),
          unpaid: Number(btn.getAttribute('data-unpaid'))
        };
        openPay(btn.hasAttribute('data-full'));
        return;
      }
      var head = e.target.closest('[data-toggle]');
      if (head) {
        var k = head.getAttribute('data-toggle');
        expanded[k] = !expanded[k];
        renderTree();
        return;
      }
      var row = e.target.closest('[data-pay]');
      if (row) { openPayDetail(Number(row.getAttribute('data-pay'))); }
    });

    function openPay(full) {
      $('payTitle').textContent = payTarget.memberName + (payTarget.projectId > 0 ? ' · ' + payTarget.projectName : '');
      $('payHint').textContent = '当前未付 ' + money(payTarget.unpaid) + ' 元';
      $('payAmount').value = full ? payTarget.unpaid.toFixed(2) : '';
      $('payDate').value = new Date().toISOString().slice(0, 10);
      $('payRemark').value = '';
      selectedItem = '工资';
      selectedMethod = '银行转账';
      $('itemAddRow').style.display = 'none';
      renderChips();
      openSheet('sheetPay');
      setTimeout(function () { if (!full) { $('payAmount').focus(); } }, 100);
    }

    function renderChips() {
      var items = builtinItems.concat(customItems);
      $('itemChips').innerHTML = items.map(function (n) {
        return '<button type="button" class="chip' + (n === selectedItem ? ' on' : '') + '" data-item="' + escapeHtml(n) + '">' + escapeHtml(n) + '</button>';
      }).join('');
      $('methodChips').innerHTML = methods.map(function (n) {
        return '<button type="button" class="chip' + (n === selectedMethod ? ' on' : '') + '" data-method="' + escapeHtml(n) + '">' + escapeHtml(n) + '</button>';
      }).join('');
    }

    $('itemChips').addEventListener('click', function (e) {
      var chip = e.target.closest('[data-item]');
      if (!chip) { return; }
      selectedItem = chip.getAttribute('data-item');
      renderChips();
    });
    $('methodChips').addEventListener('click', function (e) {
      var chip = e.target.closest('[data-method]');
      if (!chip) { return; }
      selectedMethod = chip.getAttribute('data-method');
      renderChips();
    });
    $('btnItemAdd').addEventListener('click', function () {
      $('itemAddRow').style.display = 'flex';
      $('itemNew').value = '';
      $('itemNew').focus();
    });
    function addCustomItem() {
      var name = $('itemNew').value.trim();
      if (!name) { toast('请输入名目'); return; }
      if (builtinItems.indexOf(name) === -1 && customItems.indexOf(name) === -1) {
        customItems.push(name);
        saveCustom();
      }
      selectedItem = name;
      $('itemAddRow').style.display = 'none';
      renderChips();
    }
    $('itemNewOk').addEventListener('click', addCustomItem);
    $('itemNew').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); addCustomItem(); }
    });
    $('btnItemDel').addEventListener('click', function () {
      var idx = customItems.indexOf(selectedItem);
      if (idx === -1) { toast('系统名目不能删除'); return; }
      customItems.splice(idx, 1);
      saveCustom();
      selectedItem = '工资';
      renderChips();
      toast('已删除名目');
    });

    $('btnPayOk').addEventListener('click', function () {
      if (!payTarget) { return; }
      var amount = parseFloat($('payAmount').value);
      if (isNaN(amount) || amount <= 0) { toast('请输入付款金额'); return; }
      if (amount > payTarget.unpaid + 0.005) {
        toast('付款金额不能超过未付 ' + money(payTarget.unpaid) + ' 元');
        return;
      }
      $('btnPayOk').disabled = true;
      apiPost('admin/stat_api.php?action=payment_add', {
        member_id: payTarget.memberId,
        project_id: payTarget.projectId,
        amount: amount,
        pay_date: $('payDate').value,
        item_name: selectedItem,
        pay_method: selectedMethod,
        remark: $('payRemark').value.trim()
      }).then(function (res) {
        $('btnPayOk').disabled = false;
        if (res.code !== 0) { toast(res.msg || '付款失败'); return; }
        closeSheet('sheetPay');
        toast('付款成功');
        loadPay();
      }, function () { $('btnPayOk').disabled = false; });
    });

    function openPayDetail(id) {
      var r = recordRows.filter(function (x) { return Number(x.id) === id; })[0];
      if (!r) { return; }
      detailId = id;
      var rows = [
        ['金额', money(r.amount) + ' 元'],
        ['姓名', r.member_name || ''],
        ['项目', r.project_name || '未选项目'],
        ['日期', r.pay_date],
        ['名目', r.item_name || '工资'],
        ['方式', r.pay_method || ''],
        ['备注', r.remark || '无'],
        ['记录时间', r.created_at || '']
      ];
      $('payDetailBody').innerHTML = rows.map(function (x) {
        return '<div class="pay-detail-row"><span>' + escapeHtml(x[0]) + '</span><b>' + escapeHtml(String(x[1])) + '</b></div>';
      }).join('');
      openSheet('sheetPayDetail');
    }

    $('btnPayDel').addEventListener('click', function () {
      if (!detailId) { return; }
      confirmDialog('确定删除这条付款记录吗？删除后未付金额会相应增加。', { danger: true, okText: '删除' }).then(function (ok) {
        if (!ok) { return; }
        apiPost('admin/stat_api.php?action=payment_delete', { id: detailId }).then(function () {
          closeSheet('sheetPayDetail');
          toast('已删除');
          loadPay();
        });
      });
    });

    window.onFieldEnterLast = function () { $('btnPayOk').click(); };
    loadPay();
  }

  /* ================= 对账 ================= */
  if (page === 'reconcile') {
    var recBy = 'member';

    function loadRec() {
      var month = $('monthInput').value || '';
      apiGet('admin/stat_api.php?action=reconcile&by=' + recBy + '&month=' + encodeURIComponent(month)).then(function (res) {
        var rows = (res.code === 0 && res.data) || [];
        if (!rows.length) {
          $('recList').innerHTML = '';
          $('recEmpty').style.display = '';
          return;
        }
        $('recEmpty').style.display = 'none';
        $('recList').innerHTML = rows.map(function (r) {
          return '<div class="stat-row">' +
            '<div class="s-main"><div class="s-name">' + escapeHtml(r.name) + '</div>' +
            '<div class="s-sub">' + (recBy === 'member'
              ? '未付:' + money(r.unpaid) + ' · ' + escapeHtml(r.sub || '')
              : '未付:' + money(r.unpaid)) + '</div></div>' +
            '<div class="s-right"><b>' + money(r.unpaid) + '</b>未付</div>' +
          '</div>';
        }).join('');
      });
    }

    $('recTabs').addEventListener('click', function (e) {
      var tab = e.target.closest('[data-by]');
      if (!tab) { return; }
      recBy = tab.getAttribute('data-by');
      Array.prototype.forEach.call($('recTabs').children, function (b) { b.classList.remove('active'); });
      tab.classList.add('active');
      loadRec();
    });

    $('monthInput').addEventListener('change', loadRec);
    loadRec();
  }

  /* ================= 考勤表 ================= */
  if (page === 'attendance') {
    var attProjectId = 0;
    var attProjectName = '所有项目';
    var attMembers = 0;
    var attProjects = [];

    function loadAttProjects() {
      apiGet('admin/project_api.php?action=list').then(function (res) {
        if (res.code !== 0) { return; }
        attProjects = res.data || [];
        renderProjPop();
      });
    }

    function renderProjPop() {
      var pop = $('projPop');
      if (!pop) { return; }
      var list = [{ id: 0, name: '所有项目' }].concat(attProjects);
      pop.innerHTML = list.map(function (p) {
        var active = Number(p.id) === attProjectId ? ' active' : '';
        return '<div class="proj-item' + active + '" data-pid="' + p.id + '" data-pname="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) + '</div>';
      }).join('');
    }

    function closeProjPop() {
      var pop = $('projPop');
      if (pop) { pop.classList.remove('show'); }
    }

    function loadAtt() {
      var month = $('monthInput').value || '';
      apiGet('admin/stat_api.php?action=attendance&month=' + encodeURIComponent(month) + '&project_id=' + attProjectId).then(function (res) {
        if (res.code !== 0) { return; }
        var d = res.data;
        var days = d.days;
        var html = '<thead><tr><th class="name-col">成员</th><th>类型</th><th>汇总</th>';
        for (var i = 1; i <= days; i++) { html += '<th>' + i + '号</th>'; }
        html += '</tr></thead><tbody>';

        var memberRows = d.members || [];
        attMembers = memberRows.length;
        memberRows.forEach(function (m) {
          var pay = Number(m.pay_amount) || 0;
          var span = pay > 0 ? ' rowspan="2"' : '';
          html += '<tr><td class="name-col"' + span + '>' + escapeHtml(m.name) + '</td><td>点工</td>' +
            '<td><span class="att-sum">正:' + numText(m.sum_q) + '工</span></td>';
          for (var j = 1; j <= days; j++) {
            var c = m.days[j];
            html += '<td>' + (c ? '<span class="att-sum">正:' + numText(c.q) + '工</span>' : '<span class="att-empty">-</span>') + '</td>';
          }
          html += '</tr>';
          if (pay > 0) {
            html += '<tr><td>付款</td><td><span class="att-pay">' + numText(pay) + '元</span></td>';
            for (var k = 1; k <= days; k++) { html += '<td></td>'; }
            html += '</tr>';
          }
        });

        var tq = 0, tot = d.totals || [];
        tot.forEach(function (t) { tq += Number(t.q) || 0; });
        var payTotal = Number(d.pay_total) || 0;
        var tspan = payTotal > 0 ? ' rowspan="2"' : '';
        html += '<tr><td class="name-col"' + tspan + '>合计</td><td>点工</td><td><span class="att-sum">正:' + numText(tq) + '工</span></td>';
        for (var k2 = 0; k2 < days; k2++) {
          var t = tot[k2] || { q: 0 };
          html += '<td><span class="att-sum">' + (Number(t.q) ? '正:' + numText(t.q) + '工' : '-') + '</span></td>';
        }
        html += '</tr>';
        if (payTotal > 0) {
          html += '<tr><td>付款</td><td><span class="att-pay">' + numText(payTotal) + '元</span></td>';
          for (var k3 = 1; k3 <= days; k3++) { html += '<td></td>'; }
          html += '</tr>';
        }
        html += '</tbody>';
        $('attTable').innerHTML = html;
      });
    }

    $('monthInput').addEventListener('change', loadAtt);

    $('projBtn').addEventListener('click', function (e) {
      e.stopPropagation();
      var pop = $('projPop');
      if (pop) { pop.classList.toggle('show'); }
    });
    $('projPop').addEventListener('click', function (e) {
      var item = e.target.closest('.proj-item');
      if (!item) { return; }
      attProjectId = Number(item.getAttribute('data-pid')) || 0;
      attProjectName = item.getAttribute('data-pname') || '所有项目';
      $('projName').textContent = attProjectName;
      closeProjPop();
      renderProjPop();
      loadAtt();
    });
    document.addEventListener('click', closeProjPop);

    $('btnShare').addEventListener('click', function () {
      var text = '考勤表 ' + ($('monthInput').value || '') + '，共 ' + attMembers + ' 人';
      if (navigator.clipboard) { navigator.clipboard.writeText(text).then(function () { toast('已复制'); }); }
      else { toast(text); }
    });
    loadAttProjects();
    loadAtt();
  }
})();
