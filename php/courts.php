<?php
// ============================================================
// PHP BACKEND: TRUY VẤN DANH SÁCH SÂN & KHUNG GIỜ (courts.php)
// Kết nối MySQL, kiểm tra lịch trống theo ngày
// ============================================================
require_once __DIR__ . '/config.php';
$db = getDB();
autoExpireBookings($db);

$date = isset($_GET['date']) && !empty($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$courtId = isset($_GET['court_id']) ? trim($_GET['court_id']) : '';

// 1. Lấy 16 khung giờ
$slots = $db->query("SELECT * FROM slots ORDER BY id ASC")->fetchAll();

// 2. Lấy danh sách sân
$sql = "SELECT c.*, u.name AS owner_name, u.phone AS owner_phone 
        FROM courts c 
        JOIN users u ON u.id = c.owner_id 
        WHERE c.status = 'active'";
$params = [];

if (!empty($keyword)) {
    $sql .= " AND (c.name LIKE ? OR c.address LIKE ? OR c.description LIKE ?)";
    $kw = "%$keyword%";
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
}

if (!empty($courtId)) {
    $sql .= " AND c.id = ?";
    $params[] = $courtId;
}

$sql .= " ORDER BY c.name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$courts = $stmt->fetchAll();

// 3. Lấy tất cả giá giờ cao điểm
$prices = $db->query("SELECT court_id, slot_id, amount FROM prices")->fetchAll();

// 4. Lấy tất cả các slot đã được đặt trong ngày
$occStmt = $db->prepare("
    SELECT id, court_id, slot_id, status, user_id, total, paid 
    FROM bookings 
    WHERE play_date = ? AND status IN ('pending', 'confirmed', 'completed')
");
$occStmt->execute([$date]);
$occupied = $occStmt->fetchAll();

jsonResponse([
    'success' => true,
    'date' => $date,
    'slots' => $slots,
    'courts' => $courts,
    'prices' => $prices,
    'occupied' => $occupied,
    'current_user' => currentUser()
]);
