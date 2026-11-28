<?php
// ============================================================
// PHP BACKEND: QUẢN LÝ SÂN (admin_courts.php)
// Cho phép Chủ sân & Quản trị viên xem, thêm mới, sửa thông tin sân
// ============================================================

require_once __DIR__ . '/config.php';
$db = getDB();
autoExpireBookings($db);

$user = currentUser();
if (!$user || !in_array($user['role'], ['admin', 'owner'])) {
    jsonResponse(['success' => false, 'error' => 'Bạn không có quyền quản lý sân. Vui lòng đăng nhập với tài khoản Quản trị viên hoặc Chủ sân.'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];

// Helper lấy input JSON hoặc Form POST
$input = [];
if ($method === 'POST' || $method === 'PUT') {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = $json;
        }
    }
    if (empty($input)) {
        $input = $_POST;
    }
}

// ------------------------------------------------------------
// 1. GET: Lấy danh sách sân trong phạm vi quản lý
// ------------------------------------------------------------
if ($method === 'GET') {
    $courtId = isset($_GET['id']) ? trim($_GET['id']) : '';

    if (!empty($courtId)) {
        $stmt = $db->prepare("
            SELECT c.*, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone
            FROM courts c
            JOIN users u ON u.id = c.owner_id
            WHERE c.id = ?
        ");
        $stmt->execute([$courtId]);
        $court = $stmt->fetch();

        if (!$court) {
            jsonResponse(['success' => false, 'error' => 'Không tìm thấy sân.'], 404);
        }

        if ($user['role'] === 'owner' && $court['owner_id'] !== $user['id']) {
            jsonResponse(['success' => false, 'error' => 'Bạn không quản lý sân này.'], 403);
        }

        jsonResponse(['success' => true, 'court' => $court]);
    }

    // Danh sách tất cả sân theo quyền
    $sql = "
        SELECT c.*, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone,
               (SELECT COUNT(*) FROM bookings b WHERE b.court_id = c.id AND b.status IN ('pending', 'confirmed')) AS active_bookings_count
        FROM courts c
        JOIN users u ON u.id = c.owner_id
    ";
    $params = [];

    if ($user['role'] === 'owner') {
        $sql .= " WHERE c.owner_id = ?";
        $params[] = $user['id'];
    }

    $sql .= " ORDER BY c.name ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $courts = $stmt->fetchAll();

    // Lấy danh sách các tài khoản chủ sân / admin để hiển thị selectbox phân quyền chủ sân
    $owners = [];
    if ($user['role'] === 'admin') {
        $owners = $db->query("SELECT id, name, email, role FROM users WHERE role IN ('owner', 'admin') AND active = 1 ORDER BY name ASC")->fetchAll();
    }

    // Lấy danh sách 16 khung giờ
    $slots = $db->query("SELECT * FROM slots ORDER BY id ASC")->fetchAll();

    // Lấy bảng giá theo khung giờ
    $prices = $db->query("SELECT court_id, slot_id, amount FROM prices")->fetchAll();

    jsonResponse([
        'success' => true,
        'courts' => $courts,
        'total' => count($courts),
        'owners' => $owners,
        'slots' => $slots,
        'prices' => $prices,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'role' => $user['role']
        ]
    ]);
}

