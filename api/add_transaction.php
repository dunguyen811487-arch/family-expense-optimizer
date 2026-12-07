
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

$type = $_POST['type'] ?? '';
$title = trim($_POST['title'] ?? '');
$amount = $_POST['amount'] ?? '';
$date = $_POST['date'] ?? '';
$category = trim($_POST['category'] ?? '');
$kind = $_POST['kind'] ?? '';
$cycle = trim($_POST['cycle'] ?? '');
$endDate = $_POST['endDate'] ?? '';

if (!in_array($type, ['income', 'expense'], true)) {
    exit(json_encode(['success' => false, 'message' => 'Loại giao dịch không hợp lệ.'], JSON_UNESCAPED_UNICODE));
}

if ($title === '' || $category === '' || !is_numeric($amount) || (float)$amount <= 0 || $date === '') {
    exit(json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin hợp lệ.'], JSON_UNESCAPED_UNICODE));
}

$dateObj = DateTime::createFromFormat('Y-m-d', $date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
    exit(json_encode(['success' => false, 'message' => 'Ngày giao dịch không hợp lệ.'], JSON_UNESCAPED_UNICODE));
}

try {
    // 1. Tìm danh mục theo tên, gia đình và loại giao dịch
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
            'message' => 'Danh mục không tồn tại hoặc không thuộc gia đình của bạn.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $maDM = $danhMuc['ma_dm'];

    // 2. Thêm khoản thu
    if ($type === 'income') {
        $sql = "
            INSERT INTO nguon_thu
                (ma_nd, ma_dm, ten_nguon, so_tien, ngay_thu, chu_ky, ghi_chu)
            VALUES
                (:ma_nd, :ma_dm, :ten_nguon, :so_tien, :ngay_thu, NULL, :ghi_chu)
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ma_nd' => $user['ma_nd'],
            ':ma_dm' => $maDM,
            ':ten_nguon' => $category,
            ':so_tien' => $amount,
            ':ngay_thu' => $date,
            ':ghi_chu' => $title
        ]);

        $id = 'thu-' . $conn->lastInsertId();
    }

    // 3. Thêm khoản chi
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
            INSERT INTO khoan_chi
                (ma_nd, ma_dm, so_tien, ngay_chi, loai_chi, chu_ky, ngay_ket_thuc, ghi_chu)
            VALUES
                (:ma_nd, :ma_dm, :so_tien, :ngay_chi, :loai_chi, :chu_ky, :ngay_ket_thuc, :ghi_chu)
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ma_nd' => $user['ma_nd'],
            ':ma_dm' => $maDM,
            ':so_tien' => $amount,
            ':ngay_chi' => $date,
            ':loai_chi' => $kind,
            ':chu_ky' => $chuKy,
            ':ngay_ket_thuc' => $ngayKetThuc,
            ':ghi_chu' => $title
        ]);

        $id = 'chi-' . $conn->lastInsertId();
    }

    echo json_encode([
        'success' => true,
        'message' => 'Thêm giao dịch thành công.',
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
        'message' => 'Lỗi thêm giao dịch: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
