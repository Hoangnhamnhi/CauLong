<?php
// ============================================================
// PHP BACKEND - KẾT NỐI MYSQL & CẤU HÌNH DÙNG CHUNG
// Tách biệt hoàn toàn với HTML và CSS
// ============================================================

require_once __DIR__ . '/../includes/runtime.php';

date_default_timezone_set('Asia/Ho_Chi_Minh');

define('DB_HOST', envOrDefault('DB_HOST', '127.0.0.1'));
define('DB_PORT', envOrDefault('DB_PORT', '3307'));
define('DB_NAME', envOrDefault('DB_NAME', 'cau_long_db'));
define('DB_USER', envOrDefault('DB_USER', 'root'));
define('DB_PASS', envOrDefault('DB_PASS', ''));

/**
 * Lấy đối tượng kết nối PDO MySQL
 */
function getDB() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = buildMysqlPdoOptions(false);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'Lỗi kết nối MySQL: ' . $e->getMessage() . '. Hãy kiểm tra MySQL (XAMPP local hoặc biến môi trường DB_* trên Vercel).'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

initAppSession('getDB');

/**
 * Trả về JSON chuẩn cho Frontend HTML/JS
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Lấy người dùng đang đăng nhập từ Session
 */
function currentUser() {
    if (isset($_SESSION['user']) && !empty($_SESSION['user'])) {
        return $_SESSION['user'];
    }
    return null;
}

/**
 * Tự động hủy các đơn pending quá 15 phút
 */
function autoExpireBookings($db) {
    try {
        $stmt = $db->prepare("UPDATE bookings SET status = 'expired' WHERE status = 'pending' AND hold_until < NOW()");
        $stmt->execute();
    } catch (Exception $e) {}
}
