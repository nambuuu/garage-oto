<?php
// Timeline sửa chữa - lọc theo trạng thái, ngày, khách hàng
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/layout.php';
require_role('admin');

$pdo = get_db();

// --- Đọc bộ lọc từ GET ---
$filter_status   = $_GET['status']      ?? '';
$filter_date_from= trim($_GET['date_from'] ?? '');
$filter_date_to  = trim($_GET['date_to']   ?? '');
$filter_customer = (int)($_GET['customer_id'] ?? 0);

// --- Xây dựng WHERE ---
$where  = "WHERE 1=1";
$params = [];

if ($filter_status !== '') {
    $where   .= " AND r.status = ?";
    $params[] = $filter_status;
}
if ($filter_date_from !== '') {
    $where   .= " AND r.start_date >= ?";
    $params[] = $filter_date_from;
}
if ($filter_date_to !== '') {
    $where   .= " AND r.start_date <= ?";
    $params[] = $filter_date_to;
}
if ($filter_customer > 0) {
    $where   .= " AND r.customer_id = ?";
    $params[] = $filter_customer;
}

// --- Lấy dữ liệu phiếu sửa chữa ---
$stmt = $pdo->prepare("
    SELECT r.id, r.status, r.start_date, r.end_date, r.note,
           ca.license_plate, ca.brand, ca.model,
           cu.id AS customer_id, cu.name AS customer_name,
           u.full_name AS tech_name
    FROM repairs r
    JOIN cars ca ON ca.id = r.car_id
    JOIN customers cu ON cu.id = r.customer_id
    LEFT JOIN users u ON u.id = r.assigned_to
    $where
    ORDER BY r.start_date DESC, r.id DESC
");
$stmt->execute($params);
$repairs = $stmt->fetchAll();

// --- Danh sách khách hàng cho dropdown ---
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();

// --- Nhóm phiếu theo ngày ---
$grouped = [];
foreach ($repairs as $r) {
    $day = $r['start_date'] ?? 'Chưa xác định';
    $grouped[$day][] = $r;
}

// --- Đếm theo trạng thái (để hiển thị badge tổng) ---
$count_pending   = 0;
$count_repairing = 0;
$count_done      = 0;
foreach ($repairs as $r) {
    if ($r['status'] === 'pending')   $count_pending++;
    if ($r['status'] === 'repairing') $count_repairing++;
    if ($r['status'] === 'done')      $count_done++;
}

$has_filter = ($filter_status !== '' || $filter_date_from !== '' || $filter_date_to !== '' || $filter_customer > 0);

render_layout_header('Timeline sửa chữa', 'admin_timeline');
?>

<div class="page-header">
    <h1 class="page-title">📅 Timeline sửa chữa</h1>
    <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;font-size:13px">
        <span class="tl-legend pending">⬤ Chờ xử lý <strong><?= $count_pending ?></strong></span>
        <span class="tl-legend repairing">⬤ Đang sửa <strong><?= $count_repairing ?></strong></span>
        <span class="tl-legend done">⬤ Hoàn thành <strong><?= $count_done ?></strong></span>
    </div>
</div>

<!-- ===== BỘ LỌC ===== -->
<form method="GET" class="tl-filter-bar" id="filterForm">
    <!-- Trạng thái -->
    <div class="tl-filter-group">
        <label class="tl-filter-label">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></svg>
            Trạng thái
        </label>
        <div class="tl-status-chips">
            <a href="?<?= http_build_query(array_merge($_GET, ['status'=>'','page'=>1])) ?>"
               class="tl-chip <?= $filter_status==='' ? 'active' : '' ?>">Tất cả</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['status'=>'pending','page'=>1])) ?>"
               class="tl-chip pending <?= $filter_status==='pending' ? 'active' : '' ?>">⏳ Chờ xử lý</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['status'=>'repairing','page'=>1])) ?>"
               class="tl-chip repairing <?= $filter_status==='repairing' ? 'active' : '' ?>">🔧 Đang sửa</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['status'=>'done','page'=>1])) ?>"
               class="tl-chip done <?= $filter_status==='done' ? 'active' : '' ?>">✅ Hoàn thành</a>
        </div>
    </div>

    <!-- Khoảng ngày -->
    <div class="tl-filter-group">
        <label class="tl-filter-label">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Ngày vào
        </label>
        <div style="display:flex;gap:6px;align-items:center">
            <input type="date" name="date_from" class="form-control tl-date-input"
                   value="<?= htmlspecialchars($filter_date_from, ENT_QUOTES,'UTF-8') ?>"
                   placeholder="Từ ngày" title="Từ ngày">
            <span style="color:var(--text-muted);font-size:12px">→</span>
            <input type="date" name="date_to" class="form-control tl-date-input"
                   value="<?= htmlspecialchars($filter_date_to, ENT_QUOTES,'UTF-8') ?>"
                   placeholder="Đến ngày" title="Đến ngày">
        </div>
    </div>

    <!-- Khách hàng -->
    <div class="tl-filter-group">
        <label class="tl-filter-label">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Khách hàng
        </label>
        <select name="customer_id" class="form-control tl-select" onchange="this.form.submit()">
            <option value="0">— Tất cả khách —</option>
            <?php foreach ($customers as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $filter_customer===$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['name'], ENT_QUOTES,'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Nút hành động -->
    <div class="tl-filter-actions">
        <!-- status được giữ qua hidden nếu chọn từ chip link -->
        <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status, ENT_QUOTES,'UTF-8') ?>">
        <button type="submit" class="btn btn-primary btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            Lọc
        </button>
        <?php if ($has_filter): ?>
        <a href="?" class="btn btn-outline-secondary btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            Xóa lọc
        </a>
        <?php endif; ?>
    </div>
</form>

<?php if ($has_filter): ?>
<div class="tl-active-filters">
    <span class="tl-filter-badge-label">Đang lọc:</span>
    <?php if ($filter_status !== ''): ?>
        <?php $sl = ['pending'=>'⏳ Chờ xử lý','repairing'=>'🔧 Đang sửa','done'=>'✅ Hoàn thành']; ?>
        <span class="tl-filter-badge status-<?= $filter_status ?>">
            <?= $sl[$filter_status] ?? $filter_status ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['status'=>''])) ?>" class="tl-filter-badge-close">×</a>
        </span>
    <?php endif; ?>
    <?php if ($filter_date_from !== '' || $filter_date_to !== ''): ?>
        <span class="tl-filter-badge">
            📅 <?= htmlspecialchars($filter_date_from ?: '...', ENT_QUOTES,'UTF-8') ?>
            → <?= htmlspecialchars($filter_date_to ?: '...', ENT_QUOTES,'UTF-8') ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['date_from'=>'','date_to'=>''])) ?>" class="tl-filter-badge-close">×</a>
        </span>
    <?php endif; ?>
    <?php if ($filter_customer > 0):
        $cname = '';
        foreach ($customers as $c) { if ($c['id'] == $filter_customer) { $cname = $c['name']; break; } }
    ?>
        <span class="tl-filter-badge">
            👤 <?= htmlspecialchars($cname, ENT_QUOTES,'UTF-8') ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['customer_id'=>0])) ?>" class="tl-filter-badge-close">×</a>
        </span>
    <?php endif; ?>
    <span class="tl-result-count"><?= count($repairs) ?> phiếu</span>
</div>
<?php endif; ?>

<!-- ===== TIMELINE ===== -->
<?php if (empty($repairs)): ?>
    <div class="empty-state" style="margin-top:32px">
        <div class="empty-icon">🔍</div>
        <p>Không tìm thấy phiếu nào phù hợp với bộ lọc.</p>
        <a href="?" class="btn btn-outline-secondary" style="margin-top:12px">Xóa bộ lọc</a>
    </div>
