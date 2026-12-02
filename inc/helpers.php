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
