<?php
// ============================================================
// PHP BACKEND: DANH SÁCH ĐƠN ĐẶT & HỦY ĐƠN (my_bookings.php)
// Khách hàng quản lý lịch chơi, hủy trước 2 tiếng
// ============================================================
require_once __DIR__ . '/config.php';
$db = getDB();
autoExpireBookings($db);

$u = currentUser();
if (!$u) {
    jsonResponse(['success' => false, 'error' => 'Vui lòng đăng nhập.'], 401);
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';

// 1. DANH SÁCH ĐƠN
if ($action === 'list') {
    $status = trim($_GET['status'] ?? '');
    
    // Admin xem toàn bộ, chủ sân chỉ xem các đơn đã cọc/đã thanh toán của sân mình.
    $isManager = in_array($u['role'], ['admin', 'owner']);
    $viewAll = isset($_GET['all']) && $_GET['all'] == '1' && $isManager;

    $sql = "
        SELECT b.*, c.name AS court_name, c.address AS court_address,
               s.start_time, s.end_time, u.name AS customer_name, u.phone AS customer_phone
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN slots s ON s.id = b.slot_id
        JOIN users u ON u.id = b.user_id
    ";

    $params = [];
    $where = [];

    if (!$viewAll) {
        $where[] = "b.user_id = ?";
        $params[] = $u['id'];
    }

    if ($u['role'] === 'owner' && $viewAll) {
        $where[] = "c.owner_id = ?";
        $params[] = $u['id'];
        $where[] = "b.paid > 0";
        $where[] = "b.status IN ('confirmed', 'completed')";
    }

    if (!empty($status)) {
        $where[] = "b.status = ?";
        $params[] = $status;
    }

    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY b.play_date DESC, b.slot_id DESC LIMIT 100";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Tính toán quyền hủy: trước 2 tiếng so với giờ bắt đầu chơi
    foreach ($rows as &$r) {
        $playTimestamp = strtotime($r['play_date'] . ' ' . $r['start_time']);
        $r['can_cancel'] = in_array($r['status'], ['pending', 'confirmed']) && ($playTimestamp - time() >= 7200);
    }

    jsonResponse(['success' => true, 'bookings' => $rows]);
}

// 2. HỦY ĐƠN ĐẶT SÂN
if ($action === 'cancel' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;

    $bookingId = trim($input['id'] ?? '');
    if (empty($bookingId)) {
        jsonResponse(['success' => false, 'error' => 'Thiếu mã đơn đặt sân.'], 400);
    }

    $bStmt = $db->prepare("SELECT * FROM bookings WHERE id = ?");
    $bStmt->execute([$bookingId]);
    $b = $bStmt->fetch();

    if (!$b) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy đơn.'], 404);
    }

    // Kiểm tra quyền
    if ($b['user_id'] !== $u['id'] && !in_array($u['role'], ['admin', 'owner'])) {
        jsonResponse(['success' => false, 'error' => 'Bạn không có quyền hủy đơn này.'], 403);
    }

    // Kiểm tra thời gian: Hủy trước tối thiểu 2 tiếng
    $playTimestamp = strtotime($b['play_date'] . ' ' . sprintf('%02d:00:00', $b['slot_id']));
    if (($playTimestamp - time()) < 7200 && $u['role'] === 'customer') {
        jsonResponse(['success' => false, 'error' => 'Chính sách: Chỉ được hủy đơn trước giờ chơi tối thiểu 2 tiếng.'], 400);
    }

    $db->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bookingId]);

    // Ghi nhật ký
    $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, 'booking.cancel', ?, NOW())")
       ->execute(['log-' . uniqid(), $u['id'], $bookingId]);

    jsonResponse(['success' => true, 'message' => 'Đã hủy đơn đặt sân thành công!']);
}
