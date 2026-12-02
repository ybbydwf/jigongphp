<?php
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/schema.php';
require_login();
ensure_schema();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
page_head(array('title' => $id ? '修改成员' : '添加成员', 'back' => 'auto', 'backUrl' => 'members.php', 'page' => 'memberEdit'));
?>
<div class="avatar-block">
  <div class="avatar-box" id="avatarBox">
    <img src="" alt="" id="avatarImg" style="display:none">
    <span id="avatarChar">记</span>
  </div>
  <div class="avatar-tip" id="avatarTip">点击更换头像</div>
  <input type="file" id="avatarFile" accept="image/*" hidden>
</div>

<div class="card">
  <div class="field">
    <span class="field-label">姓名</span>
    <input class="js-field" type="text" id="memberName" maxlength="20" placeholder="请输入姓名">
  </div>
  <div class="field">
    <span class="field-label">手机号</span>
    <input class="js-field" type="tel" id="memberPhone" maxlength="11" placeholder="选填，11 位手机号">
  </div>
  <div class="field">
    <span class="field-label">工种</span>
    <select class="js-field" id="memberJob">
      <option value="">请选择工种</option>
    </select>
  </div>
  <div class="field">
    <span class="field-label">身份证号</span>
    <input class="js-field" type="text" id="idCard" maxlength="20" placeholder="选填">
  </div>
  <div class="field">
    <span class="field-label">银行卡号</span>
    <input class="js-field" type="text" id="bankCard" maxlength="30" placeholder="选填">
  </div>
  <div class="field">
    <span class="field-label">开户行</span>
    <input class="js-field" type="text" id="bankName" maxlength="100" placeholder="如 农业银行朝阳支行">
  </div>
  <div class="field">
    <span class="field-label">支付行号</span>
    <input class="js-field" type="text" id="bankCode" maxlength="30" placeholder="联行号 / 支行号">
  </div>
</div>
<div class="field-hint" id="jobHint">工种决定每天的工资，可在「项目 → 工资管理」里设置各工种的日工资。</div>

<div class="card">
  <div class="doc-title">证件照片</div>
  <div class="doc-hint">按顺序上传：银行卡照片、身份证正面、身份证反面，导出时也是这个顺序。</div>
  <div class="doc-photos">
    <div class="doc-photo">
      <div class="doc-name">银行卡照片</div>
      <div class="doc-box" data-key="bank_card_photo"><img alt="" id="img_bank_card_photo" style="display:none"><span class="doc-add">+</span></div>
      <button type="button" class="doc-del" data-clear="bank_card_photo">×</button>
    </div>
    <div class="doc-photo">
      <div class="doc-name">身份证正面</div>
      <div class="doc-box" data-key="id_card_front"><img alt="" id="img_id_card_front" style="display:none"><span class="doc-add">+</span></div>
      <button type="button" class="doc-del" data-clear="id_card_front">×</button>
    </div>
    <div class="doc-photo">
      <div class="doc-name">身份证反面</div>
      <div class="doc-box" data-key="id_card_back"><img alt="" id="img_id_card_back" style="display:none"><span class="doc-add">+</span></div>
      <button type="button" class="doc-del" data-clear="id_card_back">×</button>
    </div>
  </div>
</div>
<input type="file" id="docFile" accept="image/*" hidden>

<div class="bottom-btn">
  <button class="btn btn-primary btn-block" type="button" id="btnSave">保存</button>
</div>

<div id="deleteWrap" style="display:none;margin:14px 16px 90px">
  <button class="btn btn-danger btn-block" type="button" id="btnDelete">删除该成员</button>
</div>

<script>window.MEMBER_ID = <?php echo $id; ?>;</script>
<?php
page_end(array('js' => array('member_edit.js?v=4')));
