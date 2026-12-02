/* 流水明细 */
(function () {
  'use strict';

  var IDS = window.DETAIL_IDS || { record_id: 0, member_id: 0 };
  var HPD = Number(window.HOURS_PER_WORKDAY) || 10; // 工地按 10 小时算 1 个工

  function attText(qty, attendance) {
    var q = Number(qty);
    if (attendance === 'hour') { return numText(q) + '小时'; }
    if (q === 1) { return '1个工'; }
    if (q === 0.5) {
      return attendance === 'half_pm' ? '0.5个工下午' : '0.5个工上午';
    }
    if (q === 0) { return '休息'; }
    return numText(q) + '个工';
  }

  function load() {
    apiGet('admin/record_api.php?action=detail&record_id=' + IDS.record_id + '&member_id=' + IDS.member_id)
      .then(function (res) {
        if (res.code !== 0) { toast(res.msg || '记录不存在'); return; }
        var d = res.data;
        var m = d.member || {};

        var personTotal = Number(d.member_total != null ? d.member_total : m.amount) || 0;
        $('dName').textContent = m.name || '--';
        $('dMoney').textContent = money(personTotal);
        $('dProject').textContent = d.project_name || '--';
        $('dDate').textContent = d.work_date || '--';
        $('dAtt').textContent = d.work_type === 'hour'
          ? numText(m.work_qty || 0) + '小时'
          : attText(m.work_qty, m.attendance);
        $('dOt').textContent = numText(d.overtime) + '小时';
        $('dTotal').textContent = money(personTotal) + '元';

        if (m.wage > 0) {
          var hpd = Number(m.hours) > 0 ? Number(m.hours) : HPD;
          $('dWageLine').hidden = false;
          $('dWageLine').style.display = '';
          $('dWage').textContent = '上班：' + numText(hpd) + '小时算1个工 / ' + numText(m.wage) + '元1个工；加班：' + numText(m.wage / hpd) + '元每小时';
        } else {
          $('dWageLine').style.display = 'none';
        }

        var fees = d.expenses || [];
        if (fees.length) {
          var cnt = Number(d.member_count) || 1;
          $('dFeeLine').hidden = false;
          $('dFeeLine').style.display = '';
          $('dFee').textContent = fees.map(function (f) {
            return f.title + ' ' + money(f.amount) + (cnt > 1 ? '元/人 × ' + cnt + '人' : '元');
          }).join('；');
        } else {
          $('dFeeLine').style.display = 'none';
        }

        var remark = (d.remark || '').trim();
        if (remark) {
          $('dRemarkLine').hidden = false;
          $('dRemarkLine').style.display = '';
          $('dRemark').textContent = remark;
        } else {
          $('dRemarkLine').style.display = 'none';
        }

        var images = d.images || [];
        var box = $('dImages');
        if (images.length) {
          box.innerHTML = images.map(function (src) {
            return '<a class="detail-image" href="javascript:;" data-src="' + escapeHtml(src) + '">' +
              '<img src="' + escapeHtml(src) + '" alt="">' +
              '</a>';
          }).join('');
          box.hidden = false;
          box.addEventListener('click', function (e) {
            var a = e.target.closest('[data-src]');
            if (a) { previewImage(a.getAttribute('data-src')); }
          });
        } else {
          box.hidden = true;
        }

        $('dRecorder').textContent = d.recorder || '--';
        $('dTime').textContent = d.created_at || '--';

        document.title = (m.name || '') + ' · 流水';
      });
  }

  $('btnDelete').addEventListener('click', function () {
    var name = $('dName').textContent || '该成员';
    confirmDialog('确定删除「' + name + '」的这条流水吗？删除后不可恢复。', { danger: true, okText: '删除' }).then(function (ok) {
      if (!ok) { return; }
      apiPost('admin/record_api.php?action=delete', { id: IDS.record_id, member_id: IDS.member_id }).then(function (res) {
        if (res.code === 0) {
          toast('已删除');
          setTimeout(function () { location.href = 'flow.php'; }, 400);
        } else {
          toast(res.msg || '删除失败');
        }
      });
    });
  });

  $('btnEdit').addEventListener('click', function () {
    toast('如需调整，请删除后重新记一笔');
  });

  $('btnShare').addEventListener('click', function () {
    var text = $('dName').textContent + ' ' + $('dDate').textContent + ' ' + $('dProject').textContent + ' 工钱 ' + $('dTotal').textContent;
    if (navigator.share) {
      navigator.share({ title: '记工明细', text: text }).catch(function () {});
    } else if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(function () { toast('已复制到剪贴板'); });
    } else {
      toast(text);
    }
  });

  load();
})();
