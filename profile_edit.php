<?php
require_once __DIR__ . '/inc/layout.php';
require_login();
$user = current_user();
page_head(array('title' => '编辑资料', 'back' => 'mine.php', 'page' => 'profileEdit'));
?>
<div class="card" style="margin-top:10px">
  <div class="field">
    <span class="field-label">用户名</span>
    <input class="js-field" type="text" id="username" maxlength="20" value="<?php echo h($user['username']); ?>" placeholder="请输入用户名">
  </div>
  <div class="field">
    <span class="field-label">手机号</span>
    <input class="js-field" type="tel" id="phone" maxlength="11" value="<?php echo h($user['phone']); ?>" placeholder="请输入 11 位手机号">
  </div>
</div>
<div class="field-hint">手机号也用于登录，修改后请使用新手机号登录。</div>

<div class="bottom-btn">
  <button class="btn btn-primary btn-block" type="button" id="btnSave">保存</button>
</div>

<div class="card" style="margin-top:14px">
  <button class="row" type="button" id="btnPwd" style="justify-content:center;color:#2f6be6">修改密码</button>
</div>
<?php
page_end(array('js' => array('profile.js?v=1')));
