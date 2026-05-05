<?php
/**
 * Hàm render phần đầu trang HTML (header + sidebar) dùng chung cho mọi trang
 * @param string $page_title   Tiêu đề hiển thị trên tab trình duyệt
 * @param string $active_link  Key của link đang active trong sidebar
 */
function render_layout_header(string $page_title = 'Gara Ô tô', string $active_link = ''): void {
    $role = $_SESSION['role'] ?? '';
    $name = htmlspecialchars($_SESSION['full_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $role_label = [
        'admin'       => 'Quản trị viên',
        'technician'  => 'Kỹ thuật viên',
        'customer'    => 'Khách hàng',
    ][$role] ?? $role;

    // Định nghĩa menu theo từng vai trò
    $menus = [];
    if ($role === 'admin') {
        $menus = [
            'section_main' => ['type' => 'section', 'label' => 'Tổng quan'],
            'admin_dashboard' => ['url' => '/garage%20oto/admin/dashboard.php', 'label' => 'Dashboard', 'icon' => '&#9632;'],
            'admin_timeline'  => ['url' => '/garage%20oto/admin/timeline.php',  'label' => 'Timeline sửa chữa', 'icon' => '&#9673;'],
            'section_mgmt'  => ['type' => 'section', 'label' => 'Quản lý'],
            'admin_users'     => ['url' => '/garage%20oto/admin/users.php',      'label' => 'Tài khoản',      'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>'],
            'admin_customers' => ['url' => '/garage%20oto/admin/customers.php',  'label' => 'Khách hàng',     'icon' => '&#9742;'],
            'admin_cars'      => ['url' => '/garage%20oto/admin/cars.php',       'label' => 'Xe',             'icon' => '&#9965;'],
            'admin_repairs'   => ['url' => '/garage%20oto/admin/repairs.php',    'label' => 'Sửa chữa',      'icon' => '&#9874;'],
            'section_finance'=> ['type' => 'section', 'label' => 'Tài chính & Kho'],
            'admin_invoices'  => ['url' => '/garage%20oto/admin/invoices.php',   'label' => 'Hóa đơn',       'icon' => '&#9783;'],
            'admin_services'  => ['url' => '/garage%20oto/admin/services.php',   'label' => 'Dịch vụ',       'icon' => '&#9881;'],
            'admin_parts'     => ['url' => '/garage%20oto/admin/parts.php',      'label' => 'Phụ tùng',      'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>'],
            'admin_reminders' => ['url' => '/garage%20oto/admin/reminders.php',  'label' => 'Nhắc bảo dưỡng','icon' => '&#9993;&#xFE0E;'],
        ];
    } elseif ($role === 'technician') {
        $menus = [
            'section_main' => ['type' => 'section', 'label' => 'Tổng quan'],
            'tech_dashboard' => ['url' => '/garage%20oto/tech/dashboard.php',    'label' => 'Dashboard',      'icon' => '&#9632;'],
            'section_work'   => ['type' => 'section', 'label' => 'Công việc'],
            'tech_repairs'   => ['url' => '/garage%20oto/tech/repairs.php',      'label' => 'Sửa chữa',      'icon' => '&#9874;'],
            'tech_parts'     => ['url' => '/garage%20oto/tech/parts_stock.php',  'label' => 'Kho phụ tùng',  'icon' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>'],
        ];
    } elseif ($role === 'customer') {
        $menus = [
            'section_main'   => ['type' => 'section', 'label' => 'Của tôi'],
            'cust_cars'      => ['url' => '/garage%20oto/customer/my-cars.php',    'label' => 'Xe của tôi',    'icon' => '&#9965;'],
            'cust_book'      => ['url' => '/garage%20oto/customer/book.php',       'label' => 'Đặt lịch sửa', 'icon' => '&#9997;'],
            'cust_repairs'   => ['url' => '/garage%20oto/customer/repairs.php',    'label' => 'Lịch sử sửa',  'icon' => '&#9874;'],
            'cust_invoices'  => ['url' => '/garage%20oto/customer/invoices.php',   'label' => 'Hóa đơn',      'icon' => '&#9783;'],
        ];
    }
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> - Gara Ô tô</title>
    <link rel="stylesheet" href="/garage%20oto/assets/css/style.css">
</head>
<body>
<div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v1H2a1 1 0 0 0-1 1v2a1 1 0 0 0 1 1h1v8a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9h1a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-2V4a2 2 0 0 0-2-2z" style="display:none"/>
                    <path d="M5 17H3a2 2 0 0 1-2-2v-3l3-6h14l3 6v3a2 2 0 0 1-2 2h-2"/>
                    <circle cx="7.5" cy="17.5" r="2.5"/>
                    <circle cx="16.5" cy="17.5" r="2.5"/>
                    <path d="M7.5 9h9"/>
                </svg>
            </div>
            <div>
                <span class="brand-name"><span class="brand-accent">Auto</span>Garage</span>
                <span class="brand-sub">Hệ thống quản lý </span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menus as $key => $item): ?>
                <?php if (isset($item['type']) && $item['type'] === 'section'): ?>
                    <div class="nav-section-title"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
                       class="nav-item <?= ($active_link === $key) ? 'active' : '' ?>">
                        <span class="nav-icon"><?= $item['icon'] ?></span>
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <span class="user-name"><?= $name ?></span>
            <span class="user-role"><?= htmlspecialchars($role_label, ENT_QUOTES, 'UTF-8') ?></span>
            <a href="/garage%20oto/logout.php" class="logout-link">Đăng xuất</a>
        </div>
    </aside>

    <!-- Nội dung chính -->
    <div class="main-content">
        <div class="topbar">
            <span class="topbar-title"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="page-content">
    <?php
}

/**
 * Đóng layout HTML
 */
function render_layout_footer(): void {
    ?>
        </div><!-- /page-content -->
    </div><!-- /main-content -->
</div><!-- /layout -->
<script src="/garage%20oto/assets/js/main.js"></script>
</body>
</html>
    <?php
}

/**
 * Hiển thị badge trạng thái sửa chữa
 */
function status_badge(string $status): string {
    $labels = ['pending' => 'Chờ xử lý', 'repairing' => 'Đang sửa', 'done' => 'Hoàn thành'];
    $label  = $labels[$status] ?? $status;
    return '<span class="badge badge-' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
}

/**
 * Hiển thị badge tồn kho phụ tùng
 */
function stock_badge(int $stock): string {
    if ($stock === 0)  return '<span class="stock-out">&#128308; Hết hàng</span>';
    if ($stock <= 5)   return '<span class="stock-low">&#9888; ' . $stock . '</span>';
    return '<span class="stock-ok">' . $stock . '</span>';
}

/**
 * Format tiền tệ VND
 */
function fmt_money(float $amount): string {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

/**
 * Hiển thị thông báo flash từ session
 */
function flash_message(): void {
    if (!empty($_SESSION['flash_success'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') . '</div>';
        unset($_SESSION['flash_success']);
    }
    if (!empty($_SESSION['flash_error'])) {
        echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') . '</div>';
        unset($_SESSION['flash_error']);
    }
}
