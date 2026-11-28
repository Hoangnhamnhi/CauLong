<?php
// ============================================================
// PHP BACKEND: GIÁ THEO KHUNG GIỜ (admin_prices.php)
// Cho phép thiết lập giá riêng cho từng khung giờ của sân
// ============================================================

require_once __DIR__ . '/config.php';
$db = getDB();

$user = currentUser();
if (!$user || !in_array($user['role'], ['admin', 'owner'])) {
    jsonResponse(['success' => false, 'error' => 'Bạn không có quyền quản lý giá sân.'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];

$input = [];
if ($method === 'POST' || $method === 'PUT' || $method === 'DELETE') {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $json = json_decode($raw, true);
        if (is_array($json)) $input = $json;
    }
    if (empty($input)) $input = $_POST;
}

// 1. LẤY DANH SÁCH GIÁ RIÊNG
if ($method === 'GET') {
    $courtId = isset($_GET['court_id']) ? trim($_GET['court_id']) : '';
    if (!empty($courtId)) {
        $stmt = $db->prepare("SELECT p.*, s.start_time, s.end_time, c.name AS court_name, c.price AS base_price FROM prices p JOIN slots s ON s.id = p.slot_id JOIN courts c ON c.id = p.court_id WHERE p.court_id = ? ORDER BY p.slot_id ASC");
        $stmt->execute([$courtId]);
        $rows = $stmt->fetchAll();
    } else {
        $sql = "SELECT p.*, s.start_time, s.end_time, c.name AS court_name, c.price AS base_price FROM prices p JOIN slots s ON s.id = p.slot_id JOIN courts c ON c.id = p.court_id ";
        if ($user['role'] === 'owner') {
            $sql .= " WHERE c.owner_id = " . $db->quote($user['id']);
        }
        $sql .= " ORDER BY c.name ASC, p.slot_id ASC";
        $rows = $db->query($sql)->fetchAll();
    }
    jsonResponse(['success' => true, 'prices' => $rows]);
}

// 2. LƯU HOẶC CẬP NHẬT GIÁ RIÊNG
if ($method === 'PUT' || $method === 'POST') {
    $courtId = isset($input['court_id']) ? trim($input['court_id']) : (isset($input['courtId']) ? trim($input['courtId']) : '');
    $slotId = isset($input['slot_id']) ? (int)$input['slot_id'] : (isset($input['slotId']) ? (int)$input['slotId'] : 0);
    $amount = isset($input['amount']) ? (int)$input['amount'] : 0;

    if (empty($courtId) || $slotId < 6 || $slotId > 21 || $amount < 1000 || $amount > 10000000) {
        jsonResponse(['success' => false, 'error' => 'Thông tin sân, khung giờ hoặc giá tiền không hợp lệ.'], 400);
    }

    // Kiểm tra quyền đối với sân
    $cStmt = $db->prepare("SELECT id, owner_id, name FROM courts WHERE id = ?");
    $cStmt->execute([$courtId]);
    $court = $cStmt->fetch();
    if (!$court) {
        jsonResponse(['success' => false, 'error' => 'Không tìm thấy sân.'], 404);
    }
    if ($user['role'] === 'owner' && $court['owner_id'] !== $user['id']) {
        jsonResponse(['success' => false, 'error' => 'Bạn không quản lý sân này.'], 403);
    }

    $id = 'prc-' . bin2hex(random_bytes(4));
    $stmt = $db->prepare("
        INSERT INTO prices (id, court_id, slot_id, amount)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE amount = VALUES(amount)
    ");
    $stmt->execute([$id, $courtId, $slotId, $amount]);

    // Ghi nhật ký
    try {
        $logStmt = $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, 'price.update', ?, NOW())");
        $logStmt->execute(['log-' . uniqid(), $user['id'], $courtId . '@slot-' . $slotId]);
    } catch (Exception $e) {}

    jsonResponse(['success' => true, 'message' => 'Đã lưu giá riêng theo khung giờ thành công!']);
}

// 3. XÓA GIÁ RIÊNG (ĐƯA VỀ GIÁ CƠ BẢN)
if ($method === 'DELETE' || (isset($input['action']) && $input['action'] === 'delete')) {
    $courtId = isset($input['court_id']) ? trim($input['court_id']) : (isset($_GET['court_id']) ? trim($_GET['court_id']) : '');
    $slotId = isset($input['slot_id']) ? (int)$input['slot_id'] : (isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : 0);
    $priceId = isset($input['id']) ? trim($input['id']) : (isset($_GET['id']) ? trim($_GET['id']) : '');

    if (!empty($priceId)) {
        $pStmt = $db->prepare("SELECT p.*, c.owner_id FROM prices p JOIN courts c ON c.id = p.court_id WHERE p.id = ?");
        $pStmt->execute([$priceId]);
        $row = $pStmt->fetch();
        if ($row) {
            if ($user['role'] === 'owner' && $row['owner_id'] !== $user['id']) {
                jsonResponse(['success' => false, 'error' => 'Bạn không có quyền xóa giá sân này.'], 403);
            }
            $del = $db->prepare("DELETE FROM prices WHERE id = ?");
            $del->execute([$priceId]);
            jsonResponse(['success' => true, 'message' => 'Đã xóa giá riêng, sân trở về giá cơ bản.']);
        }
    }

    if (!empty($courtId) && $slotId >= 6 && $slotId <= 21) {
        $cStmt = $db->prepare("SELECT owner_id FROM courts WHERE id = ?");
        $cStmt->execute([$courtId]);
        $court = $cStmt->fetch();
        if ($court && $user['role'] === 'owner' && $court['owner_id'] !== $user['id']) {
            jsonResponse(['success' => false, 'error' => 'Bạn không quản lý sân này.'], 403);
        }
        $del = $db->prepare("DELETE FROM prices WHERE court_id = ? AND slot_id = ?");
        $del->execute([$courtId, $slotId]);
        jsonResponse(['success' => true, 'message' => 'Đã xóa giá riêng thành công.']);
    }

    jsonResponse(['success' => false, 'error' => 'Thiếu thông tin giá cần xóa.'], 400);
}

jsonResponse(['success' => false, 'error' => 'Phương thức không được hỗ trợ.'], 405);
