/* 首页：按项目统计饼图 */
(function () {
  'use strict';

  var projects = window.HOME_PROJECTS || [];
  var KEY = 'jg_home_projects';
  var selected = {};

  try {
    var saved = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (saved && typeof saved === 'object') {
      selected = saved;
    } else {
      projects.forEach(function (p) { selected[p.id] = true; });
    }
  } catch (e) {
    projects.forEach(function (p) { selected[p.id] = true; });
  }
  // 新项目默认勾选
  projects.forEach(function (p) {
    if (selected[p.id] === undefined) { selected[p.id] = true; }
  });

  function renderProjects() {
    var box = $('homeProjects');
    if (!projects.length) {
      box.innerHTML = '<span style="font-size:13px;color:#b3b3ba">还没有项目，去「项目管理」创建</span>';
      return;
    }
    box.innerHTML = projects.map(function (p) {
      return '<label class="home-member chk">' +
        '<input type="checkbox" data-id="' + p.id + '"' + (selected[p.id] ? ' checked' : '') + '>' +
        '<span class="box"></span>' +
        '<span>' + escapeHtml(p.name) + '</span>' +
        '</label>';
    }).join('');
  }

  function renderPie() {
    var earn = 0;
    var paid = 0;
    projects.forEach(function (p) {
      if (!selected[p.id]) { return; }
      earn += Number(p.earn) || 0;
      paid += Number(p.paid) || 0;
    });
    var total = earn;
    var unpaid = Math.max(0, earn - paid);
    var pct = total > 0 ? Math.min(100, Math.max(0, paid / total * 100)) : 0;

    $('pie').style.background = 'conic-gradient(#2f6be6 0 ' + pct + '%, #ffe2cc ' + pct + '% 100%)';
    $('pieTotal').textContent = numText(total);
    $('piePaid').textContent = numText(paid);
    $('pieUnpaid').textContent = numText(unpaid);
  }

  renderProjects();
  renderPie();

  $('homeProjects').addEventListener('change', function (e) {
    var input = e.target;
    if (!input || input.tagName !== 'INPUT') { return; }
    selected[input.getAttribute('data-id')] = input.checked;
    try { localStorage.setItem(KEY, JSON.stringify(selected)); } catch (err) {}
    renderPie();
  });

  $('btnShare').addEventListener('click', function () {
    var total = $('pieTotal').textContent;
    var text = '我在用「记工」记账，累计工钱 ' + total + ' 元，一目了然。';
    if (navigator.share) {
      navigator.share({ title: '记工', text: text }).catch(function () {});
    } else if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(function () { toast('已复制，去粘贴分享吧'); });
    } else {
      toast(text);
    }
  });
})();
