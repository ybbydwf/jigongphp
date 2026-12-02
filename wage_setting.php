<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
page_head(array('title' => $jobId ? '设置工种工资' : '添加工种', 'back' => 'auto', 'backUrl' => 'wage.php', 'page' => 'wageSetting'));
?>
<div class="card" style="margin-top:10px">
  <div class="field">
    <span class="field-label">工种</span>
    <input class="js-field" type="text" id="jobName" maxlength="20" placeholder="如 大工 / 小工 / 钢筋工">
  </div>
  <div class="field">
    <span class="field-label">每天工资</span>
    <input class="js-field" type="number" id="jobWage" min="0" step="0.01" placeholder="元/天">
    <span style="color:#9a9aa0;font-size:14px">元/天</span>
  </div>
  <div class="field">
    <span class="field-label">计工时长</span>
    <input class="js-field" type="number" id="jobHours" min="1" max="24" step="0.5" placeholder="10">
    <span style="color:#9a9aa0;font-size:14px">小时算1个工</span>
  </div>
</div>
<div class="field-hint">每天工资 ÷ 计工时长 = 每小时工资，加班和小时工都按此计算。工地常见 10 小时算 1 个工。</div>

<div class="bottom-btn">
  <button class="btn btn-primary btn-block" type="button" id="btnSave">保存</button>
</div>

<div id="deleteWrap" style="display:none;margin:14px 16px 90px">
  <button class="btn btn-danger btn-block" type="button" id="btnDelete">删除该工种</button>
</div>

<script>window.JOB_ID = <?php echo $jobId; ?>;</script>
<?php
page_end(array('js' => array('wage_setting.js?v=3')));
