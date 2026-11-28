<?php
require_once __DIR__ . '/../includes/functions.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$db = getDB();

// Tự động hết hạn các đơn pending quá 15 phút
autoExpireBookings($db);

// 1. LẤY GIÁ THEO KHUNG GIỜ VÀ SÂN
if ($action === 'get_price') {
    $courtId = cleanInput(isset($_GET['court_id']) ? $_GET['court_id'] : '');
    $slotId = (int)(isset($_GET['slot_id']) ? $_GET['slot_id'] : 0);

    if (empty($courtId) || $slotId < 6 || $slotId > 21) {
        jsonResponse(['error' => 'Thông tin không hợp lệ'], 400);
    }

    $cStmt = $db->prepare("SELECT price FROM courts WHERE id = ?");
    $cStmt->execute([$courtId]);
    $court = $cStmt->fetch();
    if (!$court) {
        jsonResponse(['error' => 'Không tìm thấy sân'], 404);
    }

    $basePrice = (int)$court['price'];

    // Kiểm tra giá riêng giờ cao điểm
    $pStmt = $db->prepare("SELECT amount FROM prices WHERE court_id = ? AND slot_id = ?");
    $pStmt->execute([$courtId, $slotId]);
    $customPrice = $pStmt->fetch();

    $finalPrice = $customPrice ? (int)$customPrice['amount'] : $basePrice;

    jsonResponse([
        'court_id' => $courtId,
        'slot_id' => $slotId,
        'price' => $finalPrice,
        'is_peak' => ($customPrice !== false)
    ]);
}

// 2. TẠO ĐƠN ĐẶT SÂN (GIỮ CHỖ 15 PHÚT)
if ($action === 'create_booking' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $courtId = cleanInput(isset($_POST['court_id']) ? $_POST['court_id'] : '');
    $slotId = (int)(isset($_POST['slot_id']) ? $_POST['slot_id'] : 0);
    $playDate = cleanInput(isset($_POST['play_date']) ? $_POST['play_date'] : '');
    $note = cleanInput(isset($_POST['note']) ? $_POST['note'] : '', 500);

    if (empty($courtId) || $slotId < 6 || $slotId > 21 || empty($playDate)) {
        jsonResponse(['success' => false, 'error' => 'Vui lòng chọn đầy đủ sân, ngày và khung giờ.'], 400);
    }

    // Kiểm tra ngày chơi không được ở quá khứ
    if ($playDate < date('Y-m-d')) {
        jsonResponse(['success' => false, 'error' => 'Không thể đặt sân cho ngày trong quá khứ.'], 400);
    }

    // Nếu đặt trong ngày hôm nay, kiểm tra giờ bắt đầu phải sau hiện tại
    if ($playDate === date('Y-m-d') && $slotId <= (int)date('H')) {
        jsonResponse(['success' => false, 'error' => 'Khung giờ này đã qua trong ngày hôm nay.'], 400);
    }

    // Xác định người dùng
    $u = currentUser();
    $userId = $u ? $u['id'] : null;

    if (!$userId) {
        $guestName = cleanInput(isset($_POST['guest_name']) ? $_POST['guest_name'] : '');
        $guestPhone = cleanInput(isset($_POST['guest_phone']) ? $_POST['guest_phone'] : '');
        $guestEmail = cleanInput(isset($_POST['guest_email']) ? $_POST['guest_email'] : '');

        if (empty($guestName) || empty($guestEmail) || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['success' => false, 'error' => 'Vui lòng cung cấp họ tên và email hợp lệ để nhận vé.'], 400);
        }

        // Tìm hoặc tạo tài khoản cho khách
        $uStmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $uStmt->execute([$guestEmail]);
        $existing = $uStmt->fetch();

        if ($existing) {
            $userId = $existing['id'];
        } else {
            $userId = generateId('usr');
            $pwdHash = password_hash('Demo@123456', PASSWORD_DEFAULT);
            $insU = $db->prepare("INSERT INTO users (id, email, name, phone, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, ?, 'customer', 1, NOW())");
            $insU->execute([$userId, $guestEmail, $guestName, $guestPhone, $pwdHash]);
        }
    }

    try {
        $db->beginTransaction();

        // Kiểm tra sân hoạt động
        $cStmt = $db->prepare("SELECT * FROM courts WHERE id = ? FOR UPDATE");
        $cStmt->execute([$courtId]);
        $court = $cStmt->fetch();

        if (!$court || $court['status'] !== 'active') {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Sân này hiện đang không hoạt động hoặc đang bảo trì.'], 400);
        }

        if ($slotId < $court['open_hour'] || $slotId >= $court['close_hour']) {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Khung giờ nằm ngoài thời gian mở cửa của sân.'], 400);
        }

        // Kiểm tra chống đặt trùng (Double-Booking Check)
        $chk = $db->prepare("SELECT id FROM bookings WHERE court_id = ? AND play_date = ? AND slot_id = ? AND status IN ('pending', 'confirmed', 'completed') FOR UPDATE");
        $chk->execute([$courtId, $playDate, $slotId]);
        if ($chk->fetch()) {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Khung giờ này vừa có người đặt hoặc đang giữ chỗ! Vui lòng chọn khung giờ khác.'], 409);
        }

        // Lấy giá tiền
        $price = (int)$court['price'];
        $pStmt = $db->prepare("SELECT amount FROM prices WHERE court_id = ? AND slot_id = ?");
        $pStmt->execute([$courtId, $slotId]);
        $pCustom = $pStmt->fetch();
        if ($pCustom) {
            $price = (int)$pCustom['amount'];
        }

        $bookingId = generateId('BK');
        // Giữ chỗ trong 15 phút
        $holdUntil = date('Y-m-d H:i:s', time() + 900);

        $bStmt = $db->prepare("INSERT INTO bookings (id, user_id, court_id, slot_id, play_date, total, paid, status, hold_until, note, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, 'pending', ?, ?, NOW())");
        $bStmt->execute([$bookingId, $userId, $courtId, $slotId, $playDate, $price, $holdUntil, $note]);

        logAudit($userId, 'booking.create', $bookingId);

        $db->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Đã giữ chỗ thành công trong 15 phút! Vui lòng thanh toán cọc tối thiểu 30% để xác nhận vé.',
            'booking_id' => $bookingId,
            'total' => $price,
            'hold_until' => $holdUntil
        ], 201);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Lỗi tạo đơn đặt sân: ' . $e->getMessage()], 500);
    }
}

