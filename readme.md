
# 🚗 Hệ thống Quản lý Garage Ô tô — Phiên bản Nâng Cao
**Auto Garage Management System — Advanced Edition**

> Đây là tài liệu đặc tả nâng cao dành cho đội phát triển Antigravity.  
> Hệ thống có **3 vai trò (roles)**: Admin · Kỹ thuật viên · Khách hàng  
> Bao gồm toàn bộ chức năng nâng cao theo **Mục 14** và **Mục 15** của đề bài.

---

## 📐 Tổng quan kiến trúc

```
┌─────────────────────────────────────────────────────────┐
│                   GARAGE MANAGEMENT SYSTEM              │
├─────────────┬──────────────────────┬────────────────────┤
│   ADMIN     │   KỸ THUẬT VIÊN      │   KHÁCH HÀNG       │
│  (Quản trị) │  (Technician)        │  (Customer Portal) │
├─────────────┼──────────────────────┼────────────────────┤
│ Toàn quyền  │ Xem & cập nhật       │ Xem xe & lịch sử   │
│ hệ thống    │ lịch sửa chữa        │ của bản thân       │
└─────────────┴──────────────────────┴────────────────────┘
```

**Stack công nghệ:** PHP · MySQL · HTML / CSS · JavaScript

---

## 👥 Phân quyền người dùng (Role-based Access Control)

### Bảng `users` — Người dùng hệ thống

| Cột | Kiểu dữ liệu | Ghi chú |
|-----|-------------|---------|
| `id` | INT AUTO_INCREMENT | PRIMARY KEY |
| `username` | VARCHAR(80) | UNIQUE NOT NULL |
| `password` | VARCHAR(255) | Bcrypt hash |
| `role` | ENUM('admin','technician','customer') | Vai trò |
| `customer_id` | INT | FK → customers(id), NULL nếu không phải khách hàng |
| `full_name` | VARCHAR(100) | Tên hiển thị |
| `email` | VARCHAR(100) | Email đăng nhập |
| `created_at` | DATETIME | Thời gian tạo tài khoản |
| `is_active` | TINYINT(1) | 1 = đang hoạt động, 0 = bị khóa |

### Ma trận phân quyền chi tiết

| Chức năng | Admin | Kỹ thuật viên | Khách hàng |
|-----------|:-----:|:-------------:|:----------:|
| Quản lý tài khoản người dùng | ✅ | ❌ | ❌ |
| Phân quyền / khóa tài khoản | ✅ | ❌ | ❌ |
| CRUD khách hàng | ✅ | Chỉ xem | Xem bản thân |
| CRUD xe | ✅ | Chỉ xem | Xem xe bản thân |
| CRUD dịch vụ | ✅ | Chỉ xem | ❌ |
| CRUD phụ tùng & tồn kho | ✅ | Xem + cập nhật tồn kho | ❌ |
| Tạo lịch sửa chữa | ✅ | ✅ | ✅ (đặt lịch) |
| Cập nhật trạng thái sửa chữa | ✅ | ✅ | ❌ |
| Thêm dịch vụ / phụ tùng vào lần sửa | ✅ | ✅ | ❌ |
| Trừ tồn kho phụ tùng | ✅ | ✅ (tự động) | ❌ |
| Xuất hóa đơn | ✅ | ✅ | Xem hóa đơn của mình |
| Dashboard thống kê | ✅ | Xem giới hạn | ❌ |
| Xem lịch sử sửa chữa của xe | ✅ | ✅ | Chỉ xe của mình |
| Xem timeline lịch sửa | ✅ | ✅ | ❌ |
| Nhận nhắc nhở bảo dưỡng | ✅ | ✅ (gửi đi) | ✅ (nhận) |

---

## 🔐 Module xác thực (Authentication)

### Luồng đăng nhập
```
[Trang login] → Nhập username + password
             → Kiểm tra bcrypt hash
             → Lưu SESSION: user_id, role, full_name
             → Redirect theo role:
                • admin       → /admin/dashboard.php
                • technician  → /tech/repairs.php
                • customer    → /customer/my-cars.php
```

