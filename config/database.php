<?php
// ============================================================
// CẤU HÌNH KẾT NỐI CƠ SỞ DỮ LIỆU MYSQL (PDO)
// Sân Cầu Lông Online
// ============================================================

require_once __DIR__ . '/../includes/runtime.php';

if (!defined('DB_HOST')) define('DB_HOST', envOrDefault('DB_HOST', '127.0.0.1'));
if (!defined('DB_PORT')) define('DB_PORT', envOrDefault('DB_PORT', '3307'));
if (!defined('DB_NAME')) define('DB_NAME', envOrDefault('DB_NAME', 'cau_long_db'));
if (!defined('DB_USER')) define('DB_USER', envOrDefault('DB_USER', 'root'));
if (!defined('DB_PASS')) define('DB_PASS', envOrDefault('DB_PASS', ''));

// Thiết lập múi giờ Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');

/**
 * Lấy đối tượng kết nối PDO tới CSDL
 * @param bool $selectDb Có chọn DB_NAME hay chỉ kết nối MySQL server
 * @return PDO
 */
function getDB($selectDb = true) {
    static $pdo = null;
    if ($pdo !== null && $selectDb) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
    if ($selectDb) {
        $dsn .= ";dbname=" . DB_NAME;
    }

    $options = buildMysqlPdoOptions(true);

    try {
        $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        if ($selectDb) {
            $pdo = $conn;
        }
        return $conn;
    } catch (PDOException $e) {
        // Nếu lỗi do DB chưa tồn tại và đang cố kết nối đến DB
        if ($selectDb && $e->getCode() == 1049) { // 1049: Unknown database
            // Tự động chuyển hướng tới trang cài đặt nếu trên web
            if (php_sapi_name() !== 'cli' && !headers_sent()) {
                header("Location: database/install.php");
                exit;
            }
        }
        throw new PDOException("Lỗi kết nối CSDL MySQL: " . $e->getMessage(), (int)$e->getCode());
    }
}

/**
 * Kiểm tra xem các bảng chính đã được tạo hay chưa
 */
function isDbInstalled() {
    try {
        $db = getDB(true);
        $stmt = $db->query("SHOW TABLES LIKE 'courts'");
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}
