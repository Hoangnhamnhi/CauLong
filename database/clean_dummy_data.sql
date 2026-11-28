-- ============================================================
-- DỌN DẸP DỮ LIỆU ẢO (DUMMY DATA) TRONG CSDL HIỆN TẠI
-- Xóa toàn bộ đơn đặt sân, thanh toán, check-in, nhật ký ảo
-- mà vẫn giữ lại cấu trúc bảng, sân, khung giờ, bảng giá.
-- ============================================================

USE `cau_long_db`;

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `payments` WHERE `idempotency_key` LIKE 'seed-pay-%' OR `booking_id` LIKE 'BK-2026-%';
DELETE FROM `checkins` WHERE `booking_id` LIKE 'BK-2026-%';
DELETE FROM `bookings` WHERE `id` LIKE 'BK-2026-%';
DELETE FROM `audit_logs` WHERE `id` IN ('log-02','log-03','log-04','log-05','log-06','log-07','log-08','log-09','log-10','log-11','log-12');
DELETE FROM `users` WHERE `id` IN ('customer-02','customer-03','customer-04','customer-05','customer-06','customer-07');

UPDATE `settings` SET `value` = 'mysql' WHERE `key_name` = 'data_source';

SET FOREIGN_KEY_CHECKS = 1;
