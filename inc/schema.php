<?php
/**
 * 自动建表 / 补字段（幂等）
 */
require_once __DIR__ . '/db.php';

function table_exists($table)
{
    $stmt = db()->query('SHOW TABLES LIKE ' . db()->quote($table));
    return (bool)$stmt->fetchColumn();
}

function column_exists($table, $column)
{
    $stmt = db()->query("SHOW COLUMNS FROM `$table` LIKE " . db()->quote($column));
    return (bool)$stmt->fetch();
}

function ensure_schema()
{
    $pdo = db();

    // ---------- 付款记录 ----------
    if (!table_exists('payments')) {
        $pdo->exec("CREATE TABLE `payments` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `project_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `member_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `pay_date` DATE NOT NULL,
            `remark` VARCHAR(255) NOT NULL DEFAULT '',
            `item_name` VARCHAR(30) NOT NULL DEFAULT '工资',
            `pay_method` VARCHAR(20) NOT NULL DEFAULT '银行转账',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_user` (`user_id`),
            KEY `idx_member` (`member_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='付款记录'");
    }
    if (!column_exists('payments', 'item_name')) {
        $pdo->exec("ALTER TABLE `payments` ADD COLUMN `item_name` VARCHAR(30) NOT NULL DEFAULT '工资' AFTER `remark`");
    }
    if (!column_exists('payments', 'pay_method')) {
        $pdo->exec("ALTER TABLE `payments` ADD COLUMN `pay_method` VARCHAR(20) NOT NULL DEFAULT '银行转账' AFTER `item_name`");
    }

    // ---------- 消息 ----------
    if (!table_exists('messages')) {
        $pdo->exec("CREATE TABLE `messages` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `title` VARCHAR(100) NOT NULL DEFAULT '',
            `content` VARCHAR(500) NOT NULL DEFAULT '',
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='消息通知'");
    }

    // ---------- 共享 / 代班 ----------
    if (!table_exists('shares')) {
        $pdo->exec("CREATE TABLE `shares` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `project_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `type` VARCHAR(20) NOT NULL DEFAULT 'invite',
            `code` VARCHAR(20) NOT NULL DEFAULT '',
            `target_phone` VARCHAR(20) NOT NULL DEFAULT '',
            `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_user` (`user_id`),
            KEY `idx_code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='共享与代班'");
    }

    // 共享邀请：记录加入者
    if (!column_exists('shares', 'joiner_uid')) {
        $pdo->exec("ALTER TABLE `shares` ADD COLUMN `joiner_uid` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `code`");
    }
    if (!column_exists('shares', 'joined_at')) {
        $pdo->exec("ALTER TABLE `shares` ADD COLUMN `joined_at` DATETIME NULL AFTER `joiner_uid`");
    }

    // ---------- 项目共享权限 ----------
    if (!table_exists('project_access')) {
        $pdo->exec("CREATE TABLE `project_access` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `project_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `owner_uid` INT UNSIGNED NOT NULL DEFAULT 0,
            `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `role` VARCHAR(20) NOT NULL DEFAULT 'share',
            `status` VARCHAR(20) NOT NULL DEFAULT 'active',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_user_project` (`user_id`, `project_id`),
            KEY `idx_project` (`project_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='项目共享权限'");
    }

    // ---------- 成员报名：项目专属填写链接 + 待确认 ----------
    if (!table_exists('member_invites')) {
        $pdo->exec("CREATE TABLE `member_invites` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `project_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `code` VARCHAR(20) NOT NULL DEFAULT '',
            `status` VARCHAR(10) NOT NULL DEFAULT 'active',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_code` (`code`),
            UNIQUE KEY `uk_user_project` (`user_id`, `project_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='成员报名链接'");
    }
    if (!table_exists('member_applications')) {
        $pdo->exec("CREATE TABLE `member_applications` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `invite_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `project_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `name` VARCHAR(20) NOT NULL DEFAULT '',
            `phone` VARCHAR(11) NOT NULL DEFAULT '',
            `job_type` VARCHAR(20) NOT NULL DEFAULT '',
            `id_card` VARCHAR(18) NOT NULL DEFAULT '',
            `bank_card` VARCHAR(30) NOT NULL DEFAULT '',
            `bank_name` VARCHAR(100) NOT NULL DEFAULT '',
            `bank_code` VARCHAR(30) NOT NULL DEFAULT '',
            `status` TINYINT NOT NULL DEFAULT 0 COMMENT '0待确认 1已通过 2已驳回',
            `member_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `confirmed_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_user_status` (`user_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='成员报名待确认'");
    }
    if (!column_exists('member_applications', 'bank_card_photo')) {
        $pdo->exec("ALTER TABLE `member_applications` ADD COLUMN `bank_card_photo` VARCHAR(255) NOT NULL DEFAULT '' AFTER `bank_code`");
    }
    if (!column_exists('member_applications', 'id_card_front')) {
        $pdo->exec("ALTER TABLE `member_applications` ADD COLUMN `id_card_front` VARCHAR(255) NOT NULL DEFAULT '' AFTER `bank_card_photo`");
    }
    if (!column_exists('member_applications', 'id_card_back')) {
        $pdo->exec("ALTER TABLE `member_applications` ADD COLUMN `id_card_back` VARCHAR(255) NOT NULL DEFAULT '' AFTER `id_card_front`");
    }

    // ---------- 用户资料 ----------
    if (!column_exists('users', 'avatar')) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(255) NULL AFTER `password`");
    }

    // ---------- 记工记录补充字段 ----------
    if (!column_exists('work_records', 'images')) {
        $pdo->exec("ALTER TABLE `work_records` ADD COLUMN `images` TEXT NULL COMMENT '备注图片(JSON)' AFTER `remark`");
    }
    // 确认状态：0=待确认 1=已确认 2=已驳回，历史记录默认已确认
    if (!column_exists('work_records', 'status')) {
        $pdo->exec("ALTER TABLE `work_records` ADD COLUMN `status` TINYINT NOT NULL DEFAULT 1 COMMENT '0待确认 1已确认 2已驳回' AFTER `images`");
    }
    if (!column_exists('work_records', 'operator_uid')) {
        $pdo->exec("ALTER TABLE `work_records` ADD COLUMN `operator_uid` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '记录人账号' AFTER `status`");
    }
    if (!column_exists('work_records', 'confirmed_at')) {
        $pdo->exec("ALTER TABLE `work_records` ADD COLUMN `confirmed_at` DATETIME NULL COMMENT '确认时间' AFTER `operator_uid`");
    }
    if (!column_exists('work_records', 'piece_content')) {
        $pdo->exec("ALTER TABLE `work_records` ADD COLUMN `piece_content` VARCHAR(100) NULL AFTER `work_type`");
    }

    // ---------- 工种：计工时长（几小时算1个工） ----------
    if (table_exists('job_types') && !column_exists('job_types', 'hours_per_unit')) {
        $pdo->exec("ALTER TABLE `job_types` ADD COLUMN `hours_per_unit` DECIMAL(4,2) NOT NULL DEFAULT 10.00 AFTER `daily_wage`");
    }

    // ---------- 成员：银行卡与证件照片 ----------
    if (table_exists('members')) {
        $memberCols = array(
            'bank_card' => 'VARCHAR(30) NULL',
            'bank_name' => 'VARCHAR(100) NULL',
            'bank_code' => 'VARCHAR(30) NULL',
            'bank_card_photo' => 'VARCHAR(255) NULL',
            'id_card_front' => 'VARCHAR(255) NULL',
            'id_card_back' => 'VARCHAR(255) NULL',
        );
        foreach ($memberCols as $col => $def) {
            if (!column_exists('members', $col)) {
                $pdo->exec("ALTER TABLE `members` ADD COLUMN `$col` $def");
            }
        }
    }

    // ---------- 项目字段 ----------
    if (!column_exists('projects', 'remind')) {
        $pdo->exec("ALTER TABLE `projects` ADD COLUMN `remind` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`");
    }
    if (!column_exists('projects', 'hidden')) {
        $pdo->exec("ALTER TABLE `projects` ADD COLUMN `hidden` TINYINT(1) NOT NULL DEFAULT 0 AFTER `remind`");
    }
    if (!column_exists('projects', 'sort_order')) {
        $pdo->exec("ALTER TABLE `projects` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `hidden`");
    }
}

/** 为新用户创建默认成员（本人） */
function ensure_default_member($uid, $username, $phone)
{
    $stmt = db()->prepare('SELECT id FROM members WHERE user_id = :uid AND status = 1 ORDER BY id ASC LIMIT 1');
    $stmt->execute(array(':uid' => $uid));
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $stmt = db()->prepare('INSERT INTO members (user_id, name, phone, job_type, is_default, status) VALUES (:uid, :name, :phone, :job, 1, 1)');
    $stmt->execute(array(':uid' => $uid, ':name' => $username, ':phone' => $phone, ':job' => ''));
    return (int)db()->lastInsertId();
}
