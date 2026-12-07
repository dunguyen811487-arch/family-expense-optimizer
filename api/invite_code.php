
<?php
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

// Kiểm tra đăng nhập
if (!isset($_SESSION['user'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Bạn chưa đăng nhập!'
    ]);
    exit;
}

// Chỉ chủ hộ mới được xem mã mời
if ($_SESSION['user']['vai_tro'] !== 'chu_ho') {
    echo json_encode([
        'success' => false,
        'message' => 'Bạn không có quyền xem mã mời!'
    ]);
    exit;
}

try {
    $ma_gd = $_SESSION['user']['ma_gd'];

    // Lấy mã mời của gia đình đang đăng nhập
    $sql = "SELECT ma_moi FROM gia_dinh WHERE ma_gd = :ma_gd";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['ma_gd' => $ma_gd]);

    $family = $stmt->fetch();

    if (!$family || empty($family['ma_moi'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Gia đình chưa có mã mời!'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'ma_moi' => $family['ma_moi']
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi truy vấn cơ sở dữ liệu: ' . $e->getMessage()
    ]);
}
