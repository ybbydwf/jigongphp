<?php
/**
 * 统计接口：付款 / 对账 / 考勤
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

if ($action === 'payment_summary') {
    $by = isset($_GET['by']) ? $_GET['by'] : 'project';
    if ($by === 'worker') {
        $stmt = $pdo->prepare("SELECT m.id, m.name, m.phone,
            COALESCE((SELECT SUM(i.amount) FROM work_record_items i JOIN work_records r ON r.id = i.record_id WHERE i.member_id = m.id AND r.user_id = :u1), 0)
            + COALESCE((SELECT SUM(e.amount) FROM record_expenses e JOIN work_records r2 ON r2.id = e.record_id
                        WHERE r2.user_id = :u4
                          AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r2.id AND i2.member_id = m.id)), 0) AS earn,
            COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.member_id = m.id AND p.user_id = :u2), 0) AS paid
            FROM members m WHERE m.user_id = :u3 AND m.status = 1 ORDER BY m.is_default DESC, m.id ASC");
        $stmt->execute(array(':u1' => $uid, ':u2' => $uid, ':u3' => $uid, ':u4' => $uid));
        $rows = $stmt->fetchAll();
        json_out(0, 'ok', array(
            'total_paid' => 0,
            'rows' => array_map(function ($r) {
                return array(
                    'id' => (int)$r['id'], 'name' => $r['name'], 'phone' => $r['phone'],
                    'earn' => (float)$r['earn'], 'paid' => (float)$r['paid'],
                    'unpaid' => (float)$r['earn'] - (float)$r['paid'],
                );
            }, $rows)
        ));
    }

    $stmt = $pdo->prepare("SELECT p.id, p.name,
        COALESCE((SELECT SUM(r.total_amount) FROM work_records r WHERE r.project_id = p.id AND r.user_id = :u1), 0) AS earn,
        COALESCE((SELECT SUM(pay.amount) FROM payments pay WHERE pay.project_id = p.id AND pay.user_id = :u2), 0) AS paid
        FROM projects p WHERE p.user_id = :u3 AND p.status = 1 ORDER BY p.sort_order ASC, p.id ASC");
    $stmt->execute(array(':u1' => $uid, ':u2' => $uid, ':u3' => $uid));
    $rows = $stmt->fetchAll();
    json_out(0, 'ok', array(
        'rows' => array_map(function ($r) {
            return array(
                'id' => (int)$r['id'], 'name' => $r['name'],
                'earn' => (float)$r['earn'], 'paid' => (float)$r['paid'],
                'unpaid' => (float)$r['earn'] - (float)$r['paid'],
            );
        }, $rows)
    ));
}

if ($action === 'payment_records') {
    $stmt = $pdo->prepare('SELECT pay.*, m.name AS member_name, p.name AS project_name
                           FROM payments pay
                           LEFT JOIN members m ON m.id = pay.member_id
                           LEFT JOIN projects p ON p.id = pay.project_id
                           WHERE pay.user_id = :uid
                           ORDER BY pay.pay_date DESC, pay.id DESC LIMIT 100');
    $stmt->execute(array(':uid' => $uid));
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'member_name' => $r['member_name'], 'project_name' => $r['project_name'],
            'amount' => (float)$r['amount'], 'pay_date' => $r['pay_date'], 'remark' => $r['remark'],
            'item_name' => $r['item_name'], 'pay_method' => $r['pay_method'], 'created_at' => $r['created_at'],
        );
    }, $stmt->fetchAll()));
}

/* 按人 + 项目展开的付款数据 */
if ($action === 'payment_tree') {
    $members = array();
    $stmt = $pdo->prepare('SELECT id, name, is_default FROM members WHERE user_id = :uid AND status = 1');
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $m) {
        $members[(int)$m['id']] = array('name' => $m['name'], 'is_default' => (int)$m['is_default']);
    }

    $rows = array();
    $stmt = $pdo->prepare('SELECT i.member_id, r.project_id, p.name AS project_name, SUM(i.amount) AS wage
                           FROM work_record_items i
                           JOIN work_records r ON r.id = i.record_id
                           LEFT JOIN projects p ON p.id = r.project_id
                           WHERE i.user_id = :u1
                           GROUP BY i.member_id, r.project_id, p.name');
    $stmt->execute(array(':u1' => $uid));
    foreach ($stmt->fetchAll() as $r) {
        $key = (int)$r['member_id'] . '|' . (int)$r['project_id'];
        $rows[$key] = array(
            'member_id' => (int)$r['member_id'], 'project_id' => (int)$r['project_id'],
            'project_name' => $r['project_name'] ? $r['project_name'] : '未选项目',
            'earn' => (float)$r['wage'], 'paid' => 0,
        );
    }

    $stmt = $pdo->prepare('SELECT i.member_id, r.project_id, SUM(e.amount) AS fee
                           FROM record_expenses e
                           JOIN work_records r ON r.id = e.record_id
                           JOIN (SELECT DISTINCT record_id, member_id FROM work_record_items) i ON i.record_id = r.id
                           JOIN members m ON m.id = i.member_id AND m.user_id = :u2
                           WHERE e.user_id = :u1
                           GROUP BY i.member_id, r.project_id');
    $stmt->execute(array(':u1' => $uid, ':u2' => $uid));
    foreach ($stmt->fetchAll() as $r) {
        $key = (int)$r['member_id'] . '|' . (int)$r['project_id'];
        if (!isset($rows[$key])) {
            $rows[$key] = array(
                'member_id' => (int)$r['member_id'], 'project_id' => (int)$r['project_id'],
                'project_name' => (int)$r['project_id'] > 0 ? '' : '未选项目',
                'earn' => 0, 'paid' => 0,
            );
        }
        $rows[$key]['earn'] += (float)$r['fee'];
    }

    $stmt = $pdo->prepare('SELECT member_id, project_id, SUM(amount) AS paid FROM payments WHERE user_id = :uid GROUP BY member_id, project_id');
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $r) {
        $key = (int)$r['member_id'] . '|' . (int)$r['project_id'];
        if (!isset($rows[$key])) {
            $rows[$key] = array(
                'member_id' => (int)$r['member_id'], 'project_id' => (int)$r['project_id'],
                'project_name' => (int)$r['project_id'] > 0 ? '' : '未选项目',
                'earn' => 0, 'paid' => 0,
            );
        }
        $rows[$key]['paid'] += (float)$r['paid'];
    }

    $out = array();
    $total = 0;
    foreach ($rows as $r) {
        $mid = $r['member_id'];
        if (!isset($members[$mid])) { continue; }
        $unpaid = $r['earn'] - $r['paid'];
        $total += $unpaid;
        $out[] = array(
            'member_id' => $mid, 'member_name' => $members[$mid]['name'],
            'is_default' => $members[$mid]['is_default'],
            'project_id' => $r['project_id'],
            'project_name' => $r['project_name'] !== '' ? $r['project_name'] : '未选项目',
            'earn' => $r['earn'], 'paid' => $r['paid'], 'unpaid' => $unpaid,
        );
    }
    usort($out, function ($a, $b) {
        if ($a['is_default'] !== $b['is_default']) { return $b['is_default'] - $a['is_default']; }
        if ($a['member_id'] !== $b['member_id']) { return $a['member_id'] - $b['member_id']; }
        return $a['project_id'] - $b['project_id'];
    });
    json_out(0, 'ok', array('rows' => $out, 'total_unpaid' => $total));
}

