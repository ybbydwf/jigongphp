<?php
/**
 * 个人资料接口
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/schema.php';

require_login_api();
ensure_schema();

$uid = current_uid();
$pdo = db();
$input = request_input();
$action = isset($_GET['action']) ? $_GET['action'] : (isset($input['action']) ? $input['action'] : '');

if ($action === 'update') {
    $username = isset($input['username']) ? trim($input['username']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    if ($username === '') { json_out(1, '请输入用户名'); }
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) { json_out(1, '请输入正确的 11 位手机号'); }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE phone = :p AND id <> :id LIMIT 1');
    $stmt->execute(array(':p' => $phone, ':id' => $uid));
    if ($stmt->fetch()) { json_out(1, '该手机号已被使用'); }

    $stmt = $pdo->prepare('UPDATE users SET username = :u, phone = :p WHERE id = :id');
    $stmt->execute(array(':u' => mb_substr($username, 0, 20), ':p' => $phone, ':id' => $uid));
    $_SESSION['user_name'] = $username;
    json_out(0, '已保存');
}

if ($action === 'upload_avatar') {
    $path = save_upload('avatar', 'avatars');
    if (!$path) { json_out(1, '头像上传失败'); }
    $stmt = $pdo->prepare('SELECT avatar FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $uid));
    $old = (string)$stmt->fetchColumn();
    $stmt = $pdo->prepare('UPDATE users SET avatar = :a WHERE id = :id');
    $stmt->execute(array(':a' => $path, ':id' => $uid));
    if ($old !== '' && $old !== $path) { delete_upload_file($old); }
    json_out(0, '头像已更新', array('avatar' => $path));
}

if ($action === 'password') {
    $old = isset($input['old']) ? (string)$input['old'] : '';
    $new = isset($input['new']) ? (string)$input['new'] : '';
    if (strlen($new) < 6) { json_out(1, '新密码至少 6 位'); }
    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $uid));
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($old, $hash)) { json_out(1, '原密码不正确'); }
    $stmt = $pdo->prepare('UPDATE users SET password = :p WHERE id = :id');
    $stmt->execute(array(':p' => password_hash($new, PASSWORD_BCRYPT), ':id' => $uid));
    json_out(0, '密码已修改');
}

json_out(1, '未知操作');
