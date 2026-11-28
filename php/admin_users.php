<?php
// ============================================================
// PHP BACKEND: TÀI KHOẢN & PHÂN QUYỀN (admin_users.php)
// Cho phép Quản trị viên phân quyền (Admin, Chủ sân, Khách hàng) và khóa/mở khóa tài khoản
// ============================================================

require_once __DIR__ . '/config.php';
$db = getDB();

$user = currentUser();
if (!$user || !in_array($user['role'], ['admin', 'owner'])) {
    jsonResponse(['success' => false, 'error' => 'Bạn không có quyền truy cập quản lý người dùng.'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];

$input = [];
if ($method === 'POST' || $method === 'PUT') {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $json = json_decode($raw, true);
        if (is_array($json)) $input = $json;
    }
    if (empty($input)) $input = $_POST;
}

// ------------------------------------------------------------
// 1. GET: Lấy danh sách tài khoản
// ------------------------------------------------------------
if ($method === 'GET') {
    if ($user['role'] === 'admin') {
        $users = $db->query("
            SELECT id, email, name, phone, role, active, created_at,
                   (SELECT COUNT(*) FROM courts c WHERE c.owner_id = users.id) AS total_courts,
                   (SELECT COUNT(*) FROM bookings b WHERE b.user_id = users.id) AS total_bookings
            FROM users
            ORDER BY created_at DESC
        ")->fetchAll();
    } else {
        // Chủ sân chỉ xem danh sách khách đã đặt sân của mình
        $stmt = $db->prepare("
            SELECT DISTINCT u.id, u.email, u.name, u.phone, u.role, u.active, u.created_at,
                   0 AS total_courts,
                   (SELECT COUNT(*) FROM bookings b2 WHERE b2.user_id = u.id) AS total_bookings
            FROM users u
            JOIN bookings b ON b.user_id = u.id
            JOIN courts c ON c.id = b.court_id
            WHERE c.owner_id = ?
            ORDER BY u.name ASC
        ");
        $stmt->execute([$user['id']]);
        $users = $stmt->fetchAll();
    }

    jsonResponse([
        'success' => true,
        'users' => $users,
        'current_user' => [
            'id' => $user['id'],
            'role' => $user['role']
        ]
    ]);
}

// ------------------------------------------------------------
// 2. PUT: Cập nhật phân quyền hoặc khóa/mở khóa tài khoản
// ------------------------------------------------------------
if ($method === 'PUT' || $method === 'POST') {
    if ($user['role'] !== 'admin') {
        jsonResponse(['success' => false, 'error' => 'Chỉ Quản trị viên hệ thống mới có quyền phân quyền và khóa tài khoản.'], 403);
    }

    $targetId = isset($_GET['id']) ? trim($_GET['id']) : (isset($input['id']) ? trim($input['id']) : '');
    if (empty($targetId)) {
        jsonResponse(['success' => false, 'error' => 'Thiếu mã tài khoản cần phân quyền.'], 400);
    }

    if ($targetId === $user['id']) {
        jsonResponse(['success' => false, 'error' => 'Bạn không thể tự thay đổi vai trò hoặc khóa chính tài khoản quản trị của mình.'], 400);
    }

    $targetStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $targetStmt->execute([$targetId]);
    $target = $targetStmt->fetch();

    if (!$target) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy tài khoản người dùng.'], 404);
    }

    $newRole = isset($input['role']) ? trim($input['role']) : $target['role'];
    $newActive = isset($input['active']) ? (int)$input['active'] : (int)$target['active'];

    if (!in_array($newRole, ['customer', 'owner', 'admin'])) {
        jsonResponse(['success' => false, 'error' => 'Vai trò không hợp lệ. Chỉ chấp nhận: customer, owner, admin.'], 400);
    }
    if (!in_array($newActive, [0, 1])) {
        jsonResponse(['success' => false, 'error' => 'Trạng thái hoạt động không hợp lệ.'], 400);
    }

    // Nếu hạ quyền từ Chủ sân xuống Khách hàng hoặc khóa tài khoản chủ sân:
    // Kiểm tra xem người này còn sân nào đang hoạt động không
    if ($target['role'] !== 'customer' && ($newRole === 'customer' || $newActive === 0)) {
        $cCheck = $db->prepare("SELECT COUNT(*) AS total FROM courts WHERE owner_id = ? AND status <> 'inactive'");
        $cCheck->execute([$targetId]);
        $activeCourts = (int)$cCheck->fetch()['total'];

        if ($activeCourts > 0) {
            jsonResponse([
                'success' => false,
                'error' => "Tài khoản này đang quản lý $activeCourts sân đang hoạt động. Vui lòng chuyển quyền quản lý các sân này cho chủ sân khác trước khi hạ quyền hoặc khóa tài khoản."
            ], 409);
        }
    }

    $upStmt = $db->prepare("UPDATE users SET role = ?, active = ? WHERE id = ?");
    $upStmt->execute([$newRole, $newActive, $targetId]);

    // Ghi log kiểm toán
    try {
        $logId = 'log-' . bin2hex(random_bytes(6));
        $action = 'user.update_role_' . $newRole;
        if ($newActive !== (int)$target['active']) {
            $action = $newActive === 1 ? 'user.unlock' : 'user.lock';
        }
        $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, ?, ?, NOW())")
           ->execute([$logId, $user['id'], $action, $targetId]);
    } catch (Exception $e) {}

    jsonResponse([
        'success' => true,
        'message' => "Đã cập nhật tài khoản '{$target['name']}' thành công!"
    ]);
}

jsonResponse(['success' => false, 'error' => 'Phương thức không được hỗ trợ.'], 405);
