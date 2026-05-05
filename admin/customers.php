<?php
// Quản lý khách hàng - CRUD với tìm kiếm theo tên hoặc số điện thoại
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$error = '';
$success = '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $email   = trim($_POST['email']   ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($action === 'create') {
        if ($name === '') {
            $error = 'Vui lòng nhập tên khách hàng.';
        } else {
            $pdo->prepare("INSERT INTO customers (name, phone, email, address) VALUES (?,?,?,?)")
                ->execute([$name, $phone, $email, $address]);
            $success = 'Đã thêm khách hàng thành công.';
        }
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && $name !== '') {
            $pdo->prepare("UPDATE customers SET name=?, phone=?, email=?, address=? WHERE id=?")
                ->execute([$name, $phone, $email, $address, $id]);
            $success = 'Đã cập nhật thông tin khách hàng.';
        } else {
            $error = 'Thông tin không hợp lệ.';
        }
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    try {
        $pdo->prepare("DELETE FROM customers WHERE id=?")->execute([(int)$_GET['id']]);
        $success = 'Đã xóa khách hàng.';
    } catch (PDOException $e) {
        $error = 'Không thể xóa khách hàng vì còn dữ liệu liên quan.';
    }
}

$search = trim($_GET['search'] ?? '');
$where  = '';
$params = [];
if ($search !== '') {
    $where  = "WHERE name LIKE ? OR phone LIKE ?";
    $params = ["%$search%", "%$search%"];
}

$stmt = $pdo->prepare("SELECT * FROM customers $where ORDER BY id DESC");
$stmt->execute($params);
$customers = $stmt->fetchAll();

$edit_customer = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_customer = $stmt->fetch();
}

render_layout_header('Khách hàng', 'admin_customers');
?>

<div class="page-header">
    <h1 class="page-title">Quản lý khách hàng</h1>
    <button class="btn btn-primary" data-modal-open="modal-create">Thêm khách hàng</button>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'  . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<form method="GET" class="filter-bar">
    <div class="form-group">
        <label>Tìm theo tên hoặc số điện thoại</label>
        <input type="text" name="search" class="form-control" placeholder="Nhập tên hoặc SĐT..."
               value="<?= htmlspecialchars($search, ENT_QUOTES,'UTF-8') ?>">
    </div>
    <button type="submit" class="btn btn-primary">Tìm kiếm</button>
    <?php if ($search): ?><a href="?" class="btn btn-outline-secondary">Xóa lọc</a><?php endif; ?>
</form>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Họ tên</th><th>Số điện thoại</th><th>Email</th><th>Địa chỉ</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="6" class="text-center text-muted">Không tìm thấy khách hàng nào</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?= (int)$c['id'] ?></td>
                        <td><strong><?= htmlspecialchars($c['name'], ENT_QUOTES,'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($c['phone'] ?? '-', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($c['email'] ?? '-', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($c['address'] ?? '-', ENT_QUOTES,'UTF-8') ?></td>
                        <td>
                            <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-outline-primary btn-sm">Sửa</a>
                            <a href="?action=delete&id=<?= (int)$c['id'] ?>" class="btn btn-outline-danger btn-sm" data-confirm="Xóa khách hàng này?">Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal thêm -->
<div class="modal-overlay" id="modal-create">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Thêm khách hàng mới</span>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label>Họ tên *</label>
                    <input type="text" name="name" class="form-control" required placeholder="Nguyễn Văn An">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label>Địa chỉ</label>
                    <input type="text" name="address" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal sửa -->
<?php if ($edit_customer): ?>
<div class="modal-overlay open" id="modal-edit">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Sửa thông tin khách hàng</span>
            <a href="?" class="modal-close">&times;</a>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$edit_customer['id'] ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Họ tên *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= htmlspecialchars($edit_customer['name'], ENT_QUOTES,'UTF-8') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($edit_customer['phone'] ?? '', ENT_QUOTES,'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($edit_customer['email'] ?? '', ENT_QUOTES,'UTF-8') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Địa chỉ</label>
                    <input type="text" name="address" class="form-control"
                           value="<?= htmlspecialchars($edit_customer['address'] ?? '', ENT_QUOTES,'UTF-8') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <a href="?" class="btn btn-outline-secondary">Hủy</a>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php render_layout_footer(); ?>
