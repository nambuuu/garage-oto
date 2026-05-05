<?php
// Lịch sử sửa chữa khách hàng - dùng note, license_plate
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician', 'customer');

$pdo         = get_db();
$customer_id = current_customer_id();

if (current_role() === 'customer') {
    if (!$customer_id) {
        render_layout_header('Lịch sử sửa chữa', 'cust_repairs');
        echo '<div class="alert alert-warning">Tài khoản chưa được liên kết với hồ sơ khách hàng.</div>';
        render_layout_footer(); exit;
    }
    $stmt = $pdo->prepare("
        SELECT r.id, r.status, r.start_date, r.end_date, r.note,
               ca.license_plate, ca.brand, ca.model
        FROM repairs r
        JOIN cars ca ON ca.id = r.car_id
        WHERE ca.customer_id = ?
        ORDER BY r.id DESC
    ");
    $stmt->execute([$customer_id]);
} else {
    $stmt = $pdo->query("
        SELECT r.id, r.status, r.start_date, r.end_date, r.note,
               ca.license_plate, ca.brand, ca.model,
               cu.name AS customer_name
        FROM repairs r
        JOIN cars ca ON ca.id = r.car_id
        JOIN customers cu ON cu.id = r.customer_id
        ORDER BY r.id DESC LIMIT 100
    ");
}
$repairs = $stmt->fetchAll();

render_layout_header('Lịch sử sửa chữa', 'cust_repairs');
?>

<div class="page-header">
    <h1 class="page-title">Lịch sử sửa chữa</h1>
</div>

<?php if (empty($repairs)): ?>
    <div class="empty-state">
        <div class="empty-icon">&#9874;</div>
        <p>Chưa có lịch sử sửa chữa nào</p>
    </div>
<?php else: ?>
<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <?php if (current_role() !== 'customer'): ?><th>Khách hàng</th><?php endif; ?>
                    <th>Xe</th>
                    <th>Ngày vào</th>
                    <th>Ngày xong</th>
                    <th>Ghi chú</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($repairs as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <?php if (current_role() !== 'customer'): ?>
                        <td><?= htmlspecialchars($r['customer_name'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <?php endif; ?>
                    <td>
                        <strong><?= htmlspecialchars($r['license_plate'], ENT_QUOTES,'UTF-8') ?></strong>
                        <br><small class="text-muted"><?= htmlspecialchars($r['brand'].' '.($r['model']??''), ENT_QUOTES,'UTF-8') ?></small>
                    </td>
                    <td><?= htmlspecialchars($r['start_date'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <td><?= htmlspecialchars($r['end_date'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <td><?= htmlspecialchars(mb_strimwidth($r['note'] ?? '—', 0, 40, '...', 'UTF-8'), ENT_QUOTES,'UTF-8') ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td>
                        <a href="/garage%20oto/customer/car_history.php?car_id=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm">Chi tiết</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php render_layout_footer(); ?>