if ($action === 'payment_add') {
    $memberId = isset($input['member_id']) ? (int)$input['member_id'] : 0;
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $amount = isset($input['amount']) ? round((float)$input['amount'], 2) : 0;
    $date = isset($input['pay_date']) ? $input['pay_date'] : date('Y-m-d');
    $remark = isset($input['remark']) ? mb_substr(trim($input['remark']), 0, 200) : '';
    $itemName = isset($input['item_name']) ? mb_substr(trim($input['item_name']), 0, 30) : '工资';
    $payMethod = isset($input['pay_method']) ? mb_substr(trim($input['pay_method']), 0, 20) : '银行转账';
    if ($itemName === '') { $itemName = '工资'; }
    if ($payMethod === '') { $payMethod = '银行转账'; }
    if ($amount <= 0) { json_out(1, '请输入付款金额'); }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $date = date('Y-m-d'); }

    $stmt = $pdo->prepare('SELECT id FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
    $stmt->execute(array(':id' => $memberId, ':uid' => $uid));
    if (!$stmt->fetch()) { json_out(1, '成员不存在'); }
    if ($projectId > 0) {
        $stmt = $pdo->prepare('SELECT id FROM projects WHERE id = :id AND user_id = :uid LIMIT 1');
        $stmt->execute(array(':id' => $projectId, ':uid' => $uid));
        if (!$stmt->fetch()) { json_out(1, '项目不存在'); }
    }

    // 校验本次付款不能超过未付
    $pCond = $projectId > 0 ? ' AND r.project_id = :p1' : '';
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(i.amount), 0) FROM work_record_items i
                           JOIN work_records r ON r.id = i.record_id
                           WHERE i.member_id = :m1 AND r.user_id = :u1' . $pCond);
    $p = array(':m1' => $memberId, ':u1' => $uid);
    if ($projectId > 0) { $p[':p1'] = $projectId; }
    $stmt->execute($p);
    $earn = (float)$stmt->fetchColumn();

    $fCond = $projectId > 0 ? ' AND r.project_id = :p2' : '';
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(e.amount), 0) FROM record_expenses e
                           JOIN work_records r ON r.id = e.record_id
                           WHERE e.user_id = :u2' . $fCond . '
                             AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r.id AND i2.member_id = :m2)');
    $fp = array(':u2' => $uid, ':m2' => $memberId);
    if ($projectId > 0) { $fp[':p2'] = $projectId; }
    $stmt->execute($fp);
    $earn += (float)$stmt->fetchColumn();

    $payCond = $projectId > 0 ? ' AND project_id = :p3' : '';
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE user_id = :u3 AND member_id = :m3' . $payCond);
    $pp = array(':u3' => $uid, ':m3' => $memberId);
    if ($projectId > 0) { $pp[':p3'] = $projectId; }
    $stmt->execute($pp);
    $paid = (float)$stmt->fetchColumn();

    $unpaid = $earn - $paid;
    if ($amount > $unpaid + 0.005) {
        json_out(1, '付款金额不能超过未付 ' . money_text($unpaid) . ' 元');
    }

    $stmt = $pdo->prepare('INSERT INTO payments (user_id, project_id, member_id, amount, pay_date, remark, item_name, pay_method)
                           VALUES (:uid, :pid, :mid, :amt, :d, :r, :item, :method)');
    $stmt->execute(array(':uid' => $uid, ':pid' => $projectId, ':mid' => $memberId, ':amt' => $amount,
        ':d' => $date, ':r' => $remark, ':item' => $itemName, ':method' => $payMethod));
    json_out(0, '付款成功');
}

