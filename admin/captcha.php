<?php
/**
 * 图形验证码（SVG）
 */
session_start();

$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$code = '';
for ($i = 0; $i < 4; $i++) {
    $code .= $chars[mt_rand(0, strlen($chars) - 1)];
}
$_SESSION['captcha'] = $code;

/* App 端读取验证码文本（会话已写入，注册时仍需校验） */
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(array('code' => $code));
    exit;
}

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$w = 110;
$h = 40;
$out = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
$out .= '<rect width="100%" height="100%" fill="#f2f5fb" rx="6"/>';
for ($i = 0; $i < 5; $i++) {
    $out .= '<line x1="' . mt_rand(0, $w) . '" y1="' . mt_rand(0, $h) . '" x2="' . mt_rand(0, $w) . '" y2="' . mt_rand(0, $h) . '" stroke="#cfd8ea" stroke-width="1"/>';
}
$x = 12;
for ($i = 0; $i < 4; $i++) {
    $y = mt_rand(24, 32);
    $rot = mt_rand(-18, 18);
    $color = array('#2f6be6', '#e8474b', '#f7954a', '#34a853')[mt_rand(0, 3)];
    $out .= '<text x="' . $x . '" y="' . $y . '" font-family="Arial, sans-serif" font-size="24" font-weight="700" fill="' . $color . '" transform="rotate(' . $rot . ' ' . $x . ' ' . $y . ')">' . $code[$i] . '</text>';
    $x += 24;
}
$out .= '</svg>';
echo $out;
