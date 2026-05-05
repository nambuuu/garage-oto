<?php
// Bảo vệ xác thực - kiểm tra phiên đăng nhập và quyền truy cập theo vai trò
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Yêu cầu người dùng phải đăng nhập và có đúng vai trò.
 * Nếu không đăng nhập → chuyển về trang login.
 * Nếu sai vai trò → chuyển về dashboard phù hợp.
 */
function require_role(string ...$roles): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: /garage%20oto/login.php');
        exit;
    }

    $current_role = $_SESSION['role'] ?? '';

    if (!in_array($current_role, $roles, true)) {
        // Chuyển hướng về đúng trang của vai trò đang đăng nhập
        switch ($current_role) {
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
                header('Location: /garage%20oto/login.php');
        }
        exit;
    }
}

/**
 * Lấy tên đầy đủ của người dùng đang đăng nhập từ session.
 */
function current_user_name(): string {
    return htmlspecialchars($_SESSION['full_name'] ?? 'Người dùng', ENT_QUOTES, 'UTF-8');
}

/**
 * Lấy vai trò của người dùng đang đăng nhập.
 */
function current_role(): string {
    return $_SESSION['role'] ?? '';
}

/**
 * Lấy customer_id của người dùng nếu là khách hàng.
 */
function current_customer_id(): ?int {
    return isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
}
