<?php
// Generator script for populating CauLong data into MySQL script and SQLite database
date_default_timezone_set('Asia/Ho_Chi_Minh');

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$twoDaysAgo = date('Y-m-d', strtotime('-2 days'));
$threeDaysAgo = date('Y-m-d', strtotime('-3 days'));
$fourDaysAgo = date('Y-m-d', strtotime('-4 days'));
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$dayAfterTomorrow = date('Y-m-d', strtotime('+2 days'));

// Hash for 'Demo@123456'
$pwHash = '$2y$10$Se/TaIAxbW70LWjg/XFiyOXE6wS9IfMFlTixVky5znWIpoGc7wK6m';

// 1. SLOTS (16 khung giờ)
$slots = [];
for ($h = 6; $h <= 21; $h++) {
    $start = sprintf('%02d:00', $h);
    $end = sprintf('%02d:00', $h + 1);
    $slots[] = ['id' => $h, 'start_time' => $start, 'end_time' => $end];
}

// 2. USERS
$users = [
    ['id' => 'admin-01', 'email' => 'admin@example.com', 'name' => 'Quản trị viên Hệ thống', 'phone' => '0988888888', 'password_hash' => $pwHash, 'role' => 'admin', 'active' => 1, 'created_at' => '2026-09-01 08:00:00'],
    ['id' => 'owner-01', 'email' => 'chusan@example.com', 'name' => 'Chủ sân Nambe Quy Nhơn', 'phone' => '0901234567', 'password_hash' => $pwHash, 'role' => 'owner', 'active' => 1, 'created_at' => '2026-09-01 08:30:00'],
    ['id' => 'owner-02', 'email' => 'tantienthang@example.com', 'name' => 'Chủ sân Tân Tiến Thắng', 'phone' => '0907654321', 'password_hash' => $pwHash, 'role' => 'owner', 'active' => 1, 'created_at' => '2026-09-01 09:00:00'],
    ['id' => 'owner-03', 'email' => 'quandoi@example.com', 'name' => 'Chủ sân Quân Đội & Hà Huy Tập', 'phone' => '0935123987', 'password_hash' => $pwHash, 'role' => 'owner', 'active' => 1, 'created_at' => '2026-09-01 09:30:00'],
    ['id' => 'customer-01', 'email' => 'khach@example.com', 'name' => 'Khách hàng mặc định', 'phone' => '0912345678', 'password_hash' => $pwHash, 'role' => 'customer', 'active' => 1, 'created_at' => '2026-09-02 10:00:00']
];

