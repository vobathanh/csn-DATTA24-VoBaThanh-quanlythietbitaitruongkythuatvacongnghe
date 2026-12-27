# SET-EMS — Hệ thống Quản lý Thiết bị tại Trường Kỹ thuật và Công nghệ

Đồ án **Thực tập Cơ sở ngành (CSN)** — Khoa Công nghệ Thông tin, Trường Kỹ thuật & Công nghệ, Trường Đại học Trà Vinh.

---

## 1. Thông tin thực hiện & liên hệ

| Thông tin | Chi tiết |
| :--- | :--- |
| **Tên đề tài** | Hệ thống Quản lý Thiết bị tại Trường Kỹ thuật và Công nghệ (SET-EMS) |
| **Sinh viên thực hiện** | Võ Bá Thành |
| **MSSV** | `110124170` |
| **Lớp** | `DA24TTA` |
| **Giảng viên hướng dẫn** | ThS. Trịnh Quốc Việt |
| **Email liên hệ** | `vobathanh2006@gmail.com` · `110124170@st.tvu.edu.vn` |
| **Số điện thoại** | `0343134941` |
| **GitHub Repository** | https://github.com/vobathanh/csn-DATTA24-VoBaThanh-quanlythietbitaitruongkythuatvacongnghe |

---

## 2. Giới thiệu đề tài

**SET-EMS** (*School of Engineering and Technology — Equipment Management System*) hỗ trợ số hóa công tác quản lý thiết bị dùng chung tại các phòng học, phòng thực hành và xưởng thuộc Trường Kỹ thuật & Công nghệ (Đại học Trà Vinh), thay thế sổ ghi chép thủ công.

### Chức năng chính
- **Tổng quan hệ thống (Dashboard):** Theo dõi 4 chỉ số KPI thời gian thực, phân bổ thiết bị theo 5 Khoa/Bộ môn và danh sách cảnh báo phiếu quá hạn, thiết bị báo hỏng.
- **Danh mục Thiết bị:** Thêm, sửa, xóa có kiểm soát ràng buộc trạng thái; chống trùng mã thiết bị/serial; tìm kiếm, lọc đa tiêu chí; xuất danh sách ra Excel (CSV) chuẩn UTF-8 BOM.
- **Quản lý Mượn – Trả:** Phân biệt người mượn là Sinh viên (MSSV) / Giảng viên (MCB), tự động phát hiện phiếu quá hạn trả, xác nhận hoàn trả nhanh.
- **Bảo trì & Báo hỏng:** Ghi nhận và phân loại 3 nhóm sự cố (`Hỏng phần cứng / Liệt nút`, `Hết pin / Chảy pin`, `Mất tín hiệu / Rè âm thanh`), cô lập thiết bị hỏng khỏi danh sách cho mượn.
- **Quản lý Phòng Lab & Xưởng:** Thống kê theo 5 đơn vị (`LAB-IT`, `LAB-EE`, `LAB-ME`, `LAB-CE`, `LAB-EN`).
- **Tạo & In tem định danh QR:** Sinh mã QR động cho từng thiết bị và hỗ trợ in tem bằng Print CSS.
- **Xác thực phiên làm việc:** Đăng nhập/đăng xuất với mật khẩu băm SHA-256 và PHP Session (bản PHP/MySQL).

### Công nghệ sử dụng
- **Giao diện (Frontend):** HTML5, CSS3 (Grid, Flexbox, Responsive, Print CSS), JavaScript ES6+
- **Máy chủ (Backend):** PHP (PDO) — `scr/api.php`
- **Cơ sở dữ liệu:** MySQL / MariaDB (`set_ems`) — `setup/set_ems.sql`
- **Bản demo độc lập:** HTML/CSS/JS kết hợp Web Storage API (`localStorage`, `sessionStorage`)

---

## 3. Cấu trúc thư mục repository

Tổ chức theo mục **4.3 — Hướng dẫn tổ chức cây thư mục trên GitHub repository**:

