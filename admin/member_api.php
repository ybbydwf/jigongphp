<?php
/**
 * 成员接口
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

/** 成员证件照片字段白名单 */
function member_photo_field($key)
{
    $map = array(
        'bank_card_photo' => 'bank_card_photo',
        'id_card_front' => 'id_card_front',
        'id_card_back' => 'id_card_back',
    );
    return isset($map[$key]) ? $map[$key] : '';
}

if ($action === 'list') {
    $projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    $dataUid = $uid;
    if ($projectId > 0) {
        $ctx = project_ctx($uid, $projectId);
        if (!$ctx) { json_out(1, '无权访问该项目'); }
        $dataUid = $ctx['owner_uid'];
    }
    $stmt = $pdo->prepare('SELECT m.id, m.name, m.phone, m.job_type, m.avatar, m.is_default,
                           COALESCE(j.daily_wage, 0) AS wage, COALESCE(j.hours_per_unit, 0) AS hours
                           FROM members m
                           LEFT JOIN job_types j ON j.user_id = m.user_id AND j.name = m.job_type
                           WHERE m.user_id = :uid AND m.status = 1
                           ORDER BY m.is_default DESC, m.id ASC');
    $stmt->execute(array(':uid' => $dataUid));
    json_out(0, 'ok', array_map(function ($m) {
        return array(
            'id' => (int)$m['id'], 'name' => $m['name'], 'phone' => $m['phone'],
            'jobType' => (string)$m['job_type'], 'wage' => (float)$m['wage'],
            'hours' => (float)$m['hours'],
            'avatar' => $m['avatar'], 'isDefault' => (int)$m['is_default'] === 1,
        );
    }, $stmt->fetchAll()));
}

if ($action === 'get') {
    $stmt = $pdo->prepare('SELECT * FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $m = $stmt->fetch();
    if (!$m) { json_out(1, '成员不存在'); }
    json_out(0, 'ok', array(
        'id' => (int)$m['id'], 'name' => $m['name'], 'phone' => $m['phone'],
        'jobType' => (string)$m['job_type'], 'avatar' => $m['avatar'],
        'idCard' => (string)$m['id_card'],
        'bankCard' => (string)$m['bank_card'], 'bankName' => (string)$m['bank_name'],
        'bankCode' => (string)$m['bank_code'], 'bankCardPhoto' => (string)$m['bank_card_photo'],
        'idCardFront' => (string)$m['id_card_front'], 'idCardBack' => (string)$m['id_card_back'],
        'isDefault' => (int)$m['is_default'] === 1,
    ));
}

/* 图片字段只允许本站上传目录下的文件 */
function clean_image_path($value)
{
    $value = trim((string)$value);
    if ($value === '') { return ''; }
    return preg_match('#^uploads/[A-Za-z0-9_\-/]+\.(jpg|jpeg|png|gif|webp)$#i', $value) ? $value : '';
}

if ($action === 'add') {
    $name = isset($input['name']) ? trim($input['name']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    $job = isset($input['job_type']) ? trim($input['job_type']) : '';
    $bankCard = isset($input['bank_card']) ? trim($input['bank_card']) : '';
    $bankName = isset($input['bank_name']) ? trim($input['bank_name']) : '';
    $bankCode = isset($input['bank_code']) ? trim($input['bank_code']) : '';
    $idCard = isset($input['id_card']) ? trim($input['id_card']) : '';
    if ($name === '') { json_out(1, '请输入姓名'); }
    if ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) { json_out(1, '手机号需为 11 位'); }
    $stmt = $pdo->prepare('INSERT INTO members (user_id, name, phone, job_type, id_card, bank_card, bank_name, bank_code, bank_card_photo, id_card_front, id_card_back, is_default, status)
                           VALUES (:uid, :n, :p, :j, :idc, :bc, :bn, :bcode, :bphoto, :front, :back, 0, 1)');
    $stmt->execute(array(
        ':uid' => $uid, ':n' => mb_substr($name, 0, 20), ':p' => $phone, ':j' => mb_substr($job, 0, 20),
        ':idc' => mb_substr($idCard, 0, 18),
        ':bc' => mb_substr($bankCard, 0, 30), ':bn' => mb_substr($bankName, 0, 100), ':bcode' => mb_substr($bankCode, 0, 30),
        ':bphoto' => clean_image_path(isset($input['bank_card_photo']) ? $input['bank_card_photo'] : ''),
        ':front' => clean_image_path(isset($input['id_card_front']) ? $input['id_card_front'] : ''),
        ':back' => clean_image_path(isset($input['id_card_back']) ? $input['id_card_back'] : ''),
    ));
    json_out(0, '已添加', array('id' => (int)$pdo->lastInsertId()));
}

if ($action === 'update') {
    $stmt = $pdo->prepare('SELECT * FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $m = $stmt->fetch();
    if (!$m) { json_out(1, '成员不存在'); }
    $name = array_key_exists('name', $input) ? trim($input['name']) : $m['name'];
    $phone = array_key_exists('phone', $input) ? trim($input['phone']) : $m['phone'];
    $job = array_key_exists('job_type', $input) ? trim($input['job_type']) : $m['job_type'];
    $bankCard = array_key_exists('bank_card', $input) ? trim($input['bank_card']) : $m['bank_card'];
    $bankName = array_key_exists('bank_name', $input) ? trim($input['bank_name']) : $m['bank_name'];
    $bankCode = array_key_exists('bank_code', $input) ? trim($input['bank_code']) : $m['bank_code'];
    $idCard = array_key_exists('id_card', $input) ? trim($input['id_card']) : $m['id_card'];
    if ($name === '') { json_out(1, '请输入姓名'); }
    if ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) { json_out(1, '手机号需为 11 位'); }

    $newB = array_key_exists('bank_card_photo', $input) ? clean_image_path($input['bank_card_photo']) : (string)$m['bank_card_photo'];
    $newF = array_key_exists('id_card_front', $input) ? clean_image_path($input['id_card_front']) : (string)$m['id_card_front'];
    $newBk = array_key_exists('id_card_back', $input) ? clean_image_path($input['id_card_back']) : (string)$m['id_card_back'];

    $stmt = $pdo->prepare('UPDATE members SET name = :n, phone = :p, job_type = :j, id_card = :idc, bank_card = :bc, bank_name = :bn, bank_code = :bcode,
                                bank_card_photo = :bphoto, id_card_front = :front, id_card_back = :back
                           WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(
        ':n' => mb_substr($name, 0, 20), ':p' => $phone, ':j' => mb_substr($job, 0, 20), ':idc' => mb_substr($idCard, 0, 18),
        ':bc' => mb_substr($bankCard, 0, 30), ':bn' => mb_substr($bankName, 0, 100), ':bcode' => mb_substr($bankCode, 0, 30),
        ':bphoto' => $newB,
        ':front' => $newF,
        ':back' => $newBk,
        ':id' => $id, ':uid' => $uid,
    ));
    // 替换掉的照片删除旧文件，避免上传目录堆积
    if ($newB !== (string)$m['bank_card_photo']) { delete_upload_file($m['bank_card_photo']); }
    if ($newF !== (string)$m['id_card_front']) { delete_upload_file($m['id_card_front']); }
    if ($newBk !== (string)$m['id_card_back']) { delete_upload_file($m['id_card_back']); }
    json_out(0, '已保存');
}

/* 成员资料照片上传（银行卡 / 身份证），再次上传会删除旧文件并立即更新成员记录 */
if ($action === 'upload_photo') {
    $key = member_photo_field(isset($_POST['key']) ? $_POST['key'] : '');
    $pid = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $prev = isset($_POST['prev']) ? str_replace('\\', '/', trim($_POST['prev'])) : '';

    $path = save_upload('photo', 'members');
    if (!$path) { json_out(1, '图片上传失败（支持 jpg/png，5MB 内）'); }

    if ($prev !== '' && $prev !== $path) { delete_upload_file($prev); }

    if ($pid > 0 && $key !== '') {
        $stmt = $pdo->prepare('SELECT ' . $key . ' AS old_path FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
        $stmt->execute(array(':id' => $pid, ':uid' => $uid));
        $row = $stmt->fetch();
        if ($row) {
            if ((string)$row['old_path'] !== '' && (string)$row['old_path'] !== $path) {
                delete_upload_file($row['old_path']);
            }
            $stmt = $pdo->prepare('UPDATE members SET ' . $key . ' = :p WHERE id = :id AND user_id = :uid');
            $stmt->execute(array(':p' => $path, ':id' => $pid, ':uid' => $uid));
        }
    }
    json_out(0, 'ok', array('path' => $path));
}

if ($action === 'delete') {
    $stmt = $pdo->prepare('SELECT is_default FROM members WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $row = $stmt->fetch();
    if (!$row) { json_out(1, '成员不存在'); }
    if ((int)$row['is_default'] === 1) { json_out(1, '默认成员不能删除'); }
    $stmt = $pdo->prepare('UPDATE members SET status = 0 WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '已删除');
}

if ($action === 'upload_avatar') {
    if ($id <= 0) { json_out(1, '参数错误'); }
    $stmt = $pdo->prepare('SELECT id, avatar FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $row = $stmt->fetch();
    if (!$row) { json_out(1, '成员不存在'); }
    $path = save_upload('avatar', 'avatars');
    if (!$path) { json_out(1, '头像上传失败'); }
    $stmt = $pdo->prepare('UPDATE members SET avatar = :a WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':a' => $path, ':id' => $id, ':uid' => $uid));
    if ((string)$row['avatar'] !== '' && (string)$row['avatar'] !== $path) {
        delete_upload_file($row['avatar']);
    }
    json_out(0, 'ok', array('avatar' => $path));
}

/* 生成项目专属填写链接（同一项目复用同一链接） */
if ($action === 'invite_create') {
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $stmt = $pdo->prepare('SELECT id, name FROM projects WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $projectId, ':uid' => $uid));
    $project = $stmt->fetch();
    if (!$project) { json_out(1, '请选择自己的项目'); }

    $stmt = $pdo->prepare("SELECT code FROM member_invites WHERE user_id = :uid AND project_id = :pid AND status = 'active' LIMIT 1");
    $stmt->execute(array(':uid' => $uid, ':pid' => $projectId));
    $code = $stmt->fetchColumn();
    if (!$code) {
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $try = strtoupper(substr(md5(uniqid('minvite', true)), 0, 10));
            $stmt = $pdo->prepare('SELECT id FROM member_invites WHERE code = :c LIMIT 1');
            $stmt->execute(array(':c' => $try));
            if (!$stmt->fetch()) { $code = $try; break; }
        }
        if ($code === '') { json_out(1, '生成失败，请重试'); }
        $stmt = $pdo->prepare('INSERT INTO member_invites (user_id, project_id, code) VALUES (:uid, :pid, :c)');
        $stmt->execute(array(':uid' => $uid, ':pid' => $projectId, ':c' => $code));
    }
    json_out(0, 'ok', array(
        'code' => $code,
        'project_name' => $project['name'],
        'url' => 'member_join.php?code=' . $code,
    ));
}

/* 报名待确认列表 */
if ($action === 'applications') {
    $status = isset($_GET['status']) ? (int)$_GET['status'] : 0;
    $stmt = $pdo->prepare('SELECT a.*, p.name AS project_name
                           FROM member_applications a
                           LEFT JOIN projects p ON p.id = a.project_id
                           WHERE a.user_id = :uid AND a.status = :st
                           ORDER BY a.id DESC LIMIT 100');
    $stmt->execute(array(':uid' => $uid, ':st' => $status));
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'name' => $r['name'], 'phone' => $r['phone'],
            'job_type' => $r['job_type'], 'project_name' => (string)$r['project_name'],
            'id_card' => $r['id_card'], 'bank_card' => $r['bank_card'],
            'bank_name' => $r['bank_name'], 'bank_code' => $r['bank_code'],
            'bank_card_photo' => (string)$r['bank_card_photo'],
            'id_card_front' => (string)$r['id_card_front'],
            'id_card_back' => (string)$r['id_card_back'],
            'created_at' => $r['created_at'],
        );
    }, $stmt->fetchAll()));
}

/* 确认报名：写入正式成员 */
if ($action === 'approve') {
    $stmt = $pdo->prepare('SELECT * FROM member_applications WHERE id = :id AND user_id = :uid AND status = 0 LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $app = $stmt->fetch();
    if (!$app) { json_out(1, '报名记录不存在或已处理'); }

    $memberId = 0;
    if ($app['phone'] !== '') {
        $stmt = $pdo->prepare('SELECT id FROM members WHERE user_id = :uid AND phone = :p AND status = 1 LIMIT 1');
        $stmt->execute(array(':uid' => $uid, ':p' => $app['phone']));
        $memberId = (int)$stmt->fetchColumn();
    }
    if ($memberId <= 0) {
        $stmt = $pdo->prepare('INSERT INTO members (user_id, name, phone, job_type, id_card, bank_card, bank_name, bank_code, bank_card_photo, id_card_front, id_card_back, is_default, status)
                               VALUES (:uid, :n, :p, :j, :idc, :bc, :bn, :bcode, :bphoto, :front, :back, 0, 1)');
        $stmt->execute(array(
            ':uid' => $uid, ':n' => $app['name'], ':p' => $app['phone'], ':j' => $app['job_type'],
            ':idc' => $app['id_card'], ':bc' => $app['bank_card'], ':bn' => $app['bank_name'], ':bcode' => $app['bank_code'],
            ':bphoto' => $app['bank_card_photo'], ':front' => $app['id_card_front'], ':back' => $app['id_card_back'],
        ));
        $memberId = (int)$pdo->lastInsertId();
    }
    $stmt = $pdo->prepare('UPDATE member_applications SET status = 1, member_id = :mid, confirmed_at = NOW() WHERE id = :id');
    $stmt->execute(array(':mid' => $memberId, ':id' => $id));
    json_out(0, '已确认为正式成员');
}

/* 驳回报名 */
if ($action === 'reject') {
    $stmt = $pdo->prepare('UPDATE member_applications SET status = 2, confirmed_at = NOW() WHERE id = :id AND user_id = :uid AND status = 0');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    if ($stmt->rowCount() <= 0) { json_out(1, '报名记录不存在或已处理'); }
    json_out(0, '已驳回');
}

json_out(1, '未知操作');
