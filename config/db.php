<?php
// Cấu hình kết nối cơ sở dữ liệu MySQL qua PDO
define('DB_HOST', 'localhost');
define('DB_NAME', 'garage_db');
define('DB_USER', 'root');
define('DB_PASS', '0945350630');
define('DB_CHARSET', 'utf8mb4');

// URL gốc của ứng dụng - điều chỉnh nếu cần
// Thư mục trên XAMPP: htdocs/garage oto/ → URL: /garage%20oto/
// Nếu dùng Apache Alias hoặc VirtualHost thì đổi lại cho phù hợp
define('BASE_URL', '/garage%20oto');

function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Không hiển thị lỗi SQL thô ra ngoài
            error_log("Lỗi kết nối CSDL: " . $e->getMessage());
            die("Không thể kết nối cơ sở dữ liệu. Vui lòng liên hệ quản trị viên.");
        }
    }
    return $pdo;
}
