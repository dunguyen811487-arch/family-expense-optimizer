
<?php
require_once '../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức không được hỗ trợ.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$user = $_SESSION['user'];

$id = $_POST['id'] ?? '';
$type = $_POST['type'] ?? '';
$title = trim($_POST['title'] ?? '');
$amount = $_POST['amount'] ?? '';
$date = $_POST['date'] ?? '';
$category = trim($_POST['category'] ?? '');
$kind = $_POST['kind'] ?? '';
$cycle = trim($_POST['cycle'] ?? '');
$endDate = $_POST['endDate'] ?? '';

if (!preg_match('/^(thu|chi)-[0-9]+$/', $id)) {
    exit(json_encode(['success' => false, 'message' => 'Mã giao dịch không hợp lệ.'], JSON_UNESCAPED_UNICODE));
}

$prefix = explode('-', $id)[0];
$maGiaoDich = (int)explode('-', $id)[1];

if (($type === 'income' && $prefix !== 'thu') ||
    ($type === 'expense' && $prefix !== 'chi')) {
    exit(json_encode(['success' => false, 'message' => 'Loại giao dịch không khớp.'], JSON_UNESCAPED_UNICODE));
}

if (!in_array($type, ['income', 'expense'], true) ||
    $title === '' ||
    $category === '' ||
    !is_numeric($amount) ||
    (float)$amount <= 0 ||
    $date === '') {
    exit(json_encode(['success' => false, 'message' => 'Thông tin giao dịch không hợp lệ.'], JSON_UNESCAPED_UNICODE));
}

$dateObj = DateTime::createFromFormat('Y-m-d', $date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
    exit(json_encode(['success' => false, 'message' => 'Ngày giao dịch không hợp lệ.'], JSON_UNESCAPED_UNICODE));
}

try {
    // 1. Kiểm tra danh mục
    $loaiDanhMuc = $type === 'income' ? 'thu' : 'chi';

    $stmtDM = $conn->prepare("
        SELECT ma_dm
        FROM danh_muc
        WHERE ma_gd = :ma_gd
          AND ten_dm = :ten_dm
          AND loai_dm = :loai_dm
        LIMIT 1
    ");

    $stmtDM->execute([
        ':ma_gd' => $user['ma_gd'],
        ':ten_dm' => $category,
        ':loai_dm' => $loaiDanhMuc
    ]);

    $danhMuc = $stmtDM->fetch();

    if (!$danhMuc) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Danh mục không hợp lệ.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $maDM = $danhMuc['ma_dm'];

    // 2. Cập nhật khoản thu
    if ($type === 'income') {
        $sql = "
            UPDATE nguon_thu
            SET
                ma_dm = :ma_dm,
                ten_nguon = :ten_nguon,
                so_tien = :so_tien,
                ngay_thu = :ngay_thu,
                ghi_chu = :ghi_chu
            WHERE ma_thu = :ma_thu
              AND ma_nd = :ma_nd
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ma_dm' => $maDM,
            ':ten_nguon' => $category,
            ':so_tien' => $amount,
            ':ngay_thu' => $date,
            ':ghi_chu' => $title,
            ':ma_thu' => $maGiaoDich,
            ':ma_nd' => $user['ma_nd']
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $conn->prepare("
                SELECT ma_thu FROM nguon_thu
                WHERE ma_thu = :ma_thu AND ma_nd = :ma_nd
            ");
            $check->execute([
                ':ma_thu' => $maGiaoDich,
                ':ma_nd' => $user['ma_nd']
            ]);

            if (!$check->fetch()) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy giao dịch hoặc bạn không có quyền sửa.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    // 3. Cập nhật khoản chi
    else {
        if (!in_array($kind, ['co_dinh', 'dot_xuat', 'dinh_ky'], true)) {
            exit(json_encode(['success' => false, 'message' => 'Loại chi không hợp lệ.'], JSON_UNESCAPED_UNICODE));
        }

        if ($kind === 'dinh_ky' && $cycle === '') {
            exit(json_encode(['success' => false, 'message' => 'Vui lòng chọn chu kỳ chi.'], JSON_UNESCAPED_UNICODE));
        }

        $chuKy = $kind === 'dinh_ky' ? $cycle : null;
        $ngayKetThuc = $kind === 'dinh_ky' && $endDate !== '' ? $endDate : null;

        $sql = "
            UPDATE khoan_chi
            SET
                ma_dm = :ma_dm,
                so_tien = :so_tien,
                ngay_chi = :ngay_chi,
                loai_chi = :loai_chi,
                chu_ky = :chu_ky,
                ngay_ket_thuc = :ngay_ket_thuc,
                ghi_chu = :ghi_chu
            WHERE ma_chi = :ma_chi
              AND ma_nd = :ma_nd
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ma_dm' => $maDM,
            ':so_tien' => $amount,
            ':ngay_chi' => $date,
            ':loai_chi' => $kind,
            ':chu_ky' => $chuKy,
            ':ngay_ket_thuc' => $ngayKetThuc,
            ':ghi_chu' => $title,
            ':ma_chi' => $maGiaoDich,
            ':ma_nd' => $user['ma_nd']
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $conn->prepare("
                SELECT ma_chi FROM khoan_chi
                WHERE ma_chi = :ma_chi AND ma_nd = :ma_nd
            ");
            $check->execute([
                ':ma_chi' => $maGiaoDich,
                ':ma_nd' => $user['ma_nd']
            ]);

            if (!$check->fetch()) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy giao dịch hoặc bạn không có quyền sửa.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Cập nhật giao dịch thành công.',
        'transaction' => [
            'id' => $id,
            'type' => $type,
            'title' => $title,
            'amount' => (float)$amount,
            'date' => $date,
            'category' => $category,
            'kind' => $type === 'expense' ? $kind : '',
            'cycle' => $type === 'expense' ? $cycle : '',
            'endDate' => $type === 'expense' ? $endDate : '',
            'note' => ''
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Lỗi cập nhật giao dịch: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
