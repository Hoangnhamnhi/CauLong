<?php
// ============================================================
// PHP BACKEND - XUẤT BÁO CÁO CSV (UTF-8 BOM CHO EXCEL)
// ============================================================

require_once __DIR__ . '/config.php';

$user = currentUser();
if (!$user || !in_array($user['role'], ['admin', 'owner'])) {
    // Nếu chưa đăng nhập hoặc không phải admin/owner, thông báo
    echo "Bạn cần quyền Quản trị viên (Admin) hoặc Chủ sân (Owner) để tải báo cáo.";
    exit;
}

$db = getDB();
$fromDate = isset($_GET['from']) && !empty($_GET['from']) ? $_GET['from'] : date('Y-m-d', strtotime('-30 days'));
$toDate = isset($_GET['to']) && !empty($_GET['to']) ? $_GET['to'] : date('Y-m-d');

$sql = "
    SELECT b.id, c.name AS court_name, c.address AS court_address,
           b.play_date, s.start_time, s.end_time,
           u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
           b.total, b.paid, b.status, b.created_at
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN slots s ON s.id = b.slot_id
    JOIN users u ON u.id = b.user_id
    WHERE b.play_date BETWEEN ? AND ?
    ORDER BY b.play_date DESC, b.slot_id ASC
";
$stmt = $db->prepare($sql);
$stmt->execute([$fromDate, $toDate]);
$rows = $stmt->fetchAll();

$filename = "Bao_Cao_Dat_San_{$fromDate}_den_{$toDate}.csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Thêm UTF-8 BOM để Excel hiển thị đúng dấu tiếng Việt
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// Tiêu đề cột
fputcsv($output, [
    'Mã Đơn',
    'Tên Sân',
    'Địa Chỉ',
    'Ngày Chơi',
    'Khung Giờ',
    'Khách Hàng',
    'Số Điện Thoại',
    'Email',
    'Tổng Tiền (VNĐ)',
    'Đã Thanh Toán (VNĐ)',
    'Trạng Thái',
    'Thời Điểm Đặt'
]);

$statusMap = [
    'pending' => 'Chờ thanh toán',
    'confirmed' => 'Đã xác nhận',
    'completed' => 'Đã hoàn thành',
    'cancelled' => 'Đã hủy',
    'expired' => 'Hết hạn'
];

foreach ($rows as $r) {
    fputcsv($output, [
        '#' . $r['id'],
        $r['court_name'],
        $r['court_address'],
        $r['play_date'],
        $r['start_time'] . ' - ' . $r['end_time'],
        $r['customer_name'],
        $r['customer_phone'] ?? '',
        $r['customer_email'],
        number_format($r['total'], 0, ',', '.') . ' ₫',
        number_format($r['paid'], 0, ',', '.') . ' ₫',
        $statusMap[$r['status']] ?? $r['status'],
        $r['created_at']
    ]);
}

fclose($output);
exit;
