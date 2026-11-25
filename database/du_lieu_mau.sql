-- Dữ liệu mẫu khớp với bản demo giao diện. Import SAU schema.sql.
-- mat_khau là chuỗi giữ chỗ, chưa dùng để đăng nhập (sẽ băm bằng password_hash khi làm chức năng đăng nhập).
USE quan_ly_chi_tieu;

INSERT INTO gia_dinh (ma_gd, ten_gd, so_du_ban_dau) VALUES (1, 'Gia đình Nguyễn', 2500000);

INSERT INTO nguoi_dung (ma_nd, ma_gd, ho_ten, gioi_tinh, email, sdt, mat_khau, vai_tro) VALUES
 (1, 1, 'Nguyễn Văn An', 'Nam', 'an@example.com',  '0900000001', 'CHUA_DAT_MAT_KHAU', 'chu_ho'),
 (2, 1, 'Hân Nguyễn',    'Nữ',  'han@example.com', '0900000002', 'CHUA_DAT_MAT_KHAU', 'thanh_vien');

INSERT INTO danh_muc (ma_dm, ma_gd, ten_dm, mo_ta) VALUES
 (1,1,'Ăn uống',NULL),(2,1,'Sinh hoạt',NULL),(3,1,'Di chuyển',NULL),(4,1,'Y tế',NULL),(5,1,'Giáo dục',NULL),(6,1,'Khác',NULL);

INSERT INTO han_muc (ma_hm, ma_dm, so_tien, thang) VALUES
 (1,1,5000000,'2026-11-01'),(2,2,3000000,'2026-11-01'),(3,3,1500000,'2026-11-01'),
 (4,4,1000000,'2026-11-01'),(5,5,2000000,'2026-11-01'),(6,6,1500000,'2026-11-01');

INSERT INTO nguon_thu (ma_nd, ten_nguon, so_tien, ngay_thu, chu_ky, ghi_chu) VALUES
 (1,'Lương tháng 11',18000000,'2026-11-05','Hàng tháng',NULL),
 (1,'Bán đồ cũ',1200000,'2026-11-08',NULL,NULL);

INSERT INTO khoan_chi (ma_nd, ma_dm, so_tien, ngay_chi, loai_chi, chu_ky, ghi_chu) VALUES
 (2,1,3200000,'2026-11-12','dot_xuat',NULL,'Mua thực phẩm'),
 (2,2,1800000,'2026-11-10','dinh_ky','Hàng tháng','Tiền điện nước'),
 (2,3, 650000,'2026-11-09','dot_xuat',NULL,'Xăng xe'),
 (2,6, 950000,'2026-11-07','dot_xuat',NULL,'Ăn uống cuối tuần'),
 (1,5,2000000,'2026-11-03','co_dinh',NULL,'Học phí cho bé');

INSERT INTO ke_hoach_mua_sam (ma_kh, ma_gd, noi_dung, chi_phi_du_kien, muc_uu_tien, ngay_tao, han_mong_muon, trang_thai) VALUES
 (1,1,'Mua máy giặt mới',8500000,1,'2026-11-01','2026-12-20','cho_thuc_hien'),
 (2,1,'Thay bàn học cho bé',3200000,1,'2026-11-01','2027-01-15','cho_thuc_hien'),
 (3,1,'Bảo dưỡng xe máy',1800000,2,'2026-11-01','2026-12-05','cho_thuc_hien'),
 (4,1,'Mua máy lọc không khí',5000000,3,'2026-11-01','2027-02-10','cho_thuc_hien');

INSERT INTO so_du (ma_gd, thang, so_du_luy_ke, can_tinh_lai) VALUES
 (1,'2026-11-01',12500000,TRUE),(1,'2026-12-01',17000000,TRUE);

INSERT INTO de_xuat (ma_kh, thang_de_xuat, thu_tu, ket_qua) VALUES
 (1,'2026-12-01',1,'Đủ số dư vào tháng đề xuất'),(3,'2026-12-01',2,'Đủ số dư vào tháng đề xuất');

INSERT INTO canh_bao (ma_gd, ma_hm, loai, noi_dung, ngay_tao, da_doc) VALUES
 (1,1,'vuot_han_muc','Danh mục Ăn uống đã dùng 64% hạn mức tháng 11','2026-11-12',FALSE);
