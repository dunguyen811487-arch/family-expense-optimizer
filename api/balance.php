
<?php
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_login();

$user = $_SESSION['user'];

try {
    // Lấy tháng hiện tại
    $thangHienTai = date('Y-m-01');

    // Lấy số dư ban đầu của gia đình
    $sql = "
        SELECT so_du_ban_dau
        FROM gia_dinh
        WHERE ma_gd = :ma_gd
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':ma_gd' => $user['ma_gd']
    ]);

    $family = $stmt->fetch();

    if (!$family) {
        throw new Exception('Không tìm thấy thông tin gia đình.');
    }

    // Tổng thu từ trước tháng hiện tại
    $sqlThu = "
        SELECT COALESCE(SUM(nt.so_tien), 0)
        FROM nguon_thu nt
        INNER JOIN nguoi_dung nd
            ON nt.ma_nd = nd.ma_nd
        WHERE nd.ma_gd = :ma_gd
          AND nt.ngay_thu < :thang_hien_tai
    ";

    $stmtThu = $conn->prepare($sqlThu);
    $stmtThu->execute([
        ':ma_gd' => $user['ma_gd'],
        ':thang_hien_tai' => $thangHienTai
    ]);

    $tongThu = (float)$stmtThu->fetchColumn();

    // Tổng chi từ trước tháng hiện tại
    $sqlChi = "
        SELECT COALESCE(SUM(kc.so_tien), 0)
        FROM khoan_chi kc
        INNER JOIN nguoi_dung nd
            ON kc.ma_nd = nd.ma_nd
        WHERE nd.ma_gd = :ma_gd
          AND kc.ngay_chi < :thang_hien_tai
    ";

    $stmtChi = $conn->prepare($sqlChi);
    $stmtChi->execute([
        ':ma_gd' => $user['ma_gd'],
        ':thang_hien_tai' => $thangHienTai
    ]);

    $tongChi = (float)$stmtChi->fetchColumn();

    // Tính số dư lũy kế đến hết tháng trước
    $soDuBanDau = (float)$family['so_du_ban_dau'];
    $soDu = $soDuBanDau + $tongThu - $tongChi;

    echo json_encode([
        'success' => true,
        'so_du_ban_dau' => $soDuBanDau,
        'tong_thu' => $tongThu,
        'tong_chi' => $tongChi,
        'so_du' => $soDu
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
