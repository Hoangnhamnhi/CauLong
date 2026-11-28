# Cầu Lông Online Quy Nhơn

Đây là bài tập PHP/MySQL về website tìm và đặt sân cầu lông tại Quy Nhơn.
Code được viết theo cách đơn giản, dễ đọc, phù hợp với sinh viên.

## 1. Chức năng chính

- Xem danh sách sân và khung giờ còn trống.
- Đăng ký, đăng nhập và phân quyền người dùng.
- Đặt sân, giữ chỗ trong 15 phút và hủy lịch.
- Thanh toán tiền cọc hoặc thanh toán đủ.
- Xem vé điện tử và lịch đã đặt.
- Quản lý sân, giá, người dùng và giao dịch bằng tài khoản quản trị.
- Xem thống kê và xuất danh sách giao dịch ra CSV.

## 2. Công nghệ sử dụng

- HTML, CSS, JavaScript: phần giao diện.
- PHP: xử lý đăng nhập, đặt sân và API.
- MySQL: lưu tài khoản, sân, lịch đặt và thanh toán.
- PDO: kết nối PHP với MySQL.

## 3. Cấu trúc thư mục

```text
CauLong/
├── index.html, index.php       Trang bắt đầu
├── start.cmd                   Chạy PHP server
├── html/                       Các trang giao diện
├── assets/css/                 File CSS
├── js/app.js                   JavaScript dùng chung
├── php/                        Các API PHP
├── includes/                   Header, footer và hàm dùng chung
├── config/                     Cấu hình kết nối database
├── database/cau_long.sql       Cấu trúc và dữ liệu mẫu MySQL
└── README.md                   Tài liệu dự án
```

## 4. Cách chạy

1. Cài XAMPP và bật **Apache**, **MySQL**.
2. Chép thư mục `CauLong` vào `C:\xampp\htdocs`.
3. Mở `http://localhost/phpmyadmin` và chạy file `database/cau_long.sql`.
4. Kiểm tra thông tin MySQL trong `php/config.php`.
5. Chạy `start.cmd`, hoặc mở trực tiếp:

   `http://127.0.0.1:8000/html/trang_chu.html`

Quản lý database MySQL bằng phpMyAdmin:

`http://localhost/phpmyadmin`

## 5. Tài khoản mẫu

Mật khẩu của các tài khoản mẫu là `Demo@123456`.

**Tài khoản quản trị viên:**

- Email: `admin@example.com`
- Mật khẩu: `Demo@123456`
- Quyền: quản lý người dùng, sân, giao dịch và thống kê.

| Vai trò | Email | Chức năng |
|---|---|---|
| Khách hàng | `khach@example.com` | Tìm và đặt sân |
| Chủ sân | `chusan@example.com` | Quản lý sân của mình |
| Quản trị viên | `admin@example.com` | Quản lý toàn hệ thống |

## 6. Các sân cầu lông có thể kiểm chứng ở Quy Nhơn

Danh sách dưới đây được ghi theo thông tin địa điểm được tìm thấy vào **23/11/2026**. Tên phường có thể thay đổi sau sắp xếp hành chính, vì vậy địa chỉ đường và số nhà được ưu tiên. Giá và giờ trống không ghi cố định vì cần gọi sân xác nhận trước khi đặt.

| Tên sân | Địa chỉ được công bố | Liên hệ/ghi chú |
|---|---|---|
| **Sân Cầu Lông Nambe - Nambe Academy** | 57 đường Hoa Lư, Quy Nhơn | Số điện thoại được các trang địa điểm ghi là `0934 990 067` |
| **Cầu Lông Quy Nhơn - QuyNhonBadminton - QNB (Sân Quân Đội)** | Đối diện 48 Nguyễn Thị Định, Quy Nhơn | Số điện thoại được ghi là `0965 773 677` |
| **Sân cầu lông NCT (NCT Badminton)** | 01 Lê Đức Thọ, Quy Nhơn | Số điện thoại được ghi là `0889 899 991`; có trang đặt lịch `datlich.alobo.vn/san/sport_nct_badminton` |
| **Sân Cầu Lông Quốc Sanh** | 18 đường số 7, Quy Nhơn | Số điện thoại được ghi là `0983 345 455` |
| **Sân cầu lông Bệnh viện Quân Y 13** | 54 An Dương Vương, Quy Nhơn | Số điện thoại được ghi là `0914 035 085` |

Nguồn đối chiếu:

- [Quy Nhơn Review - 4 sân cầu lông ở Quy Nhơn](https://quynhonreview.vn/topAZ/san-cau-long-o-quy-nhon)
- [Danh sách địa điểm cầu lông Quy Nhơn](https://exa.ai/library/places?ids=7n70tlm0wd9%2C9jnqh6kq7gp%2Ctt95fy46141%2C4fmgttdcv7g)
- [Thông tin sân Quốc Sanh trên Vmito](https://vmito.com/vi/venues/san-cau-long-quoc-sanh)

> Lưu ý: Đây là danh bạ tham khảo. Người dùng nên gọi hoặc xem bản đồ trước khi đến để xác nhận sân còn hoạt động, giá thuê, giờ mở cửa và tình trạng chỗ trống.

## 7. Dữ liệu mẫu trong bài

File `database/cau_long.sql` có dữ liệu giả lập để demo chức năng đặt sân. Dữ liệu demo không nên được hiểu là bảng giá hoặc lịch trống thực tế của các sân ở Quy Nhơn. Danh bạ địa điểm ở mục trên được tách riêng để tránh quảng cáo sai thông tin.

## 8. Một số quy tắc của hệ thống

- Sân hoạt động từ 06:00 đến 22:00 trong dữ liệu demo.
- Một lượt đặt sân kéo dài 1 giờ.
- Đơn chưa thanh toán được giữ trong 15 phút.
- Khách có thể đặt cọc 30% hoặc trả đủ.
- Chỉ tài khoản đã đăng nhập mới được đặt sân.
