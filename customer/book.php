<?php
// Đặt lịch sửa chữa - thêm customer_id vào repairs INSERT, dùng license_plate
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician', 'customer');

$pdo         = get_db();
$customer_id = current_customer_id();
$error       = '';
$success     = '';

if (current_role() === 'customer' && !$customer_id) {
    render_layout_header('Đặt lịch', 'cust_book');
    echo '<div class="alert alert-warning">Tài khoản chưa được liên kết với hồ sơ khách hàng.</div>';
    render_layout_footer(); exit;
}

if (current_role() === 'customer') {
    $stmt = $pdo->prepare("SELECT id, license_plate, brand, model FROM cars WHERE customer_id = ? ORDER BY license_plate");
    $stmt->execute([$customer_id]);
} else {
    $stmt = $pdo->query("SELECT id, license_plate, brand, model FROM cars ORDER BY license_plate");
}
$cars = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $car_id     = (int)($_POST['car_id']     ?? 0);
    $start_date = $_POST['start_date']       ?? '';
    $note       = trim($_POST['note']        ?? '');

    if (current_role() === 'customer') {
        $check = $pdo->prepare("SELECT customer_id FROM cars WHERE id = ? AND customer_id = ?");
        $check->execute([$car_id, $customer_id]);
        $car_row = $check->fetch();
        if (!$car_row) { $error = 'Xe không hợp lệ.'; $car_id = 0; }
    } else {
        $check = $pdo->prepare("SELECT customer_id FROM cars WHERE id = ?");
        $check->execute([$car_id]);
        $car_row = $check->fetch();
    }

    if (!$car_id) {
        $error = $error ?: 'Vui lòng chọn xe.';
    } elseif ($start_date === '') {
        $error = 'Vui lòng chọn ngày tiếp nhận.';
    } else {
        $cust_id = (int)$car_row['customer_id'];
        $pdo->prepare("INSERT INTO repairs (car_id, customer_id, start_date, note, status) VALUES (?,?,?,?,'pending')")
            ->execute([$car_id, $cust_id, $start_date, $note]);
        $success = 'Đặt lịch thành công. Chúng tôi sẽ liên hệ xác nhận sớm.';
    }
}

render_layout_header('Đặt lịch sửa chữa', 'cust_book');
?>

<div class="page-header">
    <h1 class="page-title">Đặt lịch sửa chữa</h1>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'  . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<div class="card" style="max-width:520px">
    <div class="card-header"><span class="card-title">Thông tin đặt lịch</span></div>
    <div class="card-body">
        <form method="POST">
            <div class="form-group">
                <label>Xe *</label>
                <select name="car_id" class="form-control" required>
                    <option value="">— Chọn xe —</option>
                    <?php foreach ($cars as $car): ?>
                        <option value="<?= (int)$car['id'] ?>" <?= isset($_POST['car_id']) && (int)$_POST['car_id']===(int)$car['id']?'selected':'' ?>>
                            <?= htmlspecialchars($car['license_plate'].' — '.$car['brand'].' '.($car['model']??''), ENT_QUOTES,'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($cars)): ?>
                    <div class="form-hint" style="color:var(--danger)">Chưa có xe trong hệ thống. Liên hệ gara để đăng ký.</div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Ngày tiếp nhận *</label>
                <input type="date" name="start_date" class="form-control"
                       value="<?= htmlspecialchars($_POST['start_date'] ?? date('Y-m-d'), ENT_QUOTES,'UTF-8') ?>"
                       min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Mô tả vấn đề</label>
                <textarea name="note" class="form-control" rows="4"
                          placeholder="Mô tả vấn đề bạn gặp phải..."><?= htmlspecialchars($_POST['note'] ?? '', ENT_QUOTES,'UTF-8') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary" <?= empty($cars)?'disabled':'' ?>>Xác nhận đặt lịch</button>
        </form>
    </div>
</div>

<?php render_layout_footer(); ?>
