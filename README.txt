FINHOME - DEMO GIAO DIỆN QUẢN LÝ CHI TIÊU GIA ĐÌNH

1. Công nghệ
- HTML, CSS, JavaScript
- PHP (tệp index.php)
- MySQL (có file database/schema.sql để khởi tạo cấu trúc ban đầu)
- XAMPP, Visual Studio Code, Chrome
- Chart.js để vẽ biểu đồ (cần Internet khi tải trang)

2. Chạy demo trên XAMPP
- Giải nén thư mục chi-tieu-gia-dinh-demo vào C:\xampp\htdocs\
- Mở XAMPP Control Panel, bật Apache.
- Mở Chrome và truy cập: http://localhost/chi-tieu-gia-dinh-demo/

3. Tính năng có thể thử
- Chuyển qua lại giữa các trang ở thanh menu.
- Trang Quản lý thu chi: xem theo tháng, thêm/sửa/xóa giao dịch, lọc theo thu/chi, danh mục, loại chi (cố định/đột xuất/định kỳ), tìm kiếm, xuất CSV.
- Dữ liệu demo được lưu trong localStorage của trình duyệt (xóa dữ liệu trang web để đặt lại).
- Tạo kế hoạch mua sắm.
- Xem danh mục và hạn mức mẫu.
- Chạy màn hình phân tích kế hoạch minh họa.

4. Lưu ý quan trọng
Đây là bản demo giao diện (prototype), dữ liệu đang nằm trong trình duyệt (localStorage), chưa lưu vào MySQL và chưa có đăng nhập/phân quyền.
Thuật toán tối ưu hóa hiện chỉ minh họa sắp xếp theo mức ưu tiên, chưa phải thuật toán tối ưu hoàn chỉnh.
Không có kết nối ngân hàng, ví điện tử hoặc giao dịch tiền thật.

5. Khởi tạo database (sinh từ sơ đồ lớp)
- Mở http://localhost/phpmyadmin, chọn tab Import.
- Import lần lượt: database/schema.sql, rồi database/du_lieu_mau.sql (dữ liệu mẫu, không bắt buộc).
- Lưu ý: schema.sql xóa và tạo lại CSDL quan_ly_chi_tieu mỗi lần import.
- Lớp BoToiUu (service) không có bảng; xử lý ở PHP ở bước backend.
