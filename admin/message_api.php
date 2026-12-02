<?php
/**
 * 消息接口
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
    $stmt = $pdo->prepare('SELECT * FROM messages WHERE user_id = :uid ORDER BY id DESC LIMIT 100');
    $stmt->execute(array(':uid' => $uid));
    $rows = $stmt->fetchAll();
    json_out(0, 'ok', array_map(function ($r) {
        return array('id' => (int)$r['id'], 'title' => $r['title'], 'content' => $r['content'],
            'is_read' => (int)$r['is_read'], 'created_at' => $r['created_at']);
    }, $rows));
}

if ($action === 'read') {
    $id = isset($input['id']) ? (int)$input['id'] : 0;
    $stmt = $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, 'ok');
}

if ($action === 'delete') {
    $ids = isset($input['ids']) && is_array($input['ids']) ? array_map('intval', $input['ids']) : array();
    foreach ($ids as $id) {
        $stmt = $pdo->prepare('DELETE FROM messages WHERE id = :id AND user_id = :uid');
        $stmt->execute(array(':id' => $id, ':uid' => $uid));
    }
    json_out(0, '已删除');
}

if ($action === 'feedback') {
    $content = isset($input['content']) ? mb_substr(trim($input['content']), 0, 500) : '';
    if ($content === '') { json_out(1, '请输入反馈内容'); }
    $stmt = $pdo->prepare('INSERT INTO messages (user_id, title, content) VALUES (:uid, :t, :c)');
    $stmt->execute(array(':uid' => $uid, ':t' => '意见反馈', ':c' => $content));
    json_out(0, '反馈已提交');
}

json_out(1, '未知操作');
