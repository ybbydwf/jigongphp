<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '项目管理', 'back' => 'index.php', 'page' => 'project',
    'right' => '<button type="button" id="btnSort">排序</button>'));
?>
<div class="segmented" id="statusTabs">
  <button class="seg active" type="button" data-status="1">在建项目<span class="badge-dot" id="badge1"></span></button>
  <button class="seg" type="button" data-status="2">完工项目</button>
</div>

<div id="projectList"></div>
<div class="empty" id="projectEmpty" style="display:none">还没有项目</div>

<div class="bottom-btn">
  <button class="btn btn-primary btn-block" type="button" id="btnCreate">创建项目</button>
</div>

<div class="mask" id="sheetForm">
  <div class="dialog">
    <div class="dialog-title" id="formTitle">创建项目</div>
    <div style="padding:6px 0 2px">
      <input class="js-field" type="text" id="formName" maxlength="50" placeholder="请输入项目名称"
             style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none">
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetForm">取消</button>
      <button class="dlg-btn primary" type="button" id="btnFormSave">保存</button>
    </div>
  </div>
</div>

<div class="mask bottom" id="sheetSort">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetSort">取消</button>
      项目排序
      <button class="sheet-ok" type="button" id="btnSortSave">保存</button>
    </div>
    <p style="padding:10px 16px 0;font-size:12px;color:#9a9aa0">点上下箭头调整顺序</p>
    <div class="sheet-list" id="sortList"></div>
  </div>
</div>
<?php
page_end(array('js' => array('project.js?v=1')));
