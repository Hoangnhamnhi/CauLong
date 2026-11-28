# BÁO CÁO ĐỀ TÀI: WEBSITE ĐẶT SÂN CẦU LÔNG

## 1. Giới thiệu đề tài

Website **Cầu Lông Online Quy Nhơn** được xây dựng để hỗ trợ người dùng tìm sân, xem giờ trống và đặt sân cầu lông trực tuyến. Website có thêm phần quản lý dành cho chủ sân và quản trị viên.

Đây là bài tập sử dụng PHP, MySQL, HTML, CSS và JavaScript. Dữ liệu trong database hiện là dữ liệu mẫu dùng để minh họa chức năng.

## 2. Mục tiêu

- Giúp người chơi tìm sân cầu lông nhanh hơn.
- Cho phép xem sân và khung giờ còn trống.
- Hỗ trợ đặt sân và theo dõi lịch đã đặt.
- Quản lý thông tin sân, giá thuê, người dùng và giao dịch.
- Thống kê hoạt động đặt sân.
- Gợi ý khung giờ có nhu cầu cao hoặc thấp.

## 3. Công nghệ sử dụng

| Công nghệ | Mục đích |
|---|---|
| HTML | Tạo nội dung các trang web |
| CSS | Thiết kế giao diện |
| JavaScript | Xử lý giao diện và gọi API |
| PHP | Xử lý đăng nhập, đặt sân và dữ liệu |
| MySQL | Lưu dữ liệu hệ thống |
| PDO | Kết nối PHP với MySQL |
| XAMPP | Chạy Apache, PHP và MySQL trên máy tính |

## 4. Các phần chính trên website

### 4.1. Trang Khám phá

Trang đầu tiên của website, gồm:

- Giới thiệu hệ thống.
- Danh sách một số sân nổi bật.
- Giá thuê và trạng thái sân.
- Nút xem lịch sân.
- Nút chuyển sang trang tìm và đặt sân.

### 4.2. Trang Tìm và đặt sân

Người dùng có thể:

- Xem tất cả sân trong hệ thống.
- Tìm sân theo tên hoặc địa chỉ.
- Chọn ngày muốn chơi.
- Xem các khung giờ trong ngày.
- Phân biệt giờ còn trống, đã đặt hoặc đã đóng.
- Chọn khung giờ để bắt đầu đặt sân.

### 4.3. Trang Đặt sân

Trang này hiển thị thông tin đơn đặt sân:

- Tên sân.
- Ngày chơi.
- Giờ bắt đầu và giờ kết thúc.
- Giá thuê.
- Số tiền cần thanh toán.
- Hình thức trả đủ hoặc đặt cọc.

Người dùng phải đăng nhập trước khi xác nhận đặt sân.

### 4.4. Trang Lịch đặt của tôi

Khách hàng có thể:

- Xem các lịch đã đặt.
- Xem trạng thái đơn.
- Xem mã đặt sân.
- Xem số tiền đã thanh toán.
- Hủy đơn khi còn được phép.
- Mở vé điện tử.

### 4.5. Trang Vé điện tử

Vé điện tử là thông tin xác nhận sau khi đặt sân thành công. Vé gồm mã vé, tên người đặt, sân, ngày chơi, giờ chơi và trạng thái thanh toán.

### 4.6. Trang Gợi ý giờ chơi

Trang này thống kê số lượt đặt theo từng khung giờ và đưa ra gợi ý:

- Khung giờ đông người.
- Khung giờ vắng hơn.
- Phần trăm sử dụng sân.
- Gợi ý giờ chơi phù hợp.

Phần dự báo sử dụng KNN Regression đơn giản. Mỗi mẫu gồm ngày, thứ trong tuần, khung giờ và số lượt đặt. Khi dự báo một ngày mới, hệ thống tìm tối đa 5 mẫu gần nhất theo thứ trong tuần rồi tính trung bình có trọng số. Dữ liệu huấn luyện lấy từ các đơn đã đặt trong bảng `bookings`.

### 4.7. Trang Sân tại Quy Nhơn

Đây là danh bạ tham khảo các sân cầu lông ở Quy Nhơn. Mỗi sân có:

- Tên sân.
- Địa chỉ.
- Khu vực.
- Giờ mở cửa nếu có thông tin.
- Giá tham khảo nếu có thông tin.
- Nút mở bản đồ.
- Nút chuyển sang chức năng đặt sân.

Danh sách địa điểm thực tế cần được gọi điện hoặc kiểm tra bản đồ trước khi đến. Dữ liệu demo trong database không đại diện cho lịch trống hoặc giá thực tế của các sân.

## 5. Chức năng dành cho khách hàng

- Đăng ký tài khoản.
- Đăng nhập và đăng xuất.
- Xem danh sách sân.
- Tìm kiếm sân.
- Xem lịch sân.
- Đặt sân.
- Đặt cọc hoặc thanh toán đủ.
- Xem lịch sử đặt sân.
- Hủy lịch đặt.
- Xem vé điện tử.

## 6. Chức năng dành cho chủ sân

Tài khoản chủ sân có thêm nhóm **Quản lý sân**:

