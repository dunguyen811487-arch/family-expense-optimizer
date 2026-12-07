
<?php
require_once '../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

require_login();

$user = $_SESSION['user'];

try {
    $sql = "
        SELECT
            ma_dm,
            ten_dm,
            loai_dm,
            han_muc
        FROM danh_muc
        WHERE ma_gd = :ma_gd
        ORDER BY loai_dm ASC, ma_dm ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':ma_gd' => $user['ma_gd']
    ]);

    $categories = [];

    while ($row = $stmt->fetch()) {
        $categories[] = [
            'id' => (int)$row['ma_dm'],
            'name' => $row['ten_dm'],
            'type' => $row['loai_dm'] === 'thu' ? 'income' : 'expense',
            'limit' => (float)$row['han_muc']
        ];
    }

    echo json_encode([
        'success' => true,
        'categories' => $categories
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Không thể lấy danh sách danh mục.'
    ], JSON_UNESCAPED_UNICODE);
}
