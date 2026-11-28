-- ============================================================
-- CSDL SÂN CẦU LÔNG ONLINE QUY NHƠN (cau_long_db)
-- Cấu trúc bảng chuẩn & dữ liệu nền hệ thống (không chứa giao dịch ảo)
-- Tương thích: MySQL 5.7+ / MySQL 8.0+ / MariaDB / phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS `cau_long_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cau_long_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. BẢNG SLOTS (16 Khung Giờ Trong Ngày: 06:00 đến 22:00)
DROP TABLE IF EXISTS `slots`;
CREATE TABLE `slots` (
  `id` INT NOT NULL PRIMARY KEY,
  `start_time` VARCHAR(10) NOT NULL,
  `end_time` VARCHAR(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `slots` (`id`, `start_time`, `end_time`) VALUES
(6, '06:00', '07:00'),
(7, '07:00', '08:00'),
(8, '08:00', '09:00'),
(9, '09:00', '10:00'),
(10, '10:00', '11:00'),
(11, '11:00', '12:00'),
(12, '12:00', '13:00'),
(13, '13:00', '14:00'),
(14, '14:00', '15:00'),
(15, '15:00', '16:00'),
(16, '16:00', '17:00'),
(17, '17:00', '18:00'),
(18, '18:00', '19:00'),
(19, '19:00', '20:00'),
(20, '20:00', '21:00'),
(21, '21:00', '22:00');

-- 2. BẢNG USERS (Quản trị viên, Chủ sân, Khách hàng)
-- Mật khẩu mặc định cho tất cả tài khoản mẫu: Demo@123456
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'owner', 'admin') NOT NULL DEFAULT 'customer',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `email`, `name`, `phone`, `password_hash`, `role`, `active`, `created_at`) VALUES
('admin-01', 'admin@example.com', 'Quản trị viên Hệ thống', '0988888888', '$2y$10$Se/TaIAxbW70LWjg/XFiyOXE6wS9IfMFlTixVky5znWIpoGc7wK6m', 'admin', 1, '2026-09-01 08:00:00'),
('owner-01', 'chusan@example.com', 'Chủ sân Nambe Quy Nhơn', '0901234567', '$2y$10$Se/TaIAxbW70LWjg/XFiyOXE6wS9IfMFlTixVky5znWIpoGc7wK6m', 'owner', 1, '2026-09-01 08:30:00'),
('owner-02', 'tantienthang@example.com', 'Chủ sân Tân Tiến Thắng', '0907654321', '$2y$10$Se/TaIAxbW70LWjg/XFiyOXE6wS9IfMFlTixVky5znWIpoGc7wK6m', 'owner', 1, '2026-09-01 09:00:00'),
('owner-03', 'quandoi@example.com', 'Chủ sân Quân Đội & Hà Huy Tập', '0935123987', '$2y$10$Se/TaIAxbW70LWjg/XFiyOXE6wS9IfMFlTixVky5znWIpoGc7wK6m', 'owner', 1, '2026-09-01 09:30:00'),
('customer-01', 'khach@example.com', 'Khách hàng mặc định', '0912345678', '$2y$10$Se/TaIAxbW70LWjg/XFiyOXE6wS9IfMFlTixVky5znWIpoGc7wK6m', 'customer', 1, '2026-09-02 10:00:00');

-- 3. BẢNG COURTS (Các Cụm Sân Cầu Lông Quy Nhơn)
DROP TABLE IF EXISTS `courts`;
CREATE TABLE `courts` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `owner_id` VARCHAR(50) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `type` VARCHAR(50) NOT NULL DEFAULT 'Cầu lông',
  `price` INT NOT NULL,
  `status` ENUM('active', 'maintenance', 'inactive') NOT NULL DEFAULT 'active',
  `open_hour` INT NOT NULL DEFAULT 6,
  `close_hour` INT NOT NULL DEFAULT 22,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_courts_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `courts` (`id`, `owner_id`, `name`, `address`, `description`, `type`, `price`, `status`, `open_hour`, `close_hour`) VALUES
('court-1', 'owner-01', 'Sân 01 (VIP Thảm BWF)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Sân thảm thi đấu chuẩn BWF, dàn LED chống chói 500 Lux, quạt làm mát công nghiệp.', 'Cầu lông', 80000, 'active', 6, 22),
('court-2', 'owner-01', 'Sân 02 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Mặt thảm xanh ngọc chuyên dụng thể thao, vạch sơn chuẩn, ghế chờ tiện nghi.', 'Cầu lông', 80000, 'active', 6, 22),
('court-3', 'owner-01', 'Sân 03 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Thảm êm ái chống chấn thương, trần cao thoáng mát, phục vụ nước uống tại quầy.', 'Cầu lông', 80000, 'active', 6, 22),
('court-4', 'owner-01', 'Sân 04 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Sân trong nhà mặt thảm mới, đèn chiếu sáng đồng đều, bãi đậu xe rộng rãi.', 'Cầu lông', 80000, 'active', 6, 22),
('court-5', 'owner-01', 'Sân 05 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Mặt sân đạt chuẩn phong trào, không gian thoáng đãng, phục vụ giao lưu và tập luyện.', 'Cầu lông', 80000, 'active', 6, 22),
('court-6', 'owner-01', 'Sân 06 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Thảm PVC chuyên dụng 4.5mm êm chân, vạch kẻ thi đấu rõ nét, ánh sáng chuẩn.', 'Cầu lông', 80000, 'active', 6, 22),
('court-7', 'owner-01', 'Sân 07 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Sân sạch sẽ, có khu vực nghỉ ngơi, phòng thay đồ và tắm nóng lạnh thuận tiện.', 'Cầu lông', 80000, 'active', 6, 22),
('court-8', 'owner-01', 'Sân 08 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Hệ thống đèn LED đạt chuẩn, thảm mới 100%, phục vụ nước giải khát và quấn cán vợt.', 'Cầu lông', 80000, 'active', 6, 22),
('court-9', 'owner-01', 'Sân 09 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Sân thi đấu yên tĩnh, thoáng gió, phù hợp cho học sinh, sinh viên và câu lạc bộ.', 'Cầu lông', 80000, 'active', 6, 22),
('court-10', 'owner-01', 'Sân 10 (Tiêu Chuẩn)', '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn', 'Sân thảm cao cấp, có khán đài mini cổ vũ, bãi gửi xe an ninh, giá ưu đãi.', 'Cầu lông', 80000, 'active', 6, 22);

-- 4. BẢNG PRICES (Bảng Giá Giờ Cao Điểm 17:00 - 20:00)
DROP TABLE IF EXISTS `prices`;
CREATE TABLE `prices` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `court_id` VARCHAR(50) NOT NULL,
  `slot_id` INT NOT NULL,
  `amount` INT NOT NULL,
  UNIQUE KEY `idx_court_slot` (`court_id`, `slot_id`),
  CONSTRAINT `fk_prices_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prices_slot` FOREIGN KEY (`slot_id`) REFERENCES `slots` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `prices` (`id`, `court_id`, `slot_id`, `amount`) VALUES
('price-1', 'court-1', 17, 100000),
('price-2', 'court-1', 18, 110000),
('price-3', 'court-1', 19, 110000),
('price-4', 'court-1', 20, 95000),
('price-5', 'court-2', 17, 100000),
('price-6', 'court-2', 18, 100000),
('price-7', 'court-2', 19, 100000),
('price-8', 'court-4', 17, 105000),
('price-9', 'court-4', 18, 115000),
('price-10', 'court-4', 19, 115000),
('price-11', 'court-5', 18, 115000),
('price-12', 'court-5', 19, 115000),
('price-13', 'court-8', 18, 105000),
('price-14', 'court-8', 19, 105000);

-- 5. BẢNG BOOKINGS (Trống - chỉ lưu đơn đặt sân thực tế từ người dùng)
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `user_id` VARCHAR(50) NOT NULL,
  `court_id` VARCHAR(50) NOT NULL,
  `slot_id` INT NOT NULL,
  `play_date` DATE NOT NULL,
  `total` INT NOT NULL,
  `paid` INT NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'confirmed', 'completed', 'cancelled', 'expired') NOT NULL DEFAULT 'pending',
  `hold_until` DATETIME NOT NULL,
  `note` TEXT,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_play_date_slot` (`play_date`, `slot_id`),
  INDEX `idx_user_bookings` (`user_id`, `play_date`),
  CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bookings_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bookings_slot` FOREIGN KEY (`slot_id`) REFERENCES `slots` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. BẢNG PAYMENTS (Trống - chỉ lưu giao dịch thực tế)
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `booking_id` VARCHAR(50) NOT NULL,
  `amount` INT NOT NULL,
  `method` VARCHAR(50) NOT NULL,
  `status` ENUM('pending', 'success', 'failed', 'refunded') NOT NULL DEFAULT 'success',
  `idempotency_key` VARCHAR(100) UNIQUE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. BẢNG CHECKINS (Trống - chỉ lưu check-in thực tế)
DROP TABLE IF EXISTS `checkins`;
CREATE TABLE `checkins` (
  `booking_id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `actor_id` VARCHAR(50) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_checkins_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_checkins_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. BẢNG AUDIT_LOGS (Nhật Ký Hoạt Động Hệ Thống)
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` VARCHAR(50) NOT NULL PRIMARY KEY,
  `actor_id` VARCHAR(50) NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `target_id` VARCHAR(100) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `actor_id`, `action`, `target_id`, `created_at`) VALUES
('log-01', 'admin-01', 'system.init', 'system', NOW());

-- 9. BẢNG SETTINGS (Cấu Hình Hệ Thống)
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `key_name` VARCHAR(50) NOT NULL PRIMARY KEY,
  `value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`key_name`, `value`) VALUES
('app_name', 'Cầu Lông Online Quy Nhơn'),
('deposit_rate', '0.3'),
('hold_minutes', '15'),
('cancel_before_hours', '2'),
('data_source', 'mysql');

SET FOREIGN_KEY_CHECKS = 1;