// 3. COURTS (10 sân phủ khắp Quy Nhơn)
$courts = [
    ['id' => 'court-1', 'owner_id' => 'owner-01', 'name' => 'Nambe – Sân VIP 01', 'address' => '57 Hoa Lư, TP. Quy Nhơn', 'description' => 'Sân thảm tiêu chuẩn BWF, đèn chiếu sáng chống chói, quạt công nghiệp mát mẻ, có ghế chờ tiện nghi.', 'type' => 'Cầu lông', 'price' => 80000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-2', 'owner_id' => 'owner-01', 'name' => 'Nambe – Sân Tiêu Chuẩn 02', 'address' => '57 Hoa Lư, TP. Quy Nhơn', 'description' => 'Thảm chuyên dụng xanh lục chống trơn trượt, vạch sơn chuẩn, có chỗ để xe máy và ô tô thuận tiện.', 'type' => 'Cầu lông', 'price' => 80000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-3', 'owner_id' => 'owner-01', 'name' => 'Nambe – Sân Tiêu Chuẩn 03', 'address' => '57 Hoa Lư, TP. Quy Nhơn', 'description' => 'Mặt sân êm ái, trần cao thoáng đãng, phục vụ nước uống và phụ kiện cầu lông tại quầy.', 'type' => 'Cầu lông', 'price' => 80000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-4', 'owner_id' => 'owner-02', 'name' => 'Tân Tiến Thắng – Sân 01', 'address' => '131 Tây Sơn, TP. Quy Nhơn', 'description' => 'Cụm sân trong nhà chất lượng cao, vị trí trung tâm Tây Sơn dễ tìm, có phòng thay đồ và tắm nóng lạnh.', 'type' => 'Cầu lông', 'price' => 90000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-5', 'owner_id' => 'owner-02', 'name' => 'Tân Tiến Thắng – Sân 02', 'address' => '131 Tây Sơn, TP. Quy Nhơn', 'description' => 'Thảm sàn mới 100%, đèn LED đạt chuẩn thi đấu, chỗ ngồi xem rộng rãi.', 'type' => 'Cầu lông', 'price' => 90000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-6', 'owner_id' => 'owner-03', 'name' => 'Sân Quân Đội – Sân 01', 'address' => '48 Nguyễn Thị Định, TP. Quy Nhơn', 'description' => 'Mặt sàn tiêu chuẩn thể thao, không gian thoáng đãng, phục vụ giao lưu và tập luyện.', 'type' => 'Cầu lông', 'price' => 75000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-7', 'owner_id' => 'owner-03', 'name' => 'Sân Quân Đội – Sân 02', 'address' => '48 Nguyễn Thị Định, TP. Quy Nhơn', 'description' => 'Sân rộng rãi, có căng tin giải khát, phù hợp cho học sinh, sinh viên và cán bộ.', 'type' => 'Cầu lông', 'price' => 75000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-8', 'owner_id' => 'owner-03', 'name' => 'CLB Hà Huy Tập – Sân 01', 'address' => '59 Hà Huy Tập, TP. Quy Nhơn', 'description' => 'Sân trong nhà mặt thảm cao cấp, sân sạch sẽ, hệ thống ánh sáng chuẩn.', 'type' => 'Cầu lông', 'price' => 85000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-9', 'owner_id' => 'owner-03', 'name' => 'CLB Hà Huy Tập – Sân 02', 'address' => '59 Hà Huy Tập, TP. Quy Nhơn', 'description' => 'Mặt thảm chất lượng, không gian yên tĩnh, chuyên tổ chức các giải đấu phong trào.', 'type' => 'Cầu lông', 'price' => 85000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22],
    ['id' => 'court-10', 'owner_id' => 'owner-01', 'name' => 'Sân Cầu Lông Quân Y 13', 'address' => '54 An Dương Vương, TP. Quy Nhơn', 'description' => 'Khuôn viên Quân y 13 gần biển thoáng mát, có bãi gửi xe rộng, an ninh tuyệt đối.', 'type' => 'Cầu lông', 'price' => 80000, 'status' => 'active', 'open_hour' => 6, 'close_hour' => 22]
];

// 4. PRICES (Giá riêng giờ cao điểm 17h - 20h)
$prices = [
    ['id' => 'price-1', 'court_id' => 'court-1', 'slot_id' => 17, 'amount' => 100000],
    ['id' => 'price-2', 'court_id' => 'court-1', 'slot_id' => 18, 'amount' => 110000],
    ['id' => 'price-3', 'court_id' => 'court-1', 'slot_id' => 19, 'amount' => 110000],
    ['id' => 'price-4', 'court_id' => 'court-1', 'slot_id' => 20, 'amount' => 95000],
    ['id' => 'price-5', 'court_id' => 'court-2', 'slot_id' => 17, 'amount' => 100000],
    ['id' => 'price-6', 'court_id' => 'court-2', 'slot_id' => 18, 'amount' => 100000],
    ['id' => 'price-7', 'court_id' => 'court-2', 'slot_id' => 19, 'amount' => 100000],
    ['id' => 'price-8', 'court_id' => 'court-4', 'slot_id' => 17, 'amount' => 105000],
    ['id' => 'price-9', 'court_id' => 'court-4', 'slot_id' => 18, 'amount' => 115000],
    ['id' => 'price-10', 'court_id' => 'court-4', 'slot_id' => 19, 'amount' => 115000],
    ['id' => 'price-11', 'court_id' => 'court-5', 'slot_id' => 18, 'amount' => 115000],
    ['id' => 'price-12', 'court_id' => 'court-5', 'slot_id' => 19, 'amount' => 115000],
    ['id' => 'price-13', 'court_id' => 'court-8', 'slot_id' => 18, 'amount' => 105000],
    ['id' => 'price-14', 'court_id' => 'court-8', 'slot_id' => 19, 'amount' => 105000]
];

