<?php
// Trang đăng nhập - xác thực tài khoản và tạo phiên làm việc
session_start();
require_once __DIR__ . '/config/db.php';

$error = '';

// Nếu đã đăng nhập rồi thì chuyển hướng luôn
if (!empty($_SESSION['user_id'])) {
    header('Location: /garage%20oto/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare("SELECT id, full_name, password, role, is_active, customer_id FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && $user['is_active'] && $password === $user['password']) {
            // Tạo session sau khi xác thực thành công
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['full_name']   = $user['full_name'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['customer_id'] = $user['customer_id'];

            // Chuyển hướng theo vai trò
            switch ($user['role']) {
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
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản bị khóa.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Hệ thống Quản lý Gara Ô tô</title>
    <link rel="stylesheet" href="/garage%20oto/assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <span class="logo-icon">&#9881;</span>
                </div>
                <h1>Gara Ô tô</h1>
                <p>Hệ thống Quản lý Chuyên nghiệp</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="login-form">
                <div class="form-group">
                    <label for="username">Tên đăng nhập</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        placeholder="Nhập tên đăng nhập"
                        value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="username"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Nhập mật khẩu"
                        autocomplete="current-password"
                        required
                    >
                </div>
                <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
            </form>

            <div style="position:relative;text-align:center;margin:18px 0;color:var(--text-muted);font-size:13px">
                <span style="background:#fff;padding:0 10px;position:relative;z-index:1">hoặc</span>
                <div style="position:absolute;top:50%;left:0;right:0;height:1px;background:var(--border)"></div>
            </div>

            <a href="/garage%20oto/register.php" class="btn btn-outline-secondary btn-block">
                Chưa có tài khoản? Đăng ký ngay
            </a>

            <div class="login-footer" style="margin-top:20px">
                <small>Gara Ô tô &copy; <?= date('Y') ?></small>
                <br>
                <small>
                    <a href="/garage%20oto/install.php" style="color:var(--text-muted);text-decoration:none;font-size:11px;opacity:.6">
                        &#9881; Cài đặt hệ thống
                    </a>
                </small>
            </div>
        </div>
    </div>
</body>
</html>
