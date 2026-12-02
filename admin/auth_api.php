<?php
/**
 * 认证接口：登录 / 注册 / 退出
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/schema.php';

$input  = request_input();
$action = isset($_GET['action']) ? $_GET['action'] : (isset($input['action']) ? $input['action'] : '');

if ($action === 'logout') {
    session_destroy();
    json_out(0, '已退出');
}

if ($action === 'me') {
    require_login_api();
    $user = current_user();
    json_out(0, 'ok', array(
        'username' => $user ? $user['username'] : '',
        'phone'    => $user ? $user['phone'] : '',
        'avatar'   => ($user && isset($user['avatar'])) ? $user['avatar'] : '',
    ));
}

if ($action === 'login') {
    $account  = isset($input['account']) ? trim($input['account']) : '';
    $password = isset($input['password']) ? (string)$input['password'] : '';
    if ($account === '' || $password === '') {
        json_out(1, '请输入账号和密码');
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE phone = :p1 OR username = :p2 LIMIT 1');
    $stmt->execute(array(':p1' => $account, ':p2' => $account));
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        json_out(1, '账号或密码错误');
    }
    ensure_schema();
    ensure_default_member((int)$user['id'], $user['username'], $user['phone']);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['username'];
    json_out(0, '登录成功', array(
        'username' => $user['username'],
        'phone'    => $user['phone'],
    ));
}

if ($action === 'register') {
    $username = isset($input['username']) ? trim($input['username']) : '';
    $phone    = isset($input['phone']) ? trim($input['phone']) : '';
    $password = isset($input['password']) ? (string)$input['password'] : '';
    $captcha  = isset($input['captcha']) ? strtoupper(trim($input['captcha'])) : '';

    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
        json_out(1, '请输入正确的 11 位手机号');
    }
    if ($username === '' || mb_strlen($username) > 20) {
        json_out(1, '请输入用户名（20 字以内）');
    }
    if (strlen($password) < 6) {
        json_out(1, '密码至少 6 位');
    }
    $expect = isset($_SESSION['captcha']) ? $_SESSION['captcha'] : '';
    if ($captcha === '' || strtoupper($expect) !== $captcha) {
        json_out(1, '验证码错误');
    }

    $stmt = db()->prepare('SELECT id FROM users WHERE phone = :p LIMIT 1');
    $stmt->execute(array(':p' => $phone));
    if ($stmt->fetch()) {
        json_out(1, '该手机号已注册');
    }

    $stmt = db()->prepare('INSERT INTO users (username, phone, password) VALUES (:u, :p, :pw)');
    $stmt->execute(array(':u' => $username, ':p' => $phone, ':pw' => password_hash($password, PASSWORD_BCRYPT)));
    $uid = (int)db()->lastInsertId();

    ensure_schema();
    ensure_default_member($uid, $username, $phone);

    $_SESSION['user_id'] = $uid;
    $_SESSION['user_name'] = $username;
    unset($_SESSION['captcha']);
    json_out(0, '注册成功');
}

json_out(1, '未知操作');
