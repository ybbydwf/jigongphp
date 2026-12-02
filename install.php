<?php
/**
 * 安装向导：环境检测 → 数据库 → 管理员账号 → 完成
 */
require_once __DIR__ . '/inc/helpers.php';

$root = __DIR__;
$installed = is_file($root . '/install.lock');

$checks = array();
$checks[] = array('PHP 版本 ≥ 7.2', PHP_VERSION, version_compare(PHP_VERSION, '7.2.0', '>='), true);
$checks[] = array('PDO MySQL 扩展', extension_loaded('pdo_mysql') ? '已安装' : '未安装', extension_loaded('pdo_mysql'), true);
$checks[] = array('mbstring 扩展', extension_loaded('mbstring') ? '已安装' : '未安装', extension_loaded('mbstring'), true);
$checks[] = array('JSON 扩展', extension_loaded('json') ? '已安装' : '未安装', extension_loaded('json'), true);
$checks[] = array('Zlib 扩展（PDF 导出）', extension_loaded('zlib') ? '已安装' : '未安装', extension_loaded('zlib'), true);

$configFile = $root . '/inc/config.php';
$incWritable = is_file($configFile) ? is_writable($configFile) : is_writable($root . '/inc');
$checks[] = array('inc 目录可写', $incWritable ? '可写' : '不可写', $incWritable, true);
$checks[] = array('根目录可写', is_writable($root) ? '可写' : '不可写', is_writable($root), true);

$uploads = $root . '/uploads';
$uploadsWritable = is_dir($uploads) ? is_writable($uploads) : is_writable($root);
$checks[] = array('uploads 目录可写', $uploadsWritable ? '可写' : '不可写', $uploadsWritable, true);

$font = pdf_font_path();
$checks[] = array('PDF 中文字体', $font !== '' ? basename($font) : '未找到（不影响安装）', $font !== '', false);

$pass = true;
foreach ($checks as $c) {
    if ($c[3] && !$c[2]) {
        $pass = false;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<title>安装向导 · 记工</title>
<link rel="stylesheet" href="css/install.css">
</head>
<body>
<div class="install-wrap">
  <header class="install-head">
    <div class="logo">记工</div>
    <h1>安装向导</h1>
    <p>三步完成部署，数据表会自动创建</p>
  </header>

<?php if ($installed): ?>
  <section class="card done-card">
    <div class="done-icon">✓</div>
    <h2>系统已安装</h2>
    <p class="muted">检测到 install.lock，安装向导已锁定。如需重新安装，请先删除网站根目录下的 install.lock 文件。</p>
    <a class="btn primary block" href="login.php">进入登录页</a>
    <p class="foot-tip">为了安全，安装完成后建议删除 install.php</p>
  </section>
<?php else: ?>
  <div class="steps">
    <div class="step-dot active" data-dot="1"><span>1</span><i>环境检测</i></div>
    <div class="step-line"></div>
    <div class="step-dot" data-dot="2"><span>2</span><i>数据库</i></div>
    <div class="step-line"></div>
    <div class="step-dot" data-dot="3"><span>3</span><i>管理员</i></div>
  </div>

  <section class="card step-panel" data-step="1">
    <h2>环境检测</h2>
    <ul class="check-list">
      <?php foreach ($checks as $c): ?>
      <li class="<?php echo $c[2] ? 'ok' : ($c[3] ? 'bad' : 'warn'); ?>">
        <span class="ico"><?php echo $c[2] ? '✓' : ($c[3] ? '✕' : '!'); ?></span>
        <em><?php echo h($c[0]); ?></em>
        <b><?php echo h($c[1]); ?></b>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$pass): ?>
    <p class="hint bad-text">存在未通过的必需项，请先在宝塔面板安装对应 PHP 扩展或设置目录权限后刷新本页。</p>
    <?php endif; ?>
    <button type="button" class="btn primary block" id="btnNext1" <?php echo $pass ? '' : 'disabled'; ?>>下一步</button>
  </section>

  <section class="card step-panel" data-step="2" hidden>
    <h2>数据库配置</h2>
    <p class="hint">数据库不存在时会自动创建。宝塔面板可在「数据库」中查看或新建。</p>
    <label class="field"><span>数据库地址</span>
      <input type="text" class="js-field" id="dbHost" value="127.0.0.1" autocomplete="off">
    </label>
    <label class="field"><span>端口</span>
      <input type="number" class="js-field" id="dbPort" value="3306" min="1" max="65535" inputmode="numeric">
    </label>
    <label class="field"><span>数据库名</span>
      <input type="text" class="js-field" id="dbName" value="jigong" autocomplete="off">
    </label>
    <label class="field"><span>数据库用户名</span>
      <input type="text" class="js-field" id="dbUser" value="root" autocomplete="off">
    </label>
    <label class="field"><span>数据库密码</span>
      <input type="password" class="js-field" id="dbPass" autocomplete="new-password">
    </label>
    <p class="db-status" id="dbStatus"></p>
    <div class="btn-row">
      <button type="button" class="btn ghost" id="btnTest">测试连接</button>
      <button type="button" class="btn primary" id="btnNext2" disabled>下一步</button>
    </div>
  </section>

  <section class="card step-panel" data-step="3" hidden>
    <h2>管理员账号</h2>
    <p class="hint">这个账号用于登录记工，请妥善保管密码。</p>
    <label class="field"><span>站点名称</span>
      <input type="text" class="js-field" id="siteName" value="记工" maxlength="20" autocomplete="off">
    </label>
    <label class="field"><span>用户名</span>
      <input type="text" class="js-field" id="adminUser" maxlength="20" autocomplete="off" placeholder="2~20 个字">
    </label>
    <label class="field"><span>手机号</span>
      <input type="tel" class="js-field" id="adminPhone" maxlength="11" inputmode="numeric" autocomplete="off" placeholder="11 位手机号">
    </label>
    <label class="field"><span>密码</span>
      <input type="password" class="js-field" id="adminPass" autocomplete="new-password" placeholder="至少 6 位">
    </label>
    <label class="field"><span>确认密码</span>
      <input type="password" class="js-field" id="adminConfirm" autocomplete="new-password" placeholder="再输入一次">
    </label>
    <button type="button" class="btn primary block" id="btnInstall">开始安装</button>
    <button type="button" class="btn text block" id="btnBack2">返回上一步</button>
  </section>

  <section class="card done-card" id="donePanel" hidden>
    <div class="done-icon">✓</div>
    <h2>安装成功</h2>
    <p class="muted">管理员账号：<b id="doneUser"></b></p>
    <a class="btn primary block" href="login.php">进入登录页</a>
    <p class="foot-tip">请删除或重命名 install.php，避免他人重复安装</p>
  </section>
<?php endif; ?>

  <footer class="install-foot">
    <p>记工 H5 · 安装完成后建议删除 install.php</p>
  </footer>
</div>
<div class="toast" id="toast"></div>
<script src="js/install.js"></script>
</body>
</html>
