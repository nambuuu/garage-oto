<?php
// Nhắc bảo dưỡng - dùng customer_id, last_service_date theo schema thật
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_reminder') {
    $rid = (int)($_POST['reminder_id'] ?? 0);
    if ($rid) {
        $pdo->prepare("UPDATE maintenance_reminders SET reminder_sent=1 WHERE id=?")->execute([$rid]);
        $success = 'Đã đánh dấu gửi nhắc nhở.';
    }
}

$reminders = $pdo->query("
    SELECT mr.id, mr.last_service_date, mr.next_service_date, mr.reminder_sent,
           ca.license_plate, ca.brand, ca.model,
           cu.name AS customer_name, cu.phone AS customer_phone
    FROM maintenance_reminders mr
    JOIN cars ca ON ca.id = mr.car_id
    JOIN customers cu ON cu.id = mr.customer_id
    WHERE mr.next_service_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY mr.next_service_date ASC
")->fetchAll();

render_layout_header('Nhắc bảo dưỡng', 'admin_reminders');
?>

<div class="page-header">
    <h1 class="page-title">Nhắc bảo dưỡng định kỳ</h1>
    <span class="text-muted text-small">Xe cần bảo dưỡng trong 7 ngày tới</span>
</div>

<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<?php if (empty($reminders)): ?>
    <div class="empty-state">
        <div class="empty-icon">&#10003;</div>
        <p>Không có xe nào cần bảo dưỡng trong 7 ngày tới</p>
    </div>
<?php else: ?>
<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Khách hàng</th><th>SĐT</th><th>Xe</th><th>Lần sửa cuối</th><th>Ngày bảo dưỡng</th><th>Trạng thái</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
                <?php foreach ($reminders as $rm): ?>
                <tr <?= $rm['reminder_sent'] ? 'style="opacity:.5"' : '' ?>>
                    <td><?= (int)$rm['id'] ?></td>
                    <td><?= htmlspecialchars($rm['customer_name'], ENT_QUOTES,'UTF-8') ?></td>
                    <td><?= htmlspecialchars($rm['customer_phone'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <td>
                        <strong><?= htmlspecialchars($rm['license_plate'], ENT_QUOTES,'UTF-8') ?></strong>
                        <br><small><?= htmlspecialchars($rm['brand'].' '.($rm['model']??''), ENT_QUOTES,'UTF-8') ?></small>
                    </td>
                    <td><?= htmlspecialchars($rm['last_service_date'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                    <td>
                        <?php
                        $days = (int)((strtotime($rm['next_service_date']) - strtotime(date('Y-m-d'))) / 86400);
                        $cls  = $days < 0 ? 'badge-danger' : ($days <= 3 ? 'badge-warning' : 'badge-info');
                        ?>
                        <?= htmlspecialchars($rm['next_service_date'], ENT_QUOTES,'UTF-8') ?>
                        <span class="badge <?= $cls ?>" style="margin-left:4px">
                            <?= $days < 0 ? 'Quá '.abs($days).'d' : ($days===0?'Hôm nay':'Còn '.$days.'d') ?>
                        </span>
                    </td>
                    <td><?= $rm['reminder_sent'] ? '<span class="badge badge-success">Đã gửi</span>' : '<span class="badge badge-warning">Chưa gửi</span>' ?></td>
                    <td>
                        <?php if (!$rm['reminder_sent']): ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="send_reminder">
                            <input type="hidden" name="reminder_id" value="<?= (int)$rm['id'] ?>">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Đánh dấu đã gửi</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php render_layout_footer(); ?>
