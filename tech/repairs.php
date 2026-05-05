<?php
// Tech repairs list - assigned_to, note, license_plate, customers.name
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician');

$pdo = get_db();

$filter_status = $_GET['status'] ?? '';
$where  = "WHERE 1=1";
$params = [];
if ($filter_status !== '') { $where .= " AND r.status = ?"; $params[] = $filter_status; }

$stmt = $pdo->prepare("
    SELECT r.id, r.status, r.start_date, r.end_date, r.note,
           ca.license_plate, ca.brand, ca.model,
           cu.name AS customer_name,
           u.full_name AS tech_name
    FROM repairs r
    JOIN cars ca ON ca.id = r.car_id
    JOIN customers cu ON cu.id = r.customer_id
    LEFT JOIN users u ON u.id = r.assigned_to
    $where
    ORDER BY r.id DESC LIMIT 100
");
$stmt->execute($params);
$repairs = $stmt->fetchAll();

render_layout_header('Danh sách sửa chữa', 'tech_repairs');
?>

<div class="page-header">
    <h1 class="page-title">Danh sách sửa chữa</h1>
</div>

<form method="GET" class="filter-bar">
    <div class="form-group">
        <label>Trạng thái</label>
        <select name="status" class="form-control">
            <option value="">Tất cả</option>
            <option value="pending"   <?= $filter_status==='pending'  ?'selected':'' ?>>Chờ xử lý</option>
            <option value="repairing" <?= $filter_status==='repairing'?'selected':'' ?>>Đang sửa</option>
            <option value="done"      <?= $filter_status==='done'     ?'selected':'' ?>>Hoàn thành</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Lọc</button>
    <a href="?" class="btn btn-outline-secondary">Xóa lọc</a>
</form>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead><tr><th>#</th><th>Xe</th><th>Khách hàng</th><th>KTV</th><th>Ngày vào</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
                <?php if (empty($repairs)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Không có phiếu nào</td></tr>
                <?php else: ?>
                    <?php foreach ($repairs as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($r['license_plate'], ENT_QUOTES,'UTF-8') ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($r['brand'].' '.($r['model']??''), ENT_QUOTES,'UTF-8') ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['customer_name'], ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['tech_name'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['start_date'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                        <td><a href="/garage%20oto/tech/repair_detail.php?id=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm">Chi tiết</a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_layout_footer(); ?>
