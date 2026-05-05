<?php
// Admin dashboard - dùng views và schema thật
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();

// KPI
$revenue_month = (float)$pdo->query("SELECT COALESCE(SUM(final_total),0) FROM invoices WHERE MONTH(date)=MONTH(CURDATE()) AND YEAR(date)=YEAR(CURDATE())")->fetchColumn();
$active_repairs= (int)$pdo->query("SELECT COUNT(*) FROM repairs WHERE status IN ('pending','repairing')")->fetchColumn();
$pending       = (int)$pdo->query("SELECT COUNT(*) FROM repairs WHERE status='pending'")->fetchColumn();
$low_stock     = (int)$pdo->query("SELECT COUNT(*) FROM v_low_stock_parts")->fetchColumn();

// Phiếu gần nhất
$recent_repairs = $pdo->query("
    SELECT r.id, r.status, r.start_date, r.note,
           ca.license_plate, ca.brand,
           cu.name AS customer_name,
           u.full_name AS tech_name
    FROM repairs r
    JOIN cars ca ON ca.id = r.car_id
    JOIN customers cu ON cu.id = r.customer_id
    LEFT JOIN users u ON u.id = r.assigned_to
    ORDER BY r.id DESC LIMIT 8
")->fetchAll();

// Phụ tùng sắp hết
$low_parts = $pdo->query("SELECT * FROM v_low_stock_parts LIMIT 6")->fetchAll();

render_layout_header('Dashboard', 'admin_dashboard');
?>

<div class="page-header">
    <h1 class="page-title">Tổng quan hệ thống</h1>
    <span class="text-muted text-small"><?= date('d/m/Y') ?></span>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon green">&#128176;</div>
        <div class="kpi-data">
            <div class="kpi-value"><?= fmt_money($revenue_month) ?></div>
            <div class="kpi-label">Doanh thu tháng này</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon blue">&#9874;</div>
        <div class="kpi-data">
            <div class="kpi-value"><?= $active_repairs ?></div>
            <div class="kpi-label">Xe đang trong gara</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon yellow">&#9203;</div>
        <div class="kpi-data">
            <div class="kpi-value"><?= $pending ?></div>
            <div class="kpi-label">Phiếu chờ xử lý</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red">&#9888;</div>
        <div class="kpi-data">
            <div class="kpi-value"><?= $low_stock ?></div>
            <div class="kpi-label">Phụ tùng tồn kho thấp</div>
        </div>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Phiếu sửa chữa gần nhất</span>
            <a href="/garage%20oto/admin/repairs.php" class="btn btn-outline-primary btn-sm">Xem tất cả</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>#</th><th>Xe</th><th>Khách hàng</th><th>KTV</th><th>Trạng thái</th></tr></thead>
                <tbody>
                    <?php foreach ($recent_repairs as $r): ?>
                    <tr>
                        <td><a href="/garage%20oto/admin/repair_detail.php?id=<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?></a></td>
                        <td><?= htmlspecialchars($r['license_plate'].' ('.$r['brand'].')', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['customer_name'], ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['tech_name'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Phụ tùng sắp hết hàng</span>
            <a href="/garage%20oto/admin/parts.php" class="btn btn-outline-primary btn-sm">Quản lý kho</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Tên phụ tùng</th><th>Tồn kho</th></tr></thead>
                <tbody>
                    <?php if (empty($low_parts)): ?>
                        <tr><td colspan="2" class="text-center text-muted">Kho ổn định ✓</td></tr>
                    <?php else: ?>
                        <?php foreach ($low_parts as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['name'], ENT_QUOTES,'UTF-8') ?></td>
                            <td><?= stock_badge((int)$p['stock']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php render_layout_footer(); ?>
