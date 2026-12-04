<?php
// 免登录：工友通过项目专属链接填写资料
require_once __DIR__ . '/inc/layout.php';
page_head(array('title' => '成员报名', 'page' => 'memberJoin'));
?>
<div id="joinForm">
  <div class="card card-pad" style="margin:12px">
    <div style="font-size:15px;font-weight:600" id="joinProject">项目报名</div>
    <div style="margin-top:6px;font-size:13px;color:#8a8a90" id="joinOwner">请填写你的资料，提交后由班组长确认。</div>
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
  <div class="card">
    <div class="doc-title">证件照片</div>
    <div class="doc-hint">选填，按顺序上传：银行卡照片、身份证正面、身份证反面。</div>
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
  <div class="field-hint">姓名必填，其余选填；提交后由班组长确认。</div>

  <div class="bottom-btn">
    <button class="btn btn-primary btn-block" type="button" id="btnSubmit">提交</button>
  </div>
</div>

<div class="empty" id="joinDone" style="display:none">已提交，等待班组长确认</div>
<?php
page_end(array('js' => array('member_join.js?v=1')));
