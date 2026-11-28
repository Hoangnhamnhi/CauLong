<?php
// ============================================================
// PHP BACKEND: THỐNG KÊ DOANH THU & HOẠT ĐỘNG (stats.php)
// Tính toán KPI, việc cần theo dõi hôm nay, biểu đồ cột & sân
// ============================================================

require_once __DIR__ . '/config.php';
$db = getDB();

$user = currentUser();
if (!$user || !in_array($user['role'], ['admin', 'owner'])) {
    jsonResponse(['success' => false, 'error' => 'Bạn không có quyền xem thống kê.'], 403);
}

$from = trim($_GET['from'] ?? date('Y-m-d', strtotime('-29 days')));
$to = trim($_GET['to'] ?? date('Y-m-d'));

$scopeSql = "";
$scopeParams = [];
if ($user['role'] === 'owner') {
    $scopeSql = " AND c.owner_id = ? ";
    $scopeParams[] = $user['id'];
}

// 1. VIỆC CẦN THEO DÕI HÔM NAY (OPERATIONS BAR)
$today = date('Y-m-d');
$opSql = "
    SELECT 
        COUNT(b.id) AS today_bookings,
        COALESCE(SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count,
        COALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'completed') THEN (b.total - b.paid) ELSE 0 END), 0) AS outstanding_amount
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    WHERE b.play_date = ? AND b.status IN ('pending', 'confirmed', 'completed')
" . $scopeSql;

$opStmt = $db->prepare($opSql);
$opStmt->execute(array_merge([$today], $scopeParams));
$opData = $opStmt->fetch();

// 2. KPI TỔNG QUAN TRONG KỲ
$kpiSql = "
    SELECT 
        COUNT(b.id) AS total_bookings,
        COALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'completed') THEN 1 ELSE 0 END), 0) AS valid_bookings
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    WHERE b.play_date >= ? AND b.play_date <= ?
" . $scopeSql;

$kpiStmt = $db->prepare($kpiSql);
$kpiStmt->execute(array_merge([$from, $to], $scopeParams));
$kpi = $kpiStmt->fetch();

// 3. DOANH THU THỰC NHẬN TỪ BẢNG PAYMENTS TRONG KỲ
$paySql = "
    SELECT 
        COALESCE(SUM(p.amount), 0) AS total_revenue
    FROM payments p
    JOIN bookings b ON b.id = p.booking_id
    JOIN courts c ON c.id = b.court_id
    WHERE p.status = 'success' 
      AND DATE(p.created_at) >= ? AND DATE(p.created_at) <= ?
" . $scopeSql;

$payStmt = $db->prepare($paySql);
$payStmt->execute(array_merge([$from, $to], $scopeParams));
$payData = $payStmt->fetch();
$totalRevenue = (int)$payData['total_revenue'];

// Nếu chưa có giao dịch nào qua payments, lấy theo SUM(b.paid)
if ($totalRevenue === 0) {
    $altSql = "SELECT COALESCE(SUM(b.paid), 0) AS total_paid FROM bookings b JOIN courts c ON c.id = b.court_id WHERE b.play_date >= ? AND b.play_date <= ? " . $scopeSql;
    $altStmt = $db->prepare($altSql);
    $altStmt->execute(array_merge([$from, $to], $scopeParams));
    $totalRevenue = (int)$altStmt->fetchColumn();
}

// 4. LƯỢT ĐẶT THEO NGÀY (DAILY BOOKINGS & VALID)
$dailySql = "
    SELECT 
        b.play_date AS `date`,
        COUNT(b.id) AS bookings,
        SUM(CASE WHEN b.status IN ('confirmed', 'completed') THEN 1 ELSE 0 END) AS valid
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    WHERE b.play_date >= ? AND b.play_date <= ?
    " . $scopeSql . "
    GROUP BY b.play_date
    ORDER BY b.play_date ASC
";
$dailyStmt = $db->prepare($dailySql);
$dailyStmt->execute(array_merge([$from, $to], $scopeParams));
$daily = $dailyStmt->fetchAll();

