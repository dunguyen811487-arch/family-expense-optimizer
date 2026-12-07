
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức không hợp lệ.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $ma_gd = $_SESSION['user']['ma_gd'];

    // Lấy dữ liệu gửi từ JavaScript
    $noi_dung = trim($_POST['title'] ?? '');
    $chi_phi = $_POST['cost'] ?? '';
    $muc_uu_tien = (int)($_POST['priority'] ?? 2);
    $han_mong_muon = trim($_POST['deadline'] ?? '');

    // Kiểm tra dữ liệu
    if ($noi_dung === '') {
        throw new Exception('Vui lòng nhập nội dung kế hoạch.');
    }

    if (mb_strlen($noi_dung, 'UTF-8') > 200) {
        throw new Exception('Nội dung kế hoạch không được quá 200 ký tự.');
    }

    if (!is_numeric($chi_phi) || (float)$chi_phi <= 0) {
        throw new Exception('Chi phí dự kiến phải lớn hơn 0.');
    }

    if ($muc_uu_tien < 1 || $muc_uu_tien > 5) {
        throw new Exception('Mức ưu tiên phải từ 1 đến 5.');
    }

    // Kiểm tra hạn mong muốn
    if ($han_mong_muon !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $han_mong_muon);

        if (!$date || $date->format('Y-m-d') !== $han_mong_muon) {
            throw new Exception('Ngày hạn mong muốn không hợp lệ.');
        }
    } else {
        $han_mong_muon = null;
    }

    // Thêm kế hoạch vào database
    $sql = "
        INSERT INTO ke_hoach_mua_sam
        (
            ma_gd,
            noi_dung,
            chi_phi_du_kien,
            muc_uu_tien,
            ngay_tao,
            han_mong_muon,
            trang_thai
        )
        VALUES
        (
            :ma_gd,
            :noi_dung,
            :chi_phi,
            :muc_uu_tien,
            CURDATE(),
            :han_mong_muon,
            'cho_thuc_hien'
        )
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        'ma_gd' => $ma_gd,
        'noi_dung' => $noi_dung,
        'chi_phi' => $chi_phi,
        'muc_uu_tien' => $muc_uu_tien,
        'han_mong_muon' => $han_mong_muon
    ]);

    $ma_kh = (int)$conn->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Thêm kế hoạch thành công!',
        'data' => [
            'id' => $ma_kh,
            'title' => $noi_dung,
            'cost' => (float)$chi_phi,
            'priority' => $muc_uu_tien,
            'createdAt' => date('Y-m-d'),
            'deadline' => $han_mong_muon,
            'status' => 'cho_thuc_hien'
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Lỗi cơ sở dữ liệu khi thêm kế hoạch.'
    ], JSON_UNESCAPED_UNICODE);
}
