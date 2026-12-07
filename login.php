
<?php
require_once __DIR__ . '/config/auth.php';

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Vui lòng nhập email và mật khẩu.';
    } else {
        $sql = "SELECT ma_nd, ma_gd, ho_ten, email,
                       mat_khau, vai_tro
                FROM nguoi_dung
                WHERE email = :email
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->execute([':email' => $email]);

        $user = $stmt->fetch();

        if ($user && password_verify(
            $password,
            $user['mat_khau']
        )) {
            session_regenerate_id(true);

            $_SESSION['user'] = [
                'ma_nd' => $user['ma_nd'],
                'ma_gd' => $user['ma_gd'],
                'ho_ten' => $user['ho_ten'],
                'email' => $user['email'],
                'vai_tro' => $user['vai_tro']
            ];

            header('Location: index.php');
            exit;
        } else {
            $error = 'Email hoặc mật khẩu không chính xác.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Đăng nhập | FinHome</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: linear-gradient(
                135deg,
                #e0eaff,
                #f2eaff,
                #ffe8f2
            );
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            padding: 36px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 45px rgba(70, 70, 130, .12);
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
            background: linear-gradient(135deg, #5578f5, #a66af5);
        }

        h1 {
            margin: 20px 0 8px;
            text-align: center;
            color: #252b45;
        }

        .desc {
            margin-bottom: 28px;
            text-align: center;
            color: #737b91;
            font-size: 14px;
        }

        label {
            display: block;
            margin: 16px 0 8px;
            color: #333b55;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce1ee;
            border-radius: 10px;
            outline: none;
            font-size: 15px;
        }

        input:focus {
            border-color: #7186f5;
            box-shadow: 0 0 0 3px #7186f522;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 14px;
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            background: linear-gradient(135deg, #5578f5, #a66af5);
            transition: .25s;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px #7c72e955;
        }

        .error {
            padding: 12px;
            border-radius: 8px;
            color: #b42336;
            background: #fff0f1;
            font-size: 14px;
        }

        .demo {
            margin-top: 22px;
            padding: 12px;
            border-radius: 10px;
            background: #f5f6ff;
            color: #626b86;
            font-size: 13px;
            line-height: 1.8;
        }
    </style>
</head>

<body>
<div class="login-box">

    <div class="logo">F</div>

    <h1>Chào mừng trở lại!</h1>

    <p class="desc">
        Đăng nhập vào hệ thống quản lý chi tiêu gia đình
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            required
            placeholder="Nhập email của bạn"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
        >

        <label for="password">Mật khẩu</label>
        <input
            type="password"
            id="password"
            name="password"
            required
            placeholder="Nhập mật khẩu"
        >

        <button type="submit">Đăng nhập</button>

    </form>

    <p style="text-align:center; margin-top:20px;">
    Chưa có tài khoản?
    <a href="register.php"
       style="color:#5578f5; font-weight:bold; text-decoration:none;">
        Đăng ký ngay
    </a>
    </p>

    <div class="demo">
        <b>Tài khoản thử nghiệm:</b><br>
        Chủ hộ: an@example.com<br>
        Thành viên: han@example.com<br>
        Mật khẩu: 123456
    </div>

</div>
</body>
</html>
