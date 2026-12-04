<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/schema.php';
require_login();
ensure_schema();

$uid = current_uid();
$pdo = db();

$projects = array();
$stmt = $pdo->prepare('SELECT id, name FROM projects WHERE user_id = :uid AND status = 1 AND hidden = 0 ORDER BY sort_order ASC, id ASC');
$stmt->execute(array(':uid' => $uid));
foreach ($stmt->fetchAll() as $p) { $projects[(int)$p['id']] = $p; }
$stmt = $pdo->prepare("SELECT p.id, p.name FROM project_access a JOIN projects p ON p.id = a.project_id
                       WHERE a.user_id = :uid AND a.status = 'active' AND p.status = 1 AND p.hidden = 0
                       ORDER BY p.sort_order ASC, p.id ASC");
$stmt->execute(array(':uid' => $uid));
foreach ($stmt->fetchAll() as $p) {
    if (!isset($projects[(int)$p['id']])) { $projects[(int)$p['id']] = $p; }
}
$projects = array_values($projects);

$defaultProject = $projects ? (int)$projects[0]['id'] : 0;
$stmt = $pdo->prepare("SELECT project_id FROM work_records WHERE user_id = :uid ORDER BY id DESC LIMIT 1");
$stmt->execute(array(':uid' => $uid));
$lastProject = (int)$stmt->fetchColumn();
if ($lastProject) {
    foreach ($projects as $p) {
        if ((int)$p['id'] === $lastProject) { $defaultProject = $lastProject; break; }
    }
}

$dataUid = $uid;
$ctx = project_ctx($uid, $defaultProject);
if ($ctx) { $dataUid = $ctx['owner_uid']; }

$stmt = $pdo->prepare('SELECT m.id, m.name, m.avatar, m.is_default, m.job_type, COALESCE(j.daily_wage, 0) AS wage, j.hours_per_unit AS hours
                       FROM members m
                       LEFT JOIN job_types j ON j.user_id = m.user_id AND j.name = m.job_type
                       WHERE m.user_id = :uid AND m.status = 1
                       ORDER BY m.is_default DESC, m.id ASC');
$stmt->execute(array(':uid' => $dataUid));
$members = $stmt->fetchAll();

$data = array(
    'projects' => array_map(function ($p) { return array('id' => (int)$p['id'], 'name' => $p['name']); }, $projects),
    'members' => array_map(function ($m) {
        return array(
            'id' => (int)$m['id'], 'name' => $m['name'], 'avatar' => $m['avatar'],
            'jobType' => (string)$m['job_type'], 'wage' => (float)$m['wage'],
            'hours' => (float)$m['hours'],
            'isDefault' => (int)$m['is_default'] === 1,
        );
    }, $members),
    'projectId' => $defaultProject,
    'hoursPerWorkday' => HOURS_PER_WORKDAY,
    'today' => date('Y-m-d'),
);

page_head(array('title' => '记一笔', 'back' => 'index.php', 'page' => 'record', 'body' => 'record-page'));
?>
<div class="seg-tabs" id="typeTabs">
  <button class="seg-tab active" type="button" data-type="point">点工</button>
  <button class="seg-tab" type="button" data-type="hour">小时工</button>
  <button class="seg-tab" type="button" data-type="piece">计量/件</button>
  <button class="seg-tab" type="button" data-type="short">短工</button>
</div>

<section class="card">
  <button class="row" type="button" id="rowProject">
    <span class="row-label">项目名称</span>
    <span class="row-value"><b id="projectText">请选择</b><i class="chev"></i></span>
  </button>
  <button class="row" type="button" id="rowDate">
    <span class="row-label">日期</span>
    <span class="row-value"><b id="dateText"></b><i class="chev"></i></span>
  </button>
</section>

<section class="card">
  <div class="member-tools">
    <label class="chk"><input type="checkbox" id="checkAll"><span class="box"></span><span>全选</span></label>
    <label class="chk"><input type="checkbox" id="checkLast" checked><span class="box"></span><span>默认上次成员</span></label>
    <a class="mini-btn" href="members.php">成员管理</a>
  </div>
  <div class="member-grid" id="memberGrid"></div>
</section>

<section class="card" id="pointSection">
  <div class="form-row">
    <span class="form-label">上班</span>
    <div class="opt-grid" id="attGrid">
      <button class="opt active" type="button" data-value="full">1个工</button>
      <button class="opt" type="button" data-value="half_am">0.5个工上午</button>
      <button class="opt" type="button" data-value="half_pm">0.5个工下午</button>
      <button class="opt" type="button" data-value="rest">休息</button>
      <button class="opt" type="button" data-value="custom">输入</button>
    </div>
  </div>
  <div class="form-row">
    <span class="form-label">加班</span>
    <div class="opt-grid" id="otGrid">
      <button class="opt active" type="button" data-hours="0">无</button>
      <button class="opt" type="button" data-hours="1">1小时</button>
      <button class="opt" type="button" data-hours="2">2小时</button>
      <button class="opt" type="button" data-hours="3">3小时</button>
      <button class="opt" type="button" data-hours="custom">输入</button>
    </div>
  </div>
</section>

<section class="card" id="hourSection" style="display:none">
  <div class="form-row">
    <span class="form-label">工数</span>
    <div class="opt-grid">
      <input class="js-field" type="number" id="hoursInput" placeholder="输入小时数，如 4" min="0" step="0.5"
             style="flex:1;border:0;outline:none;background:#f5f5f7;border-radius:6px;padding:8px 10px;text-align:right">
    </div>
  </div>
</section>

<section class="card" id="pieceSection" style="display:none">
  <div class="field"><span class="field-label">工作内容</span><input class="js-field" type="text" id="pieceContent" placeholder="如 砌墙"></div>
  <div class="field"><span class="field-label">单价</span><input class="js-field" type="number" id="piecePrice" placeholder="元/单位" min="0" step="0.01"></div>
  <div class="field"><span class="field-label">数量</span><input class="js-field" type="number" id="pieceQty" placeholder="数量" min="0" step="0.01"></div>
</section>

<section class="card" id="shortSection" style="display:none">
  <div class="field"><span class="field-label">每人工资</span><input class="js-field" type="number" id="shortWage" placeholder="元" min="0" step="0.01"></div>
</section>

<section class="card">
  <div class="form-row fee-head">
    <span class="form-label">其他费用（每人）</span>
    <button class="mini-btn" type="button" id="btnAddFee">+ 添加费用</button>
  </div>
  <div id="feeList"></div>
  <div class="field-hint" style="padding:0 0 8px">按所选每人计算，如 2 人各 10 元车费 = 20 元。</div>
  <div class="total-row">
    <span class="form-label">合计</span>
    <b class="total-value" id="totalText">0.0元</b>
  </div>
  <textarea class="textarea js-field" id="remark" rows="2" placeholder="备注（200 字以内）" maxlength="200"></textarea>
  <div class="remark-images" id="remarkImages"></div>
  <button class="add-img" type="button" id="btnAddImage">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M21 15l-4.5-4.5L9 18"/></svg>
    添加图片
  </button>
  <input type="file" id="imageFile" accept="image/*" multiple hidden>
</section>

<div class="actionbar">
  <button class="btn btn-outline" type="button" id="btnFlow">流水列表</button>
  <button class="btn btn-plain" type="button" id="btnSaveNext">保存/继续记</button>
  <button class="btn btn-primary" type="button" id="btnSave">保存</button>
</div>

<!-- 选择项目 -->
<div class="mask bottom" id="sheetProject">
  <div class="sheet">
    <div class="sheet-head">选择项目
      <button class="sheet-cancel" type="button" data-close="sheetProject">取消</button>
      <button class="sheet-ok" type="button" id="btnCreateProject">创建项目</button>
    </div>
    <div class="sheet-list" id="projectList"></div>
  </div>
</div>

<!-- 创建项目 -->
<div class="mask" id="sheetProjectForm">
  <div class="dialog">
    <div class="dialog-title">创建项目</div>
    <div style="padding:6px 0 2px"><input class="js-field" type="text" id="newProjectName" maxlength="50" placeholder="请输入项目名称"
      style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none"></div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetProjectForm">取消</button>
      <button class="dlg-btn primary" type="button" id="btnSaveProject">保存</button>
    </div>
  </div>
</div>

<!-- 选择日期 -->
<div class="mask bottom" id="sheetDate">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetDate">取消</button>
      选择日期
      <button class="sheet-ok" type="button" id="btnDateOk">确定</button>
    </div>
    <div class="picker-opts" id="dateMode">
      <button class="picker-opt active" type="button" data-mode="multi">多天模式</button>
      <button class="picker-opt" type="button" data-mode="single">单天模式</button>
    </div>
    <div class="cal-head" style="padding:4px 16px 8px">
      <button class="cal-nav" type="button" id="calPrev" style="display:block">‹</button>
      <span class="cal-month" id="calMonth"></span>
      <button class="cal-nav" type="button" id="calNext" style="display:block">›</button>
    </div>
    <div class="cal-week"><span>一</span><span>二</span><span>三</span><span>四</span><span>五</span><span>六</span><span>日</span></div>
    <div class="cal-grid" id="calGrid"></div>
    <p style="padding:0 16px 12px;font-size:12px;color:#9a9aa0" id="dateTip"></p>
  </div>
</div>

<!-- 输入工数 / 加班 -->
<div class="mask" id="sheetInput">
  <div class="dialog">
    <div class="dialog-title" id="inputTitle">输入</div>
    <div style="padding:6px 0 2px"><input class="js-field" type="number" id="inputValue" step="0.5" min="0"
      style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none;text-align:center;font-size:18px"></div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetInput">取消</button>
      <button class="dlg-btn primary" type="button" id="btnInputOk">确定</button>
    </div>
  </div>
</div>

<script>window.RECORD_DATA = <?php echo json_encode($data, JSON_UNESCAPED_UNICODE); ?>;</script>
<?php
page_end(array('js' => array('record.js?v=6')));
