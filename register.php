<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/schema.php';

if (current_uid()) {
    header('Location: index.php');
    exit;
}
try { ensure_schema(); } catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<meta name="theme-color" content="#ffffff">
<title>注册 · 记工</title>
<link rel="stylesheet" href="css/base.css?v=1">
<link rel="stylesheet" href="css/pages.css?v=1">
</head>
<body class="auth-page">

<div class="auth-wrap">
  <div class="auth-logo">
    <h1>注册账号</h1>
    <p>用手机号注册，数据只属于你自己</p>
  </div>

  <div class="auth-card">
    <div class="field">
      <span class="field-label">用户名</span>
      <input class="js-field" type="text" id="username" maxlength="20" placeholder="请输入用户名">
    </div>
    <div class="field">
      <span class="field-label">手机号</span>
      <input class="js-field" type="tel" id="phone" maxlength="11" placeholder="请输入 11 位手机号">
    </div>
    <div class="field">
      <span class="field-label">密码</span>
      <input class="js-field" type="password" id="password" maxlength="32" placeholder="至少 6 位">
    </div>
    <div class="field">
      <span class="field-label">验证码</span>
      <input class="js-field" type="text" id="captcha" maxlength="4" placeholder="输入右侧验证码" style="text-transform:uppercase">
      <img class="captcha-img" id="captchaImg" src="admin/captcha.php" alt="验证码" title="点击刷新">
    </div>
  </div>

  <button class="btn btn-primary btn-block auth-submit" type="button" id="btnRegister">注册并登录</button>

  <p class="auth-switch">已有账号？<a href="login.php">去登录</a></p>
</div>

<div class="mask" id="confirmMask">
  <div class="dialog">
    <div class="dialog-title" id="confirmTitle">提示</div>
    <div class="dialog-text" id="confirmText"></div>
    <div class="dialog-actions">
      <button class="dlg-btn" type="button" id="confirmCancel">取消</button>
      <button class="dlg-btn primary" type="button" id="confirmOk">确定</button>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>

<script src="js/common.js?v=1"></script>
<script src="js/auth.js?v=1"></script>
</body>
</html>
