-- ============================================================================
-- QLCV - Hệ thống quản lý công việc (bản đã rà soát)
-- MySQL 8.0.16+ hoặc MariaDB 10.4+; InnoDB; utf8mb4.
--
-- CÀI ĐẶT MỚI:
--   mysql -u root -p < database.sql
-- Hoặc import bằng phpMyAdmin.
--
-- CẢNH BÁO:
--   Đây là script CÀI ĐẶT MỚI. Nó DROP các bảng QLCV cùng tên trước khi tạo lại,
--   do đó sẽ XÓA dữ liệu cũ trong database qlcv. Sao lưu trước khi chạy.
--   Tài khoản mẫu đều dùng mật khẩu Admin@123 (nếu hash mẫu tương ứng đúng).
--   Không dùng tài khoản mẫu trên môi trường thật. Tạo admin riêng bằng:
--   php tools/create_admin.php
--
-- Ghi chú quan trọng:
--   Một số quy tắc liên bảng (owner phải là project_member, tin đã đọc phải
--   thuộc đúng conversation, completed_at khớp status) cần được kiểm tra trong
--   transaction ở tầng PHP. CHECK/FOREIGN KEY thông thường không thể biểu diễn
--   đầy đủ các quy tắc này trên cả MySQL và MariaDB.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `qlcv1`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `qlcv1`;

SET NAMES utf8mb4;

-- Drop theo thứ tự bảng con trước, không cần tắt FOREIGN_KEY_CHECKS.
DROP TABLE IF EXISTS
  `message_attachments`,
  `messages`,
  `conversation_participants`,
  `conversations`,
  `activity_logs`,
  `notifications`,
  `task_comments`,
  `task_checklist_items`,
  `tasks`,
  `project_members`,
  `projects`,
  `category_translations`,
  `categories`,
  `password_resets`,
  `login_attempts`,
  `users`;

