
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/auth.php';

require_login();

try {
    $ma_gd = $_SESSION['user']['ma_gd'];

    $sql = "
        SELECT
            ma_kh,
            noi_dung,
            chi_phi_du_kien,
            muc_uu_tien,
            ngay_tao,
            han_mong_muon,
            trang_thai
        FROM ke_hoach_mua_sam
        WHERE ma_gd = :ma_gd
        ORDER BY
            FIELD(trang_thai, 'cho_thuc_hien', 'da_thuc_hien', 'da_huy'),
            muc_uu_tien ASC,
            han_mong_muon ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['ma_gd' => $ma_gd]);

    $plans = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $plans[] = [
            'id' => (int)$row['ma_kh'],
            'title' => $row['noi_dung'],
            'cost' => (float)$row['chi_phi_du_kien'],
            'priority' => (int)$row['muc_uu_tien'],
            'createdAt' => $row['ngay_tao'],
            'deadline' => $row['han_mong_muon'],
            'status' => $row['trang_thai']
        ];
    }

    echo json_encode([
        'success' => true,
        'plans' => $plans
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Không thể tải danh sách kế hoạch.'
    ], JSON_UNESCAPED_UNICODE);
}
