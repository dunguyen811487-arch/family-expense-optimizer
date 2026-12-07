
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

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Mã danh mục không hợp lệ.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // 1. Kiểm tra danh mục thuộc gia đình hiện tại
    $check = $conn->prepare("
        SELECT ma_dm, ten_dm
        FROM danh_muc
        WHERE ma_dm = :ma_dm
          AND ma_gd = :ma_gd
        LIMIT 1
    ");

    $check->execute([
        ':ma_dm' => $id,
        ':ma_gd' => $user['ma_gd']
    ]);

    $category = $check->fetch();

    if (!$category) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy danh mục.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. Kiểm tra danh mục có khoản thu đang sử dụng không
    $checkIncome = $conn->prepare("
        SELECT COUNT(*)
        FROM nguon_thu
        WHERE ma_dm = :ma_dm
    ");

    $checkIncome->execute([':ma_dm' => $id]);

    // 3. Kiểm tra danh mục có khoản chi đang sử dụng không
    $checkExpense = $conn->prepare("
        SELECT COUNT(*)
        FROM khoan_chi
        WHERE ma_dm = :ma_dm
    ");

    $checkExpense->execute([':ma_dm' => $id]);

    $usedIncome = (int)$checkIncome->fetchColumn();
    $usedExpense = (int)$checkExpense->fetchColumn();

    if ($usedIncome > 0 || $usedExpense > 0) {
        http_response_code(409);

        echo json_encode([
            'success' => false,
            'message' => 'Không thể xóa danh mục vì đang được sử dụng trong giao dịch.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 4. Xóa danh mục
    $stmt = $conn->prepare("
        DELETE FROM danh_muc
        WHERE ma_dm = :ma_dm
          AND ma_gd = :ma_gd
    ");

    $stmt->execute([
        ':ma_dm' => $id,
        ':ma_gd' => $user['ma_gd']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Xóa danh mục thành công.'
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Lỗi xóa danh mục.'
    ], JSON_UNESCAPED_UNICODE);
}
