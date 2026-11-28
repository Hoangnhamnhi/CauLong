<?php
// ============================================================
// PHP BACKEND: TẠO ĐƠN ĐẶT SÂN & GIỮ CHỖ 15 PHÚT (booking.php)
// Khóa giao dịch MySQL chống đặt trùng (Double Booking Lock)
// ============================================================
require_once __DIR__ . '/config.php';
$db = getDB();
autoExpireBookings($db);

$u = currentUser();
if (!$u) {
    jsonResponse(['success' => false, 'error' => 'Vui lòng đăng nhập để thực hiện đặt sân.'], 401);
}

// 1. LẤY CHI TIẾT ĐƠN ĐẶT SÂN (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bookingId = trim($_GET['id'] ?? ($_GET['booking_id'] ?? ''));
    if (empty($bookingId)) {
        jsonResponse(['success' => false, 'error' => 'Thiếu mã đơn đặt sân.'], 400);
    }

    $stmt = $db->prepare("
        SELECT b.*, c.name AS court_name, c.address AS court_address,
               s.start_time, s.end_time, u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email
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

    // Kiểm tra quyền xem đơn: nếu là khách hàng thường thì chỉ được xem đơn của mình
    if ($u['role'] === 'customer' && $booking['user_id'] !== $u['id']) {
        jsonResponse(['success' => false, 'error' => 'Bạn không có quyền xem đơn đặt này.'], 403);
    }

    jsonResponse([
        'success' => true,
        'booking' => $booking
    ]);
}

// 2. TẠO ĐƠN MỚI & GIỮ CHỖ 15 PHÚT (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;

    $courtId = trim($input['court_id'] ?? '');
    $slotId = (int)($input['slot_id'] ?? 0);
    $playDate = trim($input['play_date'] ?? date('Y-m-d'));
    $note = trim($input['note'] ?? '');

    if (empty($courtId) || $slotId < 6 || $slotId > 21) {
        jsonResponse(['success' => false, 'error' => 'Thông tin sân hoặc khung giờ không hợp lệ.'], 400);
    }

    if ($playDate < date('Y-m-d')) {
        jsonResponse(['success' => false, 'error' => 'Không thể đặt sân vào ngày trong quá khứ.'], 400);
    }

    // Nếu là hôm nay và khung giờ đã qua
    if ($playDate === date('Y-m-d') && $slotId <= (int)date('H')) {
        jsonResponse(['success' => false, 'error' => 'Khung giờ này trong ngày đã trôi qua. Vui lòng chọn khung giờ khác.'], 400);
    }

    try {
        $db->beginTransaction();

        // 1. Kiểm tra khóa chống trùng lịch (FOR UPDATE)
        $checkStmt = $db->prepare("
            SELECT id, status, hold_until FROM bookings 
            WHERE court_id = ? AND slot_id = ? AND play_date = ? 
              AND status IN ('pending', 'confirmed', 'completed')
            FOR UPDATE
        ");
        $checkStmt->execute([$courtId, $slotId, $playDate]);
        $existing = $checkStmt->fetch();

        if ($existing) {
            // Nếu là pending nhưng đã quá 15 phút thì cho phép chiếm slot
            if ($existing['status'] === 'pending' && strtotime($existing['hold_until']) < time()) {
                $db->prepare("UPDATE bookings SET status = 'expired' WHERE id = ?")->execute([$existing['id']]);
            } else {
                $db->rollBack();
                jsonResponse(['success' => false, 'error' => 'Rất tiếc! Khung giờ này vừa có người đặt hoặc đang giữ chỗ. Vui lòng chọn khung giờ khác.'], 409);
            }
        }

        // 2. Tính giá tiền (giá giờ cao điểm hoặc giá cơ bản)
        $pStmt = $db->prepare("SELECT amount FROM prices WHERE court_id = ? AND slot_id = ?");
        $pStmt->execute([$courtId, $slotId]);
        $peak = $pStmt->fetchColumn();

        $cStmt = $db->prepare("SELECT name, price FROM courts WHERE id = ?");
        $cStmt->execute([$courtId]);
        $court = $cStmt->fetch();
        if (!$court) {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Không tìm thấy thông tin sân cầu lông.'], 404);
        }

        $total = $peak ? (int)$peak : (int)$court['price'];
        $bookingId = 'BK-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -5));
        $holdUntil = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // 3. Tạo bản ghi đơn đặt sân
        $insStmt = $db->prepare("
            INSERT INTO bookings (id, user_id, court_id, slot_id, play_date, total, paid, status, hold_until, note, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 0, 'pending', ?, ?, NOW())
        ");
        $insStmt->execute([$bookingId, $u['id'], $courtId, $slotId, $playDate, $total, $holdUntil, $note]);

        // 4. Ghi nhật ký
        $logStmt = $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, 'booking.create', ?, NOW())");
        $logStmt->execute(['log-' . uniqid(), $u['id'], $bookingId]);

        $db->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Đã giữ chỗ sân thành công trong 15 phút!',
            'booking' => [
                'id' => $bookingId,
                'court_name' => $court['name'],
                'slot_id' => $slotId,
                'play_date' => $playDate,
                'total' => $total,
                'deposit_amount' => ceil($total * 0.3),
                'hold_until' => $holdUntil
            ]
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'error' => 'Lỗi khi đặt sân: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Phương thức không được hỗ trợ.'], 405);
