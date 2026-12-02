<?php
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** 当前登录用户 ID，未登录返回 0 */
function current_uid()
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
}

/** 当前登录用户信息（含缓存） */
function current_user()
{
    static $user = null;
    if ($user !== null) {
        return $user;
    }
    $uid = current_uid();
    if (!$uid) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, username, phone, avatar, created_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $uid));
    $row = $stmt->fetch();
    $user = $row ? $row : null;
    return $user;
}

/** 页面守卫：未登录跳转登录页 */
function require_login()
{
    if (!current_uid()) {
        header('Location: login.php');
        exit;
    }
}

/** 接口守卫：未登录返回 code=2 */
function require_login_api()
{
    if (!current_uid()) {
        json_out(2, '未登录');
    }
}
