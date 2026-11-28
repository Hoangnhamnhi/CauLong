<?php
// ============================================================
// PHP BACKEND: DỮ LIỆU MA TRẬN LỊCH SÂN THEO NGÀY (schedule.php)
// Trục dọc 16 khung giờ x Trục ngang các sân cầu lông
// ============================================================
require_once __DIR__ . '/config.php';
$db = getDB();
autoExpireBookings($db);
$user = currentUser();

if (!$user || !in_array($user['role'], ['admin', 'owner'], true)) {
    jsonResponse(['success' => false, 'error' => 'Chỉ chủ sân hoặc quản trị viên được xem lịch vận hành.'], 403);
}

$date = trim($_GET['date'] ?? date('Y-m-d'));

$courtSql = "SELECT id, name, price, open_hour, close_hour FROM courts WHERE status = 'active'";
$courtParams = [];
if ($user['role'] === 'owner') {
    $courtSql .= ' AND owner_id = ?';
    $courtParams[] = $user['id'];
}
$courtSql .= ' ORDER BY name ASC';
$courtStmt = $db->prepare($courtSql);
$courtStmt->execute($courtParams);
$courts = $courtStmt->fetchAll();
$slots = $db->query("SELECT * FROM slots ORDER BY id ASC")->fetchAll();

$stmt = $db->prepare("
    SELECT b.id, b.court_id, b.slot_id, b.status, b.total, b.paid,
           u.name AS customer_name, u.phone AS customer_phone
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN courts c ON c.id = b.court_id
    WHERE b.play_date = ? AND b.status IN ('confirmed', 'completed') AND b.paid > 0
      " . ($user['role'] === 'owner' ? 'AND c.owner_id = ?' : '') . "
");
$stmt->execute($user['role'] === 'owner' ? [$date, $user['id']] : [$date]);
$bookings = $stmt->fetchAll();

// Tạo map: matrix[court_id][slot_id] = booking
$matrix = [];
foreach ($bookings as $b) {
    $matrix[$b['court_id']][$b['slot_id']] = $b;
}

jsonResponse([
    'success' => true,
    'date' => $date,
    'courts' => $courts,
    'slots' => $slots,
    'matrix' => $matrix
]);
