<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '考勤表', 'back' => 'index.php', 'page' => 'attendance',
    'right' => '<button type="button" id="btnShare" style="color:#2f6be6;font-size:15px">分享</button>'));
?>
<div class="period-bar">
  <div class="pb-left">
    <span>月份</span>
    <input type="month" id="monthInput" style="border:0;outline:none;background:transparent;color:#2f6be6;font-size:14px">
  </div>
  <div class="proj-pick">
    <button type="button" class="proj-btn" id="projBtn">
      <span id="projName">所有项目</span><span class="proj-caret">▾</span>
    </button>
    <div class="proj-pop" id="projPop"></div>
  </div>
</div>

<div class="att-scroll">
  <table class="att-table" id="attTable"></table>
</div>
<div class="field-hint">「正」表示正工工数，「加」表示加班小时。</div>
<?php
page_end(array('js' => array('stat.js?v=2')));
