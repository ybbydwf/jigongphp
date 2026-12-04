-- 记工 H5 建表脚本（安装程序自动执行）
-- 与 jigong123 当前数据库结构一致：13 张表，含共享、记工待确认、成员报名

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(20) NOT NULL COMMENT '用户名',
  `phone` char(11) NOT NULL COMMENT '手机号',
  `password` varchar(255) NOT NULL COMMENT '密码哈希',
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`),
  UNIQUE KEY `uk_users_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

CREATE TABLE IF NOT EXISTS `members` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL DEFAULT '0' COMMENT '所属项目ID',
  `name` varchar(50) NOT NULL COMMENT '姓名',
  `phone` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号',
  `job_type` varchar(30) NOT NULL DEFAULT '' COMMENT '工种',
  `wage` decimal(10,2) DEFAULT '0.00' COMMENT '日工资',
  `id_card` varchar(20) DEFAULT '' COMMENT '身份证号',
  `id_card_front` varchar(255) DEFAULT '' COMMENT '身份证正面',
  `id_card_back` varchar(255) DEFAULT '' COMMENT '身份证反面',
  `bank_card` varchar(30) DEFAULT '' COMMENT '银行卡号',
  `bank_name` varchar(100) DEFAULT '' COMMENT '开户行',
  `bank_code` varchar(30) DEFAULT '' COMMENT '支付行号',
  `bank_card_photo` varchar(255) DEFAULT '' COMMENT '银行卡照片',
  `avatar` varchar(255) DEFAULT NULL COMMENT '头像地址',
  `is_default` tinyint(1) NOT NULL DEFAULT '0' COMMENT '默认成员（登录用户）',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属注册用户id',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '1正常 0删除',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='成员';

CREATE TABLE IF NOT EXISTS `projects` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属注册用户id',
  `name` varchar(100) NOT NULL COMMENT '项目名称',
  `leader` varchar(50) NOT NULL DEFAULT '' COMMENT '班组长',
  `leader_phone` varchar(20) DEFAULT '' COMMENT '班组长电话',
  `wage` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '点工日工价（元/工）',
  `unpaid_amount` decimal(10,2) DEFAULT '0.00' COMMENT '未付工钱',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '1启用 0停用',
  `remind` tinyint(1) NOT NULL DEFAULT '0' COMMENT '记工提醒',
  `hidden` tinyint(1) NOT NULL DEFAULT '0' COMMENT '隐藏项目',
  `sort_order` int(11) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='项目';

CREATE TABLE IF NOT EXISTS `job_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL DEFAULT '0' COMMENT '所属项目',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属注册用户id',
  `name` varchar(30) NOT NULL DEFAULT '' COMMENT '工种名称',
  `daily_wage` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '每天工资',
  `hours_per_unit` decimal(4,2) NOT NULL DEFAULT '10.00',
  `overtime_rate` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '加班元每小时',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_name` (`user_id`,`name`),
  KEY `idx_project` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='工种及日工资';

