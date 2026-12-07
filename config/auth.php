
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

/**
 * Kiểm tra người dùng đã đăng nhập chưa.
 */
function require_login()
{
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Kiểm tra quyền chủ hộ.
 */
function require_household_owner()
{
    require_login();

    if ($_SESSION['user']['vai_tro'] !== 'chu_ho') {
        http_response_code(403);
        exit('Bạn không có quyền thực hiện chức năng này.');
    }
}

/**
 * Lấy thông tin người dùng hiện tại.
 */
function current_user()
{
    return $_SESSION['user'] ?? null;
}
