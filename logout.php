<?php
// Đăng xuất - xóa toàn bộ phiên làm việc và chuyển về trang đăng nhập
session_start();
session_destroy();
header('Location: /garage%20oto/login.php');
exit;
