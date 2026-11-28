/**
 * ============================================================
 * JAVASCRIPT KẾT NỐI FRONTEND VỚI BACKEND PHP (app.js)
 * Tự động điều chỉnh đường dẫn tương đối khi nằm trong html/
 * ============================================================
 */

const app = {
    // Gọi API PHP
    async api(path, method = 'GET', body = null) {
        // Tự động nhận diện đường dẫn tới thư mục php/
        const inSubFolder = window.location.pathname.includes('/html/');
        const apiPrefix = inSubFolder ? '../php/' : 'php/';

        const options = {
            method: method,
            headers: {
                'Accept': 'application/json'
            }
        };
        if (body) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const res = await fetch(apiPrefix + path, options);
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.error || 'Đã có lỗi xảy ra.');
        }
        return data;
    },

    // Định dạng tiền tệ VNĐ
    money(amount) {
        return Number(amount || 0).toLocaleString('vi-VN') + ' ₫';
    },

    // Định dạng ngày Việt Nam
    formatDate(str) {
        if (!str) return '';
        const d = new Date(str + 'T00:00:00');
        const days = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
        const dayName = days[d.getDay()];
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${dayName}, ${day}/${month}/${year}`;
    },

    // Hiển thị thông báo Toast
    toast(message, type = 'success') {
        let el = document.getElementById('app-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'app-toast';
            el.className = 'toast';
            document.body.appendChild(el);
        }
        el.className = 'toast ' + type + ' show';
        el.innerText = message;
        setTimeout(() => {
            el.className = 'toast';
        }, 4000);
    },

    // Tự động render Sidebar & Topbar vào thẻ <div id="app-shell">
    async initLayout(activePage = 'trang_chu.html', title = 'Trang Chủ', subtitle = 'Hệ thống đặt sân cầu lông Quy Nhơn') {
        const inSubFolder = window.location.pathname.includes('/html/');
        const pagePrefix = inSubFolder ? '' : 'html/';
        const rootPrefix = inSubFolder ? '../' : '';

        const authData = await this.api('auth.php?action=me').catch(() => ({ user: null }));
        const user = authData.user;

        const isManager = user && (user.role === 'admin' || user.role === 'owner');

        const sidebarHtml = `
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="${pagePrefix}trang_chu.html">
                <span class="brand-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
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
                <a href="${pagePrefix}trang_chu.html" class="nav-item ${activePage.includes('trang_chu') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Trang chủ
                    ${activePage.includes('trang_chu') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}tim_san.html" class="nav-item ${activePage.includes('tim_san') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    Tìm & Đặt sân
                    ${activePage.includes('tim_san') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}lich_cua_toi.html" class="nav-item ${activePage.includes('lich_cua_toi') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Lịch của tôi
                    ${activePage.includes('lich_cua_toi') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}danh_ba.html" class="nav-item ${activePage.includes('danh_ba') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    Danh bạ Quy Nhơn
                    ${activePage.includes('danh_ba') ? '<span class="nav-dot"></span>' : ''}
                </a>
            </nav>

            ${isManager ? `
            <div class="nav-label">QUẢN LÝ SÂN</div>
            <nav>
                <a href="${pagePrefix}ma_tran_lich.html" class="nav-item ${activePage.includes('ma_tran_lich') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Lịch sân
                    ${activePage.includes('ma_tran_lich') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}quan_ly_san.html" class="nav-item ${activePage.includes('quan_ly_san') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 8a6 7 0 1 1-12 0a6 7 0 0 1 12 0 M10 14l-7 8 M9 4l9 7 M7 7l9 7 M12 2 8 12 M16 4l-5 10"/>
                    </svg>
                    Quản lý sân
                    ${activePage.includes('quan_ly_san') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}phan_quyen.html" class="nav-item ${activePage.includes('phan_quyen') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Tài khoản & phân quyền
                    ${activePage.includes('phan_quyen') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}thong_ke.html" class="nav-item ${activePage.includes('thong_ke') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    Thống kê
                    ${activePage.includes('thong_ke') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}du_bao.html" class="nav-item ${activePage.includes('du_bao') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                    Dự báo nhu cầu
                    ${activePage.includes('du_bao') ? '<span class="nav-dot"></span>' : ''}
                </a>
            </nav>
            ` : ''}

            <div class="sidebar-bottom">
                <div class="support-note">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Đặt lịch an tâm.<br/><strong>Chơi thể thao mỗi ngày.</strong></span>
                </div>

                ${user ? `
                <div class="account">
                    <span class="avatar">${user.name.charAt(0).toUpperCase()}</span>
                    <div>
                        <strong>${user.name}</strong>
                        <small>${user.role === 'admin' ? 'Quản trị viên' : (user.role === 'owner' ? 'Chủ sân' : 'Khách hàng')}</small>
                    </div>
                    <button class="icon-btn" onclick="app.logout()" title="Đăng xuất">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    </button>
                </div>
                ` : `
                <div style="margin-top: 16px;">
                    <a href="${pagePrefix}dang_nhap.html" class="btn primary" style="width: 100%; justify-content: center;">
                        Đăng nhập
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                </div>
                `}
            </div>
        </aside>
        `;

        const topbarHtml = `
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div class="breadcrumb">
                    <span>Cầu Lông Online</span>
                    <span>/</span>
                    <strong style="color: var(--green);">${title}</strong>
                </div>
            </div>
            <div class="topbar-right">
                <span class="live-status">
                    <i></i> Ứng dụng đặt sân
                </span>
                <span class="date-chip">
                    ${this.formatDate(new Date().toISOString().slice(0, 10))}
                </span>
            </div>
        </header>
        `;

        const sidebarMount = document.getElementById('sidebar-mount');
        if (sidebarMount) sidebarMount.innerHTML = sidebarHtml;

        const topbarMount = document.getElementById('topbar-mount');
        if (topbarMount) topbarMount.innerHTML = topbarHtml;

        return user;
    },

    // Hàm đăng xuất
    async logout() {
        if (confirm('Bạn có chắc chắn muốn đăng xuất không?')) {
            await this.api('auth.php?action=logout');
            const inSubFolder = window.location.pathname.includes('/html/');
            window.location.href = inSubFolder ? 'dang_nhap.html' : 'html/dang_nhap.html';
        }
    }
};
