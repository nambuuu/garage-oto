<?php
/**
 * Script tạo mật khẩu bcrypt - Chạy 1 lần để lấy hash cho dữ liệu mẫu
 * Truy cập: http://localhost/garage%20oto/make_password.php
 * XÓA FILE NÀY SAU KHI SỬ DỤNG
 */
$passwords = ['admin123', 'tech123', 'cust123'];
foreach ($passwords as $p) {
    echo "<p><strong>$p</strong> → " . password_hash($p, PASSWORD_BCRYPT) . "</p>";
}
