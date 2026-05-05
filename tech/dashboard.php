<?php
// Tech dashboard - assigned_to, license_plate, customers.name
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician');

$pdo     = get_db();
$tech_id = (int)$_SESSION['user_id'];

$repairs = $pdo->prepare("
    SELECT r.id, r.status, r.start_date, r.note,
           ca.license_plate, ca.brand, ca.model,
           cu.name AS customer_name
    FROM repairs r
    JOIN cars ca ON ca.id = r.car_id
    JOIN customers cu ON cu.id = r.customer_id
    WHERE r.assigned_to = ?
      AND r.status IN ('pending','repairing')
    ORDER BY r.status DESC, r.start_date ASC
");
$repairs->execute([$tech_id]);
$repairs = $repairs->fetchAll();

$total_pending   = 0;
$total_repairing = 0;
foreach ($repairs as $r) {
    if ($r['status'] === 'pending')   $total_pending++;
    if ($r['status'] === 'repairing') $total_repairing++;
}

render_layout_header('Dashboard', 'tech_dashboard');
?>

<div class="page-header">
    <h1 class="page-title">Công việc của tôi</h1>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon yellow">&#9203;</div>
        <div class="kpi-data">
            <div class="kpi-value"><?= $total_pending ?></div>
            <div class="kpi-label">Phiếu chờ xử lý</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon blue">&#9874;</div>
        <div class="kpi-data">
            <div class="kpi-value"><?= $total_repairing ?></div>
            <div class="kpi-label">Đang sửa chữa</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Phiếu được giao</span></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>#</th><th>Xe</th><th>Khách hàng</th><th>Ngày vào</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
                <?php if (empty($repairs)): ?>
                    <tr><td colspan="6" class="text-center text-muted">Không có phiếu nào được giao</td></tr>
                <?php else: ?>
                    <?php foreach ($repairs as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($r['license_plate'], ENT_QUOTES,'UTF-8') ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($r['brand'].' '.($r['model']??''), ENT_QUOTES,'UTF-8') ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['customer_name'], ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['start_date'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                        <td><a href="/garage%20oto/tech/repair_detail.php?id=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm">Xử lý</a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_layout_footer(); ?>
