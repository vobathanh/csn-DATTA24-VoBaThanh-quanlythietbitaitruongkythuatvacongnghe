# Hướng dẫn cài đặt hệ thống SET-EMS

Thư mục này chứa tập tin cài đặt cơ sở dữ liệu và dữ liệu mẫu cho hệ thống **SET-EMS**.

## Thành phần
- `set_ems.sql`: Tạo cơ sở dữ liệu `set_ems` (bảng mã `utf8mb4_unicode_ci`), các bảng (`khoa_bo_mon`, `phong_xuong`, `thiet_bi`, `phieu_muon_tra`, `phieu_bao_hong`, `tai_khoan`), dữ liệu mẫu và 4 `VIEW` thống kê tiếng Việt.

## Các bước cài đặt (XAMPP)
1. Cài đặt **XAMPP** (hỗ trợ PHP 8.x & MySQL/MariaDB).
2. Mở **XAMPP Control Panel**, nhấn **Start** ở cả **Apache** và **MySQL**.
3. Truy cập `http://localhost/phpmyadmin`.
4. Chọn **Import** → chọn file `setup/set_ems.sql` → nhấn **Go / Thực hiện**.
5. Sao chép toàn bộ nội dung thư mục `../scr/` vào `C:\xampp\htdocs\set_ems\`.
6. Kiểm tra cấu hình kết nối trong `scr/api.php`:
   ```php
   const DB_HOST = '127.0.0.1';
   const DB_NAME = 'set_ems';
   const DB_USER = 'root';
   const DB_PASS = '';
   ```
7. Mở trình duyệt truy cập: `http://localhost/set_ems/code.html` (hoặc `http://localhost/set_ems/set-ems-standalone.html`).

## Tài khoản đăng nhập mẫu
- **Tên đăng nhập:** `110124170@st.tvu.edu.vn`
- **Mật khẩu:** `12345` *(được băm bằng `SHA2('12345', 256)` trong MySQL)*
