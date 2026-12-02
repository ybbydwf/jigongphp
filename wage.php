<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
page_head(array('title' => '工资管理', 'back' => 'auto', 'backUrl' => 'index.php', 'page' => 'wage',
    'right' => '<button type="button" id="btnAdd" style="color:#2f6be6;font-size:15px">添加工种</button>'));
?>
<div class="field-hint" style="background:#fff;margin-bottom:10px">按工种设置每天工资，成员记工时自动按所属工种计算工钱。</div>
<div id="jobList"></div>
<div class="empty" id="jobEmpty" style="display:none">还没有工种，点右上角添加</div>
<?php
page_end(array('js' => array('wage.js?v=1')));
