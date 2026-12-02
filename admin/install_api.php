<?php
/**
 * 安装接口：环境检测数据 / 数据库连接测试 / 正式安装
 */
require_once __DIR__ . '/../inc/helpers.php';

$root = dirname(__DIR__);
$lockFile = $root . '/install.lock';

if (is_file($lockFile)) {
    json_out(1, '系统已安装。如需重新安装，请先删除根目录下的 install.lock');
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

function install_pdo($in)
{
    $host = trim(isset($in['db_host']) ? $in['db_host'] : '127.0.0.1');
    $port = (int)(isset($in['db_port']) ? $in['db_port'] : 3306);
    $user = trim(isset($in['db_user']) ? $in['db_user'] : '');
    $pass = (string)(isset($in['db_pass']) ? $in['db_pass'] : '');
    if ($host === '' || $port <= 0 || $user === '') {
        throw new Exception('请填写数据库地址、端口和用户名');
    }
    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4';
    return new PDO($dsn, $user, $pass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ));
}

function install_dbname($in)
{
    $db = trim(isset($in['db_name']) ? $in['db_name'] : '');
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db)) {
        throw new Exception('数据库名只能包含字母、数字和下划线');
    }
    return $db;
}

function write_config($file, $data, $siteName)
{
    $tpl = "<?php\n"
        . "/**\n * 全站配置（安装程序生成于 " . date('Y-m-d H:i:s') . "）\n */\n"
        . "define('DB_HOST', " . var_export($data['host'], true) . ");\n"
        . "define('DB_PORT', " . (int)$data['port'] . ");\n"
        . "define('DB_NAME', " . var_export($data['name'], true) . ");\n"
        . "define('DB_USER', " . var_export($data['user'], true) . ");\n"
        . "define('DB_PASS', " . var_export($data['pass'], true) . ");\n\n"
        . "define('SITE_NAME', " . var_export($siteName, true) . ");\n"
        . "define('HOURS_PER_WORKDAY', 10); // 工地按 10 小时算 1 个工\n"
        . "define('UPLOAD_DIR', __DIR__ . '/../uploads');\n\n"
        . "date_default_timezone_set('Asia/Shanghai');\n";
    if (@file_put_contents($file, $tpl) === false) {
        throw new Exception('配置写入失败，请检查 inc 目录写权限');
    }
}

/** 依次尝试的方法：直接写锁文件 */
if ($action === 'testdb') {
    $in = request_input();
    try {
        $pdo = install_pdo($in);
        $db = install_dbname($in);
        $exists = false;
        $stmt = $pdo->query('SHOW DATABASES LIKE ' . $pdo->quote($db));
        if ($stmt && $stmt->fetch()) {
            $exists = true;
        }
        $tables = 0;
        if ($exists) {
            $stmt = $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ' . $pdo->quote($db));
            $tables = (int)$stmt->fetchColumn();
        }
        json_out(0, '连接成功', array('exists' => $exists, 'tables' => $tables));
    } catch (Exception $e) {
        json_out(1, '连接失败：' . $e->getMessage());
    }
}

if ($action === 'install') {
    $in = request_input();
    $siteName = trim(isset($in['site_name']) ? $in['site_name'] : '记工');
    $username = trim(isset($in['username']) ? $in['username'] : '');
    $phone = trim(isset($in['phone']) ? $in['phone'] : '');
    $password = (string)(isset($in['password']) ? $in['password'] : '');
    $confirm = (string)(isset($in['confirm']) ? $in['confirm'] : '');

    if ($siteName === '' || mb_strlen($siteName, 'UTF-8') > 20) {
        json_out(1, '站点名称请填写 1~20 个字');
    }
    if (mb_strlen($username, 'UTF-8') < 2 || mb_strlen($username, 'UTF-8') > 20) {
        json_out(1, '用户名请填写 2~20 个字');
    }
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
        json_out(1, '请填写正确的 11 位手机号');
    }
    if (strlen($password) < 6) {
        json_out(1, '密码至少 6 位');
    }
    if ($password !== $confirm) {
        json_out(1, '两次输入的密码不一致');
    }

    $configFile = $root . '/inc/config.php';
    $incDir = $root . '/inc';
    if (is_file($configFile) ? !is_writable($configFile) : !is_writable($incDir)) {
        json_out(1, 'inc 目录不可写，安装程序无法生成配置文件');
    }
    if (!is_writable($root)) {
        json_out(1, '网站根目录不可写，无法生成 install.lock');
    }

    try {
        $pdo = install_pdo($in);
        $db = install_dbname($in);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $db . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . $db . '`');

        // 已有用户数据时拒绝覆盖
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt && $stmt->fetch()) {
            $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($count > 0) {
                json_out(1, '该数据库已有用户数据，为避免覆盖请换一个数据库名');
            }
        }

        $sql = @file_get_contents($incDir . '/install_schema.sql');
        if ($sql === false) {
            throw new Exception('缺少 inc/install_schema.sql 建表文件');
        }
        $clean = array();
        foreach (preg_split('/\r?\n/', $sql) as $line) {
            $t = trim($line);
            if ($t === '' || strpos($t, '--') === 0) {
                continue;
            }
            $clean[] = $line;
        }
        foreach (preg_split('/;\s*(?:\r?\n|$)/', implode("\n", $clean)) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '') {
                continue;
            }
            $pdo->exec($stmt);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO users (username, phone, password) VALUES (:u, :p, :w)');
        $stmt->execute(array(':u' => $username, ':p' => $phone, ':w' => password_hash($password, PASSWORD_DEFAULT)));
        $uid = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO members (project_id, name, phone, job_type, wage, is_default, user_id, status)
                               VALUES (0, :n, :p, \'\', 0, 1, :uid, 1)');
        $stmt->execute(array(':n' => $username, ':p' => $phone, ':uid' => $uid));
        $pdo->commit();

        foreach (array('uploads', 'uploads/records', 'uploads/members', 'uploads/avatars', 'assets/fonts') as $dir) {
            $path = $root . '/' . $dir;
            if (!is_dir($path)) {
                @mkdir($path, 0755, true);
            }
        }

        write_config($configFile, array(
            'host' => trim($in['db_host']),
            'port' => (int)$in['db_port'],
            'name' => $db,
            'user' => trim($in['db_user']),
            'pass' => (string)$in['db_pass'],
        ), $siteName);

        @file_put_contents($lockFile, 'installed at ' . date('Y-m-d H:i:s') . "\n");
        json_out(0, '安装成功', array('login' => 'login.php', 'username' => $username));
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_out(1, '安装失败：' . $e->getMessage());
    }
}

json_out(1, '未知操作');