if ($action === 'payment_delete') {
    $id = isset($input['id']) ? (int)$input['id'] : 0;
    $stmt = $pdo->prepare('DELETE FROM payments WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '已删除');
}

if ($action === 'reconcile') {
    $by = isset($_GET['by']) ? $_GET['by'] : 'member';
    $month = isset($_GET['month']) ? $_GET['month'] : '';
    $from = $month ? $month . '-01' : '2000-01-01';
    $to = $month ? date('Y-m-t', strtotime($from)) : '2099-12-31';

    if ($by === 'project') {
        $stmt = $pdo->prepare("SELECT p.id, p.name,
            COALESCE((SELECT SUM(r.total_amount) FROM work_records r WHERE r.project_id = p.id AND r.user_id = :u1 AND r.work_date BETWEEN :f1 AND :t1), 0) AS earn,
            COALESCE((SELECT SUM(pay.amount) FROM payments pay WHERE pay.project_id = p.id AND pay.user_id = :u2 AND pay.pay_date BETWEEN :f2 AND :t2), 0) AS paid
            FROM projects p WHERE p.user_id = :u3 ORDER BY p.id ASC");
        $stmt->execute(array(':u1' => $uid, ':u2' => $uid, ':u3' => $uid, ':f1' => $from, ':t1' => $to, ':f2' => $from, ':t2' => $to));
        $rows = $stmt->fetchAll();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array('id' => (int)$r['id'], 'name' => $r['name'], 'sub' => '',
                'earn' => (float)$r['earn'], 'paid' => (float)$r['paid'], 'unpaid' => (float)$r['earn'] - (float)$r['paid']);
        }
        json_out(0, 'ok', $out);
    }

    $stmt = $pdo->prepare("SELECT m.id, m.name, m.phone, m.job_type,
        COALESCE((SELECT SUM(i.amount) FROM work_record_items i JOIN work_records r ON r.id = i.record_id WHERE i.member_id = m.id AND r.user_id = :u1 AND r.work_date BETWEEN :f1 AND :t1), 0)
        + COALESCE((SELECT SUM(e.amount) FROM record_expenses e JOIN work_records r2 ON r2.id = e.record_id
                    WHERE r2.user_id = :u4 AND r2.work_date BETWEEN :f4 AND :t4
                      AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r2.id AND i2.member_id = m.id)), 0) AS earn,
        COALESCE((SELECT SUM(pay.amount) FROM payments pay WHERE pay.member_id = m.id AND pay.user_id = :u2 AND pay.pay_date BETWEEN :f2 AND :t2), 0) AS paid
        FROM members m WHERE m.user_id = :u3 AND m.status = 1 ORDER BY m.is_default DESC, m.id ASC");
    $stmt->execute(array(':u1' => $uid, ':u2' => $uid, ':u3' => $uid, ':u4' => $uid,
        ':f1' => $from, ':t1' => $to, ':f2' => $from, ':t2' => $to, ':f4' => $from, ':t4' => $to));
    $rows = $stmt->fetchAll();
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'name' => $r['name'], 'sub' => $r['phone'],
            'job' => $r['job_type'],
            'earn' => (float)$r['earn'], 'paid' => (float)$r['paid'],
            'unpaid' => (float)$r['earn'] - (float)$r['paid'],
        );
    }, $rows));
}

