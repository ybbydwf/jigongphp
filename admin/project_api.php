<?php
/**
 * 项目接口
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
$id = isset($input['id']) ? (int)$input['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

function own_project($uid, $id)
{
    $stmt = db()->prepare('SELECT * FROM projects WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    return $stmt->fetch();
}

if ($action === 'list') {
    $status = isset($_GET['status']) ? (int)$_GET['status'] : 1;
    $stmt = $pdo->prepare('SELECT p.*, 1 AS is_owner,
        (SELECT COALESCE(SUM(r.total_amount),0) FROM work_records r WHERE r.project_id = p.id AND r.user_id = p.user_id AND r.status = 1) AS earn,
        (SELECT COALESCE(SUM(amount),0) FROM payments WHERE project_id = p.id AND user_id = p.user_id) AS paid
        FROM projects p WHERE p.user_id = :uid3 AND p.status = :st ORDER BY p.sort_order ASC, p.id ASC');
    $stmt->execute(array(':uid3' => $uid, ':st' => $status));
    $rows = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT p.*, 0 AS is_owner, a.role AS share_role, u.username AS owner_name,
        (SELECT COALESCE(SUM(r.total_amount),0) FROM work_records r WHERE r.project_id = p.id AND r.user_id = p.user_id AND r.status = 1) AS earn,
        (SELECT COALESCE(SUM(amount),0) FROM payments WHERE project_id = p.id AND user_id = p.user_id) AS paid
        FROM project_access a
        JOIN projects p ON p.id = a.project_id
        LEFT JOIN users u ON u.id = a.owner_uid
        WHERE a.user_id = :uid4 AND a.status = \'active\' AND p.status = :st2
        ORDER BY p.sort_order ASC, p.id ASC');
    $stmt->execute(array(':uid4' => $uid, ':st2' => $status));
    $sharedRows = $stmt->fetchAll();
    $ids = array();
    foreach ($rows as $r) { $ids[(int)$r['id']] = true; }
    foreach ($sharedRows as $r) {
        if (!isset($ids[(int)$r['id']])) { $rows[] = $r; }
    }

    json_out(0, 'ok', array_map(function ($r) {
        $isOwner = (int)$r['is_owner'] === 1;
        return array(
            'id' => (int)$r['id'], 'name' => $r['name'], 'leader' => $r['leader'],
            'unpaid' => (float)$r['earn'] - (float)$r['paid'],
            'owner' => $isOwner ? 1 : 0,
            'role' => $isOwner ? 'owner' : $r['share_role'],
            'ownerName' => $isOwner ? '' : (string)$r['owner_name'],
        );
    }, $rows));
}

if ($action === 'get') {
    $ctx = project_ctx($uid, $id);
    if (!$ctx) { json_out(1, '项目不存在'); }
    $ownerUid = $ctx['owner_uid'];
    $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $id));
    $p = $stmt->fetch();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(total_amount), 0) FROM work_records WHERE project_id = :pid AND user_id = :uid AND status = 1');
    $stmt->execute(array(':pid' => $id, ':uid' => $ownerUid));
    $earn = (float)$stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE project_id = :pid AND user_id = :uid');
    $stmt->execute(array(':pid' => $id, ':uid' => $ownerUid));
    $paid = (float)$stmt->fetchColumn();
    json_out(0, 'ok', array(
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'leader' => $p['leader'],
        'remind' => (int)$p['remind'],
        'hidden' => (int)$p['hidden'],
        'status' => (int)$p['status'],
        'role' => $ctx['role'],
        'earn' => $earn,
        'paid' => $paid,
        'unpaid' => $earn - $paid,
    ));
}

if ($action === 'add') {
    $name = isset($input['name']) ? trim($input['name']) : '';
    if ($name === '') { json_out(1, '请输入项目名称'); }
    $user = current_user();
    $leader = isset($input['leader']) && trim($input['leader']) !== '' ? trim($input['leader']) : ($user ? $user['username'] : '');
    $stmt = $pdo->prepare('INSERT INTO projects (user_id, name, leader, wage, status, remind, hidden, sort_order) VALUES (:uid, :n, :l, 0, 1, 1, 0, 0)');
    $stmt->execute(array(':uid' => $uid, ':n' => mb_substr($name, 0, 50), ':l' => $leader));
    json_out(0, '已创建', array('id' => (int)$pdo->lastInsertId(), 'name' => $name));
}

if ($action === 'update') {
    $p = own_project($uid, $id);
    if (!$p) { json_out(1, '项目不存在'); }
    $name = isset($input['name']) ? trim($input['name']) : $p['name'];
    $leader = array_key_exists('leader', $input) ? trim($input['leader']) : $p['leader'];
    if ($name === '') { json_out(1, '请输入项目名称'); }
    $stmt = $pdo->prepare('UPDATE projects SET name = :n, leader = :l WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':n' => mb_substr($name, 0, 50), ':l' => mb_substr($leader, 0, 50), ':id' => $id, ':uid' => $uid));
    json_out(0, '已保存');
}

if ($action === 'transfer') {
    $p = own_project($uid, $id);
    if (!$p) { json_out(1, '项目不存在'); }
    $leader = isset($input['leader']) ? trim($input['leader']) : '';
    if ($leader === '') { json_out(1, '请输入新班组长'); }
    $stmt = $pdo->prepare('UPDATE projects SET leader = :l WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':l' => mb_substr($leader, 0, 50), ':id' => $id, ':uid' => $uid));
    json_out(0, '已转让');
}

if ($action === 'setting') {
    $p = own_project($uid, $id);
    if (!$p) { json_out(1, '项目不存在'); }
    $remind = isset($input['remind']) ? ((int)$input['remind'] ? 1 : 0) : (int)$p['remind'];
    $hidden = isset($input['hidden']) ? ((int)$input['hidden'] ? 1 : 0) : (int)$p['hidden'];
    $stmt = $pdo->prepare('UPDATE projects SET remind = :r, hidden = :h WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':r' => $remind, ':h' => $hidden, ':id' => $id, ':uid' => $uid));
    json_out(0, '已保存');
}

if ($action === 'finish') {
    $p = own_project($uid, $id);
    if (!$p) { json_out(1, '项目不存在'); }
    $stmt = $pdo->prepare('UPDATE projects SET status = 2 WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '项目已设为完工');
}

if ($action === 'restore') {
    $p = own_project($uid, $id);
    if (!$p) { json_out(1, '项目不存在'); }
    $stmt = $pdo->prepare('UPDATE projects SET status = 1 WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '已恢复在建');
}

if ($action === 'delete') {
    $p = own_project($uid, $id);
    if (!$p) { json_out(1, '项目不存在'); }
    $stmt = $pdo->prepare('DELETE FROM projects WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '项目已删除');
}

if ($action === 'sort') {
    $ids = isset($input['ids']) && is_array($input['ids']) ? array_map('intval', $input['ids']) : array();
    foreach ($ids as $i => $pid) {
        $stmt = $pdo->prepare('UPDATE projects SET sort_order = :s WHERE id = :id AND user_id = :uid');
        $stmt->execute(array(':s' => $i + 1, ':id' => $pid, ':uid' => $uid));
    }
    json_out(0, '排序已保存');
}

json_out(1, '未知操作');
