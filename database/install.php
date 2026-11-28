<?php
require_once __DIR__ . '/../config/database.php';

$message = '';
$messageType = '';
$connected = false;

// Kiểm tra kết nối tới MySQL server
try {
    $rawPdo = getDB(false);
    $connected = true;
} catch (Exception $e) {
    $message = "Không thể kết nối MySQL: " . $e->getMessage() . ". Hãy kiểm tra XAMPP MySQL đã bật (Start) chưa.";
    $messageType = 'danger';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install']) && $connected) {
    try {
        $sqlFile = __DIR__ . '/cau_long.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception("Không tìm thấy file script SQL tại: " . $sqlFile);
        }

        $sqlContent = file_get_contents($sqlFile);
        
        // Chạy qua PDO
        try {
            $rawPdo->exec($sqlContent);
        } catch (Exception $execEx) {
            // Nếu multi-statement bị chặn, tách từng câu lệnh
            $statements = array_filter(array_map('trim', explode(";\n", $sqlContent)));
            foreach ($statements as $stmt) {
                if (!empty($stmt)) {
                    $rawPdo->exec($stmt);
                }
            }
        }

        $message = "Khởi tạo Cơ sở dữ liệu `cau_long_db` (10 sân, tài khoản hệ thống, khung giờ & bảng giá) thành công! Không có dữ liệu giao dịch ảo.";
        $messageType = 'success';
    } catch (Exception $e) {
        $message = "Lỗi khi chạy lệnh SQL: " . $e->getMessage();
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cài đặt CSDL Sân Cầu Lông Online</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .install-box {
            max-width: 650px;
            margin: 60px auto;
            background: #fff;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(23, 79, 61, 0.08);
            border: 1px solid var(--line);
        }
        .account-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 13px;
        }
        .account-table th, .account-table td {
            padding: 10px 14px;
            border: 1px solid var(--line);
            text-align: left;
        }
        .account-table th {
            background: #f4f7f0;
            color: var(--green);
        }
    </style>
</head>
<body style="background: #f6f7f3;">
    <div class="install-box">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 24px;">
            <div style="width: 48px; height: 52px; background: var(--green); color: var(--lime); border-radius: 12px; display: grid; place-items: center;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 8a6 7 0 1 1-12 0a6 7 0 0 1 12 0 M10 14l-7 8 M9 4l9 7 M7 7l9 7 M12 2 8 12 M16 4l-5 10"/></svg>
            </div>
            <div>
                <h1 style="font-size: 22px; margin: 0; color: var(--ink);">Cài đặt Cơ Sở Dữ Liệu MySQL</h1>
                <p style="margin: 4px 0 0; color: var(--muted); font-size: 13px;">Hệ thống Sân Cầu Lông Online Quy Nhơn</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="panel" style="background: <?php echo $messageType === 'success' ? '#eaf8ed; border-color: #9cd4a7; color: #1e592e;' : '#fef2f2; border-color: #fca5a5; color: #991b1b;'; ?> padding: 14px 18px; margin-bottom: 20px; font-weight: 500;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div style="font-size: 14px; line-height: 1.6; color: #3a4f40;">
            <p>Trình cài đặt tự động sẽ tạo CSDL <strong><code>cau_long_db</code></strong> và toàn bộ các bảng: người dùng, sân cầu lông, khung giờ 06:00 - 22:00, giá giờ cao điểm (dữ liệu giao dịch trống, chỉ ghi nhận đơn đặt sân thật).</p>

            <div style="background: #f7f9f5; border: 1px solid var(--line); border-radius: 10px; padding: 15px; margin: 15px 0;">
                <strong>Thông số kết nối MySQL (file <code>config/database.php</code>):</strong>
                <ul style="margin: 8px 0 0; padding-left: 20px; font-size: 13px;">
                    <li>Host: <code>127.0.0.1:3307</code></li>
                    <li>User: <code>root</code> / Mật khẩu: <em>(trống)</em></li>
                    <li>CSDL: <code>cau_long_db</code></li>
                </ul>
            </div>

            <h3 style="margin-top: 25px; font-size: 16px;">Tài khoản mẫu đăng nhập thử nghiệm:</h3>
            <table class="account-table">
                <thead>
                    <tr>
                        <th>Vai trò</th>
                        <th>Email đăng nhập</th>
                        <th>Mật khẩu</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Quản trị viên (Admin)</strong></td>
                        <td><code>admin@example.com</code></td>
                        <td><code>Demo@123456</code></td>
                    </tr>
                    <tr>
                        <td><strong>Chủ sân (Owner)</strong></td>
                        <td><code>chusan@example.com</code></td>
                        <td><code>Demo@123456</code></td>
                    </tr>
                    <tr>
                        <td><strong>Khách hàng (Customer)</strong></td>
                        <td><code>khach@example.com</code></td>
                        <td><code>Demo@123456</code></td>
                    </tr>
                </tbody>
            </table>

            <form method="POST" style="margin-top: 25px; display: flex; flex-direction: column; gap: 14px;">
                <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                    <button type="submit" name="install" class="btn primary" style="padding: 13px 26px; font-size: 14px;" <?php echo !$connected ? 'disabled' : ''; ?>>
                        ⚡ Khởi tạo CSDL & Nạp Dữ Liệu Mẫu
                    </button>
                    <a href="../html/trang_chu.html" class="btn secondary" style="padding: 13px 22px; font-size: 14px;">
                        Vào Trang Chủ &rarr;
                    </a>
                </div>
                <?php if (!$connected): ?>
                    <p style="font-size: 12.5px; color: #b91c1c; margin: 0; background: #fff1f2; padding: 10px 14px; border-radius: 8px; border: 1px dashed #fca5a5;">
                        👉 <strong>Để kích hoạt nút này:</strong> Hãy mở <strong>XAMPP Control Panel</strong> trên máy tính của bạn và nhấn nút <strong>Start</strong> bên cạnh <strong>MySQL</strong> (cổng 3306), sau đó nhấn <kbd>F5</kbd> để tải lại trang.
                    </p>
                <?php endif; ?>
            </form>
        </div>
    </div>
</body>
</html>
