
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
$name = trim($_POST['name'] ?? '');
$limit = $_POST['limit'] ?? 0;

if (!$id || $name === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Thông tin danh mục không hợp lệ.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_numeric($limit) || (float)$limit < 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Hạn mức không hợp lệ.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Kiểm tra danh mục thuộc gia đình hiện tại
    $check = $conn->prepare("
        SELECT ma_dm, loai_dm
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

    // Danh mục thu không sử dụng hạn mức
    if ($category['loai_dm'] === 'thu') {
        $limit = 0;
    }

    // Kiểm tra trùng tên với danh mục khác cùng loại
    $duplicate = $conn->prepare("
        SELECT ma_dm
        FROM danh_muc
        WHERE ma_gd = :ma_gd
          AND ten_dm = :ten_dm
          AND loai_dm = :loai_dm
          AND ma_dm != :ma_dm
        LIMIT 1
    ");

    $duplicate->execute([
        ':ma_gd' => $user['ma_gd'],
        ':ten_dm' => $name,
        ':loai_dm' => $category['loai_dm'],
        ':ma_dm' => $id
    ]);

    if ($duplicate->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Tên danh mục đã tồn tại.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Cập nhật danh mục
    $stmt = $conn->prepare("
        UPDATE danh_muc
        SET ten_dm = :ten_dm,
            han_muc = :han_muc
        WHERE ma_dm = :ma_dm
          AND ma_gd = :ma_gd
    ");

    $stmt->execute([
        ':ten_dm' => $name,
        ':han_muc' => $limit,
        ':ma_dm' => $id,
        ':ma_gd' => $user['ma_gd']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Cập nhật danh mục thành công.',
        'category' => [
            'id' => (int)$id,
            'name' => $name,
            'type' => $category['loai_dm'] === 'thu' ? 'income' : 'expense',
            'limit' => (float)$limit
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Lỗi cập nhật danh mục.'
    ], JSON_UNESCAPED_UNICODE);
}
