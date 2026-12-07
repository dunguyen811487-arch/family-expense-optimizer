
<?php
require_once '../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

require_login();

$user = $_SESSION['user'];

try {
    // =========================
    // 1. LẤY DANH SÁCH KHOẢN THU
    // =========================
    $sqlThu = "
        SELECT
            nt.ma_thu,
            nt.ten_nguon,
            nt.so_tien,
            nt.ngay_thu,
            nt.chu_ky,
            nt.ghi_chu,
            dm.ten_dm
        FROM nguon_thu nt
        LEFT JOIN danh_muc dm
            ON nt.ma_dm = dm.ma_dm
            AND dm.ma_gd = :ma_gd
            AND dm.loai_dm = 'thu'
        WHERE nt.ma_nd = :ma_nd
        ORDER BY nt.ngay_thu DESC
    ";

    $stmtThu = $conn->prepare($sqlThu);
    $stmtThu->execute([
        ':ma_gd' => $user['ma_gd'],
        ':ma_nd' => $user['ma_nd']
    ]);

    $thu = [];

    while ($t = $stmtThu->fetch()) {
        $thu[] = [
            'id' => 'thu-' . $t['ma_thu'],
            'type' => 'income',
            'title' => $t['ghi_chu'] ?: $t['ten_nguon'],
            'amount' => (float)$t['so_tien'],
            'date' => $t['ngay_thu'],
            'category' => $t['ten_dm'] ?: $t['ten_nguon'],
            'kind' => '',
            'cycle' => $t['chu_ky'] ?? '',
            'endDate' => '',
            'note' => ''
        ];
    }

    // =========================
    // 2. LẤY DANH SÁCH KHOẢN CHI
    // =========================
    $sqlChi = "
        SELECT
            kc.ma_chi,
            kc.so_tien,
            kc.ngay_chi,
            kc.loai_chi,
            kc.chu_ky,
            kc.ngay_ket_thuc,
            kc.ghi_chu,
            dm.ten_dm
        FROM khoan_chi kc
        LEFT JOIN danh_muc dm
            ON kc.ma_dm = dm.ma_dm
        WHERE kc.ma_nd = :ma_nd
        ORDER BY kc.ngay_chi DESC
    ";

    $stmtChi = $conn->prepare($sqlChi);
    $stmtChi->execute([
        ':ma_nd' => $user['ma_nd']
    ]);

    $chi = [];

    while ($c = $stmtChi->fetch()) {
        $chi[] = [
            'id' => 'chi-' . $c['ma_chi'],
            'type' => 'expense',
            'title' => $c['ghi_chu'] ?: $c['ten_dm'],
            'amount' => (float)$c['so_tien'],
            'date' => $c['ngay_chi'],
            'category' => $c['ten_dm'] ?? '',
            'kind' => $c['loai_chi'],
            'cycle' => $c['chu_ky'] ?? '',
            'endDate' => $c['ngay_ket_thuc'] ?? '',
            'note' => ''
        ];
    }

    // =========================
    // 3. GỘP VÀ SẮP XẾP GIAO DỊCH
    // =========================
    $transactions = array_merge($thu, $chi);

    usort($transactions, function ($a, $b) {
        return strcmp($b['date'], $a['date']);
    });

    echo json_encode(
        $transactions,
        JSON_UNESCAPED_UNICODE
    );

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Lỗi lấy dữ liệu giao dịch: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
