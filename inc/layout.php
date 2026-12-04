<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

/**
 * 输出页面头部
 * $opt: title 页面标题 | back 返回地址 | css 额外样式 | body 额外 class | nav 是否显示底部导航 | navActive home/message/mine
 */
function page_head($opt = array())
{
    $title = isset($opt['title']) ? $opt['title'] : SITE_NAME;
    $back  = isset($opt['back']) ? $opt['back'] : '';
    $backAuto = false;
    if ($back === 'auto') {
        $backAuto = true;
        $back = isset($opt['backUrl']) ? $opt['backUrl'] : 'index.php';
    }
    $body  = isset($opt['body']) ? $opt['body'] : '';
    $css   = isset($opt['css']) ? $opt['css'] : array();
    $nav   = !empty($opt['nav']);
    $active = isset($opt['navActive']) ? $opt['navActive'] : '';

    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<meta name="theme-color" content="#ffffff">
<meta name="format-detection" content="telephone=no">
<title><?php echo h($title); ?></title>
<link rel="stylesheet" href="css/base.css?v=1">
<link rel="stylesheet" href="css/pages.css?v=16">
<?php foreach ($css as $c): ?>
<link rel="stylesheet" href="css/<?php echo h($c); ?>">
<?php endforeach; ?>
</head>
<body class="<?php echo h($body); ?>" data-page="<?php echo h(isset($opt['page']) ? $opt['page'] : ''); ?>">

<header class="navbar<?php echo $back ? ' has-back' : ''; ?>">
  <?php if ($back): ?>
  <a class="nav-back" href="<?php echo h($back); ?>"<?php echo $backAuto ? ' onclick="return goBack(this.getAttribute(\'href\'))"' : ''; ?> aria-label="返回">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 4.5L7.5 12 15 19.5"/></svg>
  </a>
  <?php endif; ?>
  <h1 class="nav-title"><?php echo h($title); ?></h1>
  <?php if (!empty($opt['right'])): ?>
  <div class="nav-right"><?php echo $opt['right']; ?></div>
  <?php endif; ?>
</header>
<?php if (!empty($opt['subnav'])): ?><?php echo $opt['subnav']; ?><?php endif; ?>
<main class="page<?php echo !empty($opt['nav']) ? ' with-nav' : ''; ?>">
<?php
}

/** 底部导航 + 公共弹窗 + 脚本 */
function page_end($opt = array())
{
    $nav = !empty($opt['nav']);
    $active = isset($opt['navActive']) ? $opt['navActive'] : '';
    $js = isset($opt['js']) ? $opt['js'] : array();
    ?>
</main>

<?php if ($nav): ?>
<nav class="tabbar">
  <a class="tabbar-item<?php echo $active === 'home' ? ' active' : ''; ?>" href="index.php">
    <span class="tb-ico"><?php echo tab_icon('home'); ?></span><span>首页</span>
  </a>
  <a class="tabbar-item<?php echo $active === 'message' ? ' active' : ''; ?>" href="message.php">
    <span class="tb-ico"><?php echo tab_icon('msg'); ?></span><span>消息</span>
  </a>
  <a class="tabbar-item<?php echo $active === 'mine' ? ' active' : ''; ?>" href="mine.php">
    <span class="tb-ico"><?php echo tab_icon('mine'); ?></span><span>我的</span>
  </a>
</nav>
<?php endif; ?>

<!-- 自定义确认弹窗 -->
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

<!-- 轻提示 -->
<div class="toast" id="toast"></div>

<script src="js/common.js?v=2"></script>
<?php foreach ($js as $j): ?>
<script src="js/<?php echo h($j); ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

function tab_icon($name)
{
    if ($name === 'home') {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>';
    }
    if ($name === 'msg') {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-8 8H7l-4 3v-6a8 8 0 1 1 18-5z"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>';
}
