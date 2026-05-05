<?php
// Quản lý phụ tùng - không có cột unit
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$error = '';
$success = '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']  ?? '');
    $price = (float)str_replace(',', '', $_POST['price'] ?? '0');
    $stock = max(0, (int)($_POST['stock'] ?? 0));
    $desc  = trim($_POST['description'] ?? '');

    if ($action === 'create') {
        if ($name === '') { $error = 'Vui lòng nhập tên phụ tùng.'; }
        else {
            $pdo->prepare("INSERT INTO parts (name, price, stock, description) VALUES (?,?,?,?)")
                ->execute([$name, $price, $stock, $desc]);
            $success = 'Đã thêm phụ tùng.';
        }
    }
    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && $name !== '') {
            $pdo->prepare("UPDATE parts SET name=?, price=?, stock=?, description=? WHERE id=?")
                ->execute([$name, $price, $stock, $desc, $id]);
            $success = 'Đã cập nhật phụ tùng.';
        }
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    try {
        $pdo->prepare("DELETE FROM parts WHERE id=?")->execute([(int)$_GET['id']]);
        $success = 'Đã xóa phụ tùng.';
    } catch (PDOException $e) {
        $error = 'Không thể xóa vì còn liên kết với phiếu sửa chữa.';
    }
}

$parts = $pdo->query("SELECT * FROM parts ORDER BY stock ASC, name ASC")->fetchAll();

$edit_part = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM parts WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $edit_part = $s->fetch();
}

render_layout_header('Phụ tùng', 'admin_parts');
?>

<div class="page-header">
    <h1 class="page-title">Quản lý phụ tùng</h1>
    <button class="btn btn-primary" data-modal-open="modal-create">Thêm phụ tùng</button>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'  . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead><tr><th>#</th><th>Tên phụ tùng</th><th>Đơn giá</th><th>Tồn kho</th><th>Mô tả</th><th>Thao tác</th></tr></thead>
            <tbody>
                <?php foreach ($parts as $p): ?>
                <tr>
                    <td><?= (int)$p['id'] ?></td>
                    <td><strong><?= htmlspecialchars($p['name'], ENT_QUOTES,'UTF-8') ?></strong></td>
                    <td><?= fmt_money((float)$p['price']) ?></td>
                    <td><?= stock_badge((int)$p['stock']) ?></td>
                    <td><?= htmlspecialchars(mb_strimwidth($p['description'] ?? '—', 0, 40, '...', 'UTF-8'), ENT_QUOTES,'UTF-8') ?></td>
                    <td>
                        <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-outline-primary btn-sm">Sửa</a>
                        <a href="?action=delete&id=<?= (int)$p['id'] ?>" class="btn btn-outline-danger btn-sm" data-confirm="Xóa phụ tùng này?">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal thêm -->
<div class="modal-overlay" id="modal-create">
    <div class="modal">
        <div class="modal-header"><span class="modal-title">Thêm phụ tùng</span><button class="modal-close" data-modal-close>&times;</button></div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group"><label>Tên phụ tùng *</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Đơn giá (VND)</label><input type="number" name="price" class="form-control" min="0" step="1000" value="0"></div>
                    <div class="form-group"><label>Tồn kho ban đầu</label><input type="number" name="stock" class="form-control" min="0" value="0"></div>
                </div>
                <div class="form-group"><label>Mô tả</label><textarea name="description" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal sửa -->
<?php if ($edit_part): ?>
<div class="modal-overlay open" id="modal-edit">
    <div class="modal">
        <div class="modal-header"><span class="modal-title">Sửa phụ tùng</span><a href="?" class="modal-close">&times;</a></div>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$edit_part['id'] ?>">
            <div class="modal-body">
                <div class="form-group"><label>Tên phụ tùng *</label><input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_part['name'], ENT_QUOTES,'UTF-8') ?>"></div>
                <div class="form-row">
                    <div class="form-group"><label>Đơn giá</label><input type="number" name="price" class="form-control" min="0" step="1000" value="<?= (float)$edit_part['price'] ?>"></div>
                    <div class="form-group"><label>Tồn kho</label><input type="number" name="stock" class="form-control" min="0" value="<?= (int)$edit_part['stock'] ?>"></div>
                </div>
                <div class="form-group"><label>Mô tả</label><textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($edit_part['description'] ?? '', ENT_QUOTES,'UTF-8') ?></textarea></div>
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