- Xem tổng quan hoạt động.
- Xem ma trận lịch sân.
- Thêm, sửa và quản lý sân.
- Cập nhật giá theo khung giờ.
- Theo dõi các giao dịch.
- Xem thống kê số lượt đặt.
- Xem gợi ý nhu cầu đặt sân.

## 7. Chức năng dành cho quản trị viên

Quản trị viên có thể:

- Quản lý tất cả tài khoản.
- Phân quyền khách hàng, chủ sân và quản trị viên.
- Khóa hoặc mở tài khoản.
- Quản lý danh sách sân.
- Quản lý giá theo khung giờ.
- Theo dõi giao dịch và trạng thái thanh toán.
- Xem thống kê tổng quan.
- Xuất dữ liệu giao dịch ra file CSV.
- Xem nhật ký hoạt động của hệ thống.

## 8. Quy trình đặt sân

1. Người dùng mở trang **Tìm và đặt sân**.
2. Chọn sân và ngày chơi.
3. Chọn một khung giờ còn trống.
4. Đăng nhập hoặc đăng ký tài khoản nếu chưa đăng nhập.
5. Kiểm tra lại thông tin đặt sân.
6. Chọn trả đủ hoặc đặt cọc.
7. Xác nhận đơn.
8. Hệ thống lưu đơn vào database.
9. Người dùng xem vé trong mục **Lịch đặt của tôi**.

Đơn chưa thanh toán được giữ trong khoảng 15 phút theo dữ liệu demo. Nếu hết thời gian mà chưa thanh toán, đơn có thể chuyển sang trạng thái hết hạn.

## 9. Database

Database được lưu trong file:

```text
database/cau_long.sql
```

Các bảng chính:

| Bảng | Nội dung |
|---|---|
| `users` | Tài khoản, mật khẩu đã mã hóa và quyền |
| `courts` | Thông tin sân cầu lông |
| `slots` | Các khung giờ trong ngày |
| `bookings` | Lịch đặt sân |
| `payments` | Thông tin thanh toán |
| `audit_logs` | Nhật ký thao tác |

Có thể quản lý database bằng phpMyAdmin:

```text
http://localhost/phpmyadmin
```

## 10. Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Khách hàng | `khach@example.com` | `Demo@123456` |
| Chủ sân | `chusan@example.com` | `Demo@123456` |
| Quản trị viên | `admin@example.com` | `Demo@123456` |

## 11. Cấu trúc thư mục chính

```text
CauLong/
├── html/                       Các trang giao diện
├── assets/css/                 Các file giao diện CSS
├── js/app.js                   JavaScript dùng chung
├── php/                        Các API và xử lý PHP
├── ajax/                       Một số API AJAX
├── includes/                   Header và thành phần dùng chung
├── database/cau_long.sql       Database và dữ liệu mẫu
├── start.cmd                   File chạy website
├── README.md                   Hướng dẫn cài đặt
└── README_BAO_CAO.md           File báo cáo đề tài
```

## 12. Cách cài đặt và chạy

1. Cài XAMPP.
2. Bật MySQL trong XAMPP.
3. Mở phpMyAdmin tại `http://localhost/phpmyadmin`.
4. Tạo database hoặc chạy file `database/cau_long.sql`.
5. Kiểm tra kết nối trong `php/config.php`.
6. Chạy file `start.cmd`.
7. Website sẽ mở tại:

```text
http://127.0.0.1:8000/html/trang_chu.html
```

## 13. Bảo mật và xử lý lỗi

- Mật khẩu không lưu dạng chữ thường mà được mã hóa bằng `password_hash`.
- Khi đăng nhập, hệ thống dùng session để lưu người dùng.
- Các chức năng quản trị kiểm tra quyền trước khi thực hiện.
- PHP sử dụng PDO để kết nối MySQL.
- Người dùng chưa đăng nhập không thể xác nhận đặt sân.
- Dữ liệu nhập vào cần được kiểm tra trước khi lưu.

## 14. Hạn chế của đề tài

- Dữ liệu sân và lịch đặt hiện là dữ liệu mẫu.
- Chưa kết nối cổng thanh toán thật.
- Chưa gửi email hoặc tin nhắn xác nhận.
- Phần dự báo dùng KNN nhưng số lượng dữ liệu mẫu còn ít, cần thêm dữ liệu thật để kết quả chính xác hơn.
- Chưa triển khai website lên hosting thật.
- Cần bổ sung transaction và ràng buộc database để xử lý tốt hơn trường hợp nhiều người cùng đặt một khung giờ.

## 15. Hướng phát triển

- Kết nối dữ liệu thật từ các sân cầu lông.
- Tích hợp thanh toán trực tuyến.
- Gửi email hoặc thông báo khi đặt sân thành công.
- Thêm đánh giá và nhận xét sân.
- Làm ứng dụng điện thoại.
- Thu thập dữ liệu lịch đặt lâu dài để huấn luyện mô hình dự báo thực tế.

## 16. Kết luận

Website đã mô phỏng được quy trình cơ bản của một hệ thống đặt sân cầu lông: tìm sân, xem lịch, đặt sân, thanh toán, quản lý sân và thống kê. Đề tài giúp áp dụng kiến thức về giao diện web, lập trình PHP, cơ sở dữ liệu MySQL, session và phân quyền người dùng vào một sản phẩm cụ thể.
