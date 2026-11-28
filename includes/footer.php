        </div> <!-- /.content -->
    </main> <!-- /.main -->
</div> <!-- /.app-shell -->

<!-- 1. MODAL ĐĂNG NHẬP & ĐĂNG KÝ (AUTH MODAL) -->
<div class="modal-backdrop" id="authModal">
    <div class="modal-card">
        <div class="modal-head">
            <h2 id="auth_title">Đăng Nhập Tài Khoản</h2>
            <button class="icon-btn" onclick="closeModal('authModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div style="display: flex; border-bottom: 1px solid var(--line); background: #fbfcf9;">
            <button id="tab_login" class="nav-item active" style="flex: 1; border-radius: 0; justify-content: center; padding: 12px;" onclick="switchAuthTab('login')">Đăng Nhập</button>
            <button id="tab_register" class="nav-item" style="flex: 1; border-radius: 0; justify-content: center; padding: 12px;" onclick="switchAuthTab('register')">Đăng Ký Mới</button>
        </div>
        <form id="authForm">
            <input type="hidden" name="action" id="auth_action" value="login">
            <div class="modal-body" style="display: flex; flex-direction: column; gap: 14px;">
                <div class="field" id="field_register_name" style="display: none;">
                    <span>Họ và tên của bạn:</span>
                    <input type="text" name="name" placeholder="Ví dụ: Nguyễn Văn An">
                </div>
                <div class="field" id="field_register_phone" style="display: none;">
                    <span>Số điện thoại:</span>
                    <input type="text" name="phone" placeholder="Ví dụ: 0912345678">
                </div>
                <div class="field">
                    <span>Địa chỉ Email:</span>
                    <input type="email" name="email" required placeholder="name@example.com">
                </div>
                <div class="field">
                    <span>Mật khẩu:</span>
                    <input type="password" name="password" required placeholder="Nhập mật khẩu (tối thiểu 6 ký tự)">
                </div>
                <div style="font-size: 11.5px; color: var(--muted); background: #f8faf6; padding: 10px; border-radius: 8px; border: 1px solid var(--line);">
                    Tài khoản demo có sẵn: <br>
                    • Admin: <code>admin@example.com</code> / <code>Demo@123456</code><br>
                    • Chủ sân: <code>chusan@example.com</code> / <code>Demo@123456</code><br>
                    • Khách: <code>khach@example.com</code> / <code>Demo@123456</code>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('authModal')">Hủy</button>
                <button type="submit" class="btn primary" id="auth_submit_btn">Đăng Nhập</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. MODAL ĐẶT SÂN (BOOKING MODAL) -->
