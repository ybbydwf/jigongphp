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
<title>登录 · 记工</title>
<link rel="stylesheet" href="css/base.css?v=1">
<link rel="stylesheet" href="css/pages.css?v=1">
</head>
<body class="auth-page">

<div class="auth-wrap">
  <div class="auth-logo">
    <img src="images/logo.png" alt="记工" onerror="this.style.display='none'">
    <h1>记 工</h1>
    <p>每天记一笔，工钱不再糊涂</p>
  </div>

  <div class="auth-card">
    <div class="field">
      <span class="field-label">账号</span>
      <input class="js-field" type="text" id="account" placeholder="手机号 / 用户名" autocomplete="username">
    </div>
    <div class="field">
      <span class="field-label">密码</span>
      <input class="js-field" type="password" id="password" placeholder="请输入密码" autocomplete="current-password">
    </div>
  </div>

  <button class="btn btn-primary btn-block auth-submit" type="button" id="btnLogin">登录</button>

  <p class="auth-switch">还没有账号？<a href="register.php">立即注册</a></p>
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
