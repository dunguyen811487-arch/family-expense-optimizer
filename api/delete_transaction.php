
<?php
require_once __DIR__ . '/../config/auth.php';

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
$id = trim($_POST['id'] ?? '');

try {
    // ID có dạng thu-1 hoặc chi-1
    if (!preg_match('/^(thu|chi)-([1-9][0-9]*)$/', $id, $matches)) {
        throw new Exception('Mã giao dịch không hợp lệ.');
    }

    $type = $matches[1];
    $ma = (int)$matches[2];

    if ($type === 'thu') {
        // Xóa giao dịch thu của người đang đăng nhập
        $sql = "
            DELETE FROM nguon_thu
            WHERE ma_thu = :ma
              AND ma_nd = :ma_nd
        ";
    } else {
        // Xóa giao dịch chi của người đang đăng nhập
        $sql = "
            DELETE FROM khoan_chi
            WHERE ma_chi = :ma
              AND ma_nd = :ma_nd
        ";
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':ma' => $ma,
        ':ma_nd' => $user['ma_nd']
    ]);

    if ($stmt->rowCount() === 0) {
        throw new Exception('Không tìm thấy giao dịch hoặc bạn không có quyền xóa.');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Xóa giao dịch thành công.',
        'id' => $id
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi cơ sở dữ liệu khi xóa giao dịch.'
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