<?php else: ?>
    <div class="timeline" id="timelineContainer">
        <?php foreach ($grouped as $date => $items): ?>
        <!-- Nhóm ngày -->
        <div class="tl-day-group">
            <div class="tl-day-header">
                <span class="tl-day-dot"></span>
                <span class="tl-day-label">
                    <?php
                    if ($date === 'Chưa xác định') {
                        echo 'Chưa xác định';
                    } else {
                        $ts = strtotime($date);
                        $days = ['Chủ nhật','Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7'];
                        echo $days[date('w', $ts)] . ', ' . date('d/m/Y', $ts);
                    }
                    ?>
                </span>
                <span class="tl-day-count"><?= count($items) ?> phiếu</span>
            </div>

            <?php foreach ($items as $r): ?>
            <div class="timeline-item tl-item-<?= htmlspecialchars($r['status'], ENT_QUOTES,'UTF-8') ?>">
                <div class="timeline-dot <?= htmlspecialchars($r['status'], ENT_QUOTES,'UTF-8') ?>"></div>
                <div class="timeline-card tl-card-enhanced">
                    <div class="tl-card-top">
                        <div class="tl-card-title-row">
                            <a href="/garage%20oto/admin/repair_detail.php?id=<?= (int)$r['id'] ?>" class="tl-repair-link">
                                <span class="tl-repair-id">#<?= (int)$r['id'] ?></span>
                                <?= htmlspecialchars($r['license_plate'], ENT_QUOTES,'UTF-8') ?>
                                <span class="tl-car-model"><?= htmlspecialchars($r['brand'].' '.($r['model']??''), ENT_QUOTES,'UTF-8') ?></span>
                            </a>
                            <?= status_badge($r['status']) ?>
                        </div>
                        <a href="/garage%20oto/admin/repair_detail.php?id=<?= (int)$r['id'] ?>"
                           class="btn btn-outline-primary btn-xs tl-detail-btn">Chi tiết →</a>
                    </div>
                    <div class="tl-card-meta">
                        <span class="tl-meta-item">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <?= htmlspecialchars($r['customer_name'], ENT_QUOTES,'UTF-8') ?>
                        </span>
                        <?php if ($r['tech_name']): ?>
                        <span class="tl-meta-item">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            KTV: <?= htmlspecialchars($r['tech_name'], ENT_QUOTES,'UTF-8') ?>
                        </span>
                        <?php endif; ?>
                        <?php if ($r['end_date']): ?>
                        <span class="tl-meta-item">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            Xong: <?= htmlspecialchars($r['end_date'], ENT_QUOTES,'UTF-8') ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($r['note']): ?>
                    <div class="tl-card-note"><?= htmlspecialchars($r['note'], ENT_QUOTES,'UTF-8') ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- ===== CSS INLINE (chỉ cho trang này) ===== -->
