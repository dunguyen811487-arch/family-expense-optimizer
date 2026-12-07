<?php
require_once __DIR__ . '/../config/auth.php';

require_login();

header('Content-Type: application/json; charset=utf-8');

try {
    $ma_gd = $_SESSION['user']['ma_gd'];

    $sql = "SELECT ma_nd, ho_ten, email, vai_tro
            FROM nguoi_dung
            WHERE ma_gd = :ma_gd
            ORDER BY
                CASE WHEN vai_tro = 'chu_ho' THEN 0 ELSE 1 END,
                ho_ten ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['ma_gd' => $ma_gd]);

    echo json_encode([
        'success' => true,
        'members' => $stmt->fetchAll()
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Không thể tải danh sách thành viên.'
    ], JSON_UNESCAPED_UNICODE);
}