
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

$name = trim($_POST['name'] ?? '');
$type = $_POST['type'] ?? '';
$limit = $_POST['limit'] ?? 0;

if ($name === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Tên danh mục không được để trống.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($type, ['income', 'expense'], true)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Loại danh mục không hợp lệ.'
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

if ($type === 'income') {
    $limit = 0;
}

try {
    $loaiDM = $type === 'income' ? 'thu' : 'chi';

    // Kiểm tra danh mục trùng tên
    $check = $conn->prepare("
        SELECT ma_dm
        FROM danh_muc
        WHERE ma_gd = :ma_gd
          AND ten_dm = :ten_dm
          AND loai_dm = :loai_dm
        LIMIT 1
    ");

    $check->execute([
        ':ma_gd' => $user['ma_gd'],
        ':ten_dm' => $name,
        ':loai_dm' => $loaiDM
    ]);

    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Danh mục này đã tồn tại.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Thêm danh mục
    $stmt = $conn->prepare("
        INSERT INTO danh_muc
            (ma_gd, ten_dm, loai_dm, han_muc)
        VALUES
            (:ma_gd, :ten_dm, :loai_dm, :han_muc)
    ");

    $stmt->execute([
        ':ma_gd' => $user['ma_gd'],
        ':ten_dm' => $name,
        ':loai_dm' => $loaiDM,
        ':han_muc' => $limit
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Thêm danh mục thành công.',
        'category' => [
            'id' => (int)$conn->lastInsertId(),
            'name' => $name,
            'type' => $type,
            'limit' => (float)$limit
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Lỗi thêm danh mục.'
    ], JSON_UNESCAPED_UNICODE);
}
