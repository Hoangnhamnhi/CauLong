<?php
// ============================================================
// PHP BACKEND: QUẢN LÝ GIAO DỊCH THANH TOÁN (admin_payments.php)
// Theo dõi các khoản tiền đã ghi nhận, mô phỏng giao dịch
// ============================================================

require_once __DIR__ . '/config.php';
$db = getDB();

$user = currentUser();
if (!$user || !in_array($user['role'], ['admin', 'owner'])) {
    jsonResponse(['success' => false, 'error' => 'Bạn không có quyền truy cập danh sách giao dịch.'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $limit = (int)($_GET['limit'] ?? 500);
    if ($limit <= 0 || $limit > 1000) $limit = 500;

    $sql = "
        SELECT 
            p.id,
            p.booking_id,
            p.amount,
            p.method,
            p.status,
            p.created_at,
            b.play_date,
            s.start_time,
            s.end_time,
            c.id AS court_id,
            c.name AS court_name,
            u.id AS customer_id,
            u.name AS customer_name,
            u.phone AS customer_phone
        FROM payments p
        JOIN bookings b ON b.id = p.booking_id
        JOIN courts c ON c.id = b.court_id
        JOIN slots s ON s.id = b.slot_id
        JOIN users u ON u.id = b.user_id
        WHERE 1=1
    ";

    $params = [];

    // Nếu là chủ sân (owner), chỉ xem giao dịch của các sân mình quản lý
    if ($user['role'] === 'owner') {
        $sql .= " AND c.owner_id = ? ";
        $params[] = $user['id'];
    }

    // Lọc theo từ khóa tìm kiếm
    if (!empty($search)) {
        $sql .= " AND (p.id LIKE ? OR p.booking_id LIKE ? OR u.name LIKE ? OR c.name LIKE ?) ";
        $term = '%' . $search . '%';
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    // Lọc theo trạng thái
    if (!empty($status)) {
        $sql .= " AND p.status = ? ";
        $params[] = $status;
    }

    $sql .= " ORDER BY p.created_at DESC LIMIT " . $limit;

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'payments' => $rows,
        'count' => count($rows)
    ]);
}

jsonResponse(['success' => false, 'error' => 'Phương thức không được hỗ trợ.'], 405);
