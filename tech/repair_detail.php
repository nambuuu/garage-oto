<?php
// Tech repair detail - service_id/part_id riêng, note, assigned_to
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin', 'technician');

$pdo = get_db();
$id  = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /garage%20oto/tech/repairs.php'); exit; }

$error = '';
$success = '';

$stmt = $pdo->prepare("
    SELECT r.*, ca.license_plate, ca.brand, ca.model,
           cu.name AS customer_name,
           u.full_name AS tech_name
    FROM repairs r
    JOIN cars ca ON ca.id = r.car_id
    JOIN customers cu ON cu.id = r.customer_id
    LEFT JOIN users u ON u.id = r.assigned_to
    WHERE r.id = ?
");
$stmt->execute([$id]);
$repair = $stmt->fetch();
if (!$repair) { header('Location: /garage%20oto/tech/repairs.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $new_status = $_POST['status'] ?? '';
    if (in_array($new_status, ['pending','repairing','done'])) {
        $end_date = ($new_status === 'done') ? date('Y-m-d') : null;
        $pdo->prepare("UPDATE repairs SET status=?, end_date=? WHERE id=?")->execute([$new_status, $end_date, $id]);
        if ($new_status === 'done') {
            $pdo->prepare("INSERT INTO maintenance_reminders (car_id, customer_id, last_service_date, next_service_date, reminder_sent)
                           VALUES (?,?,CURDATE(),DATE_ADD(CURDATE(), INTERVAL 6 MONTH),0)")
                ->execute([$repair['car_id'], $repair['customer_id']]);
        }
        $success = 'Đã cập nhật trạng thái.';
        $stmt->execute([$id]);
        $repair = $stmt->fetch();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_item') {
    $item_type = $_POST['item_type'] ?? '';
    $item_id   = (int)($_POST['item_id'] ?? 0);
    $quantity  = max(1, (int)($_POST['quantity'] ?? 1));
    $price     = (float)str_replace(',', '', $_POST['price'] ?? '0');

    if (!$item_id || !in_array($item_type, ['service','part'])) {
        $error = 'Dữ liệu không hợp lệ.';
    } elseif ($item_type === 'part') {
        try {
            $pdo->beginTransaction();
            $stock_row = $pdo->prepare("SELECT stock FROM parts WHERE id = ? FOR UPDATE");
            $stock_row->execute([$item_id]);
            $stock = (int)$stock_row->fetchColumn();
            if ($stock < $quantity) {
                $pdo->rollBack();
                $error = "Không đủ tồn kho. Còn $stock.";
            } else {
                $pdo->prepare("UPDATE parts SET stock = stock - ? WHERE id = ?")->execute([$quantity, $item_id]);
                $pdo->prepare("INSERT INTO repair_items (repair_id, item_type, service_id, part_id, quantity, price) VALUES (?,?,NULL,?,?,?)")
                    ->execute([$id, 'part', $item_id, $quantity, $price]);
                $pdo->commit();
                $success = 'Đã thêm phụ tùng.';
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Lỗi khi cập nhật kho.';
        }
    } else {
        $pdo->prepare("INSERT INTO repair_items (repair_id, item_type, service_id, part_id, quantity, price) VALUES (?,?,?,NULL,?,?)")
            ->execute([$id, 'service', $item_id, $quantity, $price]);
        $success = 'Đã thêm dịch vụ.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_item') {
    $item_row_id = (int)($_POST['item_row_id'] ?? 0);
    $row = $pdo->prepare("SELECT * FROM repair_items WHERE id = ? AND repair_id = ?");
    $row->execute([$item_row_id, $id]);
    $row = $row->fetch();
    if ($row) {
        if ($row['item_type'] === 'part' && $row['part_id']) {
            $pdo->prepare("UPDATE parts SET stock = stock + ? WHERE id = ?")->execute([$row['quantity'], $row['part_id']]);
        }
        $pdo->prepare("DELETE FROM repair_items WHERE id = ?")->execute([$item_row_id]);
        $success = 'Đã xóa và hoàn kho.';
    }
}

$items = $pdo->prepare("
    SELECT ri.*, COALESCE(s.name, p.name) AS item_name
    FROM repair_items ri
    LEFT JOIN services s ON s.id = ri.service_id
    LEFT JOIN parts    p ON p.id = ri.part_id
    WHERE ri.repair_id = ? ORDER BY ri.id
");
$items->execute([$id]);
$items = $items->fetchAll();

$total_cost = array_reduce($items, fn($c, $i) => $c + ($i['quantity'] * $i['price']), 0);
$services   = $pdo->query("SELECT id, name, price FROM services ORDER BY name")->fetchAll();
$parts      = $pdo->query("SELECT id, name, price, stock FROM parts ORDER BY name")->fetchAll();

render_layout_header('Chi tiết sửa chữa #' . $id, 'tech_repairs');
?>

<div class="page-header">
    <h1 class="page-title">Phiếu #<?= (int)$repair['id'] ?></h1>
    <a href="/garage%20oto/tech/repairs.php" class="btn btn-outline-secondary">Quay lại</a>
</div>

<?php if ($error)   echo '<div class="alert alert-danger">'  . htmlspecialchars($error,   ENT_QUOTES,'UTF-8') . '</div>'; ?>
<?php if ($success) echo '<div class="alert alert-success">' . htmlspecialchars($success, ENT_QUOTES,'UTF-8') . '</div>'; ?>

<div class="two-col" style="margin-bottom:20px">
    <div class="card">
        <div class="card-header"><span class="card-title">Thông tin phiếu</span></div>
        <div class="card-body" style="font-size:14px">
            <p><span class="text-muted">Xe:</span> <strong><?= htmlspecialchars($repair['license_plate'], ENT_QUOTES,'UTF-8') ?></strong> — <?= htmlspecialchars($repair['brand'].' '.($repair['model']??''), ENT_QUOTES,'UTF-8') ?></p>
            <p><span class="text-muted">Khách hàng:</span> <?= htmlspecialchars($repair['customer_name'], ENT_QUOTES,'UTF-8') ?></p>
            <p><span class="text-muted">Ngày vào:</span> <?= htmlspecialchars($repair['start_date'] ?? '—', ENT_QUOTES,'UTF-8') ?></p>
            <p><span class="text-muted">Trạng thái:</span> <?= status_badge($repair['status']) ?></p>
            <?php if ($repair['note']): ?><p><span class="text-muted">Ghi chú:</span> <?= htmlspecialchars($repair['note'], ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Cập nhật trạng thái</span></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <div class="form-group">
                    <label>Trạng thái</label>
                    <select name="status" class="form-control">
                        <option value="pending"   <?= $repair['status']==='pending'  ?'selected':'' ?>>Chờ xử lý</option>
                        <option value="repairing" <?= $repair['status']==='repairing'?'selected':'' ?>>Đang sửa</option>
                        <option value="done"      <?= $repair['status']==='done'     ?'selected':'' ?>>Hoàn thành</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </form>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">Hạng mục</span><strong><?= fmt_money($total_cost) ?></strong></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Loại</th><th>Tên</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th><th>Xóa</th></tr></thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted">Chưa có hạng mục</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= $item['item_type']==='service'?'<span class="badge badge-info">Dịch vụ</span>':'<span class="badge badge-secondary">Phụ tùng</span>' ?></td>
                        <td><?= htmlspecialchars($item['item_name']??'—', ENT_QUOTES,'UTF-8') ?></td>
                        <td><?= (int)$item['quantity'] ?></td>
                        <td><?= fmt_money((float)$item['price']) ?></td>
                        <td><?= fmt_money((float)$item['quantity']*(float)$item['price']) ?></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="delete_item">
                                <input type="hidden" name="item_row_id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-xs" data-confirm="Xóa?">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Thêm hạng mục</span></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="add_item">
            <div class="form-row">
                <div class="form-group">
                    <label>Loại</label>
                    <select name="item_type" class="form-control" onchange="switchType(this.value)">
                        <option value="service">Dịch vụ</option>
                        <option value="part">Phụ tùng</option>
                    </select>
                </div>
                <div class="form-group" id="grp_s">
                    <label>Dịch vụ</label>
                    <select name="item_id" id="sel_s" class="form-control" onchange="fillPrice(this)">
                        <option value="">— Chọn —</option>
                        <?php foreach ($services as $sv): ?>
                            <option value="<?= (int)$sv['id'] ?>" data-price="<?= (float)$sv['price'] ?>"><?= htmlspecialchars($sv['name'], ENT_QUOTES,'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" id="grp_p" style="display:none">
                    <label>Phụ tùng</label>
                    <select name="item_id" id="sel_p" class="form-control" onchange="fillPrice(this)">
                        <option value="">— Chọn —</option>
                        <?php foreach ($parts as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" data-price="<?= (float)$p['price'] ?>" data-stock="<?= (int)$p['stock'] ?>">
                                <?= htmlspecialchars($p['name'], ENT_QUOTES,'UTF-8') ?> (tồn: <?= (int)$p['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Số lượng</label><input type="number" name="quantity" class="form-control" min="1" value="1"></div>
                <div class="form-group"><label>Đơn giá</label><input type="number" name="price" id="item_price" class="form-control" min="0" step="1000" value="0"></div>
            </div>
            <button type="submit" class="btn btn-success">Thêm vào phiếu</button>
        </form>
    </div>
</div>
<script>
function switchType(t){
    var gs=document.getElementById('grp_s'),gp=document.getElementById('grp_p');
    var ss=document.getElementById('sel_s'),sp=document.getElementById('sel_p');
    if(t==='service'){gs.style.display='';gp.style.display='none';ss.name='item_id';sp.name='';}
    else{gs.style.display='none';gp.style.display='';ss.name='';sp.name='item_id';}
}
function fillPrice(s){var o=s.options[s.selectedIndex];if(o)document.getElementById('item_price').value=o.dataset.price||0;}
</script>
<?php render_layout_footer(); ?>
