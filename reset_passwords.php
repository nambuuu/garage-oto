<?php
// Script đổi mật khẩu user trong database thành bcrypt hash
// XÓA FILE NÀY SAU KHI DÙNG XONG
session_start();
require_once __DIR__ . '/config/db.php';

$pdo = get_db();
$message = '';
$result  = [];
$error   = '';

// Lấy danh sách tất cả user
$users = $pdo->query("SELECT id, username, full_name, role FROM users ORDER BY role, username")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode     = $_POST['mode'] ?? 'single';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm) {
        $error = 'Xác nhận mật khẩu không khớp.';
    } else {
        $hash = $password;

        if ($mode === 'all') {
            // Cập nhật tất cả
            $pdo->prepare("UPDATE users SET password = ?")->execute([$hash]);
            $result[] = '✅ Đã cập nhật mật khẩu cho TẤT CẢ tài khoản thành: <strong>' . htmlspecialchars($password, ENT_QUOTES,'UTF-8') . '</strong>';
        } elseif ($mode === 'role') {
            $role = $_POST['role'] ?? 'admin';
            $pdo->prepare("UPDATE users SET password = ? WHERE role = ?")->execute([$hash, $role]);
            $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = '$role'")->fetchColumn();
            $result[] = "✅ Đã cập nhật mật khẩu cho <strong>$count tài khoản $role</strong> thành: <strong>" . htmlspecialchars($password, ENT_QUOTES,'UTF-8') . '</strong>';
        } else {
            // Từng user được chọn
            $ids = array_map('intval', $_POST['user_ids'] ?? []);
            if (empty($ids)) {
                $error = 'Vui lòng chọn ít nhất 1 tài khoản.';
            } else {
                $placeholders = implode(',', $ids);
                $pdo->prepare("UPDATE users SET password = ? WHERE id IN ($placeholders)")->execute([$hash]);
                $result[] = '✅ Đã cập nhật mật khẩu cho ' . count($ids) . ' tài khoản được chọn thành: <strong>' . htmlspecialchars($password, ENT_QUOTES,'UTF-8') . '</strong>';
            }
        }
        if (empty($error)) {
            $users = $pdo->query("SELECT id, username, full_name, role FROM users ORDER BY role, username")->fetchAll();
        }
    }
}

$role_colors = ['admin' => '#ef4444', 'technician' => '#3b82f6', 'customer' => '#10b981'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu - Gara Ô tô</title>
    <link rel="stylesheet" href="/garage%20oto/assets/css/style.css">
    <style>
        body { background: #f1f5f9; }
        .container { max-width: 680px; margin: 40px auto; padding: 0 20px; }
        .warn-banner { background: #fef3c7; border: 2px solid #f59e0b; border-radius: 10px;
                        padding: 14px 18px; margin-bottom: 24px; font-size: 13px; color: #92400e; }
        .mode-tabs { display:flex; gap:8px; margin-bottom:20px; }
        .mode-tab  { flex:1; padding:10px; text-align:center; border:2px solid var(--border);
                     border-radius:8px; cursor:pointer; font-size:13px; font-weight:600;
                     background:#fff; transition:.15s; }
        .mode-tab:hover, .mode-tab.active { border-color:var(--primary); color:var(--primary); background:#eff6ff; }
        .role-badge { display:inline-block; padding:2px 8px; border-radius:4px; font-size:11px;
                      font-weight:700; color:#fff; }
        .user-list  { display:grid; gap:8px; margin-top:10px; }
        .user-item  { display:flex; align-items:center; gap:10px; padding:10px 14px;
                      background:#f9fafb; border-radius:8px; border:1px solid var(--border); }
        .user-item input[type=checkbox] { width:16px; height:16px; cursor:pointer; }
        .result-box { background:#d1fae5; border:1px solid #6ee7b7; border-radius:8px;
                      padding:14px 18px; margin-bottom:20px; font-size:13px; }
    </style>
</head>
<body>
<div class="container">
    <div class="warn-banner">
        ⚠️ <strong>Lưu ý bảo mật:</strong> Xóa file <code>reset_passwords.php</code> ngay sau khi dùng xong!
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">⚙️ Đặt lại mật khẩu tài khoản</span></div>
        <div class="card-body">

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES,'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (!empty($result)): ?>
                <div class="result-box">
                    <?php foreach ($result as $r): ?><p><?= $r ?></p><?php endforeach; ?>
                    <p style="margin-top:8px;font-size:12px;color:#065f46">Đăng nhập ngay: <a href="/garage%20oto/login.php">login.php</a></p>
                </div>
            <?php endif; ?>

            <form method="POST">
                <!-- Chế độ -->
                <div class="form-group">
                    <label style="font-weight:700;margin-bottom:10px;display:block">Áp dụng cho</label>
                    <div class="mode-tabs">
                        <label class="mode-tab">
                            <input type="radio" name="mode" value="single" checked style="display:none">
                            👤 Chọn từng user
                        </label>
                        <label class="mode-tab">
                            <input type="radio" name="mode" value="role" style="display:none">
                            🏷️ Theo vai trò
                        </label>
                        <label class="mode-tab">
                            <input type="radio" name="mode" value="all" style="display:none">
                            🌐 Tất cả
                        </label>
                    </div>
                </div>

                <!-- Chọn từng user -->
                <div id="section_single">
                    <div class="form-group">
                        <label>Chọn tài khoản</label>
                        <div class="user-list">
                            <?php foreach ($users as $u): ?>
                            <label class="user-item">
                                <input type="checkbox" name="user_ids[]" value="<?= (int)$u['id'] ?>">
                                <span class="role-badge" style="background:<?= $role_colors[$u['role']] ?? '#64748b' ?>">
                                    <?= htmlspecialchars($u['role'], ENT_QUOTES,'UTF-8') ?>
                                </span>
                                <strong><?= htmlspecialchars($u['username'], ENT_QUOTES,'UTF-8') ?></strong>
                                <span class="text-muted" style="font-size:13px">— <?= htmlspecialchars($u['full_name'], ENT_QUOTES,'UTF-8') ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Theo vai trò -->
                <div id="section_role" style="display:none">
                    <div class="form-group">
                        <label>Vai trò</label>
                        <select name="role" class="form-control">
                            <option value="admin">Admin</option>
                            <option value="technician">Kỹ thuật viên</option>
                            <option value="customer">Khách hàng</option>
                        </select>
                    </div>
                </div>

                <!-- Mật khẩu mới -->
                <hr style="border:none;border-top:1px solid var(--border);margin:20px 0">
                <div class="form-row">
                    <div class="form-group">
                        <label>Mật khẩu mới *</label>
                        <input type="password" name="password" class="form-control" placeholder="Ít nhất 6 ký tự" required>
                    </div>
                    <div class="form-group">
                        <label>Xác nhận mật khẩu *</label>
                        <input type="password" name="confirm" class="form-control" placeholder="Nhập lại" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Cập nhật mật khẩu</button>
                <a href="/garage%20oto/login.php" class="btn btn-outline-secondary" style="margin-left:8px">Quay lại đăng nhập</a>
            </form>
        </div>
    </div>
</div>

<script>
// Mode tab switching
document.querySelectorAll('.mode-tab input[type=radio]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.mode-tab').forEach(function(t) { t.classList.remove('active'); });
        this.closest('.mode-tab').classList.add('active');
        document.getElementById('section_single').style.display = this.value === 'single' ? '' : 'none';
        document.getElementById('section_role').style.display   = this.value === 'role'   ? '' : 'none';
    });
});
// Set active on first load
document.querySelector('.mode-tab').classList.add('active');
</script>
</body>
</html>