// 5. TIỀN THANH TOÁN THEO NGÀY (CASH / REVENUE PER DAY)
$cashSql = "
    SELECT 
        DATE(p.created_at) AS `date`,
        SUM(p.amount) AS revenue
    FROM payments p
    JOIN bookings b ON b.id = p.booking_id
    JOIN courts c ON c.id = b.court_id
    WHERE p.status = 'success'
      AND DATE(p.created_at) >= ? AND DATE(p.created_at) <= ?
    " . $scopeSql . "
    GROUP BY DATE(p.created_at)
    ORDER BY `date` ASC
";
$cashStmt = $db->prepare($cashSql);
$cashStmt->execute(array_merge([$from, $to], $scopeParams));
$cash = $cashStmt->fetchAll();

// Nếu bảng cash rỗng, lấy từ bookings theo play_date
if (empty($cash)) {
    $cash = array_map(function($d) {
        return ['date' => $d['date'], 'revenue' => 0];
    }, $daily);
}

// 6. LƯỢT ĐẶT THEO 16 KHUNG GIỜ (06:00 - 21:00)
$hourSql = "
    SELECT 
        s.id AS slot_id,
        s.start_time,
        s.end_time,
        CONCAT(s.start_time, ' - ', s.end_time) AS hour_label,
        COUNT(b.id) AS count
    FROM slots s
    LEFT JOIN bookings b ON b.slot_id = s.id 
      AND b.play_date >= ? AND b.play_date <= ? 
      AND b.status IN ('confirmed', 'completed')
    GROUP BY s.id, s.start_time, s.end_time
    ORDER BY s.id ASC
";
$hourStmt = $db->prepare($hourSql);
$hourStmt->execute([$from, $to]);
$byHour = $hourStmt->fetchAll();

// 7. HOẠT ĐỘNG THEO SÂN (BY COURT)
$courtSql = "
    SELECT 
        c.id, c.name,
        COUNT(b.id) AS count,
        COALESCE(SUM(b.paid), 0) AS revenue
    FROM courts c
    LEFT JOIN bookings b ON b.court_id = c.id 
      AND b.play_date >= ? AND b.play_date <= ? 
      AND b.status IN ('confirmed', 'completed')
    WHERE 1=1 " . ($user['role'] === 'owner' ? " AND c.owner_id = " . $db->quote($user['id']) : "") . "
    GROUP BY c.id, c.name
    ORDER BY count DESC, revenue DESC
";
$courtStmt = $db->prepare($courtSql);
$courtStmt->execute([$from, $to]);
$byCourt = $courtStmt->fetchAll();

// 8. TÍNH TỶ LỆ LẤP ĐẦY THAM KHẢO & SÂN ĐANG HOẠT ĐỘNG
$activeCourtsCount = (int)$db->query("SELECT COUNT(*) FROM courts WHERE status = 'active' " . ($user['role'] === 'owner' ? " AND owner_id = " . $db->quote($user['id']) : ""))->fetchColumn();
$activeHoursSum = (int)$db->query("SELECT COALESCE(SUM(close_hour - open_hour), 0) FROM courts WHERE status = 'active' " . ($user['role'] === 'owner' ? " AND owner_id = " . $db->quote($user['id']) : ""))->fetchColumn();

$daysCount = max(1, round((strtotime($to) - strtotime($from)) / 86400) + 1);
$totalAvailableHours = $activeHoursSum * $daysCount;
$validBookingsCount = (int)($kpi['valid_bookings'] ?? 0);
$occupancy = $totalAvailableHours > 0 ? round(($validBookingsCount / $totalAvailableHours) * 100, 1) : 0;
if ($occupancy > 100) $occupancy = 100;

jsonResponse([
    'success' => true,
    'from' => $from,
    'to' => $to,
    'total_bookings' => (int)($kpi['total_bookings'] ?? 0),
    'valid_bookings' => $validBookingsCount,
    'total_revenue' => $totalRevenue,
    'occupancy_rate' => $occupancy,
    'active_courts' => $activeCourtsCount,
    'operations' => [
        'today' => (int)($opData['today_bookings'] ?? 0),
        'pending' => (int)($opData['pending_count'] ?? 0),
        'outstanding' => (int)($opData['outstanding_amount'] ?? 0)
    ],
    'daily' => $daily,
    'cash' => $cash,
    'by_hour' => $byHour,
    'by_court' => $byCourt
]);
