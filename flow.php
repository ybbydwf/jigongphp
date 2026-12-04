<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '流水', 'back' => 'index.php', 'page' => 'flow', 'nav' => false,
    'right' => '<button type="button" id="btnBatch" style="color:#2f6be6;font-size:15px">批量删除</button>'));
?>
<div class="searchbar">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.2-3.2"/></svg>
  <input type="text" id="searchInput" class="js-field" placeholder="搜索成员 / 项目">
</div>

<div class="seg-tabs" id="flowTabs">
  <button class="seg-tab active" type="button" data-tab="flow">流水</button>
  <button class="seg-tab" type="button" data-tab="pending">待确认<em class="tab-num" id="pendingNum"></em></button>
</div>

<div id="flowList"></div>
<div id="pendingList"></div>
<div class="empty" id="flowEmpty" style="display:none">还没有记工记录，去「记一笔」吧</div>

<div class="actionbar" id="batchBar" style="display:none">
  <button class="btn btn-outline" type="button" id="btnBatchCancel">取消</button>
  <button class="btn btn-danger" type="button" id="btnBatchDelete">删除所选</button>
</div>

<!-- 付款明细 -->
<div class="mask bottom" id="sheetFlowPayDetail">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetFlowPayDetail">关闭</button>
      <span>付款明细</span>
      <span style="width:48px"></span>
    </div>
    <div class="pay-detail" id="flowPayDetailBody"></div>
  </div>
</div>
<?php
page_end(array('js' => array('flow.js?v=5')));