### Bảo vệ route (auth_guard)
Mỗi file PHP cần include `auth_guard.php` ở đầu:

```php
// auth_guard.php
session_start();
function require_role(...$roles) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
    if (!in_array($_SESSION['role'], $roles)) {
        http_response_code(403);
        include '403.php';
        exit;
    }
}
```

Ví dụ sử dụng trong từng trang:
```php
// Chỉ admin truy cập được
require_role('admin');

// Admin hoặc kỹ thuật viên
require_role('admin', 'technician');

// Cả 3 roles nhưng khách hàng chỉ thấy dữ liệu của mình
require_role('admin', 'technician', 'customer');
```

---

## 📋 Mục 14 — Bài tập nâng cao: Đặc tả chi tiết

---

### ✅ Nâng cao 1 — Mô hình Master–Detail (một lần sửa, nhiều dịch vụ & phụ tùng)

#### Mô tả nghiệp vụ
Một lần sửa chữa (`repairs`) là bản ghi **master**.  
Mỗi dịch vụ hoặc phụ tùng được thêm vào là một dòng **detail** trong `repair_items`.

#### Luồng thao tác (UI)
```
[Trang chi tiết lịch sửa]
  ├── Thông tin master: xe, khách hàng, ngày, trạng thái
  └── Bảng repair_items (detail):
        ├── [Thêm dịch vụ] → Chọn service từ dropdown → Nhập số lượng → Lưu
        ├── [Thêm phụ tùng] → Chọn part từ dropdown → Nhập số lượng → Lưu
        └── [Xóa item] → Xóa dòng + hoàn trả tồn kho nếu là phụ tùng
```

#### API endpoints (PHP)
| Method | Endpoint | Mô tả | Role |
|--------|----------|-------|------|
| GET | `repairs/detail.php?id={repair_id}` | Xem master + tất cả detail | Admin, Tech |
| POST | `repair_items/add.php` | Thêm 1 dịch vụ hoặc phụ tùng | Admin, Tech |
| POST | `repair_items/delete.php` | Xóa 1 item | Admin, Tech |

#### Cấu trúc bảng `repair_items` (đầy đủ)

| Cột | Kiểu dữ liệu | Ghi chú |
|-----|-------------|---------|
| `id` | INT AUTO_INCREMENT | PRIMARY KEY |
| `repair_id` | INT | FK → repairs(id) ON DELETE CASCADE |
| `service_id` | INT NULL | FK → services(id) |
| `part_id` | INT NULL | FK → parts(id) |
| `quantity` | INT | Số lượng, >= 1 |
| `price` | DECIMAL(12,2) | Snapshot giá tại thời điểm thêm |
| `item_type` | ENUM('service','part') | Loại item để phân biệt nhanh |

> ⚠️ **Ràng buộc:** Chỉ một trong `service_id` hoặc `part_id` được có giá trị, cái còn lại phải NULL. Kiểm tra ở server trước khi INSERT.

---

### ✅ Nâng cao 2 — Tính tổng tiền hóa đơn tự động

#### Truy vấn SQL chính
```sql
-- Tính tổng tiền cho một lần sửa
SELECT 
    r.id AS repair_id,
    c.name AS customer_name,
    ca.license_plate,
    SUM(ri.quantity * ri.price) AS total_amount
FROM repairs r
JOIN customers c ON r.customer_id = c.id
JOIN cars ca ON r.car_id = ca.id
JOIN repair_items ri ON ri.repair_id = r.id
WHERE r.id = ?
GROUP BY r.id;
```

#### Luồng tạo hóa đơn
```
[Lịch sửa trạng thái "done"]
  → Admin/Tech nhấn [Xuất hóa đơn]
  → Hệ thống tự động:
      1. Chạy truy vấn SUM(quantity * price)
      2. INSERT INTO invoices (repair_id, date, total) VALUES (?, NOW(), ?)
      3. Hiển thị trang hóa đơn để in / PDF
```

#### Cấu trúc bảng `invoices` (mở rộng)

