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

/* 我发出的邀请（type=invite 共享 / sub 代班） */
if ($action === 'list') {
    $type = isset($_GET['type']) ? $_GET['type'] : 'invite';
    if (!in_array($type, array('invite', 'sub'), true)) { $type = 'invite'; }
    $stmt = $pdo->prepare('SELECT s.*, p.name AS project_name, u.username AS joiner_name, u.phone AS joiner_phone
                           FROM shares s
                           LEFT JOIN projects p ON p.id = s.project_id
                           LEFT JOIN users u ON u.id = s.joiner_uid
                           WHERE s.user_id = :uid AND s.type = :t
                           ORDER BY s.id DESC');
    $stmt->execute(array(':uid' => $uid, ':t' => $type));
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'project_id' => (int)$r['project_id'],
            'project_name' => $r['project_name'],
            'code' => $r['code'], 'status' => $r['status'],
            'joiner_name' => (string)$r['joiner_name'],
            'joined_at' => $r['joined_at'],
            'created_at' => $r['created_at'],
        );
    }, $stmt->fetchAll()));
}

/* 我已加入的共享项目 */
if ($action === 'joined') {
    $stmt = $pdo->prepare("SELECT p.id, p.name, p.leader, a.role, a.created_at,
                                  u.username AS owner_name
                           FROM project_access a
                           JOIN projects p ON p.id = a.project_id
                           LEFT JOIN users u ON u.id = a.owner_uid
                           WHERE a.user_id = :uid AND a.status = 'active'
                           ORDER BY a.id DESC");
    $stmt->execute(array(':uid' => $uid));
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'name' => $r['name'], 'leader' => $r['leader'],
            'role' => $r['role'], 'owner_name' => (string)$r['owner_name'],
            'joined_at' => $r['created_at'],
        );
    }, $stmt->fetchAll()));
}

/* 生成邀请码：type=invite 共享 / sub 代班 */
if ($action === 'invite') {
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $type = isset($input['type']) ? $input['type'] : 'invite';
    if (!in_array($type, array('invite', 'sub'), true)) { $type = 'invite'; }
    $stmt = $pdo->prepare('SELECT id FROM projects WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $projectId, ':uid' => $uid));
    if (!$stmt->fetch()) { json_out(1, '请选择自己的项目'); }

    $code = '';
    for ($i = 0; $i < 5; $i++) {
        $try = strtoupper(substr(md5(uniqid('share', true)), 0, 6));
        $stmt = $pdo->prepare('SELECT id FROM shares WHERE code = :c AND status = \'pending\' LIMIT 1');
        $stmt->execute(array(':c' => $try));
        if (!$stmt->fetch()) { $code = $try; break; }
    }
    if ($code === '') { json_out(1, '生成失败，请重试'); }

    $stmt = $pdo->prepare('INSERT INTO shares (user_id, project_id, type, code, status) VALUES (:uid, :pid, :t, :code, \'pending\')');
    $stmt->execute(array(':uid' => $uid, ':pid' => $projectId, ':t' => $type, ':code' => $code));
    json_out(0, '邀请码已生成', array('code' => $code, 'type' => $type));
}

/* 接受邀请（共享 / 代班共用） */
function accept_invite($pdo, $uid, $code, $type)
{
    $code = strtoupper(trim((string)$code));
    if ($code === '') { json_out(1, '请输入邀请码'); }
    $stmt = $pdo->prepare('SELECT s.*, p.name AS project_name, u.username AS owner_name
                           FROM shares s
                           LEFT JOIN projects p ON p.id = s.project_id
                           LEFT JOIN users u ON u.id = s.user_id
                           WHERE s.code = :c AND s.type = :t LIMIT 1');
    $stmt->execute(array(':c' => $code, ':t' => $type));
    $row = $stmt->fetch();
    if (!$row) { json_out(1, $type === 'sub' ? '代班邀请码不存在' : '邀请码不存在'); }
    if ((int)$row['user_id'] === (int)$uid) { json_out(1, '不能加入自己发起的邀请'); }
    if ($row['status'] !== 'pending') { json_out(1, '该邀请码已被使用'); }

    $stmt = $pdo->prepare('SELECT id FROM project_access WHERE user_id = :uid AND project_id = :pid LIMIT 1');
    $stmt->execute(array(':uid' => $uid, ':pid' => (int)$row['project_id']));
    $exist = $stmt->fetch();
    if ($exist) {
        // 已加入过：补一次邀请状态，避免邀请码一直停用
        $stmt = $pdo->prepare('UPDATE shares SET status = \'active\', joiner_uid = :ju, joined_at = NOW() WHERE id = :id');
        $stmt->execute(array(':ju' => $uid, ':id' => (int)$row['id']));
        json_out(1, '你已经加入过该项目');
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO project_access (project_id, owner_uid, user_id, role, status) VALUES (:pid, :ou, :uid, :role, \'active\')');
        $stmt->execute(array(
            ':pid' => (int)$row['project_id'], ':ou' => (int)$row['user_id'],
            ':uid' => $uid, ':role' => ($type === 'sub' ? 'sub' : 'share'),
        ));
        $stmt = $pdo->prepare('UPDATE shares SET status = \'active\', joiner_uid = :ju, joined_at = NOW() WHERE id = :id');
        $stmt->execute(array(':ju' => $uid, ':id' => (int)$row['id']));
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        json_out(1, '加入失败：' . $e->getMessage());
    }

    $word = $type === 'sub' ? '已接受代班：' : '已加入项目：';
    json_out(0, $word . $row['project_name'], array(
        'project_id' => (int)$row['project_id'],
        'project_name' => $row['project_name'],
        'owner_name' => (string)$row['owner_name'],
        'role' => $type === 'sub' ? 'sub' : 'share',
    ));
}

if ($action === 'join') {
    accept_invite($pdo, $uid, isset($input['code']) ? $input['code'] : '', 'invite');
}

if ($action === 'accept_sub') {
    accept_invite($pdo, $uid, isset($input['code']) ? $input['code'] : '', 'sub');
}

/* 退出共享项目（成员自己退出） */
if ($action === 'leave') {
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $stmt = $pdo->prepare('DELETE FROM project_access WHERE user_id = :uid AND project_id = :pid');
    $stmt->execute(array(':uid' => $uid, ':pid' => $projectId));
    json_out(0, '已退出该共享项目');
}

/* 项目拥有者移除共享成员 */
if ($action === 'remove') {
    $id = isset($input['id']) ? (int)$input['id'] : 0;
    $stmt = $pdo->prepare('DELETE a FROM project_access a JOIN projects p ON p.id = a.project_id
                           WHERE a.id = :id AND p.user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '已移除');
}

json_out(1, '未知操作');
