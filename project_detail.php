<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/schema.php';
require_login();
ensure_schema();

$uid = current_uid();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM projects WHERE id = :id AND user_id = :uid LIMIT 1');
$stmt->execute(array(':id' => $id, ':uid' => $uid));
$project = $stmt->fetch();
if (!$project) {
    header('Location: project.php');
    exit;
}

$stmt = $pdo->prepare('SELECT COALESCE(SUM(total_amount), 0) FROM work_records WHERE project_id = :pid AND user_id = :uid');
$stmt->execute(array(':pid' => $id, ':uid' => $uid));
$earn = (float)$stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE project_id = :pid AND user_id = :uid');
$stmt->execute(array(':pid' => $id, ':uid' => $uid));
$paid = (float)$stmt->fetchColumn();
$unpaid = $earn - $paid;

page_head(array('title' => '', 'back' => 'project.php', 'page' => 'projectDetail', 'body' => 'project-detail',
    'right' => '<button type="button" id="btnEditName" style="color:#2f6be6;font-size:15px">修改</button>'));
?>
<div style="background:#fff;padding:0 0 12px">
  <h2 style="text-align:center;font-size:19px;padding:6px 16px 14px"><?php echo h($project['name']); ?></h2>
</div>

<div class="card">
  <button class="row" type="button" id="rowName">
    <span class="row-label">项目名称</span>
    <span class="row-value"><b><?php echo h($project['name']); ?></b><span style="color:#2f6be6;font-size:14px" id="editNameText">修改</span></span>
  </button>
  <button class="row" type="button" id="rowLeader">
    <span class="row-label">班组长：<b style="font-weight:500"><?php echo h($project['leader']); ?></b></span>
    <span class="row-value"><span style="color:#2f6be6;font-size:14px">转让</span></span>
  </button>
  <a class="row" href="members.php?project_id=<?php echo $id; ?>">
    <span class="row-label">成员管理</span><i class="chev"></i>
  </a>
  <a class="row" href="wage.php?project_id=<?php echo $id; ?>">
    <span class="row-label">工资管理</span><i class="chev"></i>
  </a>
  <div class="row">
    <span class="row-label">记工提醒</span>
    <span class="switch<?php echo (int)$project['remind'] === 1 ? ' on' : ''; ?>" id="swRemind"></span>
  </div>
  <a class="row" href="share.php?project_id=<?php echo $id; ?>&tab=sub">
    <span class="row-label">设置代班</span><i class="chev"></i>
  </a>
  <div class="row">
    <span class="row-label">未付工钱</span>
    <b style="color:#e8474b;font-size:16px"><?php echo money_text($unpaid); ?> 元</b>
  </div>
  <div class="row">
    <div>
      <div class="row-label">隐藏项目</div>
      <div class="desc">隐藏后该项目在首页不显示且饼图不显示</div>
    </div>
    <span class="switch<?php echo (int)$project['hidden'] === 1 ? ' on' : ''; ?>" id="swHidden"></span>
  </div>
</div>

<?php if ((int)$project['status'] === 1): ?>
<div class="card">
  <button class="row row-finish" type="button" id="btnFinish">项目设为已完工</button>
</div>
<?php else: ?>
<div class="card">
  <button class="row row-finish" type="button" id="btnRestore">恢复为在建项目</button>
</div>
<?php endif; ?>

<div class="card">
  <button class="row row-danger" type="button" id="btnDelete">删除项目</button>
</div>

<div class="mask" id="sheetText">
  <div class="dialog">
    <div class="dialog-title" id="textTitle">修改</div>
    <div style="padding:6px 0 2px">
      <input class="js-field" type="text" id="textValue" maxlength="50"
             style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none">
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetText">取消</button>
      <button class="dlg-btn primary" type="button" id="btnTextOk">保存</button>
    </div>
  </div>
</div>

<script>
window.PROJECT = <?php echo json_encode(array(
    'id' => (int)$project['id'],
    'name' => $project['name'],
    'leader' => $project['leader'],
    'remind' => (int)$project['remind'],
    'hidden' => (int)$project['hidden'],
    'status' => (int)$project['status'],
), JSON_UNESCAPED_UNICODE); ?>;
</script>
<?php
page_end(array('js' => array('project_detail.js?v=1')));