<style>
/* --- Legend --- */
.tl-legend { display:inline-flex; align-items:center; gap:6px; font-size:13px; color:var(--text-muted); }
.tl-legend.pending   { color:#d97706; }
.tl-legend.repairing { color:#2563eb; }
.tl-legend.done      { color:#059669; }
.tl-legend strong    { color:var(--text); }

/* --- Filter bar --- */
.tl-filter-bar {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 16px 20px;
    margin-bottom: 12px;
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    align-items: flex-end;
    box-shadow: var(--shadow);
}
.tl-filter-group { display:flex; flex-direction:column; gap:8px; }
.tl-filter-label {
    display:inline-flex; align-items:center; gap:5px;
    font-size:12px; font-weight:600; color:var(--text-muted);
    text-transform:uppercase; letter-spacing:.05em;
}
.tl-date-input { width:130px; }
.tl-select     { min-width:180px; }
.tl-filter-actions { display:flex; gap:6px; align-items:flex-end; padding-bottom:1px; }

/* --- Status chips --- */
.tl-status-chips { display:flex; gap:6px; flex-wrap:wrap; }
.tl-chip {
    display:inline-flex; align-items:center; gap:4px;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px; font-weight:500;
    border: 1px solid var(--border-dark);
    color: var(--text-muted);
    background: var(--surface);
    text-decoration: none;
    transition: all .15s;
}
.tl-chip:hover { text-decoration:none; background:#f3f4f6; border-color:#9ca3af; }
.tl-chip.active            { background:#111827; color:#fff; border-color:#111827; }
.tl-chip.pending.active    { background:#d97706; border-color:#d97706; color:#fff; }
.tl-chip.repairing.active  { background:#2563eb; border-color:#2563eb; color:#fff; }
.tl-chip.done.active       { background:#059669; border-color:#059669; color:#fff; }

/* --- Active filter badges --- */
.tl-active-filters {
    display:flex; align-items:center; gap:8px; flex-wrap:wrap;
    margin-bottom:14px; font-size:13px;
}
.tl-filter-badge-label { color:var(--text-muted); font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.05em; }
.tl-filter-badge {
    display:inline-flex; align-items:center; gap:5px;
    padding:3px 10px; border-radius:20px;
    background:#f3f4f6; border:1px solid var(--border);
    font-size:12px; color:var(--text);
}
.tl-filter-badge.status-pending   { background:#FFF3CD; border-color:#f59e0b; color:#856404; }
.tl-filter-badge.status-repairing { background:#CCE5FF; border-color:#3b82f6; color:#004085; }
.tl-filter-badge.status-done      { background:#D4EDDA; border-color:#10b981; color:#155724; }
.tl-filter-badge-close {
    color:inherit; opacity:.6; font-size:14px; line-height:1;
    text-decoration:none; font-weight:600; margin-left:2px;
}
.tl-filter-badge-close:hover { opacity:1; text-decoration:none; }
.tl-result-count { margin-left:auto; color:var(--text-muted); font-size:12px; }

/* --- Day group header --- */
.tl-day-group { margin-bottom:4px; }
.tl-day-header {
    display:flex; align-items:center; gap:10px;
    padding: 6px 0 10px 0;
    position: relative;
}
.tl-day-dot {
    position:absolute; left:-25px; top:50%; transform:translateY(-50%);
    width:14px; height:14px; border-radius:50%;
    background: var(--primary); border:2px solid var(--surface);
    box-shadow: 0 0 0 2px var(--primary);
    flex-shrink:0;
}
.tl-day-label {
    font-size:13px; font-weight:700; color:var(--text);
    padding: 4px 12px;
    background: var(--primary-light);
    color: var(--primary);
    border-radius: 20px;
}
.tl-day-count {
    font-size:11px; color:var(--text-muted);
    background:#f3f4f6; padding:2px 8px; border-radius:20px;
}

/* --- Enhanced timeline card --- */
.tl-card-enhanced { padding:14px 16px; }
.tl-card-top {
    display:flex; align-items:flex-start; justify-content:space-between; gap:12px;
    margin-bottom:8px;
}
.tl-card-title-row { display:flex; align-items:center; gap:8px; flex-wrap:wrap; flex:1; }
.tl-repair-link {
    display:inline-flex; align-items:center; gap:6px;
    font-weight:600; font-size:14px; color:var(--text); text-decoration:none;
}
.tl-repair-link:hover { color:var(--primary); text-decoration:none; }
.tl-repair-id { color:var(--text-muted); font-weight:400; font-size:13px; }
.tl-car-model  { color:var(--text-muted); font-weight:400; font-size:13px; }
.tl-detail-btn { flex-shrink:0; }

/* --- Card meta row --- */
.tl-card-meta { display:flex; align-items:center; gap:14px; flex-wrap:wrap; }
.tl-meta-item {
    display:inline-flex; align-items:center; gap:4px;
    font-size:12px; color:var(--text-muted);
}
.tl-meta-item svg { opacity:.6; flex-shrink:0; }

/* --- Note --- */
.tl-card-note {
    margin-top:8px; padding:6px 10px;
    background:#f9fafb; border-radius:6px; border-left:3px solid var(--border-dark);
    font-size:12px; color:var(--text-muted); font-style:italic;
}

/* --- Item color accent --- */
.tl-item-pending   .timeline-card { border-left:3px solid #f59e0b; }
.tl-item-repairing .timeline-card { border-left:3px solid #3b82f6; }
.tl-item-done      .timeline-card { border-left:3px solid #10b981; }
</style>

<?php render_layout_footer(); ?>
