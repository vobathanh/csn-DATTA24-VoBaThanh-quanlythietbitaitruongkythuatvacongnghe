-- phpMyAdmin SQL: http://localhost/phpmyadmin/index.php?route=/database/sql&db=set_ems
-- Cơ sở dữ liệu Hệ thống Quản lý Thiết bị (SET-EMS) - Phiên bản Tiếng Việt

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS set_ems
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE set_ems;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS
  v_thong_ke_phong_xuong, v_danh_sach_bao_hong, v_danh_sach_muon_tra, v_danh_sach_thiet_bi,
  v_labs_summary, v_maintenances_view, v_borrows_view, v_equipment_view;
DROP TABLE IF EXISTS
  phieu_bao_hong, phieu_muon_tra, thiet_bi, phong_xuong, khoa_bo_mon, tai_khoan,
  maintenances, borrows, equipment, labs, departments, users;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- 1. BẢNG KHOA / BỘ MÔN
-- =====================================================
CREATE TABLE khoa_bo_mon (
  ten_khoa VARCHAR(150) NOT NULL PRIMARY KEY COMMENT 'Tên Khoa / Bộ môn',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Ngày tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. BẢNG PHÒNG HỌC & XƯỞNG
-- =====================================================
CREATE TABLE phong_xuong (
  ma_phong VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'Mã phòng học / xưởng',
  ten_phong VARCHAR(150) NOT NULL UNIQUE COMMENT 'Tên phòng học / xưởng',
  ten_khoa VARCHAR(150) NOT NULL COMMENT 'Thuộc Khoa / Bộ môn',
  nguoi_phu_trach VARCHAR(150) NOT NULL COMMENT 'Cán bộ phụ trách',
  vi_tri VARCHAR(100) NOT NULL COMMENT 'Khu / Số phòng',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Ngày tạo',
  CONSTRAINT fk_phong_khoa
    FOREIGN KEY (ten_khoa) REFERENCES khoa_bo_mon(ten_khoa)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. BẢNG DANH MỤC THIẾT BỊ
-- =====================================================
CREATE TABLE thiet_bi (
  id VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'Khóa định danh thiết bị',
  ma_thiet_bi VARCHAR(50) NOT NULL UNIQUE COMMENT 'Mã thiết bị',
  ten_thiet_bi VARCHAR(255) NOT NULL COMMENT 'Tên thiết bị',
  so_serial VARCHAR(100) NOT NULL UNIQUE COMMENT 'Số Serial / Mã vạch',
  ma_phong VARCHAR(20) NOT NULL COMMENT 'Mã phòng lưu giữ',
  trang_thai ENUM('Sẵn sàng', 'Đang mượn', 'Báo hỏng') NOT NULL DEFAULT 'Sẵn sàng' COMMENT 'Trạng thái hiện tại',
  thong_so_ghi_chu TEXT COMMENT 'Thông số / Ghi chú phụ kiện',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Ngày tạo',
  CONSTRAINT fk_thiet_bi_phong
    FOREIGN KEY (ma_phong) REFERENCES phong_xuong(ma_phong)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. BẢNG PHIẾU MƯỢN - TRẢ
-- =====================================================
CREATE TABLE phieu_muon_tra (
  ma_phieu VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'Mã phiếu mượn',
  id_thiet_bi VARCHAR(20) NOT NULL COMMENT 'ID thiết bị được mượn',
  ten_nguoi_muon VARCHAR(150) NOT NULL COMMENT 'Họ tên người mượn',
  ma_nguoi_muon VARCHAR(50) NOT NULL COMMENT 'Mã số SV / Cán bộ',
  vai_tro ENUM('Sinh viên', 'Giảng viên') NOT NULL DEFAULT 'Sinh viên' COMMENT 'Vai trò',
  muc_dich VARCHAR(255) NOT NULL COMMENT 'Mục đích sử dụng',
  ngay_muon DATE NOT NULL COMMENT 'Ngày mượn',
  han_tra DATE NOT NULL COMMENT 'Hạn trả thiết bị',
  trang_thai ENUM('Đang mượn', 'Đã hoàn trả') NOT NULL DEFAULT 'Đang mượn' COMMENT 'Trạng thái phiếu mượn',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Ngày tạo',
  CONSTRAINT fk_muon_tra_thiet_bi
    FOREIGN KEY (id_thiet_bi) REFERENCES thiet_bi(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. BẢNG PHIẾU BÁO HỎNG
-- =====================================================
CREATE TABLE phieu_bao_hong (
  ma_phieu VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'Mã phiếu báo hỏng',
  id_thiet_bi VARCHAR(20) NOT NULL COMMENT 'ID thiết bị báo hỏng',
  loai_su_co ENUM(
    'Hỏng phần cứng / Liệt nút',
    'Hết pin / Chảy pin',
    'Mất tín hiệu / Rè âm thanh'
  ) NOT NULL COMMENT 'Phân loại lỗi',
  mo_ta_loi TEXT NOT NULL COMMENT 'Mô tả tình trạng hỏng',
  ngay_bao_hong DATE NOT NULL COMMENT 'Ngày báo hỏng',
  trang_thai ENUM('Đang báo hỏng', 'Đã khắc phục') NOT NULL DEFAULT 'Đang báo hỏng' COMMENT 'Trạng thái xử lý',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Ngày tạo',
  CONSTRAINT fk_bao_hong_thiet_bi
    FOREIGN KEY (id_thiet_bi) REFERENCES thiet_bi(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. BẢNG TÀI KHOẢN ĐĂNG NHẬP
-- =====================================================
CREATE TABLE tai_khoan (
  id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID tài khoản',
  ten_dang_nhap VARCHAR(150) NOT NULL UNIQUE COMMENT 'Email / Tên đăng nhập',
  mat_khau_hash VARCHAR(255) NOT NULL COMMENT 'Mật khẩu băm SHA-256',
  ho_ten VARCHAR(150) NOT NULL COMMENT 'Họ và tên',
  quyen ENUM('Quản trị viên', 'Nhân viên') NOT NULL DEFAULT 'Quản trị viên' COMMENT 'Quyền truy cập',
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Ngày tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DỮ LIỆU MẪU KHỚP VỚI WEB QUẢN LÝ SET-EMS
-- =====================================================
INSERT INTO khoa_bo_mon (ten_khoa) VALUES
('Khoa Công nghệ Thông tin'),
('Khoa Điện - Điện tử'),
('Khoa Xây Dựng'),
('Khoa Cơ khí - Động Lực'),
('Khoa Môi Trường');

INSERT INTO phong_xuong (ma_phong, ten_phong, ten_khoa, nguoi_phu_trach, vi_tri) VALUES
('LAB-IT', 'Phòng Dạy học CNTT', 'Khoa Công nghệ Thông tin', 'TS. Đặng Thu Thảo', 'Khu A1 - P.201'),
('LAB-EE', 'Phòng Thực hành Điện - Điện tử', 'Khoa Điện - Điện tử', 'ThS. Lê Quốc Bảo', 'Khu B1 - P.102'),
('LAB-ME', 'Phòng Cơ khí - Động Lực', 'Khoa Cơ khí - Động Lực', 'TS. Trần Minh Hoàng', 'Khu C1 - P.101'),
('LAB-CE', 'Phòng Thực hành Xây Dựng', 'Khoa Xây Dựng', 'ThS. Phạm Gia Hưng', 'Khu D1 - P.202'),
('LAB-EN', 'Phòng Thí nghiệm Môi Trường', 'Khoa Môi Trường', 'TS. Võ Hoàng Yến', 'Khu E1 - P.105');

INSERT INTO thiet_bi (id, ma_thiet_bi, ten_thiet_bi, so_serial, ma_phong, trang_thai, thong_so_ghi_chu) VALUES
('EQ1', 'SET-RML-001', 'Remote Máy lạnh Daikin Inverter', 'SN-RML-1001', 'LAB-IT', 'Sẵn sàng', 'Điều khiển hồng ngoại, màn hình LCD, kèm 2 pin AAA'),
('EQ2', 'SET-RTV-002', 'Remote Smart TV Sony 65 inch', 'SN-RTV-2002', 'LAB-EE', 'Sẵn sàng', 'Hỗ trợ tìm kiếm giọng nói, kết nối Bluetooth'),
('EQ3', 'SET-RMC-003', 'Remote Máy chiếu Epson EB-X06', 'SN-RMC-3003', 'LAB-ME', 'Đang mượn', 'Khoảng cách thu phát 10m, tích hợp nút dừng hình Freeze'),
('EQ4', 'SET-MIC-004', 'Bộ Mic không dây & Loa trợ giảng JBL', 'SN-MIC-4004', 'LAB-CE', 'Sẵn sàng', 'Kèm 2 tay Mic không dây UHF, loa công suất 150W'),
('EQ5', 'SET-MIC-005', 'Mic Loa phóng thanh cầm tay Takstar', 'SN-MIC-5005', 'LAB-EN', 'Báo hỏng', 'Pin sạc Lithium dung lượng cao, kèm dây đeo'),
('EQ6', 'SET-RML-006', 'Remote Máy lạnh Panasonic 2HP', 'SN-RML-6006', 'LAB-IT', 'Báo hỏng', 'Điều khiển máy lạnh âm trần phòng máy'),
('EQ7', 'SET-RMC-007', 'Remote Máy chiếu Panasonic PT-LB305', 'SN-RMC-7007', 'LAB-EE', 'Sẵn sàng', 'Kèm bút trình chiếu laser, 2 pin AAA'),
('EQ8', 'SET-RTV-008', 'Remote TV Samsung QLED 75 inch', 'SN-RTV-8008', 'LAB-CE', 'Sẵn sàng', 'Sạc năng lượng mặt trời (SolarCell Remote)');

INSERT INTO phieu_muon_tra (ma_phieu, id_thiet_bi, ten_nguoi_muon, ma_nguoi_muon, vai_tro, muc_dich, ngay_muon, han_tra, trang_thai) VALUES
('PM-1001', 'EQ3', 'Lê Minh Tuấn', '110124088', 'Sinh viên', 'Báo cáo tiểu luận tại Phòng Cơ khí C1-101', '2026-11-02', '2026-11-05', 'Đang mượn');

INSERT INTO phieu_bao_hong (ma_phieu, id_thiet_bi, loai_su_co, mo_ta_loi, ngay_bao_hong, trang_thai) VALUES
('BH-2001', 'EQ5', 'Mất tín hiệu / Rè âm thanh', 'Mic bật lên nguồn nhưng không thu được tiếng, loa bị rè khi tăng âm lượng.', '2026-11-01', 'Đang báo hỏng'),
('BH-2002', 'EQ6', 'Hỏng phần cứng / Liệt nút', 'Liệt nút bật/tắt nguồn và màn hình LCD bị mờ không hiện nhiệt độ.', '2026-11-03', 'Đang báo hỏng');

-- Tài khoản mặc định khớp với trang đăng nhập (mật khẩu gốc: 12345)
INSERT INTO tai_khoan (ten_dang_nhap, mat_khau_hash, ho_ten, quyen) VALUES
('110124170@st.tvu.edu.vn', SHA2('12345', 256), 'Cán bộ Quản lý SET-EMS', 'Quản trị viên');

-- =====================================================
-- VIEWS HIỂN THỊ DỮ LIỆU TIẾNG VIỆT GIỐNG WEB QUẢN LÝ
-- =====================================================
CREATE VIEW v_danh_sach_thiet_bi AS
SELECT
  tb.id,
  tb.ma_thiet_bi,
  tb.ten_thiet_bi,
  tb.so_serial,
  tb.thong_so_ghi_chu,
  px.ten_khoa,
  px.ten_phong,
  px.vi_tri,
  tb.trang_thai
FROM thiet_bi tb
JOIN phong_xuong px ON tb.ma_phong = px.ma_phong;

CREATE VIEW v_danh_sach_muon_tra AS
SELECT
  pm.ma_phieu,
  tb.ma_thiet_bi,
  tb.ten_thiet_bi,
  pm.ten_nguoi_muon,
  pm.ma_nguoi_muon,
  pm.vai_tro,
  pm.muc_dich,
  pm.ngay_muon,
  pm.han_tra,
  CASE
    WHEN pm.trang_thai = 'Đang mượn' AND pm.han_tra < CURDATE() THEN 'Quá hạn trả'
    ELSE pm.trang_thai
  END AS trang_thai_hien_thi
FROM phieu_muon_tra pm
JOIN thiet_bi tb ON pm.id_thiet_bi = tb.id;

CREATE VIEW v_danh_sach_bao_hong AS
SELECT
  bh.ma_phieu,
  tb.ma_thiet_bi,
  tb.ten_thiet_bi,
  bh.loai_su_co,
  bh.mo_ta_loi,
  bh.ngay_bao_hong,
  bh.trang_thai
FROM phieu_bao_hong bh
JOIN thiet_bi tb ON bh.id_thiet_bi = tb.id;

CREATE VIEW v_thong_ke_phong_xuong AS
SELECT
  px.ma_phong,
  px.vi_tri,
  px.ten_phong,
  px.ten_khoa,
  px.nguoi_phu_trach,
  COUNT(tb.id) AS tong_thiet_bi,
  SUM(CASE WHEN tb.trang_thai = 'Sẵn sàng' THEN 1 ELSE 0 END) AS san_sang,
  SUM(CASE WHEN tb.trang_thai = 'Đang mượn' THEN 1 ELSE 0 END) AS dang_muon,
  SUM(CASE WHEN tb.trang_thai = 'Báo hỏng' THEN 1 ELSE 0 END) AS bao_hong
FROM phong_xuong px
LEFT JOIN thiet_bi tb ON tb.ma_phong = px.ma_phong
GROUP BY px.ma_phong, px.vi_tri, px.ten_phong, px.ten_khoa, px.nguoi_phu_trach;
