
<?php
require_once __DIR__ . '/config/database.php';

// Mật khẩu thử nghiệm cho cả hai tài khoản mẫu
$hashedPassword = password_hash('123456', PASSWORD_DEFAULT);

$sql = "UPDATE nguoi_dung
        SET mat_khau = :mat_khau
        WHERE mat_khau = 'CHUA_DAT_MAT_KHAU'";

$stmt = $conn->prepare($sql);
$stmt->execute([
    ':mat_khau' => $hashedPassword
]);

echo "Đã thiết lập mật khẩu cho "
    . $stmt->rowCount()
    . " tài khoản mẫu.";
