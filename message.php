<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '记工通知', 'back' => 'auto', 'backUrl' => 'index.php', 'page' => 'message',
    'nav' => true, 'navActive' => 'message',
    'right' => '<button type="button" id="btnBatch">批量删除</button>'));
?>
<div id="msgList"></div>
<div class="empty" id="msgEmpty" style="display:none">左滑可以删除消息</div>

<div class="actionbar" id="batchBar" style="display:none;bottom:60px">
  <button class="btn btn-outline" type="button" id="btnBatchCancel">取消</button>
  <button class="btn btn-danger" type="button" id="btnBatchDelete">删除所选</button>
</div>
<?php
page_end(array('nav' => true, 'navActive' => 'message', 'js' => array('message.js?v=1')));
