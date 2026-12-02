<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '对账', 'back' => 'index.php', 'page' => 'reconcile'));
?>
<div class="period-bar">
  <span>统计期间</span>
  <input type="month" id="monthInput" style="border:0;outline:none;background:transparent;color:#2f6be6;font-size:14px">
</div>

<div class="segmented" id="recTabs">
  <button class="seg active" type="button" data-by="member">按成员</button>
  <button class="seg" type="button" data-by="project">按项目</button>
</div>

<div id="recList"></div>
<div class="empty" id="recEmpty" style="display:none">暂无数据</div>
<?php
page_end(array('js' => array('stat.js?v=1')));