| Cột | Kiểu dữ liệu | Ghi chú |
|-----|-------------|---------|
| `id` | INT AUTO_INCREMENT | PRIMARY KEY |
| `repair_id` | INT | FK → repairs(id), UNIQUE |
| `date` | DATETIME | Ngày giờ xuất hóa đơn |
| `total` | DECIMAL(12,2) | Tổng tiền (auto-calculated) |
| `discount` | DECIMAL(12,2) | Giảm giá (nếu có), mặc định 0 |
| `final_total` | DECIMAL(12,2) | `total - discount` |
| `notes` | TEXT NULL | Ghi chú thêm trên hóa đơn |
| `created_by` | INT | FK → users(id) — ai xuất hóa đơn |

#### Giao diện hóa đơn cần hiển thị
- Tên garage, địa chỉ, logo
- Thông tin khách hàng + xe (biển số, hãng, dòng xe)
- Bảng chi tiết: tên dịch vụ/phụ tùng · số lượng · đơn giá · thành tiền
- Tổng cộng, giảm giá (nếu có), **Tổng thanh toán**
- Nút in trang / xuất PDF (dùng `window.print()` hoặc thư viện)

---

### ✅ Nâng cao 3 — Trừ tồn kho phụ tùng tự động

#### Nghiệp vụ
Khi kỹ thuật viên thêm một phụ tùng vào `repair_items`, hệ thống phải:
1. Kiểm tra `stock` trong bảng `parts` còn đủ số lượng không
2. Nếu đủ → trừ kho, INSERT vào `repair_items`
3. Nếu không đủ → báo lỗi, không cho thêm

#### PHP logic (transaction)
```php
// Dùng transaction để đảm bảo toàn vẹn dữ liệu
$pdo->beginTransaction();
try {
    // Kiểm tra tồn kho
    $stmt = $pdo->prepare("SELECT stock FROM parts WHERE id = ? FOR UPDATE");
    $stmt->execute([$part_id]);
    $part = $stmt->fetch();

    if ($part['stock'] < $quantity) {
        throw new Exception("Không đủ hàng trong kho. Còn lại: " . $part['stock']);
    }

    // Trừ kho
    $pdo->prepare("UPDATE parts SET stock = stock - ? WHERE id = ?")
        ->execute([$quantity, $part_id]);

    // Thêm vào repair_items
    $pdo->prepare("INSERT INTO repair_items 
        (repair_id, part_id, quantity, price, item_type) 
        VALUES (?, ?, ?, (SELECT price FROM parts WHERE id = ?), 'part')")
        ->execute([$repair_id, $part_id, $quantity, $part_id]);

    $pdo->commit();
    // Thành công
} catch (Exception $e) {
    $pdo->rollBack();
    // Trả về thông báo lỗi
}
```

#### Cảnh báo tồn kho thấp
- Khi `stock <= 5`: hiển thị badge **⚠️ Sắp hết** màu cam trong danh sách phụ tùng
- Khi `stock = 0`: hiển thị badge **🔴 Hết hàng**, không cho thêm vào repair
- Dashboard admin hiển thị danh sách phụ tùng có `stock <= 5`

---

### ✅ Nâng cao 4 — Trang lọc và tìm kiếm lịch sửa chữa

#### Bộ lọc hỗ trợ
| Bộ lọc | Kiểu | Ví dụ |
|--------|------|-------|
| Trạng thái | Dropdown | Chờ xử lý / Đang sửa / Hoàn thành |
| Ngày nhận xe | Date range | Từ ngày — Đến ngày |
| Khách hàng | Text search | Tên hoặc số điện thoại |
| Biển số xe | Text search | Biển số |
| Kỹ thuật viên phụ trách | Dropdown | (nếu có field `assigned_to`) |

