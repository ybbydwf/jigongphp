<?php
/**
 * 共享 / 代班接口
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
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'list') {
    $type = isset($_GET['type']) ? $_GET['type'] : 'invite';
    $stmt = $pdo->prepare('SELECT s.*, p.name AS project_name
                           FROM shares s LEFT JOIN projects p ON p.id = s.project_id
                           WHERE s.user_id = :uid AND s.type = :t ORDER BY s.id DESC');
    $stmt->execute(array(':uid' => $uid, ':t' => $type));
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'project_name' => $r['project_name'],
            'code' => $r['code'], 'status' => $r['status'], 'created_at' => $r['created_at'],
            'target_phone' => $r['target_phone'],
        );
    }, $stmt->fetchAll()));
}

if ($action === 'invite') {
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $stmt = $pdo->prepare('SELECT id FROM projects WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $projectId, ':uid' => $uid));
    if (!$stmt->fetch()) { json_out(1, '请选择项目'); }

    $code = strtoupper(substr(md5(uniqid('share', true)), 0, 6));
    $stmt = $pdo->prepare('INSERT INTO shares (user_id, project_id, type, code, status) VALUES (:uid, :pid, \'invite\', :code, \'pending\')');
    $stmt->execute(array(':uid' => $uid, ':pid' => $projectId, ':code' => $code));
    json_out(0, '邀请码已生成', array('code' => $code));
}

if ($action === 'join') {
    $code = isset($input['code']) ? strtoupper(trim($input['code'])) : '';
    if ($code === '') { json_out(1, '请输入邀请码'); }
    $stmt = $pdo->prepare('SELECT s.*, p.name AS project_name FROM shares s LEFT JOIN projects p ON p.id = s.project_id WHERE s.code = :c LIMIT 1');
    $stmt->execute(array(':c' => $code));
    $row = $stmt->fetch();
    if (!$row) { json_out(1, '邀请码不存在'); }
    if ((int)$row['user_id'] === $uid) { json_out(1, '不能加入自己创建的共享'); }
    json_out(0, '已加入项目：' . $row['project_name']);
}

if ($action === 'substitute') {
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $memberId = isset($input['member_id']) ? (int)$input['member_id'] : 0;
    $stmt = $pdo->prepare('SELECT name FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
    $stmt->execute(array(':id' => $memberId, ':uid' => $uid));
    $name = $stmt->fetchColumn();
    if (!$name) { json_out(1, '请选择成员'); }
    $stmt = $pdo->prepare('INSERT INTO shares (user_id, project_id, type, code, status) VALUES (:uid, :pid, \'sub\', :name, \'active\')');
    $stmt->execute(array(':uid' => $uid, ':pid' => $projectId, ':name' => $name));
    json_out(0, '已设置为代班');
}

json_out(1, '未知操作');
