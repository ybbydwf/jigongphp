<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'invite';
if (!in_array($tab, array('invite', 'join', 'sub', 'accept'), true)) { $tab = 'invite'; }

page_head(array('title' => '共享管理', 'back' => 'index.php', 'page' => 'share'));
?>
<div class="segmented" id="shareTabs">
  <button class="seg<?php echo $tab === 'invite' ? ' active' : ''; ?>" type="button" data-tab="invite">邀请共享</button>
  <button class="seg<?php echo $tab === 'join' ? ' active' : ''; ?>" type="button" data-tab="join">加入共享</button>
  <button class="seg<?php echo $tab === 'accept' ? ' active' : ''; ?>" type="button" data-tab="accept">接受代班</button>
  <button class="seg<?php echo $tab === 'sub' ? ' active' : ''; ?>" type="button" data-tab="sub">受让代班</button>
</div>

<div id="shareBody" style="padding-bottom:30px"></div>

<div class="mask" id="sheetInvite">
  <div class="dialog">
    <div class="dialog-title">邀请共享</div>
    <div style="padding:4px 0 2px;display:flex;flex-direction:column;gap:8px">
      <select class="js-field" id="inviteProject"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none"></select>
      <input class="js-field" type="text" id="inviteCode" readonly placeholder="点击生成邀请码"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none;text-align:center;font-size:20px;letter-spacing:4px">
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetInvite">关闭</button>
      <button class="dlg-btn primary" type="button" id="btnGenCode">生成邀请码</button>
    </div>
  </div>
</div>

<div class="mask" id="sheetJoin">
  <div class="dialog">
    <div class="dialog-title">加入共享</div>
    <div style="padding:6px 0 2px">
      <input class="js-field" type="text" id="joinCode" maxlength="6" placeholder="输入 6 位邀请码"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none;text-align:center;font-size:20px;letter-spacing:4px">
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetJoin">取消</button>
      <button class="dlg-btn primary" type="button" id="btnJoin">加入</button>
    </div>
  </div>
</div>

<div class="mask bottom" id="sheetSub">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetSub">取消</button>
      选择代班成员
    </div>
    <div class="sheet-list" id="subList"></div>
  </div>
</div>

<script>window.SHARE_TAB = '<?php echo $tab; ?>';</script>
<?php
page_end(array('js' => array('share.js?v=1')));