#### Query SQL mẫu (có filter động)
```sql
SELECT r.id, c.name, ca.license_plate, r.start_date, r.end_date, r.status
FROM repairs r
JOIN customers c ON r.customer_id = c.id
JOIN cars ca ON r.car_id = ca.id
WHERE 1=1
  AND (r.status = :status OR :status IS NULL)
  AND (r.start_date >= :date_from OR :date_from IS NULL)
  AND (r.start_date <= :date_to OR :date_to IS NULL)
  AND (c.name LIKE :search OR c.phone LIKE :search OR :search IS NULL)
ORDER BY r.start_date DESC
LIMIT :limit OFFSET :offset;
```

#### Phân trang (Pagination)
- Mặc định hiển thị 20 bản ghi / trang
- Hiển thị tổng số kết quả: "Tìm thấy X lịch sửa"
- Nút Previous / Next và nhảy đến trang

---

## 🏆 Mục 15 — Bài tập nâng cao mức giỏi: Đặc tả chi tiết

---

### ⭐ Mức giỏi 1 — Phân quyền Admin · Kỹ thuật viên · Khách hàng

*(Xem toàn bộ đặc tả ở phần đầu tài liệu — Ma trận phân quyền)*

#### Portal Khách hàng — Chức năng cụ thể

Sau khi đăng nhập với role `customer`, khách hàng thấy:

**Trang "Xe của tôi" (`/customer/my-cars.php`)**
- Danh sách tất cả xe đã đăng ký (chỉ xe của chính họ)
- Nhấn vào xe → xem toàn bộ lịch sử sửa chữa của xe đó

**Trang "Đặt lịch sửa" (`/customer/book.php`)**
- Chọn xe (từ danh sách xe của mình)
- Chọn ngày mong muốn
- Mô tả vấn đề (trường `note`)
- Sau khi gửi → lịch sửa được tạo với `status = 'pending'`
- Garage sẽ xác nhận và liên hệ lại

**Trang "Lịch sửa của tôi" (`/customer/repairs.php`)**
- Xem tất cả lịch sửa với trạng thái hiện tại
- Badge màu theo trạng thái: 🟡 Chờ xử lý · 🔵 Đang sửa · 🟢 Hoàn thành
- Nhấn vào lịch → xem chi tiết dịch vụ / phụ tùng đã sử dụng

**Trang "Hóa đơn của tôi" (`/customer/invoices.php`)**
- Danh sách hóa đơn đã xuất
- Xem chi tiết + in hóa đơn

---

### ⭐ Mức giỏi 2 — Dashboard thống kê

#### Admin Dashboard (`/admin/dashboard.php`)

**Thẻ KPI (Key Performance Indicators)**

| Thẻ | Dữ liệu | SQL |
|-----|---------|-----|
| Tổng doanh thu tháng này | SUM(final_total) từ invoices | `WHERE MONTH(date) = MONTH(NOW())` |
| Số xe đang sửa | COUNT | `WHERE status = 'repairing'` |
| Số lịch chờ xử lý | COUNT | `WHERE status = 'pending'` |
| Phụ tùng sắp hết hàng | COUNT | `WHERE stock <= 5` |

**Biểu đồ doanh thu (Chart.js hoặc ApexCharts)**
- Doanh thu theo tháng (12 tháng gần nhất) — dạng Line chart
- Top 5 dịch vụ được sử dụng nhiều nhất — dạng Bar chart
- Tỷ lệ trạng thái lịch sửa — dạng Pie/Donut chart

**Bảng hoạt động gần đây**
- 10 lịch sửa mới nhất với trạng thái
- 5 hóa đơn vừa xuất
- Danh sách phụ tùng tồn kho thấp (stock <= 5) kèm nút "Nhập thêm"

#### Kỹ thuật viên Dashboard (`/tech/dashboard.php`)

- Lịch sửa được giao hôm nay
- Danh sách xe đang trong xưởng (status = 'repairing')
- Phụ tùng cần dùng trong ngày

---

### ⭐ Mức giỏi 3 — Timeline lịch sửa chữa

#### Mô tả
Trang hiển thị trực quan tất cả lịch sửa dưới dạng **Gantt-style timeline** theo trục thời gian.