// 3. THANH TOÁN TIỀN SÂN
if ($action === 'create_payment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = cleanInput(isset($_POST['booking_id']) ? $_POST['booking_id'] : '');
    $amount = (int)(isset($_POST['amount']) ? $_POST['amount'] : 0);
    $method = cleanInput(isset($_POST['method']) ? $_POST['method'] : 'chuyen_khoan');

    if (empty($bookingId) || $amount <= 0) {
        jsonResponse(['success' => false, 'error' => 'Số tiền thanh toán không hợp lệ.'], 400);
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

        if (!in_array($b['status'], ['pending', 'confirmed'])) {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Đơn đặt sân này hiện không thể thanh toán (trạng thái: ' . $b['status'] . ').'], 400);
        }

        $remaining = $b['total'] - $b['paid'];
        if ($amount > $remaining) {
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Số tiền thanh toán vượt quá số tiền còn thiếu (' . formatMoney($remaining) . ').'], 400);
        }

        // Nếu là lần trả đầu tiên (paid = 0), phải cọc tối thiểu 30%
        if ($b['paid'] == 0 && $amount < ceil($b['total'] * 0.3)) {
            $minDeposit = ceil($b['total'] * 0.3);
            $db->rollBack();
            jsonResponse(['success' => false, 'error' => 'Tiền cọc lần đầu phải đạt tối thiểu 30% tổng tiền (' . formatMoney($minDeposit) . ').'], 400);
        }

        $payId = generateId('PAY');
        $idempotencyKey = 'key-' . $payId . '-' . time();

        // Ghi lịch sử thanh toán
        $pStmt = $db->prepare("INSERT INTO payments (id, booking_id, amount, method, status, idempotency_key, created_at) VALUES (?, ?, ?, ?, 'success', ?, NOW())");
        $pStmt->execute([$payId, $bookingId, $amount, $method, $idempotencyKey]);

        // Cập nhật đơn đặt sân: cộng tiền đã trả, chuyển pending -> confirmed
        $newStatus = ($b['status'] === 'pending') ? 'confirmed' : $b['status'];
        $upStmt = $db->prepare("UPDATE bookings SET paid = paid + ?, status = ? WHERE id = ?");
        $upStmt->execute([$amount, $newStatus, $bookingId]);

        $actorId = isLoggedIn() ? currentUser()['id'] : $b['user_id'];
        logAudit($actorId, 'payment.success', $bookingId);

        $db->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Thanh toán thành công số tiền ' . formatMoney($amount) . '!',
            'payment_id' => $payId
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Lỗi xử lý thanh toán: ' . $e->getMessage()], 500);
    }
}