// Helper to determine price
function getPrice($courtId, $slotId, $courts, $prices) {
    foreach ($prices as $p) {
        if ($p['court_id'] === $courtId && $p['slot_id'] === $slotId) {
            return $p['amount'];
        }
    }
    foreach ($courts as $c) {
        if ($c['id'] === $courtId) return $c['price'];
    }
    return 80000;
}

// 5. BOOKINGS & PAYMENTS (Trống - không sinh dữ liệu ảo)
$bookings = [];
$payments = [];
$checkins = [];

// 8. AUDIT LOGS
$auditLogs = [
    ['id' => 'log-01', 'actor_id' => 'admin-01', 'action' => 'system.init', 'target_id' => 'system', 'created_at' => '2026-09-01 08:00:00']
];

// OUTPUT 1: SQL Script for MySQL
$sql = "-- ============================================================\n";
$sql .= "-- CSDL SÂN CẦU LÔNG ONLINE (cau_long_db) - BẢN ĐẦY ĐỦ DỮ LIỆU\n";
$sql .= "-- Tương thích MySQL 5.7+ / MySQL 8.0+ / MariaDB\n";
$sql .= "-- ============================================================\n\n";
$sql .= "CREATE DATABASE IF NOT EXISTS `cau_long_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
$sql .= "USE `cau_long_db`;\n\n";
$sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

// Table slots
$sql .= "DROP TABLE IF EXISTS `slots`;\n";
$sql .= "CREATE TABLE `slots` (\n  `id` INT NOT NULL PRIMARY KEY,\n  `start_time` VARCHAR(10) NOT NULL,\n  `end_time` VARCHAR(10) NOT NULL\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
$sql .= "INSERT INTO `slots` (`id`, `start_time`, `end_time`) VALUES\n";
$sVals = [];
foreach ($slots as $s) {
    $sVals[] = "({$s['id']}, '{$s['start_time']}', '{$s['end_time']}')";
}
$sql .= implode(",\n", $sVals) . ";\n\n";

// Table users
$sql .= "DROP TABLE IF EXISTS `users`;\n";
$sql .= "CREATE TABLE `users` (\n  `id` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `email` VARCHAR(100) NOT NULL UNIQUE,\n  `name` VARCHAR(100) NOT NULL,\n  `phone` VARCHAR(20) DEFAULT '',\n  `password_hash` VARCHAR(255) NOT NULL,\n  `role` ENUM('customer', 'owner', 'admin') NOT NULL DEFAULT 'customer',\n  `active` TINYINT(1) NOT NULL DEFAULT 1,\n  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
$sql .= "INSERT INTO `users` (`id`, `email`, `name`, `phone`, `password_hash`, `role`, `active`, `created_at`) VALUES\n";
$uVals = [];
foreach ($users as $u) {
    $uVals[] = "('{$u['id']}', '{$u['email']}', " . addslashes_sql($u['name']) . ", '{$u['phone']}', '{$u['password_hash']}', '{$u['role']}', {$u['active']}, '{$u['created_at']}')";
}
$sql .= implode(",\n", $uVals) . ";\n\n";

// Table courts
$sql .= "DROP TABLE IF EXISTS `courts`;\n";
$sql .= "CREATE TABLE `courts` (\n  `id` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `owner_id` VARCHAR(50) NOT NULL,\n  `name` VARCHAR(150) NOT NULL,\n  `address` VARCHAR(255) NOT NULL,\n  `description` TEXT,\n  `type` VARCHAR(50) NOT NULL DEFAULT 'Cầu lông',\n  `price` INT NOT NULL,\n  `status` ENUM('active', 'maintenance', 'inactive') NOT NULL DEFAULT 'active',\n  `open_hour` INT NOT NULL DEFAULT 6,\n  `close_hour` INT NOT NULL DEFAULT 22,\n  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n  CONSTRAINT `fk_courts_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
$sql .= "INSERT INTO `courts` (`id`, `owner_id`, `name`, `address`, `description`, `type`, `price`, `status`, `open_hour`, `close_hour`) VALUES\n";
$cVals = [];
foreach ($courts as $c) {
    $cVals[] = "('{$c['id']}', '{$c['owner_id']}', " . addslashes_sql($c['name']) . ", " . addslashes_sql($c['address']) . ", " . addslashes_sql($c['description']) . ", '{$c['type']}', {$c['price']}, '{$c['status']}', {$c['open_hour']}, {$c['close_hour']})";
}
$sql .= implode(",\n", $cVals) . ";\n\n";

