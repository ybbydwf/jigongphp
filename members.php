<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '成员管理', 'back' => 'auto', 'backUrl' => 'index.php', 'page' => 'members'));
?>
<div class="searchbar">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.2-3.2"/></svg>
  <input type="text" id="searchInput" class="js-field" placeholder="姓名 / 手机号">
</div>

<div id="memberList"></div>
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
<?php
page_end(array('js' => array('members.js?v=4')));
