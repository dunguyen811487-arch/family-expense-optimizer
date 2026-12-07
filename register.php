
<?php
require_once __DIR__ . '/config/auth.php';

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoTen = trim($_POST['ho_ten'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $loaiDangKy = $_POST['loai_dang_ky'] ?? 'tao_moi';
    $maMoi = strtoupper(trim($_POST['ma_moi'] ?? ''));
    $tenGiaDinh = trim($_POST['ten_gia_dinh'] ?? '');

    if ($hoTen === '' || $email === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ thông tin bắt buộc.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } elseif (!in_array($loaiDangKy, ['tao_moi', 'tham_gia'], true)) {
        $error = 'Hình thức đăng ký không hợp lệ.';
    } elseif ($loaiDangKy === 'tao_moi' && $tenGiaDinh === '') {
        $error = 'Vui lòng nhập tên gia đình.';
    } elseif ($loaiDangKy === 'tham_gia' && $maMoi === '') {
        $error = 'Vui lòng nhập mã mời gia đình.';
    } else {
        try {
            $check = $conn->prepare(
                "SELECT ma_nd FROM nguoi_dung WHERE email = :email LIMIT 1"
            );
            $check->execute([':email' => $email]);

            if ($check->fetch()) {
                throw new Exception('Email này đã được sử dụng.');
            }

            if ($loaiDangKy === 'tham_gia') {
                $checkFamily = $conn->prepare(
                    "SELECT ma_gd FROM gia_dinh WHERE ma_moi = :ma_moi LIMIT 1"
                );
                $checkFamily->execute([':ma_moi' => $maMoi]);

                $family = $checkFamily->fetch();

                if (!$family) {
                    throw new Exception('Mã mời gia đình không tồn tại.');
                }

                $maGd = $family['ma_gd'];
                $vaiTro = 'thanh_vien';
            }

            $conn->beginTransaction();

            if ($loaiDangKy === 'tao_moi') {
                $stmtFamily = $conn->prepare(
                    "INSERT INTO gia_dinh (ten_gd, so_du_ban_dau, ma_moi)
                     VALUES (:ten_gd, 0, NULL)"
                );
                $stmtFamily->execute([':ten_gd' => $tenGiaDinh]);

                $maGd = $conn->lastInsertId();

                $maMoiMoi = 'FH' . strtoupper(bin2hex(random_bytes(4)));

                $updateCode = $conn->prepare(
                    "UPDATE gia_dinh SET ma_moi = :ma_moi
                     WHERE ma_gd = :ma_gd"
                );
                $updateCode->execute([
                    ':ma_moi' => $maMoiMoi,
                    ':ma_gd' => $maGd
                ]);

                $vaiTro = 'chu_ho';
            }

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $sql = "INSERT INTO nguoi_dung
                    (ma_gd, ho_ten, email, sdt, mat_khau, vai_tro)
                    VALUES
                    (:ma_gd, :ho_ten, :email, :sdt, :mat_khau, :vai_tro)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':ma_gd' => $maGd,
                ':ho_ten' => $hoTen,
                ':email' => $email,
                ':sdt' => $sdt !== '' ? $sdt : null,
                ':mat_khau' => $hashedPassword,
                ':vai_tro' => $vaiTro
            ]);

            $conn->commit();

            $success = 'Đăng ký tài khoản thành công! Bạn có thể đăng nhập ngay.';

        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e instanceof PDOException
                ? 'Không thể đăng ký. Vui lòng kiểm tra lại dữ liệu.'
                : $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Đăng ký | FinHome</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #e0eaff, #f2eaff, #ffe8f2);
}

.register-box {
    width: 100%;
    max-width: 520px;
    padding: 35px;
    background: white;
    border-radius: 20px;
    box-shadow: 0 15px 45px rgba(70,70,130,.12);
}

.logo {
    width: 55px;
    height: 55px;
    display: grid;
    place-items: center;
    margin: auto;
    border-radius: 16px;
    color: white;
    font-size: 27px;
    font-weight: bold;
    background: linear-gradient(135deg,#5578f5,#a66af5);
}

h1 {
    text-align: center;
    color: #252b45;
    margin: 18px 0 8px;
}

.desc {
    text-align: center;
    color: #737b91;
    font-size: 14px;
    margin-bottom: 25px;
}

label {
    display: block;
    margin: 14px 0 7px;
    color: #333b55;
    font-weight: 600;
}

input, select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dce1ee;
    border-radius: 10px;
    outline: none;
    font-size: 15px;
}

input:focus, select:focus {
    border-color: #7186f5;
    box-shadow: 0 0 0 3px #7186f522;
}

button {
    width: 100%;
    margin-top: 23px;
    padding: 14px;
    border: none;
    border-radius: 10px;
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    background: linear-gradient(135deg,#5578f5,#a66af5);
}

.error, .success {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-size: 14px;
}

.error {
    color: #b42336;
    background: #fff0f1;
}

.success {
    color: #187344;
    background: #e9f9ef;
}

.login-link {
    text-align: center;
    margin-top: 20px;
    font-size: 14px;
}

.login-link a {
    color: #5578f5;
    text-decoration: none;
    font-weight: bold;
}

.hidden {
    display: none;
}
</style>
</head>

<body>
<div class="register-box">

    <div class="logo">F</div>

    <h1>Tạo tài khoản</h1>
    <p class="desc">
        Tham gia FinHome để quản lý chi tiêu gia đình
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="success">
            <?= htmlspecialchars($success) ?>
            <a href="login.php">Đăng nhập ngay</a>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Họ và tên *</label>
        <input name="ho_ten" required maxlength="150"
               value="<?= htmlspecialchars($_POST['ho_ten'] ?? '') ?>"
               placeholder="Nhập họ tên">

        <label>Email *</label>
        <input type="email" name="email" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               placeholder="Nhập email">

        <label>Số điện thoại</label>
        <input name="sdt" maxlength="20"
               value="<?= htmlspecialchars($_POST['sdt'] ?? '') ?>"
               placeholder="Nhập số điện thoại">

        <label>Hình thức đăng ký *</label>
        <select name="loai_dang_ky" id="loaiDangKy"
                onchange="toggleFields()">
            <option value="tao_moi">Tạo gia đình mới</option>
            <option value="tham_gia"
                <?= ($_POST['loai_dang_ky'] ?? '') === 'tham_gia' ? 'selected' : '' ?>>
                Tham gia gia đình đã có
            </option>
        </select>

        <div id="familyName">
            <label>Tên gia đình *</label>
            <input name="ten_gia_dinh" maxlength="150"
                   value="<?= htmlspecialchars($_POST['ten_gia_dinh'] ?? '') ?>"
                   placeholder="Ví dụ: Gia đình Nguyễn">
        </div>

        <div id="inviteCode" class="hidden">
            <label>Mã mời gia đình *</label>
            <input name="ma_moi" maxlength="20"
                   value="<?= htmlspecialchars($_POST['ma_moi'] ?? '') ?>"
                   placeholder="Nhập mã mời">
        </div>

        <label>Mật khẩu *</label>
        <input type="password" name="password" required
               minlength="6" placeholder="Ít nhất 6 ký tự">

        <label>Xác nhận mật khẩu *</label>
        <input type="password" name="confirm_password" required
               minlength="6" placeholder="Nhập lại mật khẩu">

        <button type="submit">Đăng ký tài khoản</button>

    </form>

    <div class="login-link">
        Đã có tài khoản?
        <a href="login.php">Đăng nhập</a>
    </div>

</div>

<script>
function toggleFields() {
    const type = document.getElementById('loaiDangKy').value;

    document.getElementById('familyName').classList.toggle(
        'hidden', type !== 'tao_moi'
    );

    document.getElementById('inviteCode').classList.toggle(
        'hidden', type !== 'tham_gia'
    );
}

toggleFields();
</script>
</body>
</html>
