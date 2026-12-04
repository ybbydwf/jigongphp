<?php
/**
 * 成员报名接口（免登录，凭链接邀请码访问）
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/schema.php';

ensure_schema();

$pdo = db();
$input = request_input();
$action = isset($_GET['action']) ? $_GET['action'] : '';
$code = isset($_GET['code']) ? trim($_GET['code']) : (isset($input['code']) ? trim($input['code']) : '');

function find_invite($pdo, $code)
{
    if ($code === '') { return null; }
    $stmt = $pdo->prepare("SELECT i.*, p.name AS project_name, u.username AS owner_name
                           FROM member_invites i
                           JOIN projects p ON p.id = i.project_id
                           LEFT JOIN users u ON u.id = i.user_id
                           WHERE i.code = :c AND i.status = 'active' LIMIT 1");
    $stmt->execute(array(':c' => $code));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

$invite = find_invite($pdo, $code);
if (!$invite) { json_out(1, '链接无效或已失效'); }

/* 图片路径白名单（与成员资料一致） */
function join_clean_image($value)
{
    $value = trim((string)$value);
    if ($value === '') { return ''; }
    return preg_match('#^uploads/[A-Za-z0-9_\-/]+\.(jpg|jpeg|png|gif|webp)$#i', $value) ? $value : '';
}

/* 证件照片上传（凭邀请码，免登录） */
if ($action === 'upload_photo') {
    $key = isset($_POST['key']) ? $_POST['key'] : '';
    if (!in_array($key, array('bank_card_photo', 'id_card_front', 'id_card_back'), true)) {
        json_out(1, '参数错误');
    }
    $path = save_upload('photo', 'members');
    if (!$path) { json_out(1, '图片上传失败（支持 jpg/png，5MB 内）'); }
    $prev = isset($_POST['prev']) ? join_clean_image($_POST['prev']) : '';
    if ($prev !== '' && $prev !== $path) { delete_upload_file($prev); }
    json_out(0, 'ok', array('path' => $path));
}

if ($action === 'info') {
    $stmt = $pdo->prepare('SELECT name FROM job_types WHERE user_id = :uid ORDER BY id ASC');
    $stmt->execute(array(':uid' => (int)$invite['user_id']));
    $jobs = array();
    foreach ($stmt->fetchAll() as $j) { $jobs[] = $j['name']; }
    json_out(0, 'ok', array(
        'project_name' => $invite['project_name'],
        'owner_name' => (string)$invite['owner_name'],
        'jobs' => $jobs,
    ));
}

if ($action === 'submit') {
    $name = isset($input['name']) ? trim($input['name']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    $job = isset($input['job_type']) ? trim($input['job_type']) : '';
    $idCard = isset($input['id_card']) ? trim($input['id_card']) : '';
    $bankCard = isset($input['bank_card']) ? trim($input['bank_card']) : '';
    $bankName = isset($input['bank_name']) ? trim($input['bank_name']) : '';
    $bankCode = isset($input['bank_code']) ? trim($input['bank_code']) : '';
    $bankPhoto = join_clean_image(isset($input['bank_card_photo']) ? $input['bank_card_photo'] : '');
    $idFront = join_clean_image(isset($input['id_card_front']) ? $input['id_card_front'] : '');
    $idBack = join_clean_image(isset($input['id_card_back']) ? $input['id_card_back'] : '');
    if ($name === '') { json_out(1, '请输入姓名'); }
    if ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) { json_out(1, '手机号需为 11 位'); }

    $inviteId = (int)$invite['id'];
    if ($phone !== '') {
        $stmt = $pdo->prepare('SELECT id, status FROM member_applications WHERE invite_id = :iid AND phone = :p ORDER BY id DESC LIMIT 1');
        $stmt->execute(array(':iid' => $inviteId, ':p' => $phone));
        $exist = $stmt->fetch();
        if ($exist) {
            if ((int)$exist['status'] === 0) { json_out(1, '你已提交过，请等待班组长确认'); }
            if ((int)$exist['status'] === 1) { json_out(1, '你已通过确认，无需重复提交'); }
            // 被驳回：更新原记录重新待确认
            $stmt = $pdo->prepare('UPDATE member_applications SET name = :n, job_type = :j, id_card = :idc,
                                   bank_card = :bc, bank_name = :bn, bank_code = :bcode,
                                   bank_card_photo = :bphoto, id_card_front = :front, id_card_back = :back,
                                   status = 0, confirmed_at = NULL
                                   WHERE id = :id');
            $stmt->execute(array(
                ':n' => mb_substr($name, 0, 20), ':j' => mb_substr($job, 0, 20), ':idc' => mb_substr($idCard, 0, 18),
                ':bc' => mb_substr($bankCard, 0, 30), ':bn' => mb_substr($bankName, 0, 100), ':bcode' => mb_substr($bankCode, 0, 30),
                ':bphoto' => $bankPhoto, ':front' => $idFront, ':back' => $idBack,
                ':id' => (int)$exist['id'],
            ));
            json_out(0, '已重新提交，等待班组长确认');
        }
        // 已是正式成员
        $stmt = $pdo->prepare('SELECT id FROM members WHERE user_id = :uid AND phone = :p AND status = 1 LIMIT 1');
        $stmt->execute(array(':uid' => (int)$invite['user_id'], ':p' => $phone));
        if ($stmt->fetch()) { json_out(1, '该手机号已在成员列表中'); }
    }

    $stmt = $pdo->prepare('INSERT INTO member_applications
        (invite_id, user_id, project_id, name, phone, job_type, id_card, bank_card, bank_name, bank_code, bank_card_photo, id_card_front, id_card_back, status)
        VALUES (:iid, :uid, :pid, :n, :p, :j, :idc, :bc, :bn, :bcode, :bphoto, :front, :back, 0)');
    $stmt->execute(array(
        ':iid' => $inviteId, ':uid' => (int)$invite['user_id'], ':pid' => (int)$invite['project_id'],
        ':n' => mb_substr($name, 0, 20), ':p' => $phone, ':j' => mb_substr($job, 0, 20),
        ':idc' => mb_substr($idCard, 0, 18), ':bc' => mb_substr($bankCard, 0, 30),
        ':bn' => mb_substr($bankName, 0, 100), ':bcode' => mb_substr($bankCode, 0, 30),
        ':bphoto' => $bankPhoto, ':front' => $idFront, ':back' => $idBack,
    ));
    json_out(0, '已提交，等待班组长确认');
}

json_out(1, '未知操作');