if ($action === 'attendance') {
    $month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = date('Y-m'); }
    $days = (int)date('t', strtotime($month . '-01'));
    $first = $month . '-01';
    $last = $month . '-' . str_pad($days, 2, '0', STR_PAD_LEFT);
    $project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

    $stmt = $pdo->prepare('SELECT m.id, m.name, m.job_type FROM members m WHERE m.user_id = :uid AND m.status = 1 ORDER BY m.is_default DESC, m.id ASC');
    $stmt->execute(array(':uid' => $uid));
    $members = $stmt->fetchAll();

    $sql = 'SELECT i.member_id, r.work_date, i.work_qty, i.overtime_qty
            FROM work_record_items i
            JOIN work_records r ON r.id = i.record_id
            WHERE r.user_id = :uid AND r.work_date BETWEEN :f AND :t';
    $params = array(':uid' => $uid, ':f' => $first, ':t' => $last);
    if ($project_id > 0) {
        $sql .= ' AND r.project_id = :pid';
        $params[':pid'] = $project_id;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cells = array();
    foreach ($stmt->fetchAll() as $row) {
        $d = (int)substr($row['work_date'], 8, 2);
        $mid = (int)$row['member_id'];
        if (!isset($cells[$mid])) { $cells[$mid] = array(); }
        if (!isset($cells[$mid][$d])) { $cells[$mid][$d] = array('q' => 0, 'ot' => 0); }
        $cells[$mid][$d]['q'] += (float)$row['work_qty'];
        $cells[$mid][$d]['ot'] += (float)$row['overtime_qty'];
    }

    // 本月付款（可按项目过滤）
    $paySql = 'SELECT member_id, SUM(amount) AS amt FROM payments
               WHERE user_id = :uid AND pay_date BETWEEN :f AND :t';
    $payParams = array(':uid' => $uid, ':f' => $first, ':t' => $last);
    if ($project_id > 0) {
        $paySql .= ' AND project_id = :pid';
        $payParams[':pid'] = $project_id;
    }
    $paySql .= ' GROUP BY member_id';
    $stmt = $pdo->prepare($paySql);
    $stmt->execute($payParams);
    $payMap = array();
    foreach ($stmt->fetchAll() as $row) {
        $payMap[(int)$row['member_id']] = (float)$row['amt'];
    }

    $out = array();
    $payTotal = 0;
    $totals = array_fill(1, $days, array('q' => 0, 'ot' => 0));
    foreach ($members as $m) {
        $mid = (int)$m['id'];
        $row = array('id' => $mid, 'name' => $m['name'], 'days' => array(), 'sum_q' => 0, 'sum_ot' => 0,
            'pay_amount' => isset($payMap[$mid]) ? $payMap[$mid] : 0);
        for ($d = 1; $d <= $days; $d++) {
            $c = isset($cells[$mid][$d]) ? $cells[$mid][$d] : null;
            $row['days'][$d] = $c ? array('q' => $c['q'], 'ot' => $c['ot']) : null;
            if ($c) {
                $row['sum_q'] += $c['q'];
                $row['sum_ot'] += $c['ot'];
                $totals[$d]['q'] += $c['q'];
                $totals[$d]['ot'] += $c['ot'];
            }
        }
        $payTotal += $row['pay_amount'];
        $out[] = $row;
    }

    json_out(0, 'ok', array('month' => $month, 'days' => $days, 'project_id' => $project_id,
        'members' => $out, 'totals' => array_values($totals), 'pay_total' => $payTotal));
}

json_out(1, '未知操作');
