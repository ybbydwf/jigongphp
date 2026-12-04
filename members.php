<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '成员管理', 'back' => 'auto', 'backUrl' => 'index.php', 'page' => 'members',
    'right' => '<button type="button" id="btnInvite" style="color:#2f6be6;font-size:14px">生成填写链接</button>'));
?>
<div class="searchbar">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.2-3.2"/></svg>
  <input type="text" id="searchInput" class="js-field" placeholder="姓名 / 手机号">
</div>

<div class="seg-tabs" id="memberTabs">
  <button class="seg-tab active" type="button" data-tab="list">成员</button>
  <button class="seg-tab" type="button" data-tab="pending">待确认<em class="tab-num" id="applyNum"></em></button>
</div>

<div id="memberList"></div>
<div id="applyList"></div>
<div class="empty" id="memberEmpty" style="display:none">还没有成员</div>

<div class="bottom-btn" style="display:flex;gap:10px">
  <button class="btn btn-outline" type="button" id="btnExport" style="flex:1">导出人员资料</button>
  <a class="btn btn-primary" href="member_edit.php" style="flex:1;text-align:center">添加成员</a>
</div>

<!-- 导出：选择成员与格式 -->
<div class="mask bottom" id="sheetExport">
  <div class="sheet">
    <div class="sheet-head">导出人员资料
      <button class="sheet-cancel" type="button" data-close="sheetExport">取消</button>
    </div>
    <div class="export-tools">
      <label><input type="checkbox" id="exportAll" checked> 全选</label>
      <span id="exportCount"></span>
    </div>
    <div class="sheet-list export-list" id="exportList"></div>
    <div class="export-formats">
      <button type="button" class="btn btn-outline" data-format="word">Word</button>
      <button type="button" class="btn btn-outline" data-format="excel">Excel</button>
      <button type="button" class="btn btn-outline" data-format="pdf">PDF</button>
    </div>
  </div>
</div>
<!-- 生成项目专属填写链接 -->
<div class="mask" id="sheetInvite">
  <div class="dialog">
    <div class="dialog-title">生成填写链接</div>
    <div style="padding:4px 0 2px;display:flex;flex-direction:column;gap:8px">
      <select class="js-field" id="inviteProject"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none"></select>
      <input type="text" id="inviteUrl" readonly placeholder="选择项目后生成链接"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none;font-size:13px">
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetInvite">关闭</button>
      <button class="dlg-btn primary" type="button" id="btnCopyUrl" style="display:none">复制链接</button>
      <button class="dlg-btn primary" type="button" id="btnGenUrl">生成链接</button>
    </div>
  </div>
</div>
<?php
page_end(array('js' => array('members.js?v=5')));
