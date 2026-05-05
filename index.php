<?php
// Trang chủ - tự động chuyển hướng đến dashboard tương ứng theo vai trò
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: /garage%20oto/login.php');
    exit;
}

switch ($_SESSION['role']) {
    case 'admin':
        header('Location: /garage%20oto/admin/dashboard.php');
        break;
    case 'technician':
        header('Location: /garage%20oto/tech/repairs.php');
        break;
    case 'customer':
        header('Location: /garage%20oto/customer/my-cars.php');
        break;
    default:
        session_destroy();
        header('Location: /garage%20oto/login.php');
}
exit;
