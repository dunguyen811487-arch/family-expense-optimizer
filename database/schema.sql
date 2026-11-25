-- =====================================================================
-- CSDL "Hệ thống tối ưu hóa quản lý chi tiêu gia đình"
-- Sinh từ sơ đồ lớp: HoatDong_LuocDoLop_ToiUuHoaChiTieu_capnhat_2.drawio
-- Quy ước: lớp -> bảng (snake_case), thuộc tính -> cột, quan hệ 1–0..* -> khóa ngoại ở phía "nhiều".
-- Lớp «service» BoToiUu chỉ chứa phương thức nên không có bảng (xử lý ở PHP).
-- =====================================================================
DROP DATABASE IF EXISTS quan_ly_chi_tieu;
CREATE DATABASE quan_ly_chi_tieu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quan_ly_chi_tieu;

-- Lớp GiaDinh
CREATE TABLE gia_dinh (
  ma_gd          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten_gd         VARCHAR(150) NOT NULL,
  so_du_ban_dau  DECIMAL(15,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Lớp NguoiDung   (GiaDinh 1 — gồm — 0..* NguoiDung)
CREATE TABLE nguoi_dung (
  ma_nd         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_gd         INT UNSIGNED NOT NULL,
  ho_ten        VARCHAR(150) NOT NULL,
  gioi_tinh     VARCHAR(10),
  email         VARCHAR(150) NOT NULL UNIQUE,
  sdt           VARCHAR(20),
  mat_khau      VARCHAR(255) NOT NULL,              -- lưu chuỗi băm (password_hash), không lưu mật khẩu thô
  anh_dai_dien  VARCHAR(255),
  vai_tro       ENUM('chu_ho','thanh_vien') NOT NULL DEFAULT 'thanh_vien',
  CONSTRAINT fk_nd_gd FOREIGN KEY (ma_gd) REFERENCES gia_dinh(ma_gd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lớp DanhMuc   (GiaDinh 1 — có — 0..* DanhMuc)
CREATE TABLE danh_muc (
  ma_dm   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_gd   INT UNSIGNED NOT NULL,
  ten_dm  VARCHAR(100) NOT NULL,
  mo_ta   VARCHAR(255),
  UNIQUE KEY uq_dm_gd_ten (ma_gd, ten_dm),
  CONSTRAINT fk_dm_gd FOREIGN KEY (ma_gd) REFERENCES gia_dinh(ma_gd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lớp HanMuc   (DanhMuc 1 — giới hạn — 0..* HanMuc); thang = ngày đầu tháng áp dụng
CREATE TABLE han_muc (
  ma_hm    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_dm    INT UNSIGNED NOT NULL,
  so_tien  DECIMAL(15,2) NOT NULL CHECK (so_tien > 0),
  thang    DATE NOT NULL,
  UNIQUE KEY uq_hm_dm_thang (ma_dm, thang),
  CONSTRAINT fk_hm_dm FOREIGN KEY (ma_dm) REFERENCES danh_muc(ma_dm) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lớp KeHoachMuaSam   (GiaDinh 1 — có — 0..* KeHoachMuaSam)
-- muc_uu_tien: 1 = cao, 2 = trung bình, 3 = thấp
CREATE TABLE ke_hoach_mua_sam (
  ma_kh            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_gd            INT UNSIGNED NOT NULL,
  noi_dung         VARCHAR(200) NOT NULL,
  chi_phi_du_kien  DECIMAL(15,2) NOT NULL CHECK (chi_phi_du_kien > 0),
  muc_uu_tien      TINYINT UNSIGNED NOT NULL DEFAULT 2,
  ngay_tao         DATE NOT NULL,
  han_mong_muon    DATE,
  trang_thai       ENUM('cho_thuc_hien','da_thuc_hien','da_huy') NOT NULL DEFAULT 'cho_thuc_hien',
  CONSTRAINT fk_kh_gd FOREIGN KEY (ma_gd) REFERENCES gia_dinh(ma_gd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lớp SoDu (số dư dự kiến)   (GiaDinh 1 — có — 0..* SoDu)
CREATE TABLE so_du (
  ma_sd         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_gd         INT UNSIGNED NOT NULL,
  thang         DATE NOT NULL,
  so_du_luy_ke  DECIMAL(15,2) NOT NULL DEFAULT 0,
  can_tinh_lai  BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE KEY uq_sd_gd_thang (ma_gd, thang),
  CONSTRAINT fk_sd_gd FOREIGN KEY (ma_gd) REFERENCES gia_dinh(ma_gd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lớp NguonThu   (NguoiDung 1 — ghi — 0..* NguonThu)
CREATE TABLE nguon_thu (
  ma_thu     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_nd      INT UNSIGNED NOT NULL,
  ten_nguon  VARCHAR(150) NOT NULL,
  so_tien    DECIMAL(15,2) NOT NULL CHECK (so_tien > 0),
  ngay_thu   DATE NOT NULL,
  chu_ky     VARCHAR(30),
  ghi_chu    TEXT,
  KEY idx_thu_ngay (ngay_thu),
  CONSTRAINT fk_thu_nd FOREIGN KEY (ma_nd) REFERENCES nguoi_dung(ma_nd) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lớp KhoanChi
--   NguoiDung 1 — ghi — 0..* KhoanChi ; DanhMuc 1 — phân loại — 0..* KhoanChi
--   KhoanChi 0..1 — có khoản chi — 0..1 KeHoachMuaSam: ma_kh cho phép NULL và UNIQUE (mỗi kế hoạch tối đa 1 khoản chi)
CREATE TABLE khoan_chi (
  ma_chi         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_nd          INT UNSIGNED NOT NULL,
  ma_dm          INT UNSIGNED NOT NULL,
  ma_kh          INT UNSIGNED NULL UNIQUE,
  so_tien        DECIMAL(15,2) NOT NULL CHECK (so_tien > 0),
  ngay_chi       DATE NOT NULL,
  loai_chi       ENUM('co_dinh','dot_xuat','dinh_ky') NOT NULL,
  chu_ky         VARCHAR(30),
  ngay_ket_thuc  DATE,
  ghi_chu        TEXT,
  KEY idx_chi_ngay (ngay_chi),
  CONSTRAINT ck_chi_ngay CHECK (ngay_ket_thuc IS NULL OR ngay_ket_thuc >= ngay_chi),
  CONSTRAINT fk_chi_nd FOREIGN KEY (ma_nd) REFERENCES nguoi_dung(ma_nd) ON DELETE CASCADE,
  CONSTRAINT fk_chi_dm FOREIGN KEY (ma_dm) REFERENCES danh_muc(ma_dm)   ON DELETE RESTRICT,
  CONSTRAINT fk_chi_kh FOREIGN KEY (ma_kh) REFERENCES ke_hoach_mua_sam(ma_kh) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Lớp DeXuat   (KeHoachMuaSam 1 — có — 0..* DeXuat); do BoToiUu tạo ra
CREATE TABLE de_xuat (
  ma_dx          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_kh          INT UNSIGNED NOT NULL,
  thang_de_xuat  DATE NOT NULL,
  thu_tu         INT NOT NULL,
  ket_qua        VARCHAR(255),
  CONSTRAINT fk_dx_kh FOREIGN KEY (ma_kh) REFERENCES ke_hoach_mua_sam(ma_kh) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Lớp CanhBao
--   GiaDinh 1 — nhận — 0..* CanhBao ; HanMuc 1 — phát sinh cảnh báo — 0..* CanhBao
--   ma_hm cho phép NULL (cảnh báo không xuất phát từ hạn mức)
CREATE TABLE canh_bao (
  ma_cb     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_gd     INT UNSIGNED NOT NULL,
  ma_hm     INT UNSIGNED NULL,
  loai      VARCHAR(50) NOT NULL,
  noi_dung  VARCHAR(255) NOT NULL,
  ngay_tao  DATE NOT NULL,
  da_doc    BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_cb_gd FOREIGN KEY (ma_gd) REFERENCES gia_dinh(ma_gd) ON DELETE CASCADE,
  CONSTRAINT fk_cb_hm FOREIGN KEY (ma_hm) REFERENCES han_muc(ma_hm)  ON DELETE SET NULL
) ENGINE=InnoDB;
