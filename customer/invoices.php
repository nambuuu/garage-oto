<?php
// Hóa đơn khách hàng - license_plate, service_id/part_id join
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician', 'customer');

$pdo         = get_db();
$customer_id = current_customer_id();

if (current_role() === 'customer' && !$customer_id) {
    render_layout_header('Hóa đơn', 'cust_invoices');
    echo '<div class="alert alert-warning">Tài khoản chưa được liên kết với hồ sơ khách hàng.</div>';
    render_layout_footer(); exit;
}

// Danh sách hóa đơn
if (current_role() === 'customer') {
    $stmt = $pdo->prepare("
        SELECT i.*, r.id AS repair_id, ca.license_plate, ca.brand, ca.model
        FROM invoices i
        JOIN repairs r ON r.id = i.repair_id
        JOIN cars ca ON ca.id = r.car_id
        WHERE r.customer_id = ?
        ORDER BY i.id DESC
    ");
    $stmt->execute([$customer_id]);
} else {
    $stmt = $pdo->query("
        SELECT i.*, r.id AS repair_id, ca.license_plate, ca.brand, ca.model,
               cu.name AS customer_name
        FROM invoices i
        JOIN repairs r ON r.id = i.repair_id
        JOIN cars ca ON ca.id = r.car_id
        JOIN customers cu ON cu.id = r.customer_id
        ORDER BY i.id DESC
    ");
}
$invoices = $stmt->fetchAll();

// Xem chi tiết hóa đơn
$view_invoice = null;
$view_items   = [];
if (isset($_GET['view'])) {
    $inv_id = (int)$_GET['view'];

    if (current_role() === 'customer') {
        $inv_stmt = $pdo->prepare("
            SELECT i.*, r.start_date, r.end_date, r.note AS repair_note,
                   ca.license_plate, ca.brand, ca.model,
                   cu.name AS customer_name, cu.phone AS customer_phone, cu.address AS customer_address
            FROM invoices i
            JOIN repairs r ON r.id = i.repair_id
            JOIN cars ca ON ca.id = r.car_id
            JOIN customers cu ON cu.id = r.customer_id
            WHERE i.id = ? AND r.customer_id = ?
        ");
        $inv_stmt->execute([$inv_id, $customer_id]);
    } else {
        $inv_stmt = $pdo->prepare("
            SELECT i.*, r.start_date, r.end_date, r.note AS repair_note,
                   ca.license_plate, ca.brand, ca.model,
                   cu.name AS customer_name, cu.phone AS customer_phone, cu.address AS customer_address
            FROM invoices i
            JOIN repairs r ON r.id = i.repair_id
            JOIN cars ca ON ca.id = r.car_id
            JOIN customers cu ON cu.id = r.customer_id
            WHERE i.id = ?
        ");
        $inv_stmt->execute([$inv_id]);
    }
    $view_invoice = $inv_stmt->fetch();

    if ($view_invoice) {
        $vi = $pdo->prepare("
            SELECT ri.quantity, ri.price, ri.item_type,
                   COALESCE(s.name, p.name) AS item_name
            FROM repair_items ri
            LEFT JOIN services s ON s.id = ri.service_id
            LEFT JOIN parts    p ON p.id = ri.part_id
            WHERE ri.repair_id = ?
        ");
        $vi->execute([$view_invoice['repair_id']]);
        $view_items = $vi->fetchAll();
    }
}

render_layout_header('Hóa đơn', 'cust_invoices');
?>

<div class="page-header">
    <h1 class="page-title">Hóa đơn của tôi</h1>
</div>

<!-- Chi tiết hóa đơn -->
<?php if ($view_invoice): ?>
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <span class="card-title">Hóa đơn #<?= (int)$view_invoice['id'] ?></span>
        <div>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm no-print">In hóa đơn</button>
            <a href="?" class="btn btn-outline-secondary btn-sm no-print">Đóng</a>
        </div>
    </div>
    <div class="card-body" id="print-area">
        <div class="two-col" style="margin-bottom:16px">
            <div>
                <p class="text-muted text-small">Khách hàng</p>
                <strong><?= htmlspecialchars($view_invoice['customer_name'], ENT_QUOTES,'UTF-8') ?></strong>
                <br><?= htmlspecialchars($view_invoice['customer_phone'] ?? '', ENT_QUOTES,'UTF-8') ?>
                <br><?= htmlspecialchars($view_invoice['customer_address'] ?? '', ENT_QUOTES,'UTF-8') ?>
            </div>
            <div>
                <p class="text-muted text-small">Xe &amp; phiếu sửa chữa</p>
                <strong><?= htmlspecialchars($view_invoice['license_plate'], ENT_QUOTES,'UTF-8') ?> — <?= htmlspecialchars($view_invoice['brand'].' '.($view_invoice['model']??''), ENT_QUOTES,'UTF-8') ?></strong>
                <br>Vào: <?= htmlspecialchars($view_invoice['start_date'] ?? '—', ENT_QUOTES,'UTF-8') ?>
                → Ra: <?= htmlspecialchars($view_invoice['end_date'] ?? '—', ENT_QUOTES,'UTF-8') ?>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Loại</th><th>Tên</th><th>SL</th><th>Đơn giá</th><th class="text-right">Thành tiền</th></tr></thead>
                <tbody>
                    <?php foreach ($view_items as $item): ?>
                    <tr>
                        <td><?= $item['item_type']==='service'?'Dịch vụ':'Phụ tùng' ?></td>
                        <td><?= htmlspecialchars($item['item_name']??'—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= (int)$item['quantity'] ?></td>
                        <td><?= fmt_money((float)$item['price']) ?></td>
                        <td class="text-right"><?= fmt_money((float)$item['quantity']*(float)$item['price']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="4" class="text-right">Tổng cộng</td><td class="text-right"><?= fmt_money((float)$view_invoice['total']) ?></td></tr>
                    <tr><td colspan="4" class="text-right">Giảm giá</td><td class="text-right">- <?= fmt_money((float)$view_invoice['discount']) ?></td></tr>
                    <tr style="font-size:15px;font-weight:700">
                        <td colspan="4" class="text-right">Thành tiền</td>
                        <td class="text-right" style="color:var(--primary)"><?= fmt_money((float)$view_invoice['final_total']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php if ($view_invoice['notes']): ?>
            <p class="mt-16 text-small text-muted">Ghi chú: <?= htmlspecialchars($view_invoice['notes'], ENT_QUOTES,'UTF-8') ?></p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Danh sách hóa đơn -->
<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <?php if (current_role() !== 'customer'): ?><th>Khách hàng</th><?php endif; ?>
                    <th>Xe</th>
                    <th>Phiếu SC</th>
                    <th>Tổng cộng</th>
                    <th>Giảm giá</th>
                    <th>Thành tiền</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="8" class="text-center text-muted">Chưa có hóa đơn nào</td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td><?= (int)$inv['id'] ?></td>
                        <?php if (current_role() !== 'customer'): ?>
                            <td><?= htmlspecialchars($inv['customer_name'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars($inv['license_plate'].' ('.$inv['brand'].')', ENT_QUOTES,'UTF-8') ?></td>
                        <td>#<?= (int)$inv['repair_id'] ?></td>
                        <td><?= fmt_money((float)$inv['total']) ?></td>
                        <td><?= fmt_money((float)$inv['discount']) ?></td>
                        <td><strong><?= fmt_money((float)$inv['final_total']) ?></strong></td>
                        <td><a href="?view=<?= (int)$inv['id'] ?>" class="btn btn-outline-primary btn-sm">Xem &amp; In</a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_layout_footer(); ?>