-- ----------------------------------------------------------------------------
-- Người dùng và xác thực
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(30)  NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(100) NOT NULL,
  `phone`         VARCHAR(30)  NULL,
  `role`          ENUM('admin','support','user') NOT NULL DEFAULT 'user',
  `status`        ENUM('active','locked') NOT NULL DEFAULT 'active',
  `language`      CHAR(2)      NOT NULL DEFAULT 'vi',
  `theme`         VARCHAR(10)  NOT NULL DEFAULT 'light',
  `chat_sound`    TINYINT(1)   NOT NULL DEFAULT 1,
  `last_seen_at`  DATETIME     NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`,`status`),
  KEY `idx_users_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier`   VARCHAR(190) NOT NULL,
  `ip_address`   VARCHAR(45)  NOT NULL,
  `attempted_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_identifier` (`identifier`,`attempted_at`),
  KEY `idx_attempts_ip` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64)     NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  `used_at`    DATETIME     NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_resets_token` (`token_hash`),
  KEY `idx_resets_user` (`user_id`),
  KEY `idx_resets_expiry` (`expires_at`,`used_at`),
  CONSTRAINT `fk_resets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Danh mục và bản dịch
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `color`      VARCHAR(7)   NOT NULL DEFAULT '#4f46e5',
  `sort_order` INT          NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_categories_active` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `category_translations` (
  `category_id` INT UNSIGNED NOT NULL,
  `lang`        CHAR(2)      NOT NULL,
  `name`        VARCHAR(80)  NOT NULL,
  PRIMARY KEY (`category_id`,`lang`),
  CONSTRAINT `fk_cattr_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Dự án và thành viên
-- ----------------------------------------------------------------------------
CREATE TABLE `projects` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_id`    INT UNSIGNED NOT NULL,
  `name`        VARCHAR(120) NOT NULL,
  `description` TEXT         NULL,
  `color`       VARCHAR(7)   NOT NULL DEFAULT '#4f46e5',
  `status`      ENUM('active','archived') NOT NULL DEFAULT 'active',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_projects_owner` (`owner_id`),
  KEY `idx_projects_status` (`status`),
  CONSTRAINT `fk_projects_owner`
    FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_members` (
  `project_id` INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `role`       ENUM('owner','member') NOT NULL DEFAULT 'member',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`project_id`,`user_id`),
  KEY `idx_pm_user` (`user_id`),
  KEY `idx_pm_project_role` (`project_id`,`role`),
  CONSTRAINT `fk_pm_project`
    FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pm_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Công việc
-- ----------------------------------------------------------------------------
CREATE TABLE `tasks` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`    INT UNSIGNED NULL,
  `category_id`   INT UNSIGNED NULL,
  `creator_id`    INT UNSIGNED NOT NULL,
  `assignee_id`   INT UNSIGNED NULL,
  `title`         VARCHAR(200) NOT NULL,
  `description`   TEXT         NULL,
  `status`        ENUM('todo','in_progress','review','done') NOT NULL DEFAULT 'todo',
  `priority`      ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `due_date`      DATE         NULL,
  `completed_at`  DATETIME     NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasks_assignee_status` (`assignee_id`,`status`),
  KEY `idx_tasks_creator` (`creator_id`),
  KEY `idx_tasks_project_status` (`project_id`,`status`),
  KEY `idx_tasks_due` (`due_date`),
  KEY `idx_tasks_status_created` (`status`,`created_at`),
  KEY `idx_tasks_completed` (`completed_at`),
  KEY `idx_tasks_category` (`category_id`),
  CONSTRAINT `fk_tasks_project`
    FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasks_creator`
    FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_assignee`
    FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `task_checklist_items` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id`    INT UNSIGNED NOT NULL,
  `content`    VARCHAR(255) NOT NULL,
  `is_done`    TINYINT(1)   NOT NULL DEFAULT 0,
  `sort_order` INT          NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_checklist_task` (`task_id`,`sort_order`),
  CONSTRAINT `fk_checklist_task`
    FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `task_comments` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id`    INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `body`       TEXT         NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_task` (`task_id`,`created_at`),
  KEY `idx_comments_user` (`user_id`),
  CONSTRAINT `fk_comments_task`
    FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Thông báo và nhật ký hoạt động
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `type`       VARCHAR(40)  NOT NULL,
  `data`       JSON         NULL,
  `link`       VARCHAR(255) NULL,
  `read_at`    DATETIME     NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`,`read_at`,`created_at`),
  CONSTRAINT `fk_notif_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NULL,
  `action`      VARCHAR(60)  NOT NULL,
  `entity_type` VARCHAR(30)  NULL,
  `entity_id`   INT UNSIGNED NULL,
  `details`     JSON         NULL,
  `ip_address`  VARCHAR(45)  NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_created` (`created_at`),
  KEY `idx_logs_user` (`user_id`,`created_at`),
  KEY `idx_logs_action` (`action`),
  KEY `idx_logs_entity` (`entity_type`,`entity_id`),
  CONSTRAINT `fk_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Chatbox
-- ----------------------------------------------------------------------------
CREATE TABLE `conversations` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`            ENUM('direct','support') NOT NULL,
  `direct_key`      VARCHAR(25)  NULL COMMENT 'min(userA,userB)-max(userA,userB), chỉ dùng cho direct',
  `subject`         VARCHAR(150) NULL,
  `created_by`      INT UNSIGNED NOT NULL,
  `assigned_to`     INT UNSIGNED NULL COMMENT 'Nhân viên hỗ trợ phụ trách',
  `status`          ENUM('open','pending','closed') NOT NULL DEFAULT 'open',
  `last_message_at` DATETIME     NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conv_direct_key` (`direct_key`),
  KEY `idx_conv_type_status` (`type`,`status`),
  KEY `idx_conv_last` (`last_message_at`),
  KEY `idx_conv_created_by` (`created_by`),
  KEY `idx_conv_assigned` (`assigned_to`),
  CONSTRAINT `fk_conv_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_conv_assigned`
    FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `conversation_participants` (
  `conversation_id`      INT UNSIGNED    NOT NULL,
  `user_id`              INT UNSIGNED    NOT NULL,
  `last_read_message_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `is_archived`          TINYINT(1)      NOT NULL DEFAULT 0,
  `joined_at`            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`conversation_id`,`user_id`),
  KEY `idx_cp_user` (`user_id`,`is_archived`),
  KEY `idx_cp_read` (`conversation_id`,`last_read_message_id`),
  CONSTRAINT `fk_cp_conv`
    FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED    NOT NULL,
  `sender_id`       INT UNSIGNED    NOT NULL,
  `body`            TEXT            NULL,
  `client_uuid`     CHAR(36)        NULL COMMENT 'UUID do client để chống gửi trùng',
  `deleted_at`      DATETIME        NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_msg_client` (`conversation_id`,`sender_id`,`client_uuid`),
  KEY `idx_msg_conv_id` (`conversation_id`,`id`),
  KEY `idx_msg_sender` (`sender_id`,`created_at`),
  CONSTRAINT `fk_msg_conv`
    FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `message_attachments` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_id`    BIGINT UNSIGNED NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name`   VARCHAR(64)  NOT NULL,
  `mime_type`     VARCHAR(100) NOT NULL,
  `file_size`     BIGINT UNSIGNED NOT NULL,
  `is_image`      TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_att_message` (`message_id`),
  UNIQUE KEY `uq_att_stored_name` (`stored_name`),
  CONSTRAINT `fk_att_message`
    FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DỮ LIỆU MẪU - chỉ dùng thử
-- Mật khẩu mẫu dự kiến: Admin@123. Hãy xác minh hash bằng password_verify()
-- trong PHP; nếu không khớp, tạo lại tài khoản qua tools/create_admin.php.
-- ============================================================================

INSERT INTO `users`
(`id`,`username`,`email`,`password_hash`,`full_name`,`role`,`status`,`language`,`last_seen_at`)
VALUES
 (1,'admin','admin@qlcv.local','$2y$10$6zGmY3fHc5Qtbtwvh37r5.fZo9AAvzRHlbu82soy7sj3jNqzqWU.i','Quản trị viên (mẫu)','admin','active','vi',NOW()),
 (2,'support','support@qlcv.local','$2y$10$6zGmY3fHc5Qtbtwvh37r5.fZo9AAvzRHlbu82soy7sj3jNqzqWU.i','Hỗ trợ viên (mẫu)','support','active','vi',NOW()),
 (3,'an.nguyen','an@qlcv.local','$2y$10$6zGmY3fHc5Qtbtwvh37r5.fZo9AAvzRHlbu82soy7sj3jNqzqWU.i','Nguyễn Văn An','user','active','vi',NOW()),
 (4,'binh.tran','binh@qlcv.local','$2y$10$6zGmY3fHc5Qtbtwvh37r5.fZo9AAvzRHlbu82soy7sj3jNqzqWU.i','Trần Thị Bình','user','active','en',NOW()),
 (5,'chi.le','chi@qlcv.local','$2y$10$6zGmY3fHc5Qtbtwvh37r5.fZo9AAvzRHlbu82soy7sj3jNqzqWU.i','Lê Minh Chi','user','active','ja',NOW());

INSERT INTO `categories` (`id`,`color`,`sort_order`) VALUES
 (1,'#4f46e5',1),(2,'#059669',2),(3,'#d97706',3),(4,'#0891b2',4),(5,'#dc2626',5);

INSERT INTO `category_translations` (`category_id`,`lang`,`name`) VALUES
 (1,'vi','Công việc'),(1,'en','Work'),(1,'ja','仕事'),
 (2,'vi','Cá nhân'),(2,'en','Personal'),(2,'ja','個人'),
 (3,'vi','Học tập'),(3,'en','Study'),(3,'ja','学習'),
 (4,'vi','Cuộc họp'),(4,'en','Meeting'),(4,'ja','会議'),
 (5,'vi','Lỗi cần sửa'),(5,'en','Bug fix'),(5,'ja','バグ修正');

INSERT INTO `projects` (`id`,`owner_id`,`name`,`description`,`color`,`status`) VALUES
 (1,3,'Website bán hàng (mẫu)','Xây dựng website thương mại điện tử nội bộ - dự án mẫu.','#4f46e5','active'),
 (2,4,'Chiến dịch Marketing Q1 (mẫu)','Lên kế hoạch và triển khai chiến dịch marketing quý 1 - dự án mẫu.','#059669','active');

INSERT INTO `project_members` (`project_id`,`user_id`,`role`) VALUES
 (1,3,'owner'),(1,4,'member'),
 (2,4,'owner'),(2,3,'member'),(2,5,'member');

INSERT INTO `tasks`
(`id`,`project_id`,`category_id`,`creator_id`,`assignee_id`,`title`,`description`,`status`,`priority`,`due_date`,`completed_at`,`created_at`)
VALUES
 (1,1,1,3,3,'Thiết kế giao diện trang chủ','Hoàn thiện wireframe và mockup trang chủ (dữ liệu mẫu).','done','high',DATE_SUB(CURDATE(),INTERVAL 6 DAY),DATE_SUB(NOW(),INTERVAL 7 DAY),DATE_SUB(NOW(),INTERVAL 13 DAY)),
 (2,1,1,3,4,'Xây dựng API sản phẩm','Viết các endpoint CRUD sản phẩm.','in_progress','high',DATE_ADD(CURDATE(),INTERVAL 2 DAY),NULL,DATE_SUB(NOW(),INTERVAL 10 DAY)),
 (3,1,5,4,3,'Sửa lỗi giỏ hàng không cập nhật','Số lượng không đổi khi bấm tăng/giảm.','review','urgent',DATE_ADD(CURDATE(),INTERVAL 1 DAY),NULL,DATE_SUB(NOW(),INTERVAL 5 DAY)),
 (4,1,1,3,4,'Viết tài liệu hướng dẫn cài đặt','Tài liệu triển khai trên XAMPP.','todo','medium',DATE_ADD(CURDATE(),INTERVAL 5 DAY),NULL,DATE_SUB(NOW(),INTERVAL 4 DAY)),
 (5,1,4,3,3,'Họp đánh giá tiến độ tuần','Họp nhóm 30 phút vào sáng thứ hai.','todo','low',CURDATE(),NULL,DATE_SUB(NOW(),INTERVAL 2 DAY)),
 (6,2,1,4,4,'Lên kế hoạch nội dung quý 1','Lịch đăng bài và ngân sách quảng cáo.','done','medium',DATE_SUB(CURDATE(),INTERVAL 3 DAY),DATE_SUB(NOW(),INTERVAL 4 DAY),DATE_SUB(NOW(),INTERVAL 12 DAY)),
 (7,2,1,4,5,'Thiết kế banner chiến dịch','Banner cho website và mạng xã hội.','in_progress','high',DATE_ADD(CURDATE(),INTERVAL 3 DAY),NULL,DATE_SUB(NOW(),INTERVAL 8 DAY)),
 (8,2,1,4,3,'Chuẩn bị báo cáo kết quả','Tổng hợp số liệu chiến dịch.','todo','medium',DATE_SUB(CURDATE(),INTERVAL 1 DAY),NULL,DATE_SUB(NOW(),INTERVAL 6 DAY)),
 (9,NULL,3,3,3,'Ôn tập tiếng Nhật N4','Học 20 từ vựng mỗi ngày.','in_progress','medium',DATE_ADD(CURDATE(),INTERVAL 14 DAY),NULL,DATE_SUB(NOW(),INTERVAL 9 DAY)),
 (10,NULL,2,3,3,'Đặt lịch khám sức khỏe','Đặt lịch khám định kỳ.','todo','low',DATE_ADD(CURDATE(),INTERVAL 7 DAY),NULL,DATE_SUB(NOW(),INTERVAL 3 DAY)),
 (11,NULL,3,5,5,'日本語の宿題を提出する','今週の宿題を提出する。','todo','medium',DATE_ADD(CURDATE(),INTERVAL 2 DAY),NULL,DATE_SUB(NOW(),INTERVAL 1 DAY)),
 (12,NULL,2,4,4,'Review sách đã đọc','Viết cảm nhận ngắn về cuốn sách tháng này.','done','low',DATE_SUB(CURDATE(),INTERVAL 2 DAY),DATE_SUB(NOW(),INTERVAL 2 DAY),DATE_SUB(NOW(),INTERVAL 11 DAY));

INSERT INTO `task_checklist_items` (`task_id`,`content`,`is_done`,`sort_order`) VALUES
 (2,'Thiết kế schema bảng sản phẩm',1,1),
 (2,'Viết endpoint danh sách + tìm kiếm',1,2),
 (2,'Viết endpoint thêm/sửa/xóa',0,3),
 (7,'Banner 1200x628',1,1),
 (7,'Banner vuông 1080x1080',0,2);

INSERT INTO `task_comments` (`task_id`,`user_id`,`body`,`created_at`) VALUES
 (3,4,'Mình đã tái hiện được lỗi trên Chrome, bạn kiểm tra giúp phần cập nhật số lượng nhé.',DATE_SUB(NOW(),INTERVAL 2 DAY)),
 (3,3,'Đã sửa, đang chờ review.',DATE_SUB(NOW(),INTERVAL 1 DAY)),
 (7,5,'Bản nháp đầu tiên đã sẵn sàng.',DATE_SUB(NOW(),INTERVAL 1 DAY));

INSERT INTO `notifications` (`user_id`,`type`,`data`,`link`,`read_at`,`created_at`) VALUES
 (3,'task_assigned','{"task":"Sửa lỗi giỏ hàng không cập nhật","user":"Trần Thị Bình"}','/tasks/3',NULL,DATE_SUB(NOW(),INTERVAL 5 DAY)),
 (3,'task_comment','{"task":"Sửa lỗi giỏ hàng không cập nhật","user":"Trần Thị Bình"}','/tasks/3',NULL,DATE_SUB(NOW(),INTERVAL 2 DAY));

INSERT INTO `activity_logs` (`user_id`,`action`,`entity_type`,`entity_id`,`details`,`ip_address`,`created_at`) VALUES
 (3,'task.create','task',2,'{"title":"Xây dựng API sản phẩm"}','127.0.0.1',DATE_SUB(NOW(),INTERVAL 10 DAY)),
 (3,'task.status','task',1,'{"title":"Thiết kế giao diện trang chủ","status":"done"}','127.0.0.1',DATE_SUB(NOW(),INTERVAL 7 DAY)),
 (4,'task.create','task',3,'{"title":"Sửa lỗi giỏ hàng không cập nhật"}','127.0.0.1',DATE_SUB(NOW(),INTERVAL 5 DAY)),
 (1,'login','user',1,NULL,'127.0.0.1',DATE_SUB(NOW(),INTERVAL 1 DAY));

INSERT INTO `conversations`
(`id`,`type`,`direct_key`,`subject`,`created_by`,`assigned_to`,`status`,`last_message_at`,`created_at`)
VALUES
 (1,'direct','3-4',NULL,3,NULL,'open',DATE_SUB(NOW(),INTERVAL 30 MINUTE),DATE_SUB(NOW(),INTERVAL 1 DAY)),
 (2,'support',NULL,'Không nhận được email đặt lại mật khẩu',5,2,'pending',DATE_SUB(NOW(),INTERVAL 2 HOUR),DATE_SUB(NOW(),INTERVAL 3 HOUR));

INSERT INTO `messages` (`id`,`conversation_id`,`sender_id`,`body`,`created_at`) VALUES
 (1,1,3,'Chào Bình, API sản phẩm tới đâu rồi?',DATE_SUB(NOW(),INTERVAL 50 MINUTE)),
 (2,1,4,'Mình xong phần danh sách rồi, đang làm thêm/sửa/xóa.',DATE_SUB(NOW(),INTERVAL 40 MINUTE)),
 (3,1,3,'Ok, cảm ơn bạn!',DATE_SUB(NOW(),INTERVAL 30 MINUTE)),
 (4,2,5,'Em không nhận được email đặt lại mật khẩu ạ.',DATE_SUB(NOW(),INTERVAL 3 HOUR)),
 (5,2,2,'Chào bạn, bạn kiểm tra giúp thư mục spam, mình sẽ kiểm tra cấu hình gửi thư.',DATE_SUB(NOW(),INTERVAL 2 HOUR));

INSERT INTO `conversation_participants` (`conversation_id`,`user_id`,`last_read_message_id`) VALUES
 (1,3,3),(1,4,2),
 (2,5,4),(2,2,5);

-- ----------------------------------------------------------------------------
-- Kiểm tra nhanh sau khi import:
-- SELECT TABLE_NAME FROM information_schema.TABLES
-- WHERE TABLE_SCHEMA = 'qlcv' AND TABLE_TYPE = 'BASE TABLE';
-- SELECT COUNT(*) AS total_users FROM users;
-- SELECT COUNT(*) AS total_tasks FROM tasks;
-- SELECT COUNT(*) AS total_messages FROM messages;
-- ----------------------------------------------------------------------------
