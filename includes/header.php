<?php
require_once __DIR__ . '/functions.php';

// Tự động hết hạn các đơn pending đã quá 15 phút
try {
    $db = getDB();
    autoExpireBookings($db);
} catch (Exception $e) {
    // Nếu chưa tạo CSDL, có thể bắt ở đây
}

$u = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
if (!isset($pageTitle)) {
    $pageTitle = 'Trang Chủ';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Cầu Lông Online</title>
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a class="brand" href="index.php">
            <span class="brand-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 8a6 7 0 1 1-12 0a6 7 0 0 1 12 0 M10 14l-7 8 M9 4l9 7 M7 7l9 7 M12 2 8 12 M16 4l-5 10"/>
                </svg>
            </span>
            <span class="brand-text">
                Cầu Lông
                <span class="brand-online">ONLINE</span>
            </span>
        </a>

        <div class="nav-label">DÀNH CHO BẠN</div>
        <nav>
            <a href="index.php" class="nav-item <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Trang chủ
                <?php if ($currentPage === 'index.php'): ?><span class="nav-dot"></span><?php endif; ?>
            </a>
            <a href="courts.php" class="nav-item <?php echo $currentPage === 'courts.php' ? 'active' : ''; ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Tìm & Đặt sân
                <?php if ($currentPage === 'courts.php'): ?><span class="nav-dot"></span><?php endif; ?>
            </a>
            <a href="bookings.php" class="nav-item <?php echo $currentPage === 'bookings.php' ? 'active' : ''; ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                Lịch của tôi
                <?php if ($currentPage === 'bookings.php'): ?><span class="nav-dot"></span><?php endif; ?>
            </a>
            <a href="venues.php" class="nav-item <?php echo $currentPage === 'venues.php' ? 'active' : ''; ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                Danh bạ Quy Nhơn
                <?php if ($currentPage === 'venues.php'): ?><span class="nav-dot"></span><?php endif; ?>
            </a>
        </nav>

        <?php if (isManager()): ?>
            <div class="nav-label">QUẢN LÝ SÂN</div>
            <nav>
                <a href="schedule.php" class="nav-item <?php echo $currentPage === 'schedule.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    Lịch theo ngày
                    <?php if ($currentPage === 'schedule.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
                <a href="stats.php" class="nav-item <?php echo $currentPage === 'stats.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    Thống kê & Báo cáo
                    <?php if ($currentPage === 'stats.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
                <a href="manage_courts.php" class="nav-item <?php echo $currentPage === 'manage_courts.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z"/></svg>
                    Quản lý danh sách sân
                    <?php if ($currentPage === 'manage_courts.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
                <a href="prices.php" class="nav-item <?php echo $currentPage === 'prices.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    Bảng giá theo giờ
                    <?php if ($currentPage === 'prices.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
                <a href="payments.php" class="nav-item <?php echo $currentPage === 'payments.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    Lịch sử giao dịch
                    <?php if ($currentPage === 'payments.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
                <a href="forecast.php" class="nav-item <?php echo $currentPage === 'forecast.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    Dự báo nhu cầu
                    <?php if ($currentPage === 'forecast.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
            </nav>
        <?php endif; ?>

        <?php if (isAdmin()): ?>
            <div class="nav-label">HỆ THỐNG</div>
            <nav>
                <a href="users.php" class="nav-item <?php echo $currentPage === 'users.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Quản lý người dùng
                    <?php if ($currentPage === 'users.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
                <a href="audit.php" class="nav-item <?php echo $currentPage === 'audit.php' ? 'active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                    Nhật ký hoạt động
                    <?php if ($currentPage === 'audit.php'): ?><span class="nav-dot"></span><?php endif; ?>
                </a>
            </nav>
        <?php endif; ?>

        <div class="sidebar-bottom">
            <div class="support-note">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--green); flex-shrink: 0;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Đặt lịch rõ ràng.<br/><strong>Chơi thể thao mỗi ngày.</strong></span>
            </div>

            <?php if ($u): ?>
                <div class="account-box">
                    <a href="profile.php" class="avatar" title="Thông tin tài khoản">
                        <?php echo strtoupper(mb_substr($u['name'], 0, 1)); ?>
                    </a>
                    <div class="account-info">
                        <strong><?php echo htmlspecialchars($u['name']); ?></strong>
                        <small><?php echo htmlspecialchars(getRoleName($u['role'])); ?></small>
                    </div>
                    <a href="#" class="icon-btn" title="Đăng xuất" onclick="return confirmLogout();">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    </a>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <a href="login.php" class="btn primary full">
                        <span>Đăng nhập</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                    <a href="register.php" class="btn secondary full" style="font-size: 12px; padding: 7px;">
                        Đăng ký tài khoản
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </aside>

    <!-- MAIN APP AREA -->
    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="icon-btn mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div class="breadcrumb">
                    Cầu Lông Online <span>/</span> <strong><?php echo htmlspecialchars($pageTitle); ?></strong>
                </div>
            </div>
            <div class="topbar-right">
                <div class="live-badge">
                    <span class="live-dot"></span>
                    Hệ thống trực tuyến
                </div>
                <div class="top-date">
                    <?php echo formatDateVN(date('Y-m-d')); ?>
                </div>
            </div>
</header>
<script>
function confirmLogout() {
    showLogoutConfirm().then((confirmed) => {
        if (!confirmed) return;
        fetch('ajax/auth.php?action=logout')
            .then(() => window.location.href = 'index.php')
            .catch(() => alert('Không thể đăng xuất. Vui lòng thử lại.'));
    });
    return false;
}

function showLogoutConfirm() {
    return new Promise((resolve) => {
        const modal = document.createElement('div');
        modal.className = 'logout-modal';
        modal.innerHTML = '<div class="logout-modal-box"><h3>Xác nhận đăng xuất</h3><p>Bạn có chắc chắn muốn đăng xuất không?</p><div class="logout-modal-actions"><button class="btn" data-cancel>Ở lại</button><button class="btn primary" data-confirm>Đăng xuất</button></div></div>';
        document.body.appendChild(modal);
        const close = (result) => { modal.remove(); resolve(result); };
        modal.querySelector('[data-cancel]').onclick = () => close(false);
        modal.querySelector('[data-confirm]').onclick = () => close(true);
        modal.onclick = (event) => { if (event.target === modal) close(false); };
    });
}
</script>

        <div class="content">
