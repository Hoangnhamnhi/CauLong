<?php
// ============================================================
// PHP BACKEND: XỬ LÝ VÉ ĐIỆN TỬ, XUẤT .TXT VÀ .ICS (ticket.php)
// ============================================================
require_once __DIR__ . '/config.php';
$db = getDB();

$bookingId = trim($_GET['id'] ?? '');
$format = trim($_GET['format'] ?? 'json');

if (empty($bookingId)) {
    jsonResponse(['success' => false, 'error' => 'Thiếu mã đơn đặt sân.'], 400);
}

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
    jsonResponse(['success' => false, 'error' => 'Không tìm thấy thông tin đơn đặt sân.'], 404);
}

// 1. XUẤT FILE .TXT (Notepad UTF-8 BOM)
if ($format === 'txt') {
    $filename = "Phieu_Dat_San_" . $b['id'] . ".txt";
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    echo "========================================================\r\n";
    echo "           PHIẾU ĐẶT SÂN CẦU LÔNG ĐIỆN TỬ              \r\n";
    echo "              HỆ THỐNG CẦU LÔNG ONLINE                  \r\n";
    echo "========================================================\r\n\r\n";
    echo "MÃ ĐƠN ĐẶT SÂN  : #" . $b['id'] . "\r\n";
    echo "SÂN CẦU LÔNG    : " . $b['court_name'] . "\r\n";
    echo "ĐỊA CHỈ SÂN     : " . $b['court_address'] . "\r\n";
    echo "NGÀY CHƠI       : " . date('d/m/Y', strtotime($b['play_date'])) . "\r\n";
    echo "KHUNG GIỜ       : " . $b['start_time'] . " - " . $b['end_time'] . "\r\n";
    echo "KHÁCH HÀNG      : " . $b['customer_name'] . "\r\n";
    echo "SỐ ĐIỆN THOẠI   : " . ($b['customer_phone'] ?: 'Chưa cập nhật') . "\r\n";
    echo "EMAIL           : " . $b['customer_email'] . "\r\n\r\n";
    echo "--------------------------------------------------------\r\n";
    echo "TỔNG TIỀN       : " . number_format($b['total'], 0, ',', '.') . " ₫\r\n";
    echo "ĐÃ THANH TOÁN   : " . number_format($b['paid'], 0, ',', '.') . " ₫\r\n";
    echo "CÒN LẠI         : " . number_format($b['total'] - $b['paid'], 0, ',', '.') . " ₫\r\n";
    echo "TRẠNG THÁI      : " . strtoupper($b['status']) . "\r\n";
    echo "--------------------------------------------------------\r\n\r\n";
    echo "LƯU Ý KHI ĐẾN SÂN:\r\n";
    echo "1. Quý khách vui lòng đến trước giờ chơi 10-15 phút để làm thủ tục nhận sân.\r\n";
    echo "2. Xuất trình mã phiếu này cho nhân viên tại quầy check-in.\r\n";
    exit;
}

// 2. XUẤT FILE .ICS (iCalendar cho Google Calendar / Apple Calendar)
if ($format === 'ics') {
    $filename = "Lich_Choi_" . $b['id'] . ".ics";
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $startIso = date('Ymd\THis', strtotime($b['play_date'] . ' ' . $b['start_time']));
    $endIso = date('Ymd\THis', strtotime($b['play_date'] . ' ' . $b['end_time']));
    echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Cau Long Online//VI\r\n";
    echo "BEGIN:VEVENT\r\n";
    echo "UID:" . $b['id'] . "@caulongonline.vn\r\n";
    echo "SUMMARY:Chơi Cầu Lông · " . $b['court_name'] . "\r\n";
    echo "LOCATION:" . $b['court_address'] . "\r\n";
    echo "DTSTART;TZID=Asia/Ho_Chi_Minh:" . $startIso . "\r\n";
    echo "DTEND;TZID=Asia/Ho_Chi_Minh:" . $endIso . "\r\n";
    echo "DESCRIPTION:Mã đặt sân: #" . $b['id'] . ". Vui lòng xuất trình mã khi đến sân.\r\n";
    echo "BEGIN:VALARM\r\nTRIGGER:-PT60M\r\nACTION:DISPLAY\r\nDESCRIPTION:Nhắc nhở lịch chơi cầu lông\r\nEND:VALARM\r\n";
    echo "END:VEVENT\r\nEND:VCALENDAR\r\n";
    exit;
}

// 3. TRẢ VỀ DỮ LIỆU JSON
jsonResponse(['success' => true, 'ticket' => $b]);