#### Cấu trúc dữ liệu cho timeline
```sql
SELECT 
    r.id,
    ca.license_plate,
    c.name AS customer_name,
    r.start_date,
    r.end_date,
    r.status,
    DATEDIFF(r.end_date, r.start_date) AS duration_days
FROM repairs r
JOIN cars ca ON r.car_id = ca.id
JOIN customers c ON r.customer_id = c.id
WHERE r.start_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
ORDER BY r.start_date ASC;
```

#### Giao diện timeline
```
THÁNG 6/2025
─────────────────────────────────────────────────────
      01  02  03  04  05  06  07  08  09  10 ...
51A-  [════════════] Đang sửa
      Toyota Camry - Nguyễn Văn A
─────────────────────────────────────────────────────
30B-  [══] Hoàn thành
      Honda Civic - Trần Thị B
─────────────────────────────────────────────────────
72C-        [═══════════════] Đang sửa
      Mazda CX5 - Lê Văn C
─────────────────────────────────────────────────────
```

#### Màu sắc theo trạng thái
- 🟡 `pending` — màu vàng
- 🔵 `repairing` — màu xanh dương
- 🟢 `done` — màu xanh lá

#### Thư viện gợi ý
- [FullCalendar.js](https://fullcalendar.io/) với chế độ `timeline`
- Hoặc tự xây bằng CSS Grid + JS thuần

---

### ⭐ Mức giỏi 4 — Nhắc lịch bảo dưỡng định kỳ

#### Nghiệp vụ
Sau mỗi lần sửa chữa hoàn thành, hệ thống ghi nhận ngày bảo dưỡng tiếp theo theo chu kỳ chuẩn (thường 6 tháng hoặc theo km).

#### Bảng `maintenance_reminders`

| Cột | Kiểu dữ liệu | Ghi chú |
|-----|-------------|---------|
| `id` | INT AUTO_INCREMENT | PRIMARY KEY |
| `car_id` | INT | FK → cars(id) |
| `customer_id` | INT | FK → customers(id) |
| `last_service_date` | DATE | Ngày sửa lần cuối |
| `next_service_date` | DATE | Ngày bảo dưỡng tiếp theo |
| `reminder_sent` | TINYINT(1) | 0 = chưa gửi, 1 = đã gửi |
| `notes` | TEXT | Ghi chú loại bảo dưỡng cần làm |

#### Logic tự động
```php
// Sau khi cập nhật status = 'done'
$next_service = date('Y-m-d', strtotime('+6 months', strtotime($end_date)));

$pdo->prepare("
    INSERT INTO maintenance_reminders 
        (car_id, customer_id, last_service_date, next_service_date, reminder_sent)
    VALUES (?, ?, ?, ?, 0)
    ON DUPLICATE KEY UPDATE 
        last_service_date = VALUES(last_service_date),
        next_service_date = VALUES(next_service_date),
        reminder_sent = 0
")->execute([$car_id, $customer_id, $end_date, $next_service]);
```

#### Hiển thị cảnh báo
- **Dashboard Admin:** Bảng "Xe sắp đến hạn bảo dưỡng" — lọc `next_service_date <= DATE_ADD(NOW(), INTERVAL 7 DAY)`
- **Portal Khách hàng:** Banner cảnh báo "🔔 Xe biển số XX-XXX cần bảo dưỡng vào ngày DD/MM/YYYY"

#### Gửi nhắc nhở (nâng cao thêm)
- Admin/Tech nhấn nút **[Gửi nhắc nhở]** → hệ thống gửi email qua `mail()` hoặc PHPMailer
- Cập nhật `reminder_sent = 1`

---

### ⭐ Mức giỏi 5 — Lịch sử sửa chữa toàn bộ của từng xe

#### Mô tả
Xem toàn bộ timeline sửa chữa của một xe cụ thể, từ lần đầu tiên đến hiện tại.

#### Query tổng hợp
```sql
SELECT 
    r.id AS repair_id,
    r.start_date,
    r.end_date,
    r.status,
    r.note AS problem_description,
    -- Danh sách dịch vụ
    GROUP_CONCAT(
        DISTINCT COALESCE(s.name, '') ORDER BY s.name SEPARATOR ', '
    ) AS services_used,
    -- Danh sách phụ tùng
    GROUP_CONCAT(
        DISTINCT COALESCE(CONCAT(p.name, ' x', ri.quantity), '') 
        ORDER BY p.name SEPARATOR ', '
    ) AS parts_used,
    -- Tổng tiền lần đó
    SUM(ri.quantity * ri.price) AS repair_total,
    -- Hóa đơn
    inv.id AS invoice_id,
    inv.final_total
FROM repairs r
LEFT JOIN repair_items ri ON ri.repair_id = r.id
LEFT JOIN services s ON ri.service_id = s.id
LEFT JOIN parts p ON ri.part_id = p.id
LEFT JOIN invoices inv ON inv.repair_id = r.id
WHERE r.car_id = ?
GROUP BY r.id
ORDER BY r.start_date DESC;
```

#### Giao diện trang lịch sử xe

```
🚗 Toyota Camry 2020 — Biển số: 51A-12345
Chủ xe: Nguyễn Văn A | ĐT: 0901 234 567
──────────────────────────────────────────────────────
📅 10/06/2025 → 13/06/2025        ✅ Hoàn thành
   Vấn đề: Thay dầu + kiểm tra phanh
   Dịch vụ: Thay dầu động cơ, Kiểm tra phanh
   Phụ tùng: Dầu nhớt Shell 5W30 x2, Lọc dầu x1
   Tổng tiền: 850,000 VND
──────────────────────────────────────────────────────
📅 15/03/2025 → 16/03/2025        ✅ Hoàn thành
   Vấn đề: Rửa xe định kỳ
   Dịch vụ: Rửa xe, Vệ sinh nội thất
   Phụ tùng: (không có)
   Tổng tiền: 200,000 VND
──────────────────────────────────────────────────────
                    Tổng chi phí toàn bộ: 1,050,000 VND
```

---

## 🗄️ Schema Database đầy đủ (nâng cao)

```sql
-- Bảng người dùng (mới thêm)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','technician','customer') NOT NULL,
    customer_id INT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- Bổ sung bảng repairs: thêm assigned_to
ALTER TABLE repairs ADD COLUMN assigned_to INT NULL;
ALTER TABLE repairs ADD FOREIGN KEY (assigned_to) REFERENCES users(id);

-- Bổ sung bảng invoices: thêm discount, final_total, notes, created_by
ALTER TABLE invoices 
    ADD COLUMN discount DECIMAL(12,2) DEFAULT 0,
    ADD COLUMN final_total DECIMAL(12,2),
    ADD COLUMN notes TEXT NULL,
    ADD COLUMN created_by INT NULL;
ALTER TABLE invoices ADD FOREIGN KEY (created_by) REFERENCES users(id);

-- Bảng nhắc bảo dưỡng (mới thêm)
CREATE TABLE maintenance_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    customer_id INT NOT NULL,
    last_service_date DATE,
    next_service_date DATE,
    reminder_sent TINYINT(1) DEFAULT 0,
    notes TEXT NULL,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Bổ sung repair_items: thêm item_type
ALTER TABLE repair_items 
    ADD COLUMN item_type ENUM('service','part') NOT NULL DEFAULT 'service';
```

---

## 📁 Cấu trúc thư mục dự án

```
garage-system/
├── config/
│   ├── db.php                  # Kết nối database (PDO)
│   └── auth_guard.php          # Middleware kiểm tra session + role
│
├── admin/                      # Chỉ role: admin
│   ├── dashboard.php           # Dashboard thống kê đầy đủ
│   ├── users.php               # Quản lý tài khoản người dùng
│   ├── customers.php           # Quản lý khách hàng
│   ├── cars.php                # Quản lý xe
│   ├── services.php            # Quản lý dịch vụ
│   ├── parts.php               # Quản lý phụ tùng + tồn kho
│   ├── repairs.php             # Quản lý lịch sửa chữa
│   ├── repair_detail.php       # Chi tiết + thêm items
│   ├── invoices.php            # Xuất & quản lý hóa đơn
│   ├── timeline.php            # Timeline lịch sửa
│   └── reminders.php           # Nhắc bảo dưỡng
│
├── tech/                       # Role: admin + technician
│   ├── dashboard.php           # Dashboard kỹ thuật viên
│   ├── repairs.php             # Danh sách lịch sửa
│   ├── repair_detail.php       # Cập nhật trạng thái + thêm items
│   └── parts_stock.php         # Xem tồn kho phụ tùng
│
├── customer/                   # Role: customer
│   ├── my-cars.php             # Xe của tôi
│   ├── book.php                # Đặt lịch sửa mới
│   ├── repairs.php             # Lịch sử sửa chữa của tôi
│   ├── car_history.php         # Lịch sử chi tiết của từng xe
│   └── invoices.php            # Hóa đơn của tôi
│
├── api/                        # AJAX endpoints
│   ├── repair_items_add.php
│   ├── repair_items_delete.php
│   ├── update_status.php
│   └── get_parts_stock.php
│
├── assets/
│   ├── css/style.css
│   └── js/main.js
│
├── login.php
├── logout.php
└── index.php                   # Redirect theo role sau login
```

---

## 🎨 Giao diện — Hướng dẫn UX

### Màu sắc trạng thái lịch sửa
```css
.status-pending   { background: #FFF3CD; color: #856404; } /* Vàng */
.status-repairing { background: #CCE5FF; color: #004085; } /* Xanh dương */
.status-done      { background: #D4EDDA; color: #155724; } /* Xanh lá */
```

### Màu cảnh báo tồn kho
```css
.stock-ok       { color: #28a745; }  /* > 5: bình thường */
.stock-low      { color: #fd7e14; }  /* <= 5: sắp hết */
.stock-out      { color: #dc3545; }  /* = 0: hết hàng */
```

### Navigation theo role
- **Admin:** Menu đầy đủ — Dashboard · Khách hàng · Xe · Dịch vụ · Phụ tùng · Sửa chữa · Hóa đơn · Timeline · Người dùng
- **Kỹ thuật viên:** Dashboard · Lịch sửa · Phụ tùng
- **Khách hàng:** Xe của tôi · Đặt lịch · Lịch sử · Hóa đơn

---

## 🔒 Bảo mật (Security Checklist)

- [ ] Tất cả query dùng **Prepared Statements** (PDO)
- [ ] Mật khẩu hash bằng **`password_hash()` / `password_verify()`** (bcrypt)
- [ ] Validate dữ liệu đầu vào ở cả **client** (JS) và **server** (PHP)
- [ ] Dùng **`htmlspecialchars()`** khi output dữ liệu ra HTML
- [ ] Kiểm tra **session + role** ở đầu mỗi file PHP
- [ ] Khách hàng chỉ truy cập **dữ liệu của chính mình** (thêm `WHERE customer_id = $_SESSION['customer_id']`)
- [ ] Không để lộ thông báo lỗi SQL chi tiết ra màn hình
- [ ] CSRF protection cho form POST (optional nhưng được cộng điểm)

---

## 📊 Tiêu chí chấm điểm (nâng cao)

| Tỷ lệ | Tiêu chí | Mức đạt |
|-------|---------|---------|
| **35%** | Chức năng hệ thống | Workflow đúng + tồn kho + hóa đơn tự động |
| **20%** | Thiết kế database | Schema đầy đủ, quan hệ hợp lý, có bảng users + reminders |
| **15%** | Giao diện & UX | Phân quyền rõ, hiển thị đúng theo role |
| **15%** | Kỹ thuật lập trình | Transaction, prepared statement, auth guard |
| **15%** | Báo cáo & Thuyết trình | Demo đủ 3 role, giải thích được logic phân quyền |

**Điểm cộng thêm (bonus):**
- Dashboard có biểu đồ (Chart.js) — +5%
- Timeline lịch sửa trực quan — +5%
- Gửi email nhắc bảo dưỡng — +5%
- Xuất hóa đơn PDF — +5%

---


