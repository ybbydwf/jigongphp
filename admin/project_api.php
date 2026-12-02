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
    $stmt = $pdo->prepare('SELECT p.*,
        (SELECT COALESCE(SUM(r.total_amount),0) FROM work_records r WHERE r.project_id = p.id AND r.user_id = :uid) AS earn,
        (SELECT COALESCE(SUM(amount),0) FROM payments WHERE project_id = p.id AND user_id = :uid2) AS paid
        FROM projects p WHERE p.user_id = :uid3 AND p.status = :st ORDER BY p.sort_order ASC, p.id ASC');
    $stmt->execute(array(':uid' => $uid, ':uid2' => $uid, ':uid3' => $uid, ':st' => $status));
    $rows = $stmt->fetchAll();
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'name' => $r['name'], 'leader' => $r['leader'],
            'unpaid' => (float)$r['earn'] - (float)$r['paid'],
        );
    }, $rows));
}

if ($action === 'get') {
    $p = own_project($uid, $id);
    if (!$p) { json_out(1, '项目不存在'); }
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(total_amount), 0) FROM work_records WHERE project_id = :pid AND user_id = :uid');
    $stmt->execute(array(':pid' => $id, ':uid' => $uid));
    $earn = (float)$stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE project_id = :pid AND user_id = :uid');
    $stmt->execute(array(':pid' => $id, ':uid' => $uid));
    $paid = (float)$stmt->fetchColumn();
    json_out(0, 'ok', array(
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'leader' => $p['leader'],
        'remind' => (int)$p['remind'],
        'hidden' => (int)$p['hidden'],
        'status' => (int)$p['status'],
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
