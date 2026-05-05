<?php
// Xe của khách hàng - dùng license_plate
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician', 'customer');

$pdo         = get_db();
$customer_id = current_customer_id();

if (current_role() === 'customer') {
    if (!$customer_id) {
        render_layout_header('Xe của tôi', 'cust_cars');
        echo '<div class="alert alert-warning">Tài khoản chưa được liên kết với hồ sơ khách hàng.</div>';
        render_layout_footer(); exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE customer_id = ? ORDER BY id DESC");
    $stmt->execute([$customer_id]);
} else {
    $stmt = $pdo->query("
        SELECT ca.*, cu.name AS owner
        FROM cars ca JOIN customers cu ON cu.id = ca.customer_id
        ORDER BY ca.id DESC
    ");
}
$cars = $stmt->fetchAll();

render_layout_header('Xe của tôi', 'cust_cars');
?>

<div class="page-header">
    <h1 class="page-title">Xe của tôi</h1>
    <a href="/garage%20oto/customer/book.php" class="btn btn-primary">Đặt lịch sửa chữa</a>
</div>

<?php if (empty($cars)): ?>
    <div class="empty-state">
        <div class="empty-icon">&#9965;</div>
        <p>Bạn chưa có xe trong hệ thống. Vui lòng liên hệ gara để đăng ký.</p>
    </div>
<?php else: ?>
<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <?php if (current_role() !== 'customer'): ?><th>Chủ xe</th><?php endif; ?>
                    <th>Biển số</th><th>Hãng</th><th>Mẫu xe</th><th>Năm</th><th>Màu</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cars as $car): ?>
                <tr>
                    <?php if (current_role() !== 'customer'): ?>
                        <td><?= htmlspecialchars($car['owner'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <?php endif; ?>
                    <td><strong><?= htmlspecialchars($car['license_plate'], ENT_QUOTES,'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars($car['brand'], ENT_QUOTES,'UTF-8') ?></td>
                    <td><?= htmlspecialchars($car['model'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <td><?= $car['year'] ? (int)$car['year'] : '—' ?></td>
                    <td><?= htmlspecialchars($car['color'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <td>
                        <a href="/garage%20oto/customer/car_history.php?car_id=<?= (int)$car['id'] ?>" class="btn btn-outline-primary btn-sm">Lịch sử sửa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php render_layout_footer(); ?>
