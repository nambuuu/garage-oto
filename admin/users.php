<?php
// Quản lý tài khoản người dùng - thêm mới, liệt kê, toggle trạng thái
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$error = '';
$success = '';

// Xử lý tạo người dùng mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $username  = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $role      = trim($_POST['role'] ?? '');
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;

    if ($username === '' || $full_name === '' || $password === '' || !in_array($role, ['admin','technician','customer'])) {
        $error = 'Vui lòng điền đầy đủ thông tin hợp lệ.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password, role, customer_id, is_active) VALUES (?,?,?,?,?,1)");
            $stmt->execute([$username, $full_name, $hash, $role, $customer_id]);
            $success = 'Đã tạo tài khoản thành công.';
        } catch (PDOException $e) {
            $error = 'Tên đăng nhập đã tồn tại hoặc có lỗi dữ liệu.';
        }
    }
}

// Toggle trạng thái active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_active') {
    $uid       = (int)($_POST['user_id'] ?? 0);
    $is_active = (int)($_POST['is_active'] ?? 0);
    // Không cho phép khóa chính mình
    if ($uid !== (int)$_SESSION['user_id']) {
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$is_active, $uid]);
        $success = 'Đã cập nhật trạng thái tài khoản.';
    } else {
        $error = 'Không thể khóa tài khoản đang đăng nhập.';
    }
}

// Danh sách tài khoản
$users = $pdo->query("
    SELECT u.*, c.name AS customer_name
    FROM users u
    LEFT JOIN customers c ON c.id = u.customer_id
    ORDER BY u.id DESC
")->fetchAll();

// Danh sách khách hàng để gắn tài khoản
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();

render_layout_header('Quản lý tài khoản', 'admin_users');
?>

<div class="page-header">
    <h1 class="page-title">Tài khoản người dùng</h1>
    <button class="btn btn-primary" data-modal-open="modal-create">Tạo tài khoản mới</button>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'   . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên đăng nhập</th>
                    <th>Họ tên</th>
                    <th>Vai trò</th>
                    <th>Khách hàng liên kết</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><strong><?= htmlspecialchars($u['username'], ENT_QUOTES,'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars($u['full_name'], ENT_QUOTES,'UTF-8') ?></td>
                    <td>
                        <span class="badge badge-<?= htmlspecialchars($u['role'], ENT_QUOTES,'UTF-8') ?>">
                            <?= ['admin'=>'Admin','technician'=>'Kỹ thuật viên','customer'=>'Khách hàng'][$u['role']] ?? $u['role'] ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['customer_id']): ?>
                            <?= htmlspecialchars($u['customer_name'] ?? '—', ENT_QUOTES,'UTF-8') ?>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($u['is_active']): ?>
                            <span class="badge badge-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Bị khóa</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                            <button class="btn btn-outline-secondary btn-sm"
                                onclick="toggleActive(<?= (int)$u['id'] ?>, <?= (int)$u['is_active'] ?>)">
                                <?= $u['is_active'] ? 'Khóa' : 'Mở khóa' ?>
                            </button>
                        <?php else: ?>
                            <span class="text-muted text-small">Tài khoản hiện tại</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal tạo tài khoản -->
<div class="modal-overlay" id="modal-create">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Tạo tài khoản mới</span>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Tên đăng nhập *</label>
                        <input type="text" id="username" name="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Mật khẩu *</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="full_name">Họ tên *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="role">Vai trò *</label>
                        <select id="role" name="role" class="form-control" required>
                            <option value="admin">Quản trị viên</option>
                            <option value="technician">Kỹ thuật viên</option>
                            <option value="customer">Khách hàng</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="customer_id">Khách hàng liên kết</label>
                        <select id="customer_id" name="customer_id" class="form-control">
                            <option value="">-- Không có --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int)$c['id'] ?>">
                                    <?= htmlspecialchars($c['name'], ENT_QUOTES,'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Hủy</button>
                <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
            </div>
        </form>
    </div>
</div>

<?php render_layout_footer(); ?>