// Table prices
$sql .= "DROP TABLE IF EXISTS `prices`;\n";
$sql .= "CREATE TABLE `prices` (\n  `id` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `court_id` VARCHAR(50) NOT NULL,\n  `slot_id` INT NOT NULL,\n  `amount` INT NOT NULL,\n  UNIQUE KEY `idx_court_slot` (`court_id`, `slot_id`),\n  CONSTRAINT `fk_prices_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE,\n  CONSTRAINT `fk_prices_slot` FOREIGN KEY (`slot_id`) REFERENCES `slots` (`id`) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
$sql .= "INSERT INTO `prices` (`id`, `court_id`, `slot_id`, `amount`) VALUES\n";
$pVals = [];
foreach ($prices as $p) {
    $pVals[] = "('{$p['id']}', '{$p['court_id']}', {$p['slot_id']}, {$p['amount']})";
}
$sql .= implode(",\n", $pVals) . ";\n\n";

// Table bookings
$sql .= "DROP TABLE IF EXISTS `bookings`;\n";
$sql .= "CREATE TABLE `bookings` (\n  `id` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `user_id` VARCHAR(50) NOT NULL,\n  `court_id` VARCHAR(50) NOT NULL,\n  `slot_id` INT NOT NULL,\n  `play_date` DATE NOT NULL,\n  `total` INT NOT NULL,\n  `paid` INT NOT NULL DEFAULT 0,\n  `status` ENUM('pending', 'confirmed', 'completed', 'cancelled', 'expired') NOT NULL DEFAULT 'pending',\n  `hold_until` DATETIME NOT NULL,\n  `note` TEXT,\n  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n  INDEX `idx_play_date_slot` (`play_date`, `slot_id`),\n  INDEX `idx_user_bookings` (`user_id`, `play_date`),\n  CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,\n  CONSTRAINT `fk_bookings_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE,\n  CONSTRAINT `fk_bookings_slot` FOREIGN KEY (`slot_id`) REFERENCES `slots` (`id`) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
if (!empty($bookings)) {
    $sql .= "INSERT INTO `bookings` (`id`, `user_id`, `court_id`, `slot_id`, `play_date`, `total`, `paid`, `status`, `hold_until`, `note`, `created_at`) VALUES\n";
    $bVals = [];
    foreach ($bookings as $b) {
        $bVals[] = "('{$b['id']}', '{$b['user_id']}', '{$b['court_id']}', {$b['slot_id']}, '{$b['play_date']}', {$b['total']}, {$b['paid']}, '{$b['status']}', '{$b['hold_until']}', " . addslashes_sql($b['note']) . ", '{$b['created_at']}')";
    }
    $sql .= implode(",\n", $bVals) . ";\n\n";
}

// Table payments
$sql .= "DROP TABLE IF EXISTS `payments`;\n";
$sql .= "CREATE TABLE `payments` (\n  `id` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `booking_id` VARCHAR(50) NOT NULL,\n  `amount` INT NOT NULL,\n  `method` VARCHAR(50) NOT NULL,\n  `status` ENUM('pending', 'success', 'failed', 'refunded') NOT NULL DEFAULT 'success',\n  `idempotency_key` VARCHAR(100) UNIQUE,\n  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n  CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
if (!empty($payments)) {
    $sql .= "INSERT INTO `payments` (`id`, `booking_id`, `amount`, `method`, `status`, `idempotency_key`, `created_at`) VALUES\n";
    $payVals = [];
    foreach ($payments as $pay) {
        $payVals[] = "('{$pay['id']}', '{$pay['booking_id']}', {$pay['amount']}, '{$pay['method']}', '{$pay['status']}', '{$pay['idempotency_key']}', '{$pay['created_at']}')";
    }
    $sql .= implode(",\n", $payVals) . ";\n\n";
}

