/**
 * ============================================================
 * JAVASCRIPT KẾT NỐI FRONTEND VỚI BACKEND PHP (app.js)
 * Tự động điều chỉnh đường dẫn tương đối khi nằm trong html/
 * ============================================================
 */

window.showLogoutConfirm = function () {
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
};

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

    // Định dạng ngày giờ chuẩn: HH:mm:ss dd/MM/yyyy
    formatDateTime(str) {
        if (!str) return '';
        const d = new Date(str.replace(' ', 'T'));
        if (isNaN(d.getTime())) return str;
        const hh = String(d.getHours()).padStart(2, '0');
        const mm = String(d.getMinutes()).padStart(2, '0');
        const ss = String(d.getSeconds()).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${hh}:${mm}:${ss} ${day}/${month}/${year}`;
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
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    Khám phá
                    ${activePage.includes('trang_chu') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}tim_san.html" class="nav-item ${activePage.includes('tim_san') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 8a6 7 0 1 1-12 0a6 7 0 0 1 12 0 M10 14l-7 8 M9 4l9 7 M7 7l9 7 M12 2 8 12 M16 4l-5 10"/>
                    </svg>
                    Tìm & đặt sân
                    ${activePage.includes('tim_san') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}lich_cua_toi.html" class="nav-item ${activePage.includes('lich_cua_toi') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Lịch đặt của tôi
                    ${activePage.includes('lich_cua_toi') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}du_bao.html" class="nav-item ${activePage.includes('du_bao') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    Gợi ý giờ chơi
                    ${activePage.includes('du_bao') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}danh_ba.html" class="nav-item ${activePage.includes('danh_ba') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    Sân tại Quy Nhơn
                    ${activePage.includes('danh_ba') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}phan_quyen.html" class="nav-item ${activePage.includes('tai_khoan') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Tài khoản
                    ${activePage.includes('tai_khoan') ? '<span class="nav-dot"></span>' : ''}
                </a>
            </nav>

            ${isManager ? `
            <div class="nav-label">QUẢN LÝ SÂN</div>
            <nav>
                <a href="${pagePrefix}thong_ke.html" class="nav-item ${activePage === 'tong_quan' ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    Tổng quan
                    ${activePage === 'tong_quan' ? '<span class="nav-dot"></span>' : ''}
                </a>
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
                <a href="${pagePrefix}gia_theo_gio.html" class="nav-item ${activePage.includes('gia_theo_gio') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    Giá theo khung giờ
                    ${activePage.includes('gia_theo_gio') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}phan_quyen.html" class="nav-item ${activePage.includes('phan_quyen') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Tài khoản & phân quyền
                    ${activePage.includes('phan_quyen') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}giao_dich.html" class="nav-item ${activePage.includes('giao_dich') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    Giao dịch
                    ${activePage.includes('giao_dich') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}thong_ke.html" class="nav-item ${activePage.includes('thong_ke') && activePage !== 'tong_quan' ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    Thống kê
                    ${activePage.includes('thong_ke') && activePage !== 'tong_quan' ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}du_bao.html" class="nav-item ${activePage.includes('du_bao') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    Dự báo nhu cầu
                    ${activePage.includes('du_bao') ? '<span class="nav-dot"></span>' : ''}
                </a>
                <a href="${pagePrefix}nhat_ky.html" class="nav-item ${activePage.includes('nhat_ky') ? 'active' : ''}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Nhật ký hoạt động
                    ${activePage.includes('nhat_ky') ? '<span class="nav-dot"></span>' : ''}
                </a>
            </nav>
            ` : ''}

            <div class="sidebar-bottom">
                <div class="support-note">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Đặt lịch rõ ràng.<br/><strong>Chơi thể thao mỗi ngày.</strong></span>
                </div>

                ${user ? `
                <div class="account-box" style="display: flex; align-items: center; gap: 10px; border-top: 1px solid var(--line); margin-top: 17px; padding-top: 19px;">
                    <span class="avatar">${user.name.charAt(0).toUpperCase()}</span>
                    <div style="flex: 1; min-width: 0;">
                        <strong style="display: block; font-size: 13px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--ink);">${user.name}</strong>
                        <small style="display: block; font-size: 11px; color: var(--muted);">${user.role === 'admin' ? 'Quản trị viên' : (user.role === 'owner' ? 'Chủ sân' : 'Khách hàng')}</small>
                    </div>
                    <button class="icon-btn" onclick="app.logout()" title="Đăng xuất" style="cursor: pointer; padding: 6px; border-radius: 6px;">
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
                <span class="live-status" style="font-size: 11px; color: #58705c; display: flex; align-items: center; gap: 7px; font-weight: 500;">
                    <i style="width: 6px; height: 6px; background: #22c55e; border-radius: 50%; display: inline-block;"></i> Ứng dụng đặt sân
                </span>
                <span class="date-chip" style="font-size: 11px; color: var(--muted); border-left: 1px solid var(--line); padding-left: 16px;">
                    ${this.formatDate(new Date().toISOString().slice(0, 10))}
                </span>
            </div>
        </header>
        `;

        const sidebarMount = document.getElementById('sidebar-mount');
        if (sidebarMount) sidebarMount.innerHTML = sidebarHtml;

        const topbarMount = document.getElementById('topbar-mount');
        if (topbarMount) topbarMount.innerHTML = topbarHtml;

        this.initRagWidget();

        return user;
    },

    // Khởi tạo widget RAG dạng icon nổi góc dưới phải (không chiếm diện tích trang)
    initRagWidget() {
        if (document.getElementById('rag-fab-btn')) return;

        const fab = document.createElement('button');
        fab.id = 'rag-fab-btn';
        fab.type = 'button';
        fab.className = 'rag-fab';
        fab.title = 'Trợ Lý Hỏi Đáp RAG';
        fab.setAttribute('aria-label', 'Mở Trợ Lý RAG');
        fab.innerHTML = `
            <svg class="rag-icon-open" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/>
                <path d="M5 19l1-2.5L8.5 15.5 6 14.5 5 12l-1 2.5L1.5 15.5 4 16.5 5 19z"/>
                <path d="M19 20l.8-2 2-.8-2-.8-.8-2-.8 2-2 .8 2 .8.8 2z"/>
            </svg>
            <svg class="rag-icon-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="display:none;">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        `;

        const popover = document.createElement('section');
        popover.id = 'rag-popover';
        popover.className = 'rag-popover';
        popover.setAttribute('aria-label', 'Trợ Lý Hỏi Đáp RAG');
        popover.innerHTML = `
            <div class="rag-popover-head">
                <div class="rag-popover-title">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/>
                    </svg>
                    <div>
                        <strong>Trợ Lý Hỏi Đáp RAG</strong>
                        <span class="rag-popover-badge" id="rag-meta-badge">RAG · MySQL thực tế</span>
                    </div>
                </div>
                <button type="button" class="rag-popover-close" id="rag-close-btn" aria-label="Đóng">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="rag-popover-body" id="rag-chat-body">
                <div class="rag-widget-chips">
                    <button type="button" class="rag-widget-chip" data-q="Giờ nào ít đông nhất và giá tốt?">Giờ ít đông?</button>
                    <button type="button" class="rag-widget-chip" data-q="Sân nào giá cơ bản và giờ cao điểm thế nào?">Giá sân</button>
                    <button type="button" class="rag-widget-chip" data-q="Quy định giữ chỗ, đặt cọc và hủy sân?">Quy định cọc</button>
                    <button type="button" class="rag-widget-chip" data-q="Thống kê lịch sử đặt sân thực tế">Lịch sử đặt</button>
                </div>
                <div class="rag-chat-messages" id="rag-chat-messages"></div>
            </div>
            <div class="rag-popover-foot">
                <input type="text" id="rag-query-input" placeholder="Nhập câu hỏi rồi nhấn Enter hoặc Gửi...">
                <button type="button" class="btn primary small" id="rag-send-btn">Gửi</button>
            </div>
        `;

        document.body.appendChild(popover);
        document.body.appendChild(fab);

        let isSending = false;

        const scrollToBottom = () => {
            const body = document.getElementById('rag-chat-body');
            if (body) body.scrollTop = body.scrollHeight;
        };

        const appendMessage = (role, text, sources = []) => {
            const list = document.getElementById('rag-chat-messages');
            if (!list) return null;

            const wrap = document.createElement('div');
            wrap.className = `rag-msg ${role === 'user' ? 'rag-msg-user' : 'rag-msg-bot'}`;

            const bubble = document.createElement('div');
            bubble.className = role === 'user' ? 'rag-user-bubble' : 'rag-widget-answer';
            bubble.textContent = text;
            wrap.appendChild(bubble);

            list.appendChild(wrap);
            scrollToBottom();
            return wrap;
        };

        const toggle = (forceState) => {
            const next = typeof forceState === 'boolean' ? forceState : !popover.classList.contains('open');
            popover.classList.toggle('open', next);
            fab.classList.toggle('open', next);
            fab.querySelector('.rag-icon-open').style.display = next ? 'none' : 'block';
            fab.querySelector('.rag-icon-close').style.display = next ? 'block' : 'none';
            if (next) {
                setTimeout(() => document.getElementById('rag-query-input')?.focus(), 50);
            }
        };

        fab.addEventListener('click', () => toggle());
        popover.querySelector('#rag-close-btn').addEventListener('click', () => toggle(false));
        popover.querySelector('#rag-send-btn').addEventListener('click', () => this.rag.ask());
        popover.querySelector('#rag-query-input').addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.isComposing) {
                e.preventDefault();
                this.rag.ask();
            }
        });
        popover.querySelectorAll('.rag-widget-chip').forEach((chip) => {
            chip.addEventListener('click', () => this.rag.ask(chip.dataset.q || ''));
        });

        this.rag = {
            setData: (ragData) => {
                if (!ragData) return;
                const badge = document.getElementById('rag-meta-badge');
                if (badge) {
                    badge.textContent = `RAG · ${ragData.corpus_size || 0} tài liệu thực tế`;
                }
            },
            ask: async (presetQuery, silentUserBubble = false) => {
                if (isSending) return;
                const input = document.getElementById('rag-query-input');
                const sendBtn = document.getElementById('rag-send-btn');

                let query = '';
                if (typeof presetQuery === 'string') {
                    query = presetQuery.trim();
                } else if (input) {
                    query = input.value.trim();
                }

                if (!silentUserBubble && !query) {
                    input?.focus();
                    return;
                }

                if (!silentUserBubble && query) {
                    appendMessage('user', query);
                    if (input) input.value = '';
                }

                const dateEl = document.getElementById('forecast-date');
                const date = (dateEl && dateEl.value)
                    ? dateEl.value
                    : new Date(Date.now() + 24 * 3600 * 1000).toISOString().slice(0, 10);

                isSending = true;
                if (sendBtn) sendBtn.disabled = true;
                const loadingNode = appendMessage('bot', 'Đang truy xuất dữ liệu từ MySQL và tổng hợp câu trả lời...');

                try {
                    const res = await this.api(`forecast.php?action=rag_query&date=${encodeURIComponent(date)}&q=${encodeURIComponent(query)}`);
                    if (loadingNode) loadingNode.remove();
                    if (res.rag) {
                        this.renderRagWidgetResult(res.rag, appendMessage);
                    } else {
                        appendMessage('bot', 'Không nhận được dữ liệu phản hồi từ RAG.');
                    }
                } catch (err) {
                    if (loadingNode) loadingNode.remove();
                    appendMessage('bot', 'Lỗi truy vấn RAG: ' + err.message);
                } finally {
                    isSending = false;
                    if (sendBtn) sendBtn.disabled = false;
                }
            }
        };
    },

    renderRagWidgetResult(rag, appendMessage) {
        const badge = document.getElementById('rag-meta-badge');
        if (badge) {
            badge.textContent = `RAG · ${rag.corpus_size || 0} tài liệu thực tế`;
        }
        if (typeof appendMessage === 'function') {
            appendMessage('bot', rag.answer || 'Không có kết quả RAG.', rag.sources || []);
        }
    },

    // Hàm đăng xuất
    async logout() {
        const confirmed = window.showLogoutConfirm
            ? await window.showLogoutConfirm()
            : confirm('Bạn có chắc chắn muốn đăng xuất không?');
        if (!confirmed) return;

        try {
            await this.api('auth.php?action=logout');
            const inSubFolder = window.location.pathname.includes('/html/');
            window.location.href = inSubFolder ? 'trang_chu.html' : 'index.php';
        } catch (error) {
            this.toast('Không thể đăng xuất. Vui lòng thử lại.', 'error');
        }
    }
};
