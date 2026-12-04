<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$user = current_user();
page_head(array('title' => '我的', 'page' => 'mine', 'nav' => true, 'navActive' => 'mine', 'back' => 'index.php'));
?>
<div class="mine-head">
  <div class="mine-avatar" id="mineAvatar">
    <?php if (!empty($user['avatar'])): ?><img src="<?php echo h($user['avatar']); ?>" alt=""><?php else: ?><?php echo h(mb_substr($user['username'], 0, 1)); ?><?php endif; ?>
  </div>
  <input type="file" id="avatarFile" accept="image/*" hidden>
  <div>
    <div class="mine-name" id="mineName"><?php echo h($user['username']); ?></div>
    <div class="mine-phone" id="minePhone"><?php echo h($user['phone']); ?></div>
    <div class="mine-avatar-tip">点击头像可更换</div>
  </div>
</div>

<div class="card" style="margin-top:10px">
  <a class="row" href="profile_edit.php">
    <span class="row-label">编辑资料 / 更换手机号</span><i class="chev"></i>
  </a>
  <button class="row" type="button" id="rowCalendarStart">
    <span class="row-label">首页饼图数据开始日期</span>
    <span class="row-value"><span id="calStartText">全部数据</span><i class="chev"></i></span>
  </button>
  <button class="row" type="button" id="rowFeedback">
    <span class="row-label">意见反馈</span><i class="chev"></i>
  </button>
  <a class="row" href="tel:4000000000">
    <span class="row-label">联系客服</span>
    <span class="row-value">400-000-0000<i class="chev"></i></span>
  </a>
  <button class="row" type="button" data-doc="privacy">
    <span class="row-label">隐私政策</span><i class="chev"></i>
  </button>
  <button class="row" type="button" data-doc="terms">
    <span class="row-label">用户协议</span><i class="chev"></i>
  </button>
</div>

<div class="card">
  <button class="row" type="button" id="btnLogout" style="justify-content:center;color:#e8474b">退出登录</button>
  <button class="row" type="button" id="btnCloseAccount" style="justify-content:center;color:#e8474b">注销</button>
</div>

<div class="mine-version">当前版本：V1.0.1.1</div>

<div class="mask" id="sheetDoc">
  <div class="sheet">
    <div class="sheet-head">
      <button class="sheet-cancel" type="button" data-close="sheetDoc">关闭</button>
      <span id="docTitle">说明</span>
    </div>
    <div style="padding:16px;font-size:14px;line-height:1.8;color:#55565c" id="docBody"></div>
  </div>
</div>

<div class="mask" id="sheetFeedback">
  <div class="dialog">
    <div class="dialog-title">意见反馈</div>
    <div style="padding:6px 0 2px">
      <textarea class="js-field" id="feedbackText" rows="4" maxlength="500" placeholder="请描述你遇到的问题或建议"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none;resize:none"></textarea>
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" data-close="sheetFeedback">取消</button>
      <button class="dlg-btn primary" type="button" id="btnFeedbackSubmit">提交</button>
    </div>
  </div>
</div>

<div class="mask" id="sheetCalStart">
  <div class="dialog">
    <div class="dialog-title">饼图数据开始日期</div>
    <div style="padding:6px 0 2px">
      <input class="js-field" type="date" id="calStartInput"
        style="width:100%;border:1px solid #e5e5ea;border-radius:8px;padding:10px 12px;outline:none">
    </div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" id="calStartClear">清除</button>
      <button class="dlg-btn primary" type="button" id="calStartSave">保存</button>
    </div>
  </div>
</div>
<?php
page_end(array('nav' => true, 'navActive' => 'mine', 'js' => array('mine.js?v=2')));
