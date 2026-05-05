<?php
// Chi tiết lịch sử xe - repair_items dùng service_id/part_id, repairs dùng note
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician', 'customer');

$pdo         = get_db();
$customer_id = current_customer_id();
$car_id      = (int)($_GET['car_id'] ?? 0);

if (!$car_id) { header('Location: /garage%20oto/customer/my-cars.php'); exit; }

// Kiểm tra quyền truy cập
if (current_role() === 'customer') {
    if (!$customer_id) { header('Location: /garage%20oto/customer/my-cars.php'); exit; }
    $check = $pdo->prepare("SELECT id FROM cars WHERE id = ? AND customer_id = ?");
    $check->execute([$car_id, $customer_id]);
    if (!$check->fetch()) { header('Location: /garage%20oto/customer/my-cars.php'); exit; }
}

$car_stmt = $pdo->prepare("
    SELECT ca.*, cu.name AS owner_name
    FROM cars ca JOIN customers cu ON cu.id = ca.customer_id
    WHERE ca.id = ?
");
$car_stmt->execute([$car_id]);
$car = $car_stmt->fetch();
if (!$car) { header('Location: /garage%20oto/customer/my-cars.php'); exit; }

$repairs = $pdo->prepare("
    SELECT r.id, r.status, r.start_date, r.end_date, r.note,
           u.full_name AS tech_name
    FROM repairs r
    LEFT JOIN users u ON u.id = r.assigned_to
    WHERE r.car_id = ?
    ORDER BY r.id DESC
");
$repairs->execute([$car_id]);
$repairs = $repairs->fetchAll();

// Lấy items cho từng phiếu
$repair_data = [];
foreach ($repairs as $r) {
    $items_stmt = $pdo->prepare("
        SELECT ri.quantity, ri.price, ri.item_type,
               COALESCE(s.name, p.name) AS item_name
        FROM repair_items ri
        LEFT JOIN services s ON s.id = ri.service_id
        LEFT JOIN parts    p ON p.id = ri.part_id
        WHERE ri.repair_id = ?
    ");
    $items_stmt->execute([$r['id']]);
    $items = $items_stmt->fetchAll();
    $total = array_reduce($items, fn($c, $i) => $c + ($i['quantity'] * $i['price']), 0);
    $repair_data[$r['id']] = ['items' => $items, 'total' => $total];
}

render_layout_header('Lịch sử xe ' . htmlspecialchars($car['license_plate'], ENT_QUOTES,'UTF-8'), 'cust_repairs');
?>

<div class="page-header">
    <h1 class="page-title">
        Lịch sử: <?= htmlspecialchars($car['license_plate'], ENT_QUOTES,'UTF-8') ?>
        <small class="text-muted" style="font-size:14px;font-weight:400">
            <?= htmlspecialchars($car['brand'].' '.($car['model']??''), ENT_QUOTES,'UTF-8') ?> — <?= htmlspecialchars($car['owner_name'], ENT_QUOTES,'UTF-8') ?>
        </small>
    </h1>
    <a href="/garage%20oto/customer/my-cars.php" class="btn btn-outline-secondary">Quay lại</a>
</div>

<?php if (empty($repairs)): ?>
    <div class="empty-state"><div class="empty-icon">&#9874;</div><p>Xe này chưa có lịch sử sửa chữa.</p></div>
<?php else: ?>
    <?php foreach ($repairs as $r): ?>
    <div class="card" style="margin-bottom:16px">
        <div class="card-header">
            <div>
                <span class="card-title">Phiếu #<?= (int)$r['id'] ?></span>
                <?= status_badge($r['status']) ?>
            </div>
            <div class="text-small text-muted">
                <?= htmlspecialchars($r['start_date'] ?? '', ENT_QUOTES,'UTF-8') ?>
                <?= $r['end_date'] ? ' → ' . htmlspecialchars($r['end_date'], ENT_QUOTES,'UTF-8') : '' ?>
                <?php if ($r['tech_name']): ?> · KTV: <?= htmlspecialchars($r['tech_name'], ENT_QUOTES,'UTF-8') ?><?php endif; ?>
            </div>
        </div>
        <?php if ($r['note']): ?>
            <div style="padding:10px 20px;background:#f9fafb;border-bottom:1px solid var(--border);font-size:13px;color:var(--text-muted)">
                <?= htmlspecialchars($r['note'], ENT_QUOTES,'UTF-8') ?>
            </div>
        <?php endif; ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Loại</th><th>Tên</th><th>SL</th><th>Đơn giá</th><th class="text-right">Thành tiền</th></tr></thead>
                <tbody>
                    <?php if (empty($repair_data[$r['id']]['items'])): ?>
                        <tr><td colspan="5" class="text-center text-muted">Chưa có hạng mục</td></tr>
                    <?php else: ?>
                        <?php foreach ($repair_data[$r['id']]['items'] as $item): ?>
                        <tr>
                            <td><?= $item['item_type'] === 'service' ? 'Dịch vụ' : 'Phụ tùng' ?></td>
                            <td><?= htmlspecialchars($item['item_name'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                            <td><?= (int)$item['quantity'] ?></td>
                            <td><?= fmt_money((float)$item['price']) ?></td>
                            <td class="text-right"><?= fmt_money((float)$item['quantity'] * (float)$item['price']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr style="background:#f9fafb;font-weight:600">
                            <td colspan="4" class="text-right">Tổng cộng</td>
                            <td class="text-right"><?= fmt_money($repair_data[$r['id']]['total']) ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php render_layout_footer(); ?>
