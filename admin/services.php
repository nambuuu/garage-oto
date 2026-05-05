<?php
// Quản lý dịch vụ - CRUD
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$error = '';
$success = '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $name  = trim($_POST['name'] ?? '');
    $price = (float)str_replace(',', '', $_POST['price'] ?? '0');
    $desc  = trim($_POST['description'] ?? '');
    if ($name === '') {
        $error = 'Vui lòng nhập tên dịch vụ.';
    } else {
        $pdo->prepare("INSERT INTO services (name, price, description) VALUES (?,?,?)")->execute([$name, $price, $desc]);
        $success = 'Đã thêm dịch vụ.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update') {
    $id    = (int)($_POST['id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    $price = (float)str_replace(',', '', $_POST['price'] ?? '0');
    $desc  = trim($_POST['description'] ?? '');
    if ($id && $name !== '') {
        $pdo->prepare("UPDATE services SET name=?, price=?, description=? WHERE id=?")->execute([$name, $price, $desc, $id]);
        $success = 'Đã cập nhật dịch vụ.';
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    try {
        $pdo->prepare("DELETE FROM services WHERE id=?")->execute([(int)$_GET['id']]);
        $success = 'Đã xóa dịch vụ.';
    } catch (PDOException $e) {
        $error = 'Không thể xóa dịch vụ vì đang được sử dụng.';
    }
}

$services = $pdo->query("SELECT * FROM services ORDER BY id DESC")->fetchAll();

$edit_svc = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_svc = $stmt->fetch();
}

render_layout_header('Dịch vụ', 'admin_services');
?>

<div class="page-header">
    <h1 class="page-title">Quản lý dịch vụ</h1>
    <button class="btn btn-primary" data-modal-open="modal-create">Thêm dịch vụ</button>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'   . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Tên dịch vụ</th><th>Đơn giá</th><th>Mô tả</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
                <?php if (empty($services)): ?>
                    <tr><td colspan="5" class="text-center text-muted">Chưa có dịch vụ nào</td></tr>
                <?php else: ?>
                    <?php foreach ($services as $s): ?>
                    <tr>
                        <td><?= (int)$s['id'] ?></td>
                        <td><strong><?= htmlspecialchars($s['name'], ENT_QUOTES,'UTF-8') ?></strong></td>
                        <td><?= fmt_money((float)$s['price']) ?></td>
                        <td><?= htmlspecialchars($s['description'] ?? '-', ENT_QUOTES,'UTF-8') ?></td>
                        <td>
                            <a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-outline-primary btn-sm">Sửa</a>
                            <a href="?action=delete&id=<?= (int)$s['id'] ?>" class="btn btn-outline-danger btn-sm" data-confirm="Xóa dịch vụ này?">Xóa</a>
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
            <span class="modal-title">Thêm dịch vụ mới</span>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label>Tên dịch vụ *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Đơn giá (VND)</label>
                    <input type="number" name="price" class="form-control" min="0" step="1000" value="0">
                </div>
                <div class="form-group">
                    <label>Mô tả</label>
                    <textarea name="description" class="form-control"></textarea>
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
<?php if ($edit_svc): ?>
<div class="modal-overlay open" id="modal-edit">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Sửa dịch vụ</span>
            <a href="?" class="modal-close">&times;</a>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$edit_svc['id'] ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Tên dịch vụ *</label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_svc['name'], ENT_QUOTES,'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label>Đơn giá (VND)</label>
                    <input type="number" name="price" class="form-control" min="0" step="1000" value="<?= (float)$edit_svc['price'] ?>">
                </div>
                <div class="form-group">
                    <label>Mô tả</label>
                    <textarea name="description" class="form-control"><?= htmlspecialchars($edit_svc['description'] ?? '', ENT_QUOTES,'UTF-8') ?></textarea>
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
