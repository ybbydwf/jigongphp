<?php
/**
 * 记工接口：保存 / 列表 / 明细 / 删除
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

/* 成员工种日工资 */
function member_wages($uid)
{
    $rows = db()->prepare('SELECT m.id, m.name, m.job_type, COALESCE(j.daily_wage, 0) AS wage, j.hours_per_unit AS hours
                           FROM members m
                           LEFT JOIN job_types j ON j.user_id = m.user_id AND j.name = m.job_type
                           WHERE m.user_id = :uid AND m.status = 1');
    $rows->execute(array(':uid' => $uid));
    $map = array();
    foreach ($rows->fetchAll() as $r) {
        $map[(int)$r['id']] = $r;
    }
    return $map;
}

/* 当前用户已加入的共享项目 ID */
function shared_project_ids($uid)
{
    $stmt = db()->prepare("SELECT project_id FROM project_access WHERE user_id = :uid AND status = 'active'");
    $stmt->execute(array(':uid' => $uid));
    $ids = array();
    foreach ($stmt->fetchAll() as $s) { $ids[] = (int)$s['project_id']; }
    return $ids;
}

/* 最近记工记录（含成员明细，包含已加入的共享项目） */
function fetch_recent_records($uid, $limit)
{
    $pdo = db();
    $limit = max(1, min(200, (int)$limit));
    $shared = array();
    $stmt = $pdo->prepare("SELECT project_id FROM project_access WHERE user_id = :uid AND status = 'active'");
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $s) { $shared[] = (int)$s['project_id']; }

    $scope = 'r.user_id = :uid';
    if ($shared) {
        $scope = '(r.user_id = :uid OR r.project_id IN (' . implode(',', $shared) . '))';
    }
    $where = "(r.status = 1 AND $scope) OR r.operator_uid = :op";
    $stmt = $pdo->prepare("SELECT r.*, p.name AS project_name, u.username AS operator_name
                           FROM work_records r
                           LEFT JOIN projects p ON p.id = r.project_id
                           LEFT JOIN users u ON u.id = r.operator_uid
                           WHERE $where
                           ORDER BY r.work_date DESC, r.id DESC
                           LIMIT $limit");
    $stmt->execute(array(':uid' => $uid, ':op' => $uid));
    $records = $stmt->fetchAll();

    $ids = array();
    foreach ($records as $r) { $ids[] = (int)$r['id']; }
    $itemsMap = array();
    if ($ids) {
        $in = implode(',', $ids);
        $rows = $pdo->query("SELECT i.*, m.name AS member_name, m.job_type
                             FROM work_record_items i
                             LEFT JOIN members m ON m.id = i.member_id
                             WHERE i.record_id IN ($in)
                             ORDER BY i.id ASC")->fetchAll();
        foreach ($rows as $row) {
            $itemsMap[(int)$row['record_id']][] = array(
                'member_id' => (int)$row['member_id'],
                'member_name' => $row['member_name'],
                'job_type' => $row['job_type'],
                'attendance' => $row['attendance'],
                'work_qty' => (float)$row['work_qty'],
                'overtime_qty' => (float)$row['overtime_qty'],
                'amount' => (float)$row['amount'],
            );
        }
    }
    return array($records, $itemsMap);
}

/* 各记录每人分摊的其他费用 */
function record_fee_map($uid, $ids)
{
    if (!$ids) { return array(); }
    $in = implode(',', array_map('intval', $ids));
    $rows = db()->query("SELECT record_id, COALESCE(SUM(amount), 0) AS fee
                         FROM record_expenses
                         WHERE record_id IN ($in)
                         GROUP BY record_id")->fetchAll();
    $map = array();
    foreach ($rows as $r) { $map[(int)$r['record_id']] = (float)$r['fee']; }
    return $map;
}

if ($action === 'save') {
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $dates = isset($input['dates']) && is_array($input['dates']) ? $input['dates'] : array();
    $workType = isset($input['work_type']) ? (string)$input['work_type'] : 'point';
    $attendance = isset($input['attendance']) ? (string)$input['attendance'] : 'full';
    $customQty = isset($input['custom_qty']) ? (float)$input['custom_qty'] : 1;
    $overtime = isset($input['overtime']) ? (float)$input['overtime'] : 0;
    $expenses = isset($input['expenses']) && is_array($input['expenses']) ? $input['expenses'] : array();
    $remark = isset($input['remark']) ? mb_substr(trim($input['remark']), 0, 200) : '';
    $images = isset($input['images']) && is_array($input['images']) ? $input['images'] : array();
    $memberIds = isset($input['member_ids']) && is_array($input['member_ids']) ? array_map('intval', $input['member_ids']) : array();
    $pieceContent = isset($input['piece_content']) ? trim($input['piece_content']) : '';
    $piecePrice = isset($input['piece_price']) ? (float)$input['piece_price'] : 0;
    $pieceQty = isset($input['piece_qty']) ? (float)$input['piece_qty'] : 0;
    $hours = isset($input['hours']) ? (float)$input['hours'] : 0;
    $shortWage = isset($input['short_wage']) ? (float)$input['short_wage'] : 0;

    if ($projectId <= 0) { json_out(1, '请选择项目'); }
    $dates = array_values(array_unique(array_filter($dates, function ($d) {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
    })));
    if (!$dates) { json_out(1, '请选择日期'); }
    if (!$memberIds) { json_out(1, '请选择成员'); }

    // 校验项目访问权限（自有或共享），共享项目的数据写入项目所有者账号
    $ctx = project_ctx($uid, $projectId);
    if (!$ctx) { json_out(1, '项目不存在或无权访问'); }
    $dataUid = $ctx['owner_uid'];

    $wages = member_wages($dataUid);
    $memberIds = array_values(array_filter($memberIds, function ($id) use ($wages) {
        return isset($wages[$id]);
    }));
    if (!$memberIds) { json_out(1, '成员不存在'); }

    $qty = $attendance === 'custom' ? $customQty : (($attendance === 'rest') ? 0 : (($attendance === 'full') ? 1 : 0.5));

    // 计算每人金额
    $items = array();
    $total = 0;
    if ($workType === 'piece') {
        $pieceTotal = $piecePrice * $pieceQty;
        $per = count($memberIds) > 0 ? $pieceTotal / count($memberIds) : 0;
        foreach ($memberIds as $mid) {
            $items[] = array('member_id' => $mid, 'attendance' => 'full', 'qty' => $qty, 'ot' => $overtime, 'amount' => round($per, 2));
        }
        $total = round($pieceTotal, 2);
    } elseif ($workType === 'short') {
        foreach ($memberIds as $mid) {
            $items[] = array('member_id' => $mid, 'attendance' => 'full', 'qty' => $qty, 'ot' => $overtime, 'amount' => round($shortWage, 2));
        }
        $total = round($shortWage * count($memberIds), 2);
    } elseif ($workType === 'hour') {
        foreach ($memberIds as $mid) {
            $wage = isset($wages[$mid]['wage']) ? (float)$wages[$mid]['wage'] : 0;
            $hpd = (isset($wages[$mid]['hours']) && (float)$wages[$mid]['hours'] > 0) ? (float)$wages[$mid]['hours'] : HOURS_PER_WORKDAY;
            $amount = $hours * $wage / $hpd;
            $items[] = array('member_id' => $mid, 'attendance' => 'hour', 'qty' => $hours, 'ot' => 0, 'amount' => round($amount, 2));
            $total += $amount;
        }
    } else {
        foreach ($memberIds as $mid) {
            $wage = isset($wages[$mid]['wage']) ? (float)$wages[$mid]['wage'] : 0;
            $hpd = (isset($wages[$mid]['hours']) && (float)$wages[$mid]['hours'] > 0) ? (float)$wages[$mid]['hours'] : HOURS_PER_WORKDAY;
            $amount = $qty * $wage + $overtime * $wage / $hpd;
            $items[] = array('member_id' => $mid, 'attendance' => $attendance, 'qty' => $qty, 'ot' => $overtime, 'amount' => round($amount, 2));
            $total += $amount;
        }
    }

    // 其他费用：按每人计算，如 2 人各 10 元则共 20 元
    $expenseRows = array();
    $expenseTotal = 0;
    foreach ($expenses as $ex) {
        $title = isset($ex['title']) ? trim($ex['title']) : '';
        $amount = isset($ex['amount']) ? (float)$ex['amount'] : 0;
        if ($title === '' && $amount <= 0) { continue; }
        if ($amount < 0) { continue; }
        $expenseRows[] = array('title' => $title !== '' ? $title : '其他费用', 'amount' => $amount);
        $expenseTotal += $amount;
    }
    $memberCount = count($memberIds);
    $expenseGrand = round($expenseTotal * $memberCount, 2);

    // 图片只保留本站 uploads 下的文件
    $imageList = array();
    foreach ($images as $img) {
        $img = trim((string)$img);
        if ($img !== '' && preg_match('#^uploads/[A-Za-z0-9_\-/]+\.(jpg|jpeg|png|gif|webp)$#i', $img)) {
            $imageList[] = $img;
        }
        if (count($imageList) >= 9) { break; }
    }

    $grand = $total + $expenseGrand;
    $recStatus = ($ctx['role'] === 'owner') ? 1 : 0;

    try {
        $pdo->beginTransaction();
        foreach ($dates as $date) {
            $stmt = $pdo->prepare('INSERT INTO work_records
                (user_id, project_id, work_date, work_type, piece_content, piece_price, piece_qty, short_wage, overtime, other_fee, remark, images, total_amount, status, operator_uid)
                VALUES (:uid, :pid, :d, :wt, :pc, :pp, :pq, :sw, :ot, :fee, :remark, :images, :total, :status, :opuid)');
            $stmt->execute(array(
                ':uid' => $dataUid, ':pid' => $projectId, ':d' => $date, ':wt' => $workType,
                ':pc' => $pieceContent, ':pp' => $piecePrice, ':pq' => $pieceQty, ':sw' => $shortWage,
                ':ot' => $overtime, ':fee' => $expenseGrand, ':remark' => $remark,
                ':images' => $imageList ? json_encode($imageList, JSON_UNESCAPED_UNICODE) : null,
                ':total' => $grand, ':status' => $recStatus, ':opuid' => $uid
            ));
            $rid = (int)$pdo->lastInsertId();
            foreach ($items as $it) {
                $stmt = $pdo->prepare('INSERT INTO work_record_items (user_id, record_id, member_id, attendance, work_qty, overtime_qty, amount)
                                       VALUES (:uid, :rid, :mid, :att, :qty, :ot, :amount)');
                $stmt->execute(array(
                    ':uid' => $dataUid, ':rid' => $rid, ':mid' => $it['member_id'],
                    ':att' => $it['attendance'], ':qty' => $it['qty'], ':ot' => $it['ot'], ':amount' => $it['amount']
                ));
            }
            foreach ($expenseRows as $ex) {
                $stmt = $pdo->prepare('INSERT INTO record_expenses (user_id, record_id, title, amount) VALUES (:uid, :rid, :t, :a)');
                $stmt->execute(array(':uid' => $dataUid, ':rid' => $rid, ':t' => $ex['title'], ':a' => $ex['amount']));
            }
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        json_out(1, '保存失败：' . $e->getMessage());
    }

    json_out(0, '保存成功', array('total' => $grand, 'count' => count($dates)));
}

if ($action === 'list') {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    list($records, $itemsMap) = fetch_recent_records($uid, $limit);
    $out = array();
    foreach ($records as $r) {
        $out[] = array(
            'id' => (int)$r['id'],
            'project_id' => (int)$r['project_id'],
            'project_name' => $r['project_name'],
            'work_date' => $r['work_date'],
            'work_type' => $r['work_type'],
            'overtime' => (float)$r['overtime'],
            'remark' => $r['remark'],
            'total' => (float)$r['total_amount'],
            'items' => isset($itemsMap[(int)$r['id']]) ? $itemsMap[(int)$r['id']] : array(),
        );
    }
    json_out(0, 'ok', $out);
}

/* 流水列表：按成员拆分为每人一条 */
if ($action === 'flow_list') {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    list($records, $itemsMap) = fetch_recent_records($uid, $limit);
    $ids = array();
    foreach ($records as $r) { $ids[] = (int)$r['id']; }
    $feeMap = record_fee_map($uid, $ids);

    $out = array();
    foreach ($records as $r) {
        $rid = (int)$r['id'];
        if (empty($itemsMap[$rid])) { continue; }
        $fee = isset($feeMap[$rid]) ? $feeMap[$rid] : 0;
        foreach ($itemsMap[$rid] as $it) {
            $out[] = array(
                'record_id' => $rid,
                'member_id' => $it['member_id'],
                'member_name' => $it['member_name'],
                'job_type' => $it['job_type'],
                'project_id' => (int)$r['project_id'],
                'project_name' => $r['project_name'],
                'work_date' => $r['work_date'],
                'work_type' => $r['work_type'],
                'attendance' => $it['attendance'],
                'work_qty' => $it['work_qty'],
                'overtime' => (float)$r['overtime'],
                'amount' => round($it['amount'] + $fee, 2),
                'status' => (int)$r['status'],
                'operator_uid' => (int)$r['operator_uid'],
                'operator_name' => (string)$r['operator_name'],
                'is_mine' => (int)$r['operator_uid'] === (int)$uid,
            );
        }
    }
    json_out(0, 'ok', $out);
}

if ($action === 'detail') {
    $recordId = isset($_GET['record_id']) ? (int)$_GET['record_id'] : 0;
    $memberId = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
    $stmt = $pdo->prepare('SELECT r.*, p.name AS project_name, p.leader
                           FROM work_records r
                           LEFT JOIN projects p ON p.id = r.project_id
                           WHERE r.id = :id LIMIT 1');
    $stmt->execute(array(':id' => $recordId));
    $rec = $stmt->fetch();
    if (!$rec) { json_out(1, '记录不存在'); }
    if (!project_ctx($uid, (int)$rec['project_id'])) { json_out(1, '记录不存在'); }

    $stmt = $pdo->prepare('SELECT i.*, m.name AS member_name, m.job_type, COALESCE(j.daily_wage, 0) AS wage, j.hours_per_unit AS hours
                           FROM work_record_items i
                           LEFT JOIN members m ON m.id = i.member_id
                           LEFT JOIN job_types j ON j.user_id = m.user_id AND j.name = m.job_type
                           WHERE i.record_id = :rid
                           ORDER BY i.id ASC');
    $stmt->execute(array(':rid' => $recordId));
    $items = $stmt->fetchAll();

    $target = null;
    foreach ($items as $it) {
        if ($memberId && (int)$it['member_id'] === $memberId) { $target = $it; }
    }
    if (!$target && $items) { $target = $items[0]; }

    $stmt = $pdo->prepare('SELECT title, amount FROM record_expenses WHERE record_id = :rid ORDER BY id ASC');
    $stmt->execute(array(':rid' => $recordId));
    $expenses = $stmt->fetchAll();
    $feePerPerson = 0;
    foreach ($expenses as $e) { $feePerPerson += (float)$e['amount']; }

    $images = array();
    if (!empty($rec['images'])) {
        $decoded = json_decode($rec['images'], true);
        if (is_array($decoded)) { $images = array_values(array_filter($decoded, 'is_string')); }
    }

    $user = current_user();
    json_out(0, 'ok', array(
        'id' => (int)$rec['id'],
        'project_name' => $rec['project_name'],
        'work_date' => $rec['work_date'],
        'work_type' => $rec['work_type'],
        'piece_content' => $rec['piece_content'],
        'piece_price' => (float)$rec['piece_price'],
        'piece_qty' => (float)$rec['piece_qty'],
        'short_wage' => (float)$rec['short_wage'],
        'overtime' => (float)$rec['overtime'],
        'other_fee' => (float)$rec['other_fee'],
        'remark' => $rec['remark'],
        'images' => $images,
        'total' => (float)$rec['total_amount'],
        'created_at' => $rec['created_at'],
        'recorder' => $user ? $user['username'] : '',
        'member_count' => count($items),
        'member_fee' => $feePerPerson,
        'member_total' => $target ? round((float)$target['amount'] + $feePerPerson, 2) : 0,
        'member' => $target ? array(
            'id' => (int)$target['member_id'],
            'name' => $target['member_name'],
            'job_type' => $target['job_type'],
            'wage' => (float)$target['wage'],
            'hours' => (float)$target['hours'],
            'attendance' => $target['attendance'],
            'work_qty' => (float)$target['work_qty'],
            'overtime_qty' => (float)$target['overtime_qty'],
            'amount' => (float)$target['amount'],
        ) : null,
        'expenses' => array_map(function ($e) { return array('title' => $e['title'], 'amount' => (float)$e['amount']); }, $expenses),
    ));
}

/* 某月每天的记工汇总：工数 / 工钱 / 总金额 / 已付款 */
if ($action === 'day_summary') {
    $month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) { json_out(1, '月份格式错误'); }
    $pid = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    $dataUid = $uid;
    $sharedIds = array();
    if ($pid > 0) {
        $ctx = project_ctx($uid, $pid);
        if (!$ctx) { json_out(1, '项目不存在'); }
        $dataUid = $ctx['owner_uid'];
    } else {
        $sharedIds = shared_project_ids($uid);
    }
    $first = $month . '-01';
    $last = date('Y-m-t', strtotime($first));

    $scope = $pid > 0 ? 'r.user_id = :u1' : ($sharedIds ? '(r.user_id = :u1 OR r.project_id IN (' . implode(',', $sharedIds) . '))' : 'r.user_id = :u1');
    $where = 'r.status = 1 AND ' . $scope . ' AND r.work_date BETWEEN :f1 AND :t1';
    $params = array(':u1' => $pid > 0 ? $dataUid : $uid, ':f1' => $first, ':t1' => $last);
    if ($pid > 0) {
        $where .= ' AND r.project_id = :pid1';
        $params[':pid1'] = $pid;
    }

    $map = array();
    $stmt = $pdo->prepare('SELECT r.work_date, SUM(i.work_qty) AS qty, SUM(i.amount) AS point
                           FROM work_records r JOIN work_record_items i ON i.record_id = r.id
                           WHERE ' . $where . ' GROUP BY r.work_date');
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['work_date']] = array(
            'qty' => (float)$row['qty'], 'point' => (float)$row['point'],
            'amount' => 0, 'cnt' => 0, 'paid' => 0, 'notes' => 0, 'pays' => 0,
        );
    }

    $stmt = $pdo->prepare('SELECT r.work_date, COUNT(*) AS cnt, SUM(r.total_amount) AS amount,
                                  SUM(CASE WHEN r.remark IS NOT NULL AND r.remark <> \'\' THEN 1 ELSE 0 END) AS notes
                           FROM work_records r WHERE ' . $where . ' GROUP BY r.work_date');
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $row) {
        $d = $row['work_date'];
        if (!isset($map[$d])) {
            $map[$d] = array('qty' => 0, 'point' => 0, 'amount' => 0, 'cnt' => 0, 'paid' => 0, 'notes' => 0, 'pays' => 0);
        }
        $map[$d]['cnt'] = (int)$row['cnt'];
        $map[$d]['amount'] = (float)$row['amount'];
        $map[$d]['notes'] = (int)$row['notes'];
    }

    $pScope = $pid > 0 ? 'user_id = :u2' : ($sharedIds ? '(user_id = :u2 OR project_id IN (' . implode(',', $sharedIds) . '))' : 'user_id = :u2');
    $pwhere = $pScope . ' AND pay_date BETWEEN :f2 AND :t2';
    $pp = array(':u2' => $pid > 0 ? $dataUid : $uid, ':f2' => $first, ':t2' => $last);
    if ($pid > 0) {
        $pwhere .= ' AND project_id = :pid2';
        $pp[':pid2'] = $pid;
    }
    $stmt = $pdo->prepare('SELECT pay_date, SUM(amount) AS paid, COUNT(*) AS pays FROM payments WHERE ' . $pwhere . ' GROUP BY pay_date');
    $stmt->execute($pp);
    foreach ($stmt->fetchAll() as $row) {
        $d = $row['pay_date'];
        if (!isset($map[$d])) {
            $map[$d] = array('qty' => 0, 'point' => 0, 'amount' => 0, 'cnt' => 0, 'paid' => 0, 'notes' => 0, 'pays' => 0);
        }
        $map[$d]['paid'] = (float)$row['paid'];
        $map[$d]['pays'] = (int)$row['pays'];
    }

    ksort($map);
    json_out(0, 'ok', $map);
}

/* 某一天的分人流水与当天付款明细 */
if ($action === 'day_detail') {
    $date = isset($_GET['date']) ? $_GET['date'] : '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { json_out(1, '日期格式错误'); }
    $sharedIds = shared_project_ids($uid);
    $recScope = 'r.status = 1 AND ' . ($sharedIds
        ? '(r.user_id = ' . (int)$uid . ' OR r.project_id IN (' . implode(',', $sharedIds) . '))'
        : 'r.user_id = ' . (int)$uid);
    $payScope = $sharedIds
        ? '(pay.user_id = ' . (int)$uid . ' OR pay.project_id IN (' . implode(',', $sharedIds) . '))'
        : 'pay.user_id = ' . (int)$uid;

    $stmt = $pdo->prepare('SELECT r.id AS record_id, i.member_id, m.name AS member_name, r.project_id, p.name AS project_name,
                                  i.work_qty, i.overtime_qty, i.amount
                           FROM work_record_items i
                           JOIN work_records r ON r.id = i.record_id
                           LEFT JOIN members m ON m.id = i.member_id
                           LEFT JOIN projects p ON p.id = r.project_id
                           WHERE ' . $recScope . ' AND r.work_date = :d1
                           ORDER BY m.is_default DESC, m.id ASC, r.id ASC');
    $stmt->execute(array(':d1' => $date));
    $items = $stmt->fetchAll();
    $qty = 0;
    $wage = 0;
    foreach ($items as &$it) {
        $it['work_qty'] = (float)$it['work_qty'];
        $it['overtime_qty'] = (float)$it['overtime_qty'];
        $it['amount'] = (float)$it['amount'];
        $qty += $it['work_qty'];
        $wage += $it['amount'];
    }
    unset($it);

    $stmt = $pdo->prepare('SELECT e.title AS name, e.amount FROM record_expenses e
                           JOIN work_records r ON r.id = e.record_id
                           WHERE ' . $recScope . ' AND r.work_date = :d2 ORDER BY e.id ASC');
    $stmt->execute(array(':d2' => $date));
    $expenses = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT pay.id, pay.amount, pay.remark, pay.item_name, pay.pay_method,
                                  m.name AS member_name, p.name AS project_name
                           FROM payments pay
                           LEFT JOIN members m ON m.id = pay.member_id
                           LEFT JOIN projects p ON p.id = pay.project_id
                           WHERE ' . $payScope . ' AND pay.pay_date = :d3 ORDER BY pay.id ASC');
    $stmt->execute(array(':d3' => $date));
    $payments = $stmt->fetchAll();
    $paid = 0;
    foreach ($payments as &$pay) {
        $pay['amount'] = (float)$pay['amount'];
        $paid += $pay['amount'];
    }
    unset($pay);

    $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt, SUM(total_amount) AS total FROM work_records r WHERE ' . $recScope . ' AND r.work_date = :d4');
    $stmt->execute(array(':d4' => $date));
    $sum = $stmt->fetch();

    json_out(0, 'ok', array(
        'date' => $date,
        'items' => $items,
        'expenses' => $expenses,
        'payments' => $payments,
        'qty' => $qty,
        'wage' => $wage,
        'cnt' => (int)$sum['cnt'],
        'total' => (float)$sum['total'],
        'paid' => $paid,
    ));
}

/* 待确认记工（项目所有者查看） */
if ($action === 'pending') {
    $stmt = $pdo->prepare("SELECT r.*, p.name AS project_name, u.username AS operator_name
                           FROM work_records r
                           JOIN projects p ON p.id = r.project_id
                           LEFT JOIN users u ON u.id = r.operator_uid
                           WHERE p.user_id = :uid AND r.status = 0
                           ORDER BY r.work_date DESC, r.id DESC LIMIT 100");
    $stmt->execute(array(':uid' => $uid));
    $records = $stmt->fetchAll();
    $ids = array();
    foreach ($records as $r) { $ids[] = (int)$r['id']; }
    $itemsMap = array();
    if ($ids) {
        $in = implode(',', $ids);
        $rows = $pdo->query("SELECT i.record_id, i.member_id, m.name AS member_name, i.attendance,
                                    i.work_qty, i.overtime_qty, i.amount
                             FROM work_record_items i
                             LEFT JOIN members m ON m.id = i.member_id
                             WHERE i.record_id IN ($in) ORDER BY i.id ASC")->fetchAll();
        foreach ($rows as $row) {
            $itemsMap[(int)$row['record_id']][] = array(
                'member_id' => (int)$row['member_id'], 'member_name' => $row['member_name'],
                'attendance' => $row['attendance'], 'work_qty' => (float)$row['work_qty'],
                'overtime' => (float)$row['overtime_qty'], 'amount' => (float)$row['amount'],
            );
        }
    }
    $out = array();
    foreach ($records as $r) {
        $rid = (int)$r['id'];
        $out[] = array(
            'id' => $rid, 'project_id' => (int)$r['project_id'], 'project_name' => $r['project_name'],
            'work_date' => $r['work_date'], 'work_type' => $r['work_type'],
            'total' => (float)$r['total_amount'], 'remark' => $r['remark'],
            'operator_name' => (string)$r['operator_name'],
            'created_at' => $r['created_at'],
            'items' => isset($itemsMap[$rid]) ? $itemsMap[$rid] : array(),
        );
    }
    json_out(0, 'ok', $out);
}

/* 确认 / 驳回（仅项目所有者） */
if ($action === 'confirm' || $action === 'reject') {
    $recordId = isset($input['id']) ? (int)$input['id'] : 0;
    $stmt = $pdo->prepare('SELECT r.id, r.status, p.user_id
                           FROM work_records r JOIN projects p ON p.id = r.project_id
                           WHERE r.id = :id LIMIT 1');
    $stmt->execute(array(':id' => $recordId));
    $rec = $stmt->fetch();
    if (!$rec) { json_out(1, '记录不存在'); }
    if ((int)$rec['user_id'] !== (int)$uid) { json_out(1, '只有项目所有者可以操作'); }
    if ((int)$rec['status'] !== 0) { json_out(1, '该记录已处理'); }
    $newStatus = $action === 'confirm' ? 1 : 2;
    $stmt = $pdo->prepare('UPDATE work_records SET status = :st, confirmed_at = NOW() WHERE id = :id');
    $stmt->execute(array(':st' => $newStatus, ':id' => $recordId));
    json_out(0, $action === 'confirm' ? '已确认' : '已驳回');
}

/* 重新提交（被驳回的记录由记录人重新提交确认） */
if ($action === 'resubmit') {
    $recordId = isset($input['id']) ? (int)$input['id'] : 0;
    $stmt = $pdo->prepare('SELECT id, status, operator_uid FROM work_records WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $recordId));
    $rec = $stmt->fetch();
    if (!$rec) { json_out(1, '记录不存在'); }
    if ((int)$rec['operator_uid'] !== (int)$uid) { json_out(1, '只能重新提交自己的记录'); }
    if ((int)$rec['status'] !== 2) { json_out(1, '该记录不是驳回状态'); }
    $stmt = $pdo->prepare('UPDATE work_records SET status = 0, confirmed_at = NULL WHERE id = :id');
    $stmt->execute(array(':id' => $recordId));
    json_out(0, '已重新提交，等待确认');
}

if ($action === 'delete') {
    $recordId = isset($input['id']) ? (int)$input['id'] : 0;
    $memberId = isset($input['member_id']) ? (int)$input['member_id'] : 0;
    if ($recordId <= 0) { json_out(1, '参数错误'); }

    $stmt = $pdo->prepare('SELECT id, user_id, project_id FROM work_records WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $recordId));
    $rec = $stmt->fetch();
    if (!$rec) { json_out(1, '记录不存在'); }
    if (!project_ctx($uid, (int)$rec['project_id'])) { json_out(1, '记录不存在'); }
    $dataUid = (int)$rec['user_id'];

    if ($memberId > 0) {
        // 只删除该成员的一份流水，并重算记录合计
        $stmt = $pdo->prepare('DELETE FROM work_record_items WHERE record_id = :rid AND member_id = :mid AND user_id = :uid');
        $stmt->execute(array(':rid' => $recordId, ':mid' => $memberId, ':uid' => $dataUid));
        if ($stmt->rowCount() <= 0) { json_out(1, '记录不存在'); }

        $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS sum_amount FROM work_record_items WHERE record_id = :rid AND user_id = :uid');
        $stmt->execute(array(':rid' => $recordId, ':uid' => $dataUid));
        $left = $stmt->fetch();

        if ((int)$left['cnt'] === 0) {
            $pdo->prepare('DELETE FROM work_records WHERE id = :id AND user_id = :uid')->execute(array(':id' => $recordId, ':uid' => $dataUid));
            $pdo->prepare('DELETE FROM record_expenses WHERE record_id = :id AND user_id = :uid')->execute(array(':id' => $recordId, ':uid' => $dataUid));
        } else {
            $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM record_expenses WHERE record_id = :rid AND user_id = :uid');
            $stmt->execute(array(':rid' => $recordId, ':uid' => $dataUid));
            $feePerPerson = (float)$stmt->fetchColumn();
            $otherFee = round($feePerPerson * (int)$left['cnt'], 2);
            $newTotal = round((float)$left['sum_amount'] + $otherFee, 2);
            $stmt = $pdo->prepare('UPDATE work_records SET other_fee = :fee, total_amount = :total WHERE id = :id AND user_id = :uid');
            $stmt->execute(array(':fee' => $otherFee, ':total' => $newTotal, ':id' => $recordId, ':uid' => $dataUid));
        }
        json_out(0, '已删除');
    }

    $stmt = $pdo->prepare('DELETE FROM work_records WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $recordId, ':uid' => $dataUid));
    $stmt = $pdo->prepare('DELETE FROM work_record_items WHERE record_id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $recordId, ':uid' => $dataUid));
    $stmt = $pdo->prepare('DELETE FROM record_expenses WHERE record_id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $recordId, ':uid' => $dataUid));
    json_out(0, '已删除');
}

if ($action === 'upload') {
    $path = save_upload('image', 'records');
    if (!$path) { json_out(1, '图片上传失败'); }
    json_out(0, 'ok', array('path' => $path));
}

json_out(1, '未知操作');
