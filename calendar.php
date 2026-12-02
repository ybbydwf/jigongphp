<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/schema.php';
require_login();
ensure_schema();

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = date('Y-m'); }

page_head(array('title' => '日历', 'back' => 'index.php', 'page' => 'calendar',
    'right' => '<button type="button" id="btnCalSet" style="color:#2f6be6;font-size:15px">设置</button>'));
?>
<div class="cal-head">
  <button class="cal-nav" type="button" id="calPrev" style="display:block">‹</button>
  <span class="cal-month" id="calMonth"><?php echo h($month); ?></span>
  <button class="cal-nav" type="button" id="calNext" style="display:block">›</button>
</div>
<div class="cal-views" id="calViews">
  <button class="cal-view active" type="button" data-view="month">月</button>
  <button class="cal-view" type="button" data-view="year">年</button>
  <button class="cal-view" type="button" data-view="day">日</button>
</div>

<div class="cal-week"><span>一</span><span>二</span><span>三</span><span>四</span><span>五</span><span>六</span><span>日</span></div>
<div class="cal-grid" id="calGrid"></div>
<div id="dayDetail" style="display:none;padding:0 16px 20px"></div>

<!-- 付款明细 -->
<div class="mask bottom" id="sheetCalPayDetail">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetCalPayDetail">关闭</button>
      <span>付款明细</span>
      <span style="width:48px"></span>
    </div>
    <div class="pay-detail" id="calPayDetailBody"></div>
  </div>
</div>

<div class="mask bottom" id="sheetCalSet">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetCalSet">关闭</button>
      日历设置
      <button class="sheet-ok" type="button" id="btnCalSetSave">保存</button>
    </div>
    <div class="sheet-title">统计显示</div>
    <div class="sheet-list" id="statOpts">
      <div class="sheet-item" data-stat="qty">点工工数</div>
      <div class="sheet-item" data-stat="amount">点工工钱</div>
      <div class="sheet-item" data-stat="total">总工钱</div>
      <div class="sheet-item" data-stat="paid">已付款</div>
    </div>
  </div>
</div>

<script>
window.CAL = { month: '<?php echo $month; ?>', days: {} };
</script>
<?php
page_end(array('js' => array('calendar.js?v=5')));