// Table checkins
$sql .= "DROP TABLE IF EXISTS `checkins`;\n";
$sql .= "CREATE TABLE `checkins` (\n  `booking_id` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `actor_id` VARCHAR(50) NOT NULL,\n  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n  CONSTRAINT `fk_checkins_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,\n  CONSTRAINT `fk_checkins_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
if (!empty($checkins)) {
    $sql .= "INSERT INTO `checkins` (`booking_id`, `actor_id`, `created_at`) VALUES\n";
    $chkVals = [];
    foreach ($checkins as $chk) {
        $chkVals[] = "('{$chk['booking_id']}', '{$chk['actor_id']}', '{$chk['created_at']}')";
    }
    $sql .= implode(",\n", $chkVals) . ";\n\n";
}

// Table audit_logs
$sql .= "DROP TABLE IF EXISTS `audit_logs`;\n";
$sql .= "CREATE TABLE `audit_logs` (\n  `id` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `actor_id` VARCHAR(50) NOT NULL,\n  `action` VARCHAR(100) NOT NULL,\n  `target_id` VARCHAR(100) NOT NULL,\n  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
$sql .= "INSERT INTO `audit_logs` (`id`, `actor_id`, `action`, `target_id`, `created_at`) VALUES\n";
$logVals = [];
foreach ($auditLogs as $l) {
    $logVals[] = "('{$l['id']}', '{$l['actor_id']}', '{$l['action']}', '{$l['target_id']}', '{$l['created_at']}')";
}
$sql .= implode(",\n", $logVals) . ";\n\n";

// Table settings
$sql .= "DROP TABLE IF EXISTS `settings`;\n";
$sql .= "CREATE TABLE `settings` (\n  `key_name` VARCHAR(50) NOT NULL PRIMARY KEY,\n  `value` TEXT NOT NULL\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
$sql .= "INSERT INTO `settings` (`key_name`, `value`) VALUES\n";
$sql .= "('app_name', 'Cầu Lông Online Quy Nhơn'),\n('deposit_rate', '0.3'),\n('hold_minutes', '15'),\n('cancel_before_hours', '2'),\n('data_source', 'mysql');\n\n";
$sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

file_put_contents(__DIR__ . '/cau_long.sql', $sql);
echo "[+] Đã tạo file MySQL: cau_long.sql\n";

