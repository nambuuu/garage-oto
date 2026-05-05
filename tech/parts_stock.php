<?php
// Kho phụ tùng kỹ thuật viên - không có cột unit
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician');

$pdo   = get_db();
$parts = $pdo->query("SELECT id, name, price, stock, description FROM parts ORDER BY stock ASC, name ASC")->fetchAll();

render_layout_header('Kho phụ tùng', 'tech_parts');
?>

<div class="page-header">
    <h1 class="page-title">Kho phụ tùng</h1>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead><tr><th>#</th><th>Tên phụ tùng</th><th>Đơn giá</th><th>Tồn kho</th></tr></thead>
            <tbody>
                <?php if (empty($parts)): ?>
                    <tr><td colspan="4" class="text-center text-muted">Kho trống</td></tr>
                <?php else: ?>
                    <?php foreach ($parts as $p): ?>
                    <tr>
                        <td><?= (int)$p['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($p['name'], ENT_QUOTES,'UTF-8') ?></strong>
                            <?php if ($p['description']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($p['description'], ENT_QUOTES,'UTF-8') ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= fmt_money((float)$p['price']) ?></td>
                        <td><?= stock_badge((int)$p['stock']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_layout_footer(); ?>