CREATE TABLE IF NOT EXISTS `work_records` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属注册用户id',
  `project_id` int(10) unsigned NOT NULL COMMENT '项目ID',
  `work_date` date NOT NULL COMMENT '日期',
  `work_type` varchar(20) NOT NULL DEFAULT 'point' COMMENT 'point点工 hour小时工 piece计量 short短工',
  `piece_content` varchar(100) DEFAULT '' COMMENT '计件工作内容',
  `piece_price` decimal(10,2) DEFAULT '0.00' COMMENT '计件单价',
  `piece_qty` decimal(10,2) DEFAULT '0.00' COMMENT '计件数量',
  `short_wage` decimal(10,2) DEFAULT '0.00' COMMENT '短工工钱',
  `overtime` decimal(4,2) NOT NULL DEFAULT '0.00' COMMENT '加班小时',
  `other_fee` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '其他费用合计',
  `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '备注',
  `images` text COMMENT '备注图片(JSON)',
  `status` tinyint(4) NOT NULL DEFAULT '1' COMMENT '0待确认 1已确认 2已驳回',
  `operator_uid` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '记录人账号',
  `confirmed_at` datetime DEFAULT NULL COMMENT '确认时间',
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '合计金额',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project_date` (`project_id`,`work_date`),
  KEY `idx_type_date` (`work_type`,`work_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='记工单';

CREATE TABLE IF NOT EXISTS `work_record_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属注册用户id',
  `record_id` int(10) unsigned NOT NULL COMMENT '记工单ID',
  `member_id` int(10) unsigned NOT NULL COMMENT '成员ID',
  `attendance` varchar(20) NOT NULL DEFAULT 'full' COMMENT 'full整工 half_am上午 half_pm下午 rest休息 custom自定义',
  `work_qty` decimal(5,2) NOT NULL DEFAULT '0.00' COMMENT '工数',
  `overtime_qty` decimal(4,2) NOT NULL DEFAULT '0.00' COMMENT '加班小时',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '该成员金额',
  PRIMARY KEY (`id`),
  KEY `idx_record` (`record_id`),
  KEY `idx_member` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='记工单明细';

CREATE TABLE IF NOT EXISTS `record_expenses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属注册用户id',
  `record_id` int(10) unsigned NOT NULL COMMENT '记工单ID',
  `title` varchar(100) NOT NULL COMMENT '费用名称',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '金额',
  PRIMARY KEY (`id`),
  KEY `idx_record` (`record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='记工其他费用';

CREATE TABLE IF NOT EXISTS `payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0',
  `project_id` int(10) unsigned NOT NULL DEFAULT '0',
  `member_id` int(10) unsigned NOT NULL DEFAULT '0',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `pay_date` date NOT NULL,
  `remark` varchar(255) NOT NULL DEFAULT '',
  `item_name` varchar(30) NOT NULL DEFAULT '工资',
  `pay_method` varchar(20) NOT NULL DEFAULT '银行转账',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_member` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='付款记录';

CREATE TABLE IF NOT EXISTS `messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0',
  `title` varchar(100) NOT NULL DEFAULT '',
  `content` varchar(500) NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='消息通知';

CREATE TABLE IF NOT EXISTS `shares` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0',
  `project_id` int(10) unsigned NOT NULL DEFAULT '0',
  `type` varchar(20) NOT NULL DEFAULT 'invite',
  `code` varchar(20) NOT NULL DEFAULT '',
  `joiner_uid` int(10) unsigned NOT NULL DEFAULT '0',
  `joined_at` datetime DEFAULT NULL,
  `target_phone` varchar(20) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='共享与代班';

CREATE TABLE IF NOT EXISTS `project_access` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` int(10) unsigned NOT NULL DEFAULT '0',
  `owner_uid` int(10) unsigned NOT NULL DEFAULT '0',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0',
  `role` varchar(20) NOT NULL DEFAULT 'share',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_project` (`user_id`,`project_id`),
  KEY `idx_project` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='项目共享权限';

CREATE TABLE IF NOT EXISTS `member_invites` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT '0',
  `project_id` int(10) unsigned NOT NULL DEFAULT '0',
  `code` varchar(20) NOT NULL DEFAULT '',
  `status` varchar(10) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  UNIQUE KEY `uk_user_project` (`user_id`,`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='成员报名链接';

CREATE TABLE IF NOT EXISTS `member_applications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `invite_id` int(10) unsigned NOT NULL DEFAULT '0',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0',
  `project_id` int(10) unsigned NOT NULL DEFAULT '0',
  `name` varchar(20) NOT NULL DEFAULT '',
  `phone` varchar(11) NOT NULL DEFAULT '',
  `job_type` varchar(20) NOT NULL DEFAULT '',
  `id_card` varchar(18) NOT NULL DEFAULT '',
  `bank_card` varchar(30) NOT NULL DEFAULT '',
  `bank_name` varchar(100) NOT NULL DEFAULT '',
  `bank_code` varchar(30) NOT NULL DEFAULT '',
  `bank_card_photo` varchar(255) NOT NULL DEFAULT '',
  `id_card_front` varchar(255) NOT NULL DEFAULT '',
  `id_card_back` varchar(255) NOT NULL DEFAULT '',
  `status` tinyint(4) NOT NULL DEFAULT '0' COMMENT '0待确认 1已通过 2已驳回',
  `member_id` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `confirmed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_status` (`user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='成员报名待确认';
