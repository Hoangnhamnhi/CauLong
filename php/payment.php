<?php
// ============================================================
// PHP BACKEND: XỬ LÝ THANH TOÁN & TẠO MÃ VIETQR (payment.php)
// Cập nhật trạng thái confirmed khi nhận cọc 30% hoặc đủ 100%
// ============================================================
require_once __DIR__ . '/config.php';
$db = getDB();

$u = currentUser();
if (!$u) {
    jsonResponse(['success' => false, 'error' => 'Vui lòng đăng nhập để thực hiện thanh toán.'], 401);
}

// 1. LẤY THÔNG TIN ĐƠN ĐỂ THANH TOÁN (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bookingId = trim($_GET['id'] ?? '');
    if (empty($bookingId)) {
        jsonResponse(['success' => false, 'error' => 'Thiếu mã đơn đặt sân.'], 400);
    }

    $stmt = $db->prepare("
        SELECT b.*, c.name AS court_name, c.address AS court_address,
               s.start_time, s.end_time, u.name AS customer_name, u.phone AS customer_phone
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN slots s ON s.id = b.slot_id
        JOIN users u ON u.id = b.user_id
        WHERE b.id = ?
    ");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy đơn đặt sân.'], 404);
    }

    // Tính toán số tiền cọc
    $deposit = ceil($booking['total'] * 0.3);
    $remaining = $booking['total'] - $booking['paid'];

    // Tạo link ảnh VietQR động chuẩn ngân hàng MBBank
    $qrUrl = "https://api.vietqr.io/image/970422-75200499999-compact2.jpg?amount=" . $deposit . "&addInfo=" . urlencode($booking['id']) . "&accountName=" . urlencode("SAN CAU LONG QUY NHON");

    jsonResponse([
        'success' => true,
        'booking' => $booking,
        'deposit_amount' => $deposit,
        'remaining_amount' => $remaining,
        'vietqr_url' => $qrUrl,
        'now' => date('Y-m-d H:i:s')
    ]);
}

// 2. XÁC NHẬN THANH TOÁN (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;

    $bookingId = trim($input['booking_id'] ?? '');
    $amount = (int)($input['amount'] ?? 0);
    $method = trim($input['method'] ?? 'chuyen_khoan');
    $idempotency = trim($input['idempotency_key'] ?? ('pay-' . uniqid()));

    if (empty($bookingId) || $amount <= 0) {
        jsonResponse(['success' => false, 'error' => 'Số tiền hoặc mã đơn không hợp lệ.'], 400);
    }

    try {
        $db->beginTransaction();

        $bStmt = $db->prepare("SELECT * FROM bookings WHERE id = ? FOR UPDATE");
        $bStmt->execute([$bookingId]);
        $b = $bStmt->fetch();

        if (!$b) {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Không tìm thấy đơn đặt sân.'], 404);
        }

        // Tạo bản ghi thanh toán
        $payId = 'PAY-' . strtoupper(substr(uniqid(), -6));
        $pStmt = $db->prepare("
            INSERT INTO payments (id, booking_id, amount, method, status, idempotency_key, created_at)
            VALUES (?, ?, ?, ?, 'success', ?, NOW())
        ");
        $pStmt->execute([$payId, $bookingId, $amount, $method, $idempotency]);

        // Cập nhật số tiền đã trả và trạng thái
        $newPaid = $b['paid'] + $amount;
        $newStatus = ($newPaid >= $b['total']) ? 'confirmed' : 'confirmed'; // Cọc 30% đã chuyển sang confirmed

        $uStmt = $db->prepare("UPDATE bookings SET paid = ?, status = ? WHERE id = ?");
        $uStmt->execute([$newPaid, $newStatus, $bookingId]);

        // Ghi nhật ký
        $logStmt = $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, 'payment.success', ?, NOW())");
        $logStmt->execute(['log-' . uniqid(), $u['id'], $bookingId]);

        $db->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Thanh toán thành công! Lịch chơi của bạn đã được xác nhận.',
            'payment_id' => $payId,
            'booking_id' => $bookingId,
            'paid_amount' => $newPaid,
            'status' => $newStatus
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'error' => 'Lỗi xử lý thanh toán: ' . $e->getMessage()], 500);
    }
}
