<?php
// Đăng ký tài khoản khách hàng - tạo customers + users trong 1 transaction
session_start();
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: /garage%20oto/index.php');
    exit;
}

$errors  = [];
$success = false;
$old     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;

    $name     = trim($_POST['name']      ?? '');
    $phone    = trim($_POST['phone']     ?? '');
    $email    = trim($_POST['email']     ?? '');
    $address  = trim($_POST['address']   ?? '');
    $username = trim($_POST['username']  ?? '');
    $password = $_POST['password']       ?? '';
    $password2= $_POST['password2']      ?? '';

    if ($name === '')     $errors['name']      = 'Vui lòng nhập họ tên.';
    if ($username === '') {
        $errors['username'] = 'Vui lòng nhập tên đăng nhập.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $errors['username'] = 'Tên đăng nhập chỉ gồm chữ cái, số, dấu gạch dưới (4–30 ký tự).';
    }
    if (strlen($password) < 6)       $errors['password']  = 'Mật khẩu phải có ít nhất 6 ký tự.';
    elseif ($password !== $password2) $errors['password2'] = 'Xác nhận mật khẩu không khớp.';
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) $errors['phone'] = 'Số điện thoại không hợp lệ.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))   $errors['email'] = 'Email không hợp lệ.';

    if (empty($errors)) {
        $pdo = get_db();
        $chk = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $chk->execute([$username]);
        if ($chk->fetch()) {
            $errors['username'] = 'Tên đăng nhập đã tồn tại.';
        } else {
            try {
                $pdo->beginTransaction();
                // Tạo hồ sơ khách hàng
                $pdo->prepare("INSERT INTO customers (name, phone, email, address) VALUES (?,?,?,?)")
                    ->execute([$name, $phone, $email, $address]);
                $customer_id = (int)$pdo->lastInsertId();
                // Tạo tài khoản người dùng
                $pdo->prepare("INSERT INTO users (username, full_name, password, role, customer_id, is_active) VALUES (?,?,?, 'customer',?,1)")
                    ->execute([$username, $name, $password, $customer_id]);
                $pdo->commit();
                $success = true;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors['_global'] = 'Có lỗi xảy ra khi tạo tài khoản. Vui lòng thử lại.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - Gara Ô tô</title>
    <link rel="stylesheet" href="/garage%20oto/assets/css/style.css">
    <style>
        .field-error { font-size:12px; color:var(--danger); margin-top:4px; display:block; }
        .form-control.is-invalid { border-color:var(--danger); }
        .or-divider { text-align:center; position:relative; margin:16px 0; color:var(--text-muted); font-size:13px; }
        .or-divider::before,.or-divider::after { content:''; position:absolute; top:50%; width:42%; height:1px; background:var(--border); }
        .or-divider::before { left:0; } .or-divider::after { right:0; }
    </style>
</head>
<body class="login-page">
<div class="login-wrapper" style="max-width:460px">
    <div class="login-card">
        <div class="login-header">
            <div class="login-logo">&#9881;</div>
            <h1>Đăng ký tài khoản</h1>
            <p>Tạo tài khoản để theo dõi xe và hóa đơn của bạn</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success" style="text-align:center">
                <strong>Đăng ký thành công!</strong><br>Hãy đăng nhập để tiếp tục.
            </div>
            <a href="/garage%20oto/login.php" class="btn btn-primary btn-block">Đăng nhập ngay</a>
        <?php else: ?>
            <?php if (!empty($errors['_global'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($errors['_global'], ENT_QUOTES,'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:10px">Thông tin cá nhân</p>

                <div class="form-group">
                    <label for="reg_name">Họ tên đầy đủ *</label>
                    <input type="text" id="reg_name" name="name" class="form-control <?= isset($errors['name'])?'is-invalid':'' ?>"
                           placeholder="Nguyễn Văn An"
                           value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES,'UTF-8') ?>" autocomplete="name">
                    <?php if (isset($errors['name'])): ?><span class="field-error"><?= htmlspecialchars($errors['name'], ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="reg_phone">Số điện thoại</label>
                        <input type="tel" id="reg_phone" name="phone" class="form-control <?= isset($errors['phone'])?'is-invalid':'' ?>"
                               placeholder="0901 234 567"
                               value="<?= htmlspecialchars($old['phone'] ?? '', ENT_QUOTES,'UTF-8') ?>" autocomplete="tel">
                        <?php if (isset($errors['phone'])): ?><span class="field-error"><?= htmlspecialchars($errors['phone'], ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="reg_email">Email</label>
                        <input type="email" id="reg_email" name="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>"
                               placeholder="ban@email.com"
                               value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES,'UTF-8') ?>" autocomplete="email">
                        <?php if (isset($errors['email'])): ?><span class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg_address">Địa chỉ</label>
                    <input type="text" id="reg_address" name="address" class="form-control"
                           placeholder="Số nhà, đường, quận..."
                           value="<?= htmlspecialchars($old['address'] ?? '', ENT_QUOTES,'UTF-8') ?>" autocomplete="street-address">
                </div>

                <hr style="border:none;border-top:1px solid var(--border);margin:14px 0">
                <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:10px">Thông tin đăng nhập</p>

                <div class="form-group">
                    <label for="reg_username">Tên đăng nhập *</label>
                    <input type="text" id="reg_username" name="username" class="form-control <?= isset($errors['username'])?'is-invalid':'' ?>"
                           placeholder="Chỉ chữ, số, gạch dưới (4–30 ký tự)"
                           value="<?= htmlspecialchars($old['username'] ?? '', ENT_QUOTES,'UTF-8') ?>" autocomplete="username" maxlength="30">
                    <?php if (isset($errors['username'])): ?><span class="field-error"><?= htmlspecialchars($errors['username'], ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="reg_pw">Mật khẩu *</label>
                        <input type="password" id="reg_pw" name="password" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>"
                               placeholder="Ít nhất 6 ký tự" autocomplete="new-password">
                        <?php if (isset($errors['password'])): ?><span class="field-error"><?= htmlspecialchars($errors['password'], ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="reg_pw2">Xác nhận mật khẩu *</label>
                        <input type="password" id="reg_pw2" name="password2" class="form-control <?= isset($errors['password2'])?'is-invalid':'' ?>"
                               placeholder="Nhập lại mật khẩu" autocomplete="new-password">
                        <?php if (isset($errors['password2'])): ?><span class="field-error"><?= htmlspecialchars($errors['password2'], ENT_QUOTES,'UTF-8') ?></span><?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Tạo tài khoản</button>
            </form>

            <div class="or-divider">hoặc</div>
            <a href="/garage%20oto/login.php" class="btn btn-outline-secondary btn-block">Đã có tài khoản? Đăng nhập</a>
        <?php endif; ?>

        <div class="login-footer" style="margin-top:16px"><small>Gara Ô tô &copy; <?= date('Y') ?></small></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var pw1 = document.getElementById('reg_pw'), pw2 = document.getElementById('reg_pw2');
    if (pw1 && pw2) {
        pw2.addEventListener('input', function() {
            pw2.classList.toggle('is-invalid', pw2.value !== '' && pw1.value !== pw2.value);
        });
    }
});
</script>
</body>
</html>
