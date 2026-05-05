<?php
// Quản lý xe - CRUD với license_plate (không có vin)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$error = '';
$success = '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $customer_id    = (int)($_POST['customer_id']    ?? 0);
    $license_plate  = trim($_POST['license_plate']   ?? '');
    $brand          = trim($_POST['brand']            ?? '');
    $model          = trim($_POST['model']            ?? '');
    $year           = (int)($_POST['year']            ?? 0);
    $color          = trim($_POST['color']            ?? '');

    if (!$customer_id || $license_plate === '' || $brand === '') {
        $error = 'Vui lòng nhập đầy đủ thông tin bắt buộc.';
    } else {
        try {
            $pdo->prepare("INSERT INTO cars (customer_id, license_plate, brand, model, year, color) VALUES (?,?,?,?,?,?)")
                ->execute([$customer_id, $license_plate, $brand, $model, $year ?: null, $color]);
            $success = 'Đã thêm xe thành công.';
        } catch (PDOException $e) {
            $error = 'Biển số xe đã tồn tại hoặc có lỗi dữ liệu.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update') {
    $id            = (int)($_POST['id']            ?? 0);
    $customer_id   = (int)($_POST['customer_id']   ?? 0);
    $license_plate = trim($_POST['license_plate']  ?? '');
    $brand         = trim($_POST['brand']          ?? '');
    $model         = trim($_POST['model']          ?? '');
    $year          = (int)($_POST['year']          ?? 0);
    $color         = trim($_POST['color']          ?? '');

    if ($id && $customer_id && $license_plate !== '' && $brand !== '') {
        $pdo->prepare("UPDATE cars SET customer_id=?, license_plate=?, brand=?, model=?, year=?, color=? WHERE id=?")
            ->execute([$customer_id, $license_plate, $brand, $model, $year ?: null, $color, $id]);
        $success = 'Đã cập nhật thông tin xe.';
    } else {
        $error = 'Thông tin không hợp lệ.';
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    try {
        $pdo->prepare("DELETE FROM cars WHERE id=?")->execute([(int)$_GET['id']]);
        $success = 'Đã xóa xe.';
    } catch (PDOException $e) {
        $error = 'Không thể xóa xe vì còn lịch sử sửa chữa.';
    }
}

$cars = $pdo->query("
    SELECT ca.*, cu.name AS customer_name
    FROM cars ca
    JOIN customers cu ON cu.id = ca.customer_id
    ORDER BY ca.id DESC
")->fetchAll();

$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();

$edit_car = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_car = $stmt->fetch();
}

render_layout_header('Quản lý xe', 'admin_cars');
?>

<div class="page-header">
    <h1 class="page-title">Quản lý xe</h1>
    <button class="btn btn-primary" data-modal-open="modal-create">Thêm xe mới</button>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'  . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Khách hàng</th><th>Biển số</th><th>Hãng</th><th>Mẫu xe</th><th>Năm</th><th>Màu</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
                <?php if (empty($cars)): ?>
                    <tr><td colspan="8" class="text-center text-muted">Chưa có xe nào</td></tr>
                <?php else: ?>
                    <?php foreach ($cars as $car): ?>
                    <tr>
                        <td><?= (int)$car['id'] ?></td>
                        <td><?= htmlspecialchars($car['customer_name'], ENT_QUOTES,'UTF-8') ?></td>
                        <td><strong><?= htmlspecialchars($car['license_plate'], ENT_QUOTES,'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($car['brand'], ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($car['model'] ?? '-', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= $car['year'] ? (int)$car['year'] : '-' ?></td>
                        <td><?= htmlspecialchars($car['color'] ?? '-', ENT_QUOTES,'UTF-8') ?></td>
                        <td>
                            <a href="?edit=<?= (int)$car['id'] ?>" class="btn btn-outline-primary btn-sm">Sửa</a>
                            <a href="?action=delete&id=<?= (int)$car['id'] ?>" class="btn btn-outline-danger btn-sm" data-confirm="Xóa xe này?">Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal thêm xe -->
<div class="modal-overlay" id="modal-create">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Thêm xe mới</span>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label>Khách hàng *</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">-- Chọn khách hàng --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'], ENT_QUOTES,'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Biển số xe *</label>
                        <input type="text" name="license_plate" class="form-control" required placeholder="51A-123.45">
                    </div>
                    <div class="form-group">
                        <label>Hãng xe *</label>
                        <input type="text" name="brand" class="form-control" required placeholder="Toyota">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Mẫu xe</label>
                        <input type="text" name="model" class="form-control" placeholder="Camry">
                    </div>
                    <div class="form-group">
                        <label>Năm sản xuất</label>
                        <input type="number" name="year" class="form-control" min="1970" max="<?= date('Y')+1 ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Màu sắc</label>
                    <input type="text" name="color" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal sửa xe -->
<?php if ($edit_car): ?>
<div class="modal-overlay open" id="modal-edit">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Sửa thông tin xe</span>
            <a href="?" class="modal-close">&times;</a>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$edit_car['id'] ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Khách hàng *</label>
                    <select name="customer_id" class="form-control" required>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id']===(int)$edit_car['customer_id']?'selected':'' ?>>
                                <?= htmlspecialchars($c['name'], ENT_QUOTES,'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Biển số xe *</label>
                        <input type="text" name="license_plate" class="form-control" required value="<?= htmlspecialchars($edit_car['license_plate'], ENT_QUOTES,'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label>Hãng xe *</label>
                        <input type="text" name="brand" class="form-control" required value="<?= htmlspecialchars($edit_car['brand'], ENT_QUOTES,'UTF-8') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Mẫu xe</label>
                        <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($edit_car['model'] ?? '', ENT_QUOTES,'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label>Năm sản xuất</label>
                        <input type="number" name="year" class="form-control" value="<?= $edit_car['year'] ? (int)$edit_car['year'] : '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Màu sắc</label>
                    <input type="text" name="color" class="form-control" value="<?= htmlspecialchars($edit_car['color'] ?? '', ENT_QUOTES,'UTF-8') ?>">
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