<div class="modal-backdrop" id="bookingModal">
    <div class="modal-card">
        <div class="modal-head">
            <h2>Xác Nhận Giữ Chỗ & Đặt Sân</h2>
            <button class="icon-btn" onclick="closeModal('bookingModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form id="formBookCourt">
            <input type="hidden" name="court_id" id="bm_court_id">
            <input type="hidden" name="slot_id" id="bm_slot_id">
            <input type="hidden" name="play_date" id="bm_play_date">

            <div class="modal-body" style="display: flex; flex-direction: column; gap: 16px;">
                <div style="background: #f4f8f1; border: 1px solid #dbe8d3; padding: 16px; border-radius: 10px;">
                    <div style="font-size: 16px; font-weight: 700; color: var(--green); margin-bottom: 4px;" id="bm_court_name">Tên sân</div>
                    <div style="display: flex; gap: 18px; font-size: 13px; color: #435446;">
                        <div>Khung giờ: <strong id="bm_slot_time">08:00 - 09:00</strong></div>
                        <div>Ngày chơi: <strong id="bm_display_date">2026-11-05</strong></div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="panel" style="padding: 14px; text-align: center; background: #fafcf8;">
                        <small style="color: var(--muted); font-size: 11px;">TỔNG TIỀN SÂN</small>
                        <div id="bm_total_price" style="font-size: 18px; font-weight: 800; color: var(--green);">80.000 đ</div>
                    </div>
                    <div class="panel" style="padding: 14px; text-align: center; background: #fafcf8;">
                        <small style="color: var(--muted); font-size: 11px;">CỌC TỐI THIỂU (30%)</small>
                        <div id="bm_deposit_price" style="font-size: 18px; font-weight: 800; color: var(--warning);">24.000 đ</div>
                    </div>
                </div>

                <?php if (!$u): ?>
                    <div style="background: #fdf2f2; border: 1px solid #fecaca; padding: 12px; border-radius: 8px; color: #991b1b; font-size: 12.5px;">
                        ⚠️ Bạn chưa đăng nhập. Vui lòng đăng nhập hoặc nhập thông tin bên dưới để hoàn tất đặt sân.
                    </div>
                    <div class="field">
                        <span>Họ và tên của bạn:</span>
                        <input type="text" name="guest_name" required placeholder="Ví dụ: Trần Văn Nam">
                    </div>
                    <div class="field">
                        <span>Số điện thoại:</span>
                        <input type="text" name="guest_phone" required placeholder="0901234567">
                    </div>
                    <div class="field">
                        <span>Email nhận vé:</span>
                        <input type="email" name="guest_email" required placeholder="nam@example.com">
                    </div>
                <?php else: ?>
                    <div style="font-size: 12.5px; color: var(--muted);">
                        Đặt cho tài khoản: <strong><?php echo htmlspecialchars($u['name']); ?></strong> (<?php echo htmlspecialchars($u['email']); ?>)
                    </div>
                <?php endif; ?>

                <div class="field">
                    <span>Ghi chú cho chủ sân:</span>
                    <textarea name="note" rows="2" placeholder="Ví dụ: Cần mượn vợt thêm, hoặc chuẩn bị nước suối..."></textarea>
                </div>

                <div style="font-size: 11.5px; color: var(--muted); line-height: 1.5;">
                    💡 <strong>Quy định đặt sân:</strong> Sau khi bấm Giữ chỗ, hệ thống sẽ giữ sân cho bạn trong <strong>15 phút</strong>. Bạn có thể chọn đặt cọc 30% hoặc thanh toán đủ 100%. Đơn có thể hủy trước giờ chơi 2 tiếng.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeModal('bookingModal')">Đóng</button>
                <button type="submit" class="btn primary">Xác Nhận Giữ Chỗ</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. MODAL THANH TOÁN (PAY MODAL) -->
<div class="modal-backdrop" id="payModal">
    <div class="modal-card">
        <div class="modal-head">
            <h2>Thanh Toán Tiền Sân</h2>
            <button class="icon-btn" onclick="closeModal('payModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="hidden" id="pm_booking_id">
            <input type="hidden" id="pm_remaining_val">

            <div style="background: #f8faf6; padding: 14px; border-radius: 10px; border: 1px solid var(--line);">
                <div style="font-weight: 700; color: var(--ink); font-size: 15px;" id="pm_court_name">Sân Nambe 01</div>
                <div style="font-size: 12.5px; color: var(--muted); margin-top: 2px;" id="pm_schedule">18:00 - 19:00 · 2026-11-05</div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: baseline; border-bottom: 1px solid var(--line); padding-bottom: 12px;">
                <span style="font-size: 13px; color: var(--muted);">Số tiền còn phải thanh toán:</span>
                <strong style="font-size: 20px; color: var(--green);" id="pm_remaining_text">80.000 đ</strong>
            </div>

            <div class="field">
                <span>Số tiền muốn thanh toán lần này (VNĐ):</span>
                <input type="number" id="pm_amount" min="1000" step="1000">
            </div>

            <div class="field">
                <span>Chọn phương thức thanh toán:</span>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 6px;">
                    <label style="display: flex; align-items: center; gap: 8px; border: 1px solid var(--line); padding: 10px 12px; border-radius: 8px; cursor: pointer; background: #fff;">
                        <input type="radio" name="pm_method" value="chuyen_khoan" checked>
                        <span>VietQR Ngân hàng</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; border: 1px solid var(--line); padding: 10px 12px; border-radius: 8px; cursor: pointer; background: #fff;">
                        <input type="radio" name="pm_method" value="momo">
                        <span>Ví điện tử MoMo</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; border: 1px solid var(--line); padding: 10px 12px; border-radius: 8px; cursor: pointer; background: #fff;">
                        <input type="radio" name="pm_method" value="vnpay">
                        <span>Cổng VNPAY</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; border: 1px solid var(--line); padding: 10px 12px; border-radius: 8px; cursor: pointer; background: #fff;">
                        <input type="radio" name="pm_method" value="tien_mat">
                        <span>Tiền mặt tại sân</span>
                    </label>
                </div>
            </div>

            <!-- Khung minh họa mã QR thanh toán nhanh -->
            <div style="text-align: center; background: #fbfcf9; border: 1px solid var(--line); border-radius: 10px; padding: 14px;">
                <div style="font-size: 12px; font-weight: 600; color: var(--ink); margin-bottom: 8px;">Quét mã QR thanh toán nhanh:</div>
                <div style="width: 130px; height: 130px; margin: 0 auto; background: #fff; border: 1px solid #d4ded0; border-radius: 8px; display: grid; place-items: center;">
                    <svg width="100" height="100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M10 3v4 M14 10h4 M10 14v4 M10 10h4"/></svg>
                </div>
                <div style="font-size: 11px; color: var(--muted); margin-top: 6px;">Ngân hàng: MB Bank · STK: 75200499999 · Chủ TK: SAN CAU LONG QUY NHON</div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn secondary" onclick="closeModal('payModal')">Đóng</button>
            <button type="button" class="btn primary" id="btn_submit_pay" onclick="submitPayment()">Xác Nhận Thanh Toán</button>
        </div>
    </div>
