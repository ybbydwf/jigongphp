<?php
require_once __DIR__ . '/inc/layout.php';
require_login();

$recordId = isset($_GET['record_id']) ? (int)$_GET['record_id'] : 0;
$memberId = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;

page_head(array('title' => '流水', 'back' => 'flow.php', 'page' => 'flowDetail',
    'right' => '<button type="button" id="btnShare" style="color:#2f6be6;font-size:15px">分享</button>'));
?>
<div class="detail-head">
  <div class="name" id="dName">--</div>
  <div class="money" id="dMoney">0.0</div>
</div>

<div class="detail-card">
  <div class="detail-line"><span class="label">项目名称</span><span class="value" id="dProject">--</span></div>
  <div class="detail-line"><span class="label">日期</span><span class="value" id="dDate">--</span></div>
  <div class="detail-line"><span class="label">上班</span><span class="value" id="dAtt">--</span></div>
  <div class="detail-line"><span class="label">加班</span><span class="value" id="dOt">--</span></div>
  <div class="detail-line" id="dWageLine" hidden><span class="label">工资标准</span><span class="value" id="dWage">--</span></div>
  <div class="detail-line" id="dFeeLine" hidden><span class="label">其他费用</span><span class="value" id="dFee">--</span></div>
  <div class="detail-line"><span class="label">合计</span><span class="value" id="dTotal">--</span></div>
  <div class="detail-line" id="dRemarkLine" hidden><span class="label">备注</span><span class="value" id="dRemark">--</span></div>
</div>

<div class="detail-images" id="dImages" hidden></div>

<div class="detail-card">
  <div class="detail-line"><span class="label">记录人</span><span class="value" id="dRecorder">--</span></div>
  <div class="detail-line"><span class="label">记录时间</span><span class="value" id="dTime">--</span></div>
</div>

<div style="height:14px"></div>

<div class="actionbar">
  <button class="btn btn-plain" type="button" id="btnEdit">修改</button>
  <button class="btn btn-danger" type="button" id="btnDelete">删除</button>
</div>

<script>
window.DETAIL_IDS = { record_id: <?php echo $recordId; ?>, member_id: <?php echo $memberId; ?> };
window.HOURS_PER_WORKDAY = <?php echo HOURS_PER_WORKDAY; ?>;
</script>
<?php
page_end(array('js' => array('flow_detail.js?v=5')));
