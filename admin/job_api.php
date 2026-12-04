<?php
/**
 * 工种（工资管理）接口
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

if ($action === 'list') {
    $projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    $dataUid = $uid;
    if ($projectId > 0) {
        $ctx = project_ctx($uid, $projectId);
        if (!$ctx) { json_out(1, '无权访问该项目'); }
        $dataUid = $ctx['owner_uid'];
    }
    $stmt = $pdo->prepare('SELECT id, name, daily_wage, hours_per_unit FROM job_types WHERE user_id = :uid ORDER BY id ASC');
    $stmt->execute(array(':uid' => $dataUid));
    json_out(0, 'ok', array_map(function ($j) {
        return array('id' => (int)$j['id'], 'name' => $j['name'], 'wage' => (float)$j['daily_wage'],
            'hours' => (float)$j['hours_per_unit']);
    }, $stmt->fetchAll()));
}

if ($action === 'get') {
    $stmt = $pdo->prepare('SELECT id, name, daily_wage, hours_per_unit FROM job_types WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $j = $stmt->fetch();
    if (!$j) { json_out(1, '工种不存在'); }
    json_out(0, 'ok', array('id' => (int)$j['id'], 'name' => $j['name'], 'wage' => (float)$j['daily_wage'],
        'hours' => (float)$j['hours_per_unit']));
}

if ($action === 'add') {
    $name = isset($input['name']) ? trim($input['name']) : '';
    $wage = isset($input['wage']) ? (float)$input['wage'] : 0;
    $hours = isset($input['hours']) ? (float)$input['hours'] : HOURS_PER_WORKDAY;
    if ($name === '') { json_out(1, '请输入工种名称'); }
    if ($wage < 0) { json_out(1, '工资不能为负数'); }
    if ($hours <= 0 || $hours > 24) { json_out(1, '计工时长需在 1~24 小时之间'); }
    $stmt = $pdo->prepare('SELECT id FROM job_types WHERE user_id = :uid AND name = :n LIMIT 1');
    $stmt->execute(array(':uid' => $uid, ':n' => $name));
    if ($stmt->fetch()) { json_out(1, '该工种已存在'); }
    $stmt = $pdo->prepare('INSERT INTO job_types (user_id, project_id, name, daily_wage, hours_per_unit, overtime_rate) VALUES (:uid, 0, :n, :w, :h, 0)');
    $stmt->execute(array(':uid' => $uid, ':n' => mb_substr($name, 0, 20), ':w' => $wage, ':h' => $hours));
    json_out(0, '已添加', array('id' => (int)$pdo->lastInsertId()));
}

if ($action === 'update') {
    $stmt = $pdo->prepare('SELECT * FROM job_types WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $j = $stmt->fetch();
    if (!$j) { json_out(1, '工种不存在'); }
    $name = array_key_exists('name', $input) ? trim($input['name']) : $j['name'];
    $wage = array_key_exists('wage', $input) ? (float)$input['wage'] : (float)$j['daily_wage'];
    $hours = array_key_exists('hours', $input) ? (float)$input['hours'] : (float)$j['hours_per_unit'];
    if ($name === '') { json_out(1, '请输入工种名称'); }
    if ($hours <= 0 || $hours > 24) { json_out(1, '计工时长需在 1~24 小时之间'); }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE job_types SET name = :n, daily_wage = :w, hours_per_unit = :h WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':n' => mb_substr($name, 0, 20), ':w' => $wage, ':h' => $hours, ':id' => $id, ':uid' => $uid));
    if ($name !== $j['name']) {
        $stmt = $pdo->prepare('UPDATE members SET job_type = :n WHERE user_id = :uid AND job_type = :old');
        $stmt->execute(array(':n' => $name, ':uid' => $uid, ':old' => $j['name']));
    }
    $pdo->commit();
    json_out(0, '已保存');
}

if ($action === 'delete') {
    $stmt = $pdo->prepare('SELECT * FROM job_types WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $j = $stmt->fetch();
    if (!$j) { json_out(1, '工种不存在'); }
    $stmt = $pdo->prepare('DELETE FROM job_types WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $stmt = $pdo->prepare('UPDATE members SET job_type = \'\' WHERE user_id = :uid AND job_type = :n');
    $stmt->execute(array(':uid' => $uid, ':n' => $j['name']));
    json_out(0, '已删除');
}

json_out(1, '未知操作');
