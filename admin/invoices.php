<?php
// Hóa đơn - repair_items dùng service_id/part_id, created_by
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$error = '';
$success = '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Tạo hóa đơn từ phiếu đã hoàn thành
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create_invoice') {
    $repair_id = (int)($_POST['repair_id'] ?? 0);
    $discount  = (float)str_replace(',', '', $_POST['discount'] ?? '0');
    $notes     = trim($_POST['notes'] ?? '');

    if (!$repair_id) {
        $error = 'Phiếu không hợp lệ.';
    } else {
        // Tính tổng từ repair_items
        $total_stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity * price), 0) FROM repair_items WHERE repair_id = ?");
        $total_stmt->execute([$repair_id]);
        $total = (float)$total_stmt->fetchColumn();
        $final = max(0, $total - $discount);

        try {
            $pdo->prepare("INSERT INTO invoices (repair_id, total, discount, final_total, notes, created_by) VALUES (?,?,?,?,?,?)")
                ->execute([$repair_id, $total, $discount, $final, $notes, $_SESSION['user_id']]);
            $success = 'Đã tạo hóa đơn thành công.';
        } catch (PDOException $e) {
            $error = 'Hóa đơn cho phiếu này đã tồn tại.';
        }
    }
}

// Danh sách hóa đơn
$invoices = $pdo->query("
    SELECT i.*, r.start_date, r.end_date,
           ca.license_plate, ca.brand, ca.model,
           cu.name AS customer_name
    FROM invoices i
    JOIN repairs r ON r.id = i.repair_id
    JOIN cars ca ON ca.id = r.car_id
    JOIN customers cu ON cu.id = r.customer_id
    ORDER BY i.id DESC
")->fetchAll();

// Phiếu đã xong nhưng chưa có hóa đơn
$pending_repairs = $pdo->query("
    SELECT r.id, r.end_date, ca.license_plate, cu.name AS customer_name
    FROM repairs r
    JOIN cars ca ON ca.id = r.car_id
    JOIN customers cu ON cu.id = r.customer_id
    WHERE r.status = 'done'
      AND r.id NOT IN (SELECT repair_id FROM invoices)
    ORDER BY r.end_date DESC
")->fetchAll();

// Xem chi tiết hóa đơn (print)
$view_invoice = null;
$view_items   = [];
if (isset($_GET['view'])) {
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
    $inv_stmt->execute([(int)$_GET['view']]);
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

render_layout_header('Hóa đơn', 'admin_invoices');
?>

<div class="page-header">
    <h1 class="page-title">Quản lý hóa đơn</h1>
    <?php if (!empty($pending_repairs)): ?>
        <button class="btn btn-primary" data-modal-open="modal-create">Tạo hóa đơn mới</button>
    <?php endif; ?>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'  . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<!-- Chi tiết hóa đơn để in -->
<?php if ($view_invoice): ?>
<div class="card" style="margin-bottom:20px">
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
                <br>Vào: <?= htmlspecialchars($view_invoice['start_date'] ?? '—', ENT_QUOTES,'UTF-8') ?> → Ra: <?= htmlspecialchars($view_invoice['end_date'] ?? '—', ENT_QUOTES,'UTF-8') ?>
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
                    <tr style="font-size:15px;font-weight:700"><td colspan="4" class="text-right">Thành tiền</td><td class="text-right" style="color:var(--primary)"><?= fmt_money((float)$view_invoice['final_total']) ?></td></tr>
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
            <thead><tr><th>#</th><th>Khách hàng</th><th>Xe</th><th>Tổng</th><th>Giảm giá</th><th>Thành tiền</th><th>Thao tác</th></tr></thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Chưa có hóa đơn</td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td><?= (int)$inv['id'] ?></td>
                        <td><?= htmlspecialchars($inv['customer_name'], ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($inv['license_plate'].' ('.$inv['brand'].')', ENT_QUOTES,'UTF-8') ?></td>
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

<!-- Modal tạo hóa đơn -->
<?php if (!empty($pending_repairs)): ?>
<div class="modal-overlay" id="modal-create">
    <div class="modal">
        <div class="modal-header"><span class="modal-title">Tạo hóa đơn</span><button class="modal-close" data-modal-close>&times;</button></div>
        <form method="POST">
            <input type="hidden" name="action" value="create_invoice">
            <div class="modal-body">
                <div class="form-group">
                    <label>Phiếu sửa chữa đã hoàn thành *</label>
                    <select name="repair_id" class="form-control" required>
                        <option value="">— Chọn phiếu —</option>
                        <?php foreach ($pending_repairs as $r): ?>
                            <option value="<?= (int)$r['id'] ?>">
                                #<?= (int)$r['id'] ?> — <?= htmlspecialchars($r['license_plate'].' | '.$r['customer_name'], ENT_QUOTES,'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Giảm giá (VND)</label><input type="number" name="discount" class="form-control" min="0" step="1000" value="0"></div>
                <div class="form-group"><label>Ghi chú</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Hủy</button>
                <button type="submit" class="btn btn-primary">Tạo hóa đơn</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php render_layout_footer(); ?>