// ------------------------------------------------------------
// 2. POST / PUT: Thêm mới hoặc Cập nhật sân
// ------------------------------------------------------------
if ($method === 'POST' || $method === 'PUT') {
    $courtId = isset($_GET['id']) ? trim($_GET['id']) : (isset($input['id']) ? trim($input['id']) : '');
    $isUpdate = !empty($courtId);

    $name = isset($input['name']) ? trim($input['name']) : '';
    $address = isset($input['address']) ? trim($input['address']) : '';
    $description = isset($input['description']) ? trim($input['description']) : '';
    $price = isset($input['price']) ? (int)$input['price'] : 80000;
    $status = isset($input['status']) ? trim($input['status']) : 'active';
    $openHour = isset($input['open_hour']) ? (int)$input['open_hour'] : 6;
    $closeHour = isset($input['close_hour']) ? (int)$input['close_hour'] : 22;
    $ownerId = isset($input['owner_id']) ? trim($input['owner_id']) : (isset($input['ownerId']) ? trim($input['ownerId']) : '');

    // Validation
    if (empty($name) || mb_strlen($name) > 150) {
        jsonResponse(['success' => false, 'error' => 'Tên sân không được để trống và tối đa 150 ký tự.'], 400);
    }
    if (empty($address) || mb_strlen($address) > 255) {
        jsonResponse(['success' => false, 'error' => 'Địa chỉ sân không được để trống và tối đa 255 ký tự.'], 400);
    }
    if ($price < 1000 || $price > 10000000) {
        jsonResponse(['success' => false, 'error' => 'Giá cơ bản mỗi giờ phải từ 1.000 đ đến 10.000.000 đ.'], 400);
    }
    if (!in_array($status, ['active', 'maintenance', 'inactive'])) {
        jsonResponse(['success' => false, 'error' => 'Trạng thái sân không hợp lệ.'], 400);
    }
    if ($openHour < 6 || $openHour > 21 || $closeHour < 7 || $closeHour > 22 || $openHour >= $closeHour) {
        jsonResponse(['success' => false, 'error' => 'Giờ mở cửa (6-21h) phải trước giờ đóng cửa (7-22h).'], 400);
    }

    // Xác định chủ sân phụ trách
    if ($user['role'] === 'owner') {
        $assignedOwner = $user['id'];
    } else {
        if (!empty($ownerId)) {
            $chkOwner = $db->prepare("SELECT id FROM users WHERE id = ? AND role IN ('owner', 'admin') AND active = 1");
            $chkOwner->execute([$ownerId]);
            if (!$chkOwner->fetch()) {
                jsonResponse(['success' => false, 'error' => 'Mã tài khoản chủ sân không hợp lệ hoặc đã bị khóa.'], 400);
            }
            $assignedOwner = $ownerId;
        } else {
            $assignedOwner = $user['id'];
        }
    }

    if ($isUpdate) {
        // Kiểm tra sân tồn tại
        $checkStmt = $db->prepare("SELECT * FROM courts WHERE id = ?");
        $checkStmt->execute([$courtId]);
        $old = $checkStmt->fetch();

        if (!$old) {
            jsonResponse(['success' => false, 'error' => 'Không tìm thấy sân cần chỉnh sửa.'], 404);
        }

        if ($user['role'] === 'owner' && $old['owner_id'] !== $user['id']) {
            jsonResponse(['success' => false, 'error' => 'Bạn không có quyền chỉnh sửa sân này.'], 403);
        }

        // Nếu chuyển sang bảo trì hoặc ngừng hoạt động: kiểm tra xem có đơn đang chờ/xác nhận không
        if ($status !== 'active') {
            $bCheck = $db->prepare("SELECT COUNT(*) AS total FROM bookings WHERE court_id = ? AND status IN ('pending', 'confirmed')");
            $bCheck->execute([$courtId]);
            $pendingBookings = (int)$bCheck->fetch()['total'];
            if ($pendingBookings > 0) {
                jsonResponse(['success' => false, 'error' => "Sân hiện còn $pendingBookings đơn đặt đang chờ hoặc đã xác nhận. Hãy xử lý hoặc hủy các đơn này trước khi chuyển trạng thái."], 409);
            }
        }

        // Cập nhật thông tin
        $updateSql = "
            UPDATE courts
            SET name = ?, address = ?, description = ?, price = ?, status = ?, open_hour = ?, close_hour = ?
        ";
        $updateParams = [$name, $address, $description, $price, $status, $openHour, $closeHour];

        if ($user['role'] === 'admin') {
            $updateSql .= ", owner_id = ?";
            $updateParams[] = $assignedOwner;
        }

        $updateSql .= " WHERE id = ?";
        $updateParams[] = $courtId;

        $upStmt = $db->prepare($updateSql);
        $upStmt->execute($updateParams);

        // Ghi log
        try {
            $logId = 'log-' . bin2hex(random_bytes(6));
            $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, 'court.update', ?, NOW())")
               ->execute([$logId, $user['id'], $courtId]);
        } catch (Exception $e) {}

        jsonResponse([
            'success' => true,
            'message' => 'Đã cập nhật thông tin sân thành công!',
            'court_id' => $courtId
        ]);
    } else {
        // Thêm sân mới
        $newId = 'court-' . bin2hex(random_bytes(4));
        $insertStmt = $db->prepare("
            INSERT INTO courts (id, owner_id, name, address, description, type, price, status, open_hour, close_hour, created_at)
            VALUES (?, ?, ?, ?, ?, 'Cầu lông', ?, ?, ?, ?, NOW())
        ");
        $insertStmt->execute([$newId, $assignedOwner, $name, $address, $description, $price, $status, $openHour, $closeHour]);

        // Ghi log
        try {
            $logId = 'log-' . bin2hex(random_bytes(6));
            $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, 'court.create', ?, NOW())")
               ->execute([$logId, $user['id'], $newId]);
        } catch (Exception $e) {}

        jsonResponse([
            'success' => true,
            'message' => 'Đã thêm sân mới thành công vào hệ thống!',
            'court_id' => $newId
        ], 201);
    }
}

// ------------------------------------------------------------
// 3. DELETE: Xóa hoặc ngừng hoạt động sân
// ------------------------------------------------------------
if ($method === 'DELETE') {
    $courtId = isset($_GET['id']) ? trim($_GET['id']) : '';
    if (empty($courtId)) {
        jsonResponse(['success' => false, 'error' => 'Thiếu mã sân cần thao tác.'], 400);
    }

    $cStmt = $db->prepare("SELECT * FROM courts WHERE id = ?");
    $cStmt->execute([$courtId]);
    $court = $cStmt->fetch();

    if (!$court) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy sân.'], 404);
    }

    if ($user['role'] === 'owner' && $court['owner_id'] !== $user['id']) {
        jsonResponse(['success' => false, 'error' => 'Bạn không quản lý sân này.'], 403);
    }

    // Kiểm tra đơn đặt
    $bStmt = $db->prepare("SELECT COUNT(*) AS total FROM bookings WHERE court_id = ?");
    $bStmt->execute([$courtId]);
    $totalBookings = (int)$bStmt->fetch()['total'];

    if ($totalBookings > 0) {
        // Chuyển sang ngừng hoạt động
        $db->prepare("UPDATE courts SET status = 'inactive' WHERE id = ?")->execute([$courtId]);
        jsonResponse([
            'success' => true,
            'message' => "Sân đã có dữ liệu đơn đặt lịch sử nên được chuyển sang trạng thái 'Ngừng hoạt động'."
        ]);
    } else {
        // Xóa hoàn toàn
        $db->prepare("DELETE FROM prices WHERE court_id = ?")->execute([$courtId]);
        $db->prepare("DELETE FROM courts WHERE id = ?")->execute([$courtId]);
        jsonResponse([
            'success' => true,
            'message' => 'Đã xóa sân thành công.'
        ]);
    }
}

jsonResponse(['success' => false, 'error' => 'Phương thức không được hỗ trợ.'], 405);
