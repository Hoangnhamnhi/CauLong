<?php
// ============================================================
// CẬP NHẬT TẤT CẢ SÂN VỀ CHUNG MỘT ĐỊA CHỈ
// ============================================================
require_once __DIR__ . '/../config/database.php';

$message = '';
$messageType = '';
$db = null;

try {
    $db = getDB();
} catch (Exception $e) {
    $message = "Lỗi kết nối MySQL: " . $e->getMessage();
    $messageType = 'danger';
}

$defaultAddress = '57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    $targetAddress = trim($_POST['address'] ?? $defaultAddress);
    $rename = isset($_POST['rename']) && $_POST['rename'] === '1';

    try {
        if ($rename) {
            // Đổi tên đồng bộ theo cụm sân: Sân 01 đến Sân 10
            $names = [
                'court-1'  => 'Sân 01 (VIP Thảm BWF)',
                'court-2'  => 'Sân 02 (Tiêu Chuẩn)',
                'court-3'  => 'Sân 03 (Tiêu Chuẩn)',
                'court-4'  => 'Sân 04 (Tiêu Chuẩn)',
                'court-5'  => 'Sân 05 (Tiêu Chuẩn)',
                'court-6'  => 'Sân 06 (Tiêu Chuẩn)',
                'court-7'  => 'Sân 07 (Tiêu Chuẩn)',
                'court-8'  => 'Sân 08 (Tiêu Chuẩn)',
                'court-9'  => 'Sân 09 (Tiêu Chuẩn)',
                'court-10' => 'Sân 10 (Tiêu Chuẩn)',
            ];
            
            $stmt = $db->prepare("UPDATE courts SET address = ?, name = ? WHERE id = ?");
            foreach ($names as $id => $name) {
                $stmt->execute([$targetAddress, $name, $id]);
            }
            // Nếu có thêm sân ngoài 10 sân mẫu
            $extraStmt = $db->prepare("UPDATE courts SET address = ? WHERE id NOT IN ('court-1','court-2','court-3','court-4','court-5','court-6','court-7','court-8','court-9','court-10')");
            $extraStmt->execute([$targetAddress]);

            $message = "Đã cập nhật toàn bộ sân về chung địa chỉ: <strong>$targetAddress</strong> và đồng bộ tên từ Sân 01 đến Sân 10!";
        } else {
            // Chỉ đổi địa chỉ, giữ nguyên tên sân
            $stmt = $db->prepare("UPDATE courts SET address = ?");
            $stmt->execute([$targetAddress]);
            $message = "Đã cập nhật tất cả sân về chung địa chỉ: <strong>$targetAddress</strong>!";
        }
        $messageType = 'success';
    } catch (Exception $e) {
        $message = "Lỗi khi cập nhật CSDL: " . $e->getMessage();
        $messageType = 'danger';
    }
}