</div>

<!-- 4. MODAL XEM VÉ ĐIỆN TỬ (TICKET MODAL) -->
<div class="modal-backdrop" id="ticketModal">
    <div class="modal-card">
        <div class="modal-head">
            <h2>Vé Đặt Sân Cầu Lông Điện Tử</h2>
            <button class="icon-btn" onclick="closeModal('ticketModal')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="ticket-wrapper">
                <div class="ticket-header">
                    <span style="font-size: 11px; letter-spacing: 2px; font-weight: 700; color: var(--green);">CẦU LÔNG ONLINE QUY NHƠN</span>
                    <h3 id="tm_court" style="font-size: 19px; margin-top: 4px; color: var(--ink);">Sân Nambe 01</h3>
                    <p id="tm_address" style="font-size: 12px; color: var(--muted); margin-top: 2px;">57 Hoa Lư, TP. Quy Nhơn</p>
                </div>

                <div class="qr-code-box">
                    <svg width="100" height="100" viewBox="0 0 24 24" fill="none" stroke="#174f3d" stroke-width="1.8">
                        <rect x="2" y="2" width="8" height="8" rx="1"/>
                        <rect x="14" y="2" width="8" height="8" rx="1"/>
                        <rect x="2" y="14" width="8" height="8" rx="1"/>
                        <rect x="14" y="14" width="4" height="4"/>
                        <path d="M18 18h4v4h-4z M10 7h4 M7 10v4 M14 10v4"/>
                    </svg>
                </div>

                <div style="font-size: 13px; font-weight: 700; color: var(--green); margin-bottom: 15px;" id="tm_id">#BK-2026-001</div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; text-align: left; font-size: 12.5px; border-top: 1px solid var(--line); padding-top: 12px;">
                    <div>Ngày chơi: <strong id="tm_date">T2, 05/11/2026</strong></div>
                    <div>Khung giờ: <strong id="tm_time">18:00 - 19:00</strong></div>
                    <div style="grid-column: 1 / -1;">Khách hàng: <strong id="tm_customer">Nguyễn Minh Anh</strong></div>
                    <div>Trạng thái: <span id="tm_status"></span></div>
                    <div>Đã thanh toán: <strong id="tm_paid" style="color: var(--green);">80.000 đ</strong> / <span id="tm_total">80.000 đ</span></div>
                </div>
            </div>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <a id="tm_download_txt" href="#" class="btn secondary small">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Xuất phiếu vé (.txt)
                </a>
                <a id="tm_download_ics" href="#" class="btn secondary small">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Lưu vào Lịch (.ics)
                </a>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn primary" onclick="closeModal('ticketModal')">Đóng</button>
        </div>
    </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
