/* 工资管理列表 */
(function () {
  'use strict';

  function load() {
    apiGet('admin/job_api.php?action=list').then(function (res) {
      var jobs = (res.code === 0 && res.data) || [];
      if (!jobs.length) {
        $('jobList').innerHTML = '';
        $('jobEmpty').style.display = '';
        return;
      }
      $('jobEmpty').style.display = 'none';
      $('jobList').innerHTML = jobs.map(function (j) {
        return '<a class="wage-cell" href="wage_setting.php?id=' + j.id + '">' +
          '<span class="w-name">' + escapeHtml(j.name) + '</span>' +
          '<span class="w-money">' + numText(j.wage) + ' 元/天</span>' +
          '<i class="chev"></i>' +
        '</a>';
      }).join('');
    });
  }

  $('btnAdd').addEventListener('click', function () {
    location.href = 'wage_setting.php';
  });

  load();
})();