// Lấy danh sách sân hiện tại
$currentCourts = [];
if ($db) {
    try {
        $currentCourts = $db->query("SELECT id, name, address, price FROM courts ORDER BY id ASC")->fetchAll();
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chuyển Toàn Bộ Sân Về Chung Một Địa Chỉ</title>
    <link rel="stylesheet" href="../assets/css/base.css">
    <style>
        .container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 30px; margin-bottom: 24px; box-shadow: 0 4px 14px rgba(0,0,0,0.04); }
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 22px; font-size: 14px; }
        .alert-success { background: #eef7ed; border: 1px solid #c9e4c5; color: #235d3a; }
        .alert-danger { background: #fdf2f2; border: 1px solid #f8b4b4; color: #9b1c1c; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-weight: 700; margin-bottom: 8px; font-size: 13.5px; }
        .form-control { width: 100%; padding: 11px 14px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .quick-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
        .chip { background: #f2f5ed; border: 1px solid #dbe5cf; padding: 6px 12px; border-radius: 20px; font-size: 12px; cursor: pointer; color: var(--green); font-weight: 600; }
        .chip:hover { background: #e3eed7; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 13px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid var(--line); }
        th { background: #f8faf6; color: var(--muted); font-weight: 600; }
    </style>
</head>
<body style="background: var(--bg); font-family: Arial, sans-serif;">

<div class="container">
    <div style="text-align: center; margin-bottom: 28px;">
        <h1 style="font-size: 26px; color: var(--green); margin-bottom: 8px;">Cập Nhật Toàn Bộ Sân Về Một Địa Chỉ</h1>
        <p style="color: var(--muted); font-size: 13.5px;">Thiết lập toàn bộ các sân trong hệ thống cùng thuộc một cụm cơ sở duy nhất</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo $message; ?>
            <div style="margin-top: 12px;">
                <a href="../html/tim_san.html" class="btn primary small" style="text-decoration: none;">&larr; Quay lại trang Tìm & Đặt Sân</a>
                <a href="../html/trang_chu.html" class="btn secondary small" style="text-decoration: none; margin-left: 8px;">Về Trang Chủ</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST">
            <div class="form-group">
                <label for="address">📍 Nhập địa chỉ chung cho tất cả các sân:</label>
                <input type="text" name="address" id="address" class="form-control" value="<?php echo htmlspecialchars($defaultAddress); ?>" required>
                
                <div class="quick-chips">
                    <span style="font-size: 12px; color: var(--muted); line-height: 28px;">Chọn nhanh:</span>
                    <button type="button" class="chip" onclick="setAddr('57 Hoa Lư, P. Đống Đa, TP. Quy Nhơn')">57 Hoa Lư</button>
                    <button type="button" class="chip" onclick="setAddr('170 An Dương Vương, TP. Quy Nhơn (ĐH Quy Nhơn)')">170 An Dương Vương (ĐH Quy Nhơn)</button>
                    <button type="button" class="chip" onclick="setAddr('131 Tây Sơn, P. Quang Trung, TP. Quy Nhơn')">131 Tây Sơn</button>
                    <button type="button" class="chip" onclick="setAddr('59 Hà Huy Tập, P. Trần Phú, TP. Quy Nhơn')">59 Hà Huy Tập</button>
                </div>
            </div>

            <div class="form-group" style="background: #fafbf9; padding: 14px; border-radius: 8px; border: 1px solid var(--line);">
                <label style="margin: 0; cursor: pointer; display: flex; align-items: center; gap: 10px; font-weight: 600;">
                    <input type="checkbox" name="rename" value="1" checked style="width: 17px; height: 17px;">
                    <span>Đồng bộ lại tên các sân theo thứ tự chuẩn: <strong>Sân 01, Sân 02, Sân 03, ..., Sân 10</strong></span>
                </label>
                <small style="display: block; color: var(--muted); margin-top: 4px; margin-left: 27px;">
                    Giúp danh sách sân nhìn chuyên nghiệp, giống như các sân nằm cùng trong 1 nhà thi đấu.
                </small>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button type="submit" class="btn primary" style="flex: 1; padding: 12px; font-size: 14px;">
                    ✓ Áp Dụng Ngay Cho Tất Cả Sân
                </button>
                <a href="../html/tim_san.html" class="btn secondary" style="padding: 12px 20px; text-decoration: none;">
                    Hủy bỏ
                </a>
            </div>
        </form>
    </div>

    <!-- DANH SÁCH SÂN HIỆN TẠI -->
    <div class="card">
        <h3 style="margin-top: 0; margin-bottom: 12px; font-size: 16px;">Danh sách sân hiện tại trong CSDL:</h3>
        <table>
            <thead>
                <tr>
                    <th style="width: 70px;">Mã</th>
                    <th>Tên sân</th>
                    <th>Địa chỉ hiện tại</th>
                    <th>Giá / Giờ</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($currentCourts)): ?>
                    <tr><td colspan="4" style="text-align: center; color: var(--muted);">Chưa có dữ liệu sân.</td></tr>
                <?php else: ?>
                    <?php foreach ($currentCourts as $c): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($c['id']); ?></code></td>
                            <td><strong><?php echo htmlspecialchars($c['name']); ?></strong></td>
                            <td style="color: #235d3a;">📍 <?php echo htmlspecialchars($c['address']); ?></td>
                            <td><?php echo number_format($c['price'], 0, ',', '.'); ?> ₫</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function setAddr(val) {
    document.getElementById('address').value = val;
}
</script>
</body>
</html>
