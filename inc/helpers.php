<?php
/**
 * 通用小工具
 */

function h($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function json_out($code, $msg = '', $data = null)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('code' => $code, 'msg' => $msg, 'data' => $data), JSON_UNESCAPED_UNICODE);
    exit;
}

/** 读取 JSON 请求体并与表单合并 */
function request_input()
{
    $input = $_POST;
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }
    }
    return $input;
}

/** 数字格式化：去掉多余的 0，如 1.00 → 1、0.50 → 0.5 */
function num_text($n)
{
    $n = round((float)$n, 2);
    if (floor($n) == $n) {
        return (string)(int)$n;
    }
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}

/** 金额展示，保留一位小数，如 101.0 */
function money_text($n)
{
    return number_format((float)$n, 1, '.', '');
}

/** 查找可用的 PDF 中文字体（Windows / Linux / 项目自带） */
function pdf_font_path()
{
    $candidates = array(
        __DIR__ . '/../assets/fonts/simhei.ttf',
        __DIR__ . '/../assets/fonts/msyh.ttf',
        'C:\\Windows\\Fonts\\simhei.ttf',
        'C:\\Windows\\Fonts\\simkai.ttf',
        'C:\\Windows\\Fonts\\simfang.ttf',
        '/usr/share/fonts/truetype/droid/DroidSansFallbackFull.ttf',
        '/usr/share/fonts/truetype/arphic/uming.ttf',
        '/usr/share/fonts/truetype/arphic/ukai.ttf',
        '/usr/share/fonts/truetype/wqy/wqy-microhei.ttf',
    );
    foreach ($candidates as $f) {
        if (is_file($f) && filesize($f) > 1024) {
            return $f;
        }
    }
    return '';
}

/** 工数展示：1个工 / 0.5个工 */
function qty_text($qty)
{
    return num_text($qty) . '个工';
}

/** 生成上传目录（相对站点根目录） */
function save_upload($fileField, $subDir = 'uploads')
{
    if (empty($_FILES[$fileField]) || $_FILES[$fileField]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$fileField];
    if ($file['size'] > 5 * 1024 * 1024) {
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info) {
        return null;
    }
    $allow = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
    if (!isset($allow[$info[2]])) {
        return null;
    }
    $dir = UPLOAD_DIR . ($subDir !== 'uploads' ? '/' . $subDir : '');
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $name = date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $allow[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return null;
    }
    return 'uploads' . ($subDir !== 'uploads' ? '/' . $subDir : '') . '/' . $name;
}

/** 删除 uploads 下的旧图片（限制在上传目录内，防目录穿越） */
function delete_upload_file($path)
{
    $path = str_replace('\\', '/', (string)$path);
    if ($path === '' || strpos($path, 'uploads/') !== 0) { return; }
    $base = realpath(__DIR__ . '/../uploads');
    $full = realpath(__DIR__ . '/../' . $path);
    if ($base === false || $full === false) { return; }
    $base = str_replace('\\', '/', $base);
    $full = str_replace('\\', '/', $full);
    if (strpos($full, $base . '/') !== 0) { return; }
    @unlink($full);
}

/** 合并今日区间 */
function today()
{
    return date('Y-m-d');
}

/**
 * 解析当前用户对项目的访问权限
 * 返回 array('owner_uid' => 项目所属账号, 'role' => owner|share|sub)，无权访问返回 null
 */
function project_ctx($uid, $projectId)
{
    $projectId = (int)$projectId;
    if ($projectId <= 0) { return null; }
    $stmt = db()->prepare('SELECT id, user_id FROM projects WHERE id = :pid LIMIT 1');
    $stmt->execute(array(':pid' => $projectId));
    $p = $stmt->fetch();
    if (!$p) { return null; }
    $ownerUid = (int)$p['user_id'];
    if ($ownerUid === (int)$uid) {
        return array('owner_uid' => $ownerUid, 'role' => 'owner');
    }
    $stmt = db()->prepare("SELECT role FROM project_access WHERE project_id = :pid AND user_id = :uid AND status = 'active' LIMIT 1");
    $stmt->execute(array(':pid' => $projectId, ':uid' => $uid));
    $role = $stmt->fetchColumn();
    if (!$role) { return null; }
    return array('owner_uid' => $ownerUid, 'role' => (string)$role);
}

/** 当前用户可访问的项目（自有 + 共享） */
function accessible_projects($uid, $status = 1)
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, name, leader, user_id AS owner_uid, sort_order, 1 AS is_owner
                           FROM projects WHERE user_id = :uid AND status = :st');
    $stmt->execute(array(':uid' => $uid, ':st' => $status));
    $rows = $stmt->fetchAll();
    $seen = array();
    foreach ($rows as $r) { $seen[(int)$r['id']] = true; }
    $stmt = $pdo->prepare('SELECT p.id, p.name, p.leader, p.user_id AS owner_uid, p.sort_order, 0 AS is_owner
                           FROM project_access a JOIN projects p ON p.id = a.project_id
                           WHERE a.user_id = :uid AND a.status = \'active\' AND p.status = :st
                           ORDER BY p.sort_order ASC, p.id ASC');
    $stmt->execute(array(':uid' => $uid, ':st' => $status));
    foreach ($stmt->fetchAll() as $r) {
        if (!isset($seen[(int)$r['id']])) { $rows[] = $r; }
    }
    return $rows;
}
