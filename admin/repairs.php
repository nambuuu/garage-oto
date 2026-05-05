<?php
// Danh sách sửa chữa - dùng assigned_to, note, license_plate
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();
$error = '';
$success = '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Tạo phiếu sửa chữa mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $car_id     = (int)($_POST['car_id']     ?? 0);
    $assigned_to= (int)($_POST['assigned_to']?? 0);
    $start_date = $_POST['start_date']       ?? date('Y-m-d');
    $note       = trim($_POST['note']        ?? '');

    if (!$car_id) {
        $error = 'Vui lòng chọn xe.';
    } else {
        // Lấy customer_id từ car
        $car_row = $pdo->prepare("SELECT customer_id FROM cars WHERE id=?");
        $car_row->execute([$car_id]);
        $customer_id = (int)($car_row->fetchColumn());
        if (!$customer_id) {
            $error = 'Xe không hợp lệ.';
        } else {
            $pdo->prepare("INSERT INTO repairs (car_id, customer_id, assigned_to, start_date, note, status) VALUES (?,?,?,?,?,'pending')")
                ->execute([$car_id, $customer_id, $assigned_to ?: null, $start_date, $note]);
            $success = 'Đã tạo phiếu sửa chữa mới.';
        }
    }
}

// Xóa phiếu sửa chữa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    $del_id = (int)($_POST['repair_id'] ?? 0);
    if ($del_id) {
        try {
            $pdo->beginTransaction();
            // Xóa các bảng liên quan trước để tránh lỗi khóa ngoại
            $pdo->prepare("DELETE FROM repair_items WHERE repair_id = ?")->execute([$del_id]);
            $pdo->prepare("DELETE FROM invoices WHERE repair_id = ?")->execute([$del_id]);
            $pdo->prepare("DELETE FROM maintenance_reminders WHERE car_id = (SELECT car_id FROM repairs WHERE id = ?) ")->execute([$del_id]);
            $pdo->prepare("DELETE FROM repairs WHERE id = ?")->execute([$del_id]);
            $pdo->commit();
            $success = 'Đã xóa phiếu sửa chữa #' . $del_id . '.';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Không thể xóa phiếu. Vui lòng thử lại.';
        }
    }
}

// Bộ lọc
$filter_status = $_GET['status'] ?? '';
$filter_search = trim($_GET['search'] ?? '');
$where = "WHERE 1=1";
$params = [];
if ($filter_status !== '') { $where .= " AND r.status = ?"; $params[] = $filter_status; }
if ($filter_search !== '') {
    $where .= " AND (ca.license_plate LIKE ? OR cu.name LIKE ?)";
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
}

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 15;
$offset   = ($page - 1) * $per_page;

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM repairs r JOIN cars ca ON ca.id=r.car_id JOIN customers cu ON cu.id=r.customer_id $where");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$total_pages = max(1, ceil($total / $per_page));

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
    ORDER BY r.id DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$repairs = $stmt->fetchAll();

$cars     = $pdo->query("SELECT ca.id, ca.license_plate, ca.brand, cu.name AS owner FROM cars ca JOIN customers cu ON cu.id=ca.customer_id ORDER BY cu.name, ca.license_plate")->fetchAll();
$techs    = $pdo->query("SELECT id, full_name FROM users WHERE role='technician' AND is_active=1")->fetchAll();

render_layout_header('Sửa chữa', 'admin_repairs');
?>

<div class="page-header">
    <h1 class="page-title">Quản lý sửa chữa</h1>
    <button class="btn btn-primary" data-modal-open="modal-create">Tạo phiếu mới</button>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'  . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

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
    <div class="form-group">
        <label>Tìm theo biển số / khách hàng</label>
        <input type="text" name="search" class="form-control" value="<?= htmlspecialchars($filter_search, ENT_QUOTES,'UTF-8') ?>" placeholder="...">
    </div>
    <button type="submit" class="btn btn-primary">Lọc</button>
    <a href="?" class="btn btn-outline-secondary">Xóa lọc</a>
</form>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>STT</th><th>Mã phiếu</th><th>Xe</th><th>Khách hàng</th><th>KTV</th><th>Ngày vào</th><th>Trạng thái</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
                <?php if (empty($repairs)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Không có phiếu nào</td></tr>
                <?php else: ?>
                    <?php $stt = ($page - 1) * $per_page + 1; ?>
                    <?php foreach ($repairs as $r): ?>
                    <tr>
                        <td><?= $stt++ ?></td>
                        <td><span class="text-muted" style="font-size:12px">#<?= (int)$r['id'] ?></span></td>
                        <td>
                            <strong><?= htmlspecialchars($r['license_plate'], ENT_QUOTES,'UTF-8') ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($r['brand'].' '.($r['model']??''), ENT_QUOTES,'UTF-8') ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['customer_name'], ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['tech_name'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= htmlspecialchars($r['start_date'] ?? '—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                        <td style="white-space:nowrap">
                            <a href="/garage%20oto/admin/repair_detail.php?id=<?= (int)$r['id'] ?>" class="btn btn-outline-primary btn-sm">Chi tiết</a>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Xóa phiếu #<?= (int)$r['id'] ?>? Toàn bộ hạng mục và hóa đơn liên quan cũng sẽ bị xóa!')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="repair_id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total_pages > 1): ?>
    <div class="pagination" style="padding:12px 16px">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i ?>&status=<?= urlencode($filter_status) ?>&search=<?= urlencode($filter_search) ?>"
               class="btn btn-sm <?= $i===$page?'btn-primary':'btn-outline-secondary' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal tạo phiếu -->
<div class="modal-overlay" id="modal-create">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Tạo phiếu sửa chữa mới</span>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label>Xe *</label>
                    <select name="car_id" class="form-control" required>
                        <option value="">— Chọn xe —</option>
                        <?php foreach ($cars as $car): ?>
                            <option value="<?= (int)$car['id'] ?>">
                                <?= htmlspecialchars($car['license_plate'].' ('.$car['brand'].') — '.$car['owner'], ENT_QUOTES,'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Ngày tiếp nhận *</label>
                        <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Kỹ thuật viên</label>
                        <select name="assigned_to" class="form-control">
                            <option value="">— Chưa phân công —</option>
                            <?php foreach ($techs as $t): ?>
                                <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['full_name'], ENT_QUOTES,'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Ghi chú / Mô tả vấn đề</label>
                    <textarea name="note" class="form-control" rows="3" placeholder="Khách mô tả vấn đề..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Hủy</button>
                <button type="submit" class="btn btn-primary">Tạo phiếu</button>
            </div>
        </form>
    </div>
</div>

<?php render_layout_footer(); ?>