// OUTPUT 2: Pre-seeded SQLite database file: cau_long.sqlite
$sqlitePath = __DIR__ . '/cau_long.sqlite';
if (file_exists($sqlitePath)) {
    unlink($sqlitePath);
}
$sqlite = new PDO("sqlite:" . $sqlitePath);
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Execute SQLite schema
$sqlite->exec("
CREATE TABLE slots (
  id INTEGER PRIMARY KEY,
  start_time TEXT NOT NULL,
  end_time TEXT NOT NULL
);

CREATE TABLE users (
  id TEXT PRIMARY KEY,
  email TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  phone TEXT DEFAULT '',
  password_hash TEXT NOT NULL,
  role TEXT DEFAULT 'customer',
  active INTEGER DEFAULT 1,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE courts (
  id TEXT PRIMARY KEY,
  owner_id TEXT NOT NULL,
  name TEXT NOT NULL,
  address TEXT NOT NULL,
  description TEXT,
  type TEXT DEFAULT 'Cầu lông',
  price INTEGER NOT NULL,
  status TEXT DEFAULT 'active',
  open_hour INTEGER DEFAULT 6,
  close_hour INTEGER DEFAULT 22,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE prices (
  id TEXT PRIMARY KEY,
  court_id TEXT NOT NULL,
  slot_id INTEGER NOT NULL,
  amount INTEGER NOT NULL
);

CREATE TABLE bookings (
  id TEXT PRIMARY KEY,
  user_id TEXT NOT NULL,
  court_id TEXT NOT NULL,
  slot_id INTEGER NOT NULL,
  play_date TEXT NOT NULL,
  total INTEGER NOT NULL,
  paid INTEGER DEFAULT 0,
  status TEXT DEFAULT 'pending',
  hold_until TEXT NOT NULL,
  note TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE payments (
  id TEXT PRIMARY KEY,
  booking_id TEXT NOT NULL,
  amount INTEGER NOT NULL,
  method TEXT NOT NULL,
  status TEXT DEFAULT 'success',
  idempotency_key TEXT UNIQUE,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE checkins (
  booking_id TEXT PRIMARY KEY,
  actor_id TEXT NOT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE audit_logs (
  id TEXT PRIMARY KEY,
  actor_id TEXT NOT NULL,
  action TEXT NOT NULL,
  target_id TEXT NOT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE settings (
  key_name TEXT PRIMARY KEY,
  value TEXT NOT NULL
);
");

// Insert slots
$stmt = $sqlite->prepare("INSERT INTO slots (id, start_time, end_time) VALUES (?, ?, ?)");
foreach ($slots as $s) {
    $stmt->execute([$s['id'], $s['start_time'], $s['end_time']]);
}

// Insert users
$stmt = $sqlite->prepare("INSERT INTO users (id, email, name, phone, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($users as $u) {
    $stmt->execute([$u['id'], $u['email'], $u['name'], $u['phone'], $u['password_hash'], $u['role'], $u['active'], $u['created_at']]);
}

// Insert courts
$stmt = $sqlite->prepare("INSERT INTO courts (id, owner_id, name, address, description, type, price, status, open_hour, close_hour) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($courts as $c) {
    $stmt->execute([$c['id'], $c['owner_id'], $c['name'], $c['address'], $c['description'], $c['type'], $c['price'], $c['status'], $c['open_hour'], $c['close_hour']]);
}

// Insert prices
$stmt = $sqlite->prepare("INSERT INTO prices (id, court_id, slot_id, amount) VALUES (?, ?, ?, ?)");
foreach ($prices as $p) {
    $stmt->execute([$p['id'], $p['court_id'], $p['slot_id'], $p['amount']]);
}

// Insert bookings
$stmt = $sqlite->prepare("INSERT INTO bookings (id, user_id, court_id, slot_id, play_date, total, paid, status, hold_until, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($bookings as $b) {
    $stmt->execute([$b['id'], $b['user_id'], $b['court_id'], $b['slot_id'], $b['play_date'], $b['total'], $b['paid'], $b['status'], $b['hold_until'], $b['note'], $b['created_at']]);
}

// Insert payments
$stmt = $sqlite->prepare("INSERT INTO payments (id, booking_id, amount, method, status, idempotency_key, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
foreach ($payments as $pay) {
    $stmt->execute([$pay['id'], $pay['booking_id'], $pay['amount'], $pay['method'], $pay['status'], $pay['idempotency_key'], $pay['created_at']]);
}

// Insert checkins
$stmt = $sqlite->prepare("INSERT INTO checkins (booking_id, actor_id, created_at) VALUES (?, ?, ?)");
foreach ($checkins as $chk) {
    $stmt->execute([$chk['booking_id'], $chk['actor_id'], $chk['created_at']]);
}

// Insert audit logs
$stmt = $sqlite->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, ?, ?, ?)");
foreach ($auditLogs as $l) {
    $stmt->execute([$l['id'], $l['actor_id'], $l['action'], $l['target_id'], $l['created_at']]);
}

// Insert settings
$stmt = $sqlite->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?)");
$stmt->execute(['app_name', 'Cầu Lông Online Quy Nhơn']);
$stmt->execute(['deposit_rate', '0.3']);
$stmt->execute(['hold_minutes', '15']);
$stmt->execute(['cancel_before_hours', '2']);
$stmt->execute(['data_source', 'sqlite_seeded']);

echo "[+] Đã tạo file SQLite: cau_long.sqlite với đầy đủ dữ liệu mẫu!\n";

function addslashes_sql($str) {
    return "'" . str_replace("'", "''", $str) . "'";
}
