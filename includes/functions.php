<?php
// ============================================================
// CÁC HÀM TIỆN ÍCH DÙNG CHUNG TOÀN HỆ THỐNG
// ============================================================

require_once __DIR__ . '/../config/database.php';
initAppSession('getDB');

/**
 * Lấy thông tin người dùng đang đăng nhập
 */
function currentUser() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

/**
 * Kiểm tra đã đăng nhập chưa
 */
function isLoggedIn() {
    return currentUser() !== null;
}

/**
 * Kiểm tra quyền Admin
 */
function isAdmin() {
    $u = currentUser();
    return $u && $u['role'] === 'admin';
}

/**
 * Kiểm tra quyền Chủ sân
 */
function isOwner() {
    $u = currentUser();
    return $u && $u['role'] === 'owner';
}

/**
 * Quản lý (Admin hoặc Chủ sân)
 */
function isManager() {
    $u = currentUser();
    return $u && in_array($u['role'], ['admin', 'owner']);
}

/**
 * Chặn truy cập nếu không phải quản lý
 */
function requireManager() {
    if (!isManager()) {
        header('Location: index.php?error=unauthorized');
        exit;
    }
}

/**
 * Chặn truy cập nếu không phải Admin
 */
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: index.php?error=forbidden');
        exit;
    }
}

/**
 * Định dạng tiền tệ VNĐ
 */
function formatMoney($amount) {
    return number_format((int)$amount, 0, ',', '.') . ' đ';
}

/**
 * Định dạng ngày theo chuẩn Việt Nam (vd: Thứ Hai, 05/11/2026)
 */
function formatDateVN($dateStr) {
    if (!$dateStr) return '';
    $timestamp = strtotime($dateStr);
    $dayOfWeek = date('w', $timestamp);
    $days = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
    return $days[$dayOfWeek] . ', ' . date('d/m/Y', $timestamp);
}

/**
 * Định dạng ngày giờ
 */
function formatDateTimeVN($dateTimeStr) {
    if (!$dateTimeStr) return '';
    $t = strtotime($dateTimeStr);
    return date('H:i d/m/Y', $t);
}

/**
 * Lấy nhãn vai trò
 */
function getRoleName($role) {
    $roles = [
        'customer' => 'Khách hàng',
        'owner' => 'Chủ sân',
        'admin' => 'Quản trị viên'
    ];
    return isset($roles[$role]) ? $roles[$role] : $role;
}

/**
 * Tạo huy hiệu trạng thái (Badge)
 */
function getStatusBadge($status) {
    $labels = [
        'pending' => 'Chờ thanh toán',
        'confirmed' => 'Đã xác nhận',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
        'expired' => 'Hết hạn',
        'active' => 'Hoạt động',
        'maintenance' => 'Bảo trì',
        'inactive' => 'Ngừng hoạt động',
        'success' => 'Thành công',
        'failed' => 'Thất bại',
        'refunded' => 'Đã hoàn tiền'
    ];
    $label = isset($labels[$status]) ? $labels[$status] : $status;
    return '<span class="badge badge-' . htmlspecialchars($status) . '">' . htmlspecialchars($label) . '</span>';
}

/**
 * Kiểm tra xem đơn đặt có thể hủy không (trước giờ chơi tối thiểu 2 tiếng)
 */
function canCancelBooking($booking) {
    if (!in_array($booking['status'], ['pending', 'confirmed'])) {
        return false;
    }
    $playTime = strtotime($booking['play_date'] . ' ' . $booking['start_time'] . ':00');
    // Hủy trước giờ chơi tối thiểu 2 tiếng (7200 giây)
    return ($playTime - time()) >= 7200;
}

/**
 * Kiểm tra xem đơn đặt có thể checkin nhận sân không
 * (Khoảng 30 phút trước giờ chơi đến hết khung giờ)
 */
function canCheckinBooking($booking) {
    if ($booking['status'] !== 'confirmed') {
        return false;
    }
    $start = strtotime($booking['play_date'] . ' ' . $booking['start_time'] . ':00');
    $end = strtotime($booking['play_date'] . ' ' . $booking['end_time'] . ':00');
    $now = time();
    return ($now >= ($start - 1800) && $now <= $end);
}

/**
 * Tự động chuyển các đơn pending hết hạn 15 phút sang 'expired'
 */
function autoExpireBookings($db) {
    try {
        $db->exec("UPDATE bookings SET status = 'expired' WHERE status = 'pending' AND hold_until < NOW()");
    } catch (Exception $e) {
        // bỏ qua lỗi nếu bảng chưa tồn tại
    }
}

/**
 * Ghi nhật ký hệ thống (Audit Log)
 */
function logAudit($actorId, $action, $targetId) {
    try {
        $db = getDB();
        $id = 'log-' . bin2hex(random_bytes(6));
        $stmt = $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$id, $actorId, $action, $targetId]);
    } catch (Exception $e) {
        // im lặng nếu có lỗi ghi log
    }
}

/**
 * Phản hồi dạng JSON cho AJAX
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Làm sạch chuỗi nhập vào
 */
function cleanInput($data, $maxLen = 255) {
    $data = trim((string)$data);
    $data = stripslashes($data);
    if (mb_strlen($data) > $maxLen) {
        $data = mb_substr($data, 0, $maxLen);
    }
    return $data;
}

/**
 * Tạo mã ID ngẫu nhiên có tiền tố
 */
function generateId($prefix = 'ID') {
    return $prefix . '-' . strtoupper(bin2hex(random_bytes(4)));
}