// 4. HỦY ĐƠN ĐẶT SÂN (TRƯỚC GIỜ CHƠI TỐI THIỂU 2 TIẾNG)
if ($action === 'cancel_booking' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = cleanInput(isset($_POST['booking_id']) ? $_POST['booking_id'] : '');

    $bStmt = $db->prepare("SELECT b.*, s.start_time, s.end_time FROM bookings b JOIN slots s ON s.id = b.slot_id WHERE b.id = ?");
    $bStmt->execute([$bookingId]);
    $b = $bStmt->fetch();

    if (!$b) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy đơn đặt sân.'], 404);
    }

    // Kiểm tra quyền hủy
    $u = currentUser();
    if (!$u || (!isManager() && $u['id'] !== $b['user_id'])) {
        jsonResponse(['success' => false, 'error' => 'Bạn không có quyền hủy đơn này.'], 403);
    }

    if (!canCancelBooking($b)) {
        jsonResponse(['success' => false, 'error' => 'Chính sách: Chỉ được hủy đơn trước giờ chơi tối thiểu 2 tiếng.'], 400);
    }

    $db->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bookingId]);
    logAudit($u['id'], 'booking.cancel', $bookingId);

    jsonResponse(['success' => true, 'message' => 'Đã hủy đơn đặt sân thành công.']);
}

// 5. XÁC NHẬN NHẬN SÂN (CHECK-IN)
if ($action === 'checkin_booking' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isManager()) {
        jsonResponse(['success' => false, 'error' => 'Chỉ chủ sân hoặc quản trị viên mới có thể xác nhận nhận sân.'], 403);
    }

    $bookingId = cleanInput(isset($_POST['booking_id']) ? $_POST['booking_id'] : '');

    $bStmt = $db->prepare("SELECT b.*, s.start_time, s.end_time FROM bookings b JOIN slots s ON s.id = b.slot_id WHERE b.id = ?");
    $bStmt->execute([$bookingId]);
    $b = $bStmt->fetch();

    if (!$b) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy đơn đặt sân.'], 404);
    }

    if ($b['status'] !== 'confirmed') {
        jsonResponse(['success' => false, 'error' => 'Chỉ có thể check-in đơn đã xác nhận.'], 400);
    }

    $u = currentUser();
    $db->beginTransaction();
    $db->prepare("INSERT IGNORE INTO checkins (booking_id, actor_id, created_at) VALUES (?, ?, NOW())")->execute([$bookingId, $u['id']]);
    $db->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?")->execute([$bookingId]);
    logAudit($u['id'], 'booking.checkin', $bookingId);
    $db->commit();

    jsonResponse(['success' => true, 'message' => 'Đã xác nhận khách nhận sân thành công!']);
}

// 6. LẤY CHI TIẾT VÉ ĐIỆN TỬ
if ($action === 'get_ticket') {
    $bookingId = cleanInput(isset($_GET['booking_id']) ? $_GET['booking_id'] : '');

    $stmt = $db->prepare("
        SELECT b.*, c.name AS court_name, c.address AS court_address,
               s.start_time, s.end_time,
               u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN slots s ON s.id = b.slot_id
        JOIN users u ON u.id = b.user_id
        WHERE b.id = ?
    ");
    $stmt->execute([$bookingId]);
    $b = $stmt->fetch();

    if (!$b) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy thông tin vé.'], 404);
    }

    $b['play_date_vn'] = formatDateVN($b['play_date']);
    $b['status_badge'] = getStatusBadge($b['status']);

    jsonResponse(['success' => true, 'booking' => $b]);
}

// 7. NHẬP NHANH CỤM SÂN QUY NHƠN VÀO DANH SÁCH QUẢN LÝ
if ($action === 'import_venue' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isManager()) {
        jsonResponse(['success' => false, 'error' => 'Không có quyền thực hiện.'], 403);
    }

    $name = cleanInput(isset($_POST['name']) ? $_POST['name'] : '');
    $address = cleanInput(isset($_POST['address']) ? $_POST['address'] : '');
    $price = (int)(isset($_POST['price']) ? $_POST['price'] : 80000);
    $u = currentUser();

    $courtId = 'court-' . bin2hex(random_bytes(3));
    $stmt = $db->prepare("INSERT INTO courts (id, owner_id, name, address, description, type, price, status, open_hour, close_hour, created_at) VALUES (?, ?, ?, ?, 'Sân cầu lông tiêu chuẩn tại Quy Nhơn, thảm PVC cao cấp.', 'Cầu lông', ?, 'active', 6, 22, NOW())");
    $stmt->execute([$courtId, $u['id'], $name, $address, $price]);

    logAudit($u['id'], 'venue.import', $courtId);
    jsonResponse(['success' => true, 'message' => "Đã thêm '$name' vào danh sách sân quản lý!"]);
}

jsonResponse(['error' => 'Hành động không xác định'], 400);