```text
csn-DATTA24-VoBaThanh-quanlythietbitaitruongkythuatvacongnghe/
├── README.md                          # Hướng dẫn chung & thông tin liên hệ
├── setup/                             # Tập tin cài đặt & dữ liệu mẫu CSDL
│   ├── README.md                      # Hướng dẫn cài đặt trên XAMPP / phpMyAdmin
│   └── set_ems.sql                    # Script tạo CSDL set_ems và dữ liệu mẫu
├── scr/                               # Mã nguồn ứng dụng (PHP + MySQL)
│   ├── api.php                        # Backend API (PHP PDO + Session)
│   ├── code.html                      # Giao diện chính (liên kết css/style.css & js/bt.js)
│   ├── set-ems-standalone.html        # Bản gộp 1 file kết nối api.php
│   ├── css/
│   │   └── style.css                  # Định dạng giao diện & Print CSS
│   └── js/
│       └── bt.js                      # Xử lý nghiệp vụ & gọi Fetch API
├── progress-report/                   # [Bắt buộc] Báo cáo tiến độ hàng tuần
│   └── README.md
└── thesis/                            # [Bắt buộc] Tài liệu báo cáo Đồ án
    ├── doc/                           # Tài liệu định dạng .DOC / .DOCX
    │   └── README.md
    ├── pdf/                           # Tài liệu định dạng .PDF
    │   └── Báo cáo CSN.pdf            # Báo cáo đồ án Cơ sở ngành
    ├── html/                          # Tài liệu định dạng web (.HTML)
    │   ├── poster_set_ems.html        # Poster A3 bản HTML
    │   ├── tvu_logo.png               # Logo Đại học Trà Vinh
    │   └── set-ems-standalone.html    # Bản demo chạy trực tiếp trên trình duyệt (localStorage)
    ├── abs/                           # Báo cáo thuyết trình / Poster / Video (.PDF, .PPT, .AVI...)
    │   ├── posterr.pdf                # Poster đồ án định dạng PDF
    │   └── README.md
    └── refs/                          # Tài liệu tham khảo (đặt tên theo chuẩn IEEE)
        └── README.md
```

*(Tùy chọn khi mở rộng: có thể bổ sung thêm `soft/` cho phần mềm liên quan và `docker/` cho cấu hình triển khai Docker.)*

---

## 4. Hướng dẫn cài đặt và chạy chương trình

### Cách 1: Chạy bản đầy đủ (PHP + MySQL với XAMPP)
1. Cài đặt **XAMPP** và khởi động **Apache** cùng **MySQL**.
2. Sao chép toàn bộ nội dung trong thư mục `scr/` vào thư mục `C:\xampp\htdocs\set_ems\`.
3. Mở **phpMyAdmin** (`http://localhost/phpmyadmin`), vào tab **Import** (hoặc **SQL**) và chạy file `setup/set_ems.sql` để tạo cơ sở dữ liệu `set_ems` kèm dữ liệu mẫu.
4. Kiểm tra thông số kết nối trong `scr/api.php` (mặc định: host `127.0.0.1`, database `set_ems`, user `root`, password rỗng).
5. Truy cập ứng dụng tại:
   - `http://localhost/set_ems/code.html` (bản tách file HTML/CSS/JS)
   - hoặc `http://localhost/set_ems/set-ems-standalone.html` (bản gộp 1 file kết nối `api.php`)

**Tài khoản đăng nhập mẫu (trong `setup/set_ems.sql`):**
- Tên đăng nhập: `110124170@st.tvu.edu.vn`
- Mật khẩu: `12345`

Chi tiết xem thêm tại [`setup/README.md`](setup/README.md).

### Cách 2: Chạy nhanh bản Demo (không cần XAMPP / MySQL)
- Mở trực tiếp file [`thesis/html/set-ems-standalone.html`](thesis/html/set-ems-standalone.html) bằng trình duyệt web.
- Phiên bản này lưu dữ liệu bằng `localStorage` của trình duyệt để xem nhanh giao diện và luồng nghiệp vụ.

### Xem báo cáo & Poster
- **Báo cáo PDF:** [`thesis/pdf/Báo cáo CSN.pdf`](thesis/pdf/Báo cáo%20CSN.pdf)
- **Poster PDF:** [`thesis/abs/posterr.pdf`](thesis/abs/posterr.pdf)
- **Poster HTML (khổ dọc A3):** [`thesis/html/poster_set_ems.html`](thesis/html/poster_set_ems.html)

---

## 5. Checklist quản trị đồ án theo mục 4

- [x] **4.1a — Đặt tên GitHub Repository:** `csn-DATTA24-VoBaThanh-quanlythietbitaitruongkythuatvacongnghe`
- [ ] **4.1b — Mời GVHD làm Collaborator:** Mời giảng viên **Trịnh Quốc Việt** tại `Settings` → `Collaborators`
- [x] **4.1c — Soạn thảo `README.md`:** Đã cập nhật đầy đủ thông tin, hướng dẫn và liên hệ (email, số điện thoại)
- [ ] **4.1d — Commit thường xuyên:** Duy trì commit tối thiểu mỗi tuần 1 lần theo tiến độ thực hiện
- [x] **4.1e — Báo cáo tiến độ (`progress-report/`):** Đã bổ sung [`progress-report/bao-cao-tien-do.md`](progress-report/bao-cao-tien-do.md) *(cần cập nhật trạng thái Tuần 7–8 và bổ sung bản gốc `.pdf`/`.docx` nếu có)*
- [ ] **4.2b — Nộp link GitHub Repository:** Điền biểu mẫu (Google Form) của Khoa khi có thông báo
- [ ] **4.2c — Fork Repository về tài khoản chung của Khoa:** Thực hiện cùng GVHD sau khi hoàn thành đồ án
- [x] **4.3 — Tổ chức cây thư mục chuẩn:** Đã sắp xếp `setup/`, `scr/`, `progress-report/`, `thesis/` (`doc`, `pdf`, `html`, `abs`, `refs`)
