<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '付款', 'back' => 'index.php', 'page' => 'payment'));
?>
<div class="stat-head">
  <div class="stat-money" id="payTotal">0.0</div>
  <div class="stat-label" id="payLabel">未付</div>
</div>

<div class="segmented" id="payTabs">
  <button class="seg" type="button" data-by="project">按项目</button>
  <button class="seg active" type="button" data-by="worker">按工人</button>
  <button class="seg" type="button" data-by="records">已付记录</button>
</div>

<div id="payList"></div>
<div class="empty" id="payEmpty" style="display:none">暂无数据</div>

<!-- 付款录入 -->
<div class="mask bottom" id="sheetPay">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetPay">取消</button>
      <span id="payTitle">付款</span>
      <button class="sheet-ok" type="button" id="btnPayOk">确定</button>
    </div>
    <div class="pay-form">
      <div class="pay-amount-wrap"><span>¥</span><input id="payAmount" type="number" min="0" step="0.01" placeholder="0.00"></div>
      <div class="pay-hint" id="payHint"></div>
      <div class="pay-line"><label>付款日期</label><input class="js-field" type="date" id="payDate"></div>

      <div class="chip-label">名目
        <button type="button" class="chip-mini" id="btnItemAdd">+ 添加</button>
        <button type="button" class="chip-mini" id="btnItemDel">- 删除</button>
      </div>
      <div class="chips" id="itemChips"></div>
      <div class="item-add" id="itemAddRow" style="display:none">
        <input type="text" id="itemNew" maxlength="10" placeholder="输入新名目">
        <button type="button" id="itemNewOk">添加</button>
      </div>

      <div class="chip-label">方式</div>
      <div class="chips" id="methodChips"></div>

      <div class="chip-label">备注</div>
      <textarea class="js-field pay-remark" id="payRemark" maxlength="200" placeholder="选填，最多 200 字"></textarea>
    </div>
  </div>
</div>

<!-- 付款明细 -->
<div class="mask bottom" id="sheetPayDetail">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetPayDetail">关闭</button>
      <span>付款明细</span>
      <span style="width:48px"></span>
    </div>
    <div class="pay-detail" id="payDetailBody"></div>
    <div class="pay-detail-actions">
      <button type="button" id="btnPayDel">删除</button>
    </div>
  </div>
</div>
<?php
page_end(array('js' => array('stat.js?v=3')));
