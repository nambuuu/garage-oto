
CREATE DATABASE  garage_db;
USE garage_db;
CREATE TABLE customers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    phone      VARCHAR(20),
    email      VARCHAR(100),
    address    VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(80)  UNIQUE NOT NULL,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('admin','technician','customer') NOT NULL,
    customer_id INT NULL,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100),
    is_active   TINYINT(1)   DEFAULT 1,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);
select * from users;


CREATE TABLE cars (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_id   INT NOT NULL,
    brand         VARCHAR(80),
    model         VARCHAR(100),
    license_plate VARCHAR(20) UNIQUE NOT NULL,
    year          YEAR,
    color         VARCHAR(50),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);



CREATE TABLE services (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    price       DECIMAL(12,2) NOT NULL DEFAULT 0,
    description TEXT
);

CREATE TABLE parts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    price       DECIMAL(12,2) NOT NULL DEFAULT 0,
    stock       INT           NOT NULL DEFAULT 0,
    description TEXT
);

CREATE TABLE repairs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    car_id      INT NOT NULL,
    customer_id INT NOT NULL,
    assigned_to INT NULL,
    start_date  DATE NOT NULL,
    end_date    DATE,
    status      ENUM('pending','repairing','done') NOT NULL DEFAULT 'pending',
    note        TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (car_id)      REFERENCES cars(id)      ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id)     ON DELETE SET NULL
);

CREATE TABLE repair_items (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    repair_id  INT NOT NULL,
    service_id INT NULL,
    part_id    INT NULL,
    item_type  ENUM('service','part') NOT NULL,
    quantity   INT           NOT NULL DEFAULT 1,
    price      DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (repair_id)  REFERENCES repairs(id)  ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
    FOREIGN KEY (part_id)    REFERENCES parts(id)    ON DELETE SET NULL
);

CREATE TABLE invoices (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    repair_id   INT UNIQUE NOT NULL,
    date        DATETIME      DEFAULT CURRENT_TIMESTAMP,
    total       DECIMAL(12,2) NOT NULL DEFAULT 0,
    discount    DECIMAL(12,2) NOT NULL DEFAULT 0,
    final_total DECIMAL(12,2) NOT NULL DEFAULT 0,
    notes       TEXT NULL,
    created_by  INT NULL,
    FOREIGN KEY (repair_id)  REFERENCES repairs(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE SET NULL
);

CREATE TABLE maintenance_reminders (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    car_id            INT NOT NULL,
    customer_id       INT NOT NULL,
    last_service_date DATE,
    next_service_date DATE,
    reminder_sent     TINYINT(1) DEFAULT 0,
    notes             TEXT NULL,
    FOREIGN KEY (car_id)      REFERENCES cars(id)      ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- DỮ LIỆU MẪU

INSERT INTO customers (name, phone, email, address) VALUES
('Nguyễn Văn An',  '0901234567', 'an@email.com',   '12 Lê Lợi, Q.1, TP.HCM'),
('Trần Thị Bình',  '0912345678', 'binh@email.com', '45 Nguyễn Huệ, Q.1, TP.HCM'),
('Lê Văn Cường',   '0923456789', 'cuong@email.com','78 Đinh Tiên Hoàng, Bình Thạnh'),
('Phạm Thị Dung',  '0934567890', 'dung@email.com', '99 CMT8, Q.3, TP.HCM'),
('Hoàng Minh Đức', '0945678901', 'duc@email.com',  '23 Võ Văn Tần, Q.3, TP.HCM');

-- password hash của "Admin@123"
INSERT INTO users (username, password, role, customer_id, full_name, email) VALUES
('admin',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',      NULL, 'Quản trị viên',      'admin@garage.com'),
('tech01',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician', NULL, 'Kỹ thuật viên Minh', 'minh@garage.com'),
('tech02',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician', NULL, 'Kỹ thuật viên Hùng', 'hung@garage.com'),
('an.nguyen', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer',   1,    'Nguyễn Văn An',      'an@email.com'),
('binh.tran', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer',   2,    'Trần Thị Bình',      'binh@email.com'),
('cuong.le',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer',   3,    'Lê Văn Cường',       'cuong@email.com');

INSERT INTO cars (customer_id, brand, model, license_plate, year, color) VALUES
(1, 'Toyota',  'Camry',    '51A-12345', 2020, 'Trắng'),
(1, 'Honda',   'SH',       '51B-67890', 2021, 'Đen'),
(2, 'Mazda',   'CX-5',     '51C-11111', 2019, 'Đỏ'),
(3, 'Ford',    'Ranger',   '51D-22222', 2018, 'Xám'),
(3, 'Hyundai', 'Tucson',   '51E-33333', 2022, 'Trắng'),
(4, 'Kia',     'Seltos',   '51F-44444', 2021, 'Xanh'),
(5, 'Toyota',  'Fortuner', '51G-55555', 2020, 'Đen');

INSERT INTO services (name, price, description) VALUES
('Thay dầu động cơ',           150000, 'Thay dầu nhớt, kiểm tra các loại dầu khác'),
('Kiểm tra và sửa phanh',      300000, 'Kiểm tra má phanh, đĩa phanh, dầu phanh'),
('Bảo dưỡng tổng thể',         500000, 'Kiểm tra toàn bộ hệ thống xe'),
('Rửa xe & vệ sinh nội thất',  120000, 'Rửa ngoại thất và vệ sinh toàn bộ nội thất'),
('Sửa chữa điện',              400000, 'Kiểm tra và sửa hệ thống điện'),
('Cân chỉnh góc lái',          200000, 'Cân bằng và chỉnh góc đặt bánh xe'),
('Thay lốp xe',                100000, 'Tháo lắp và cân bằng lốp mới'),
('Kiểm tra hệ thống làm mát',  180000, 'Kiểm tra két nước, dây curoa, nước làm mát'),
('Sửa chữa động cơ',          1500000, 'Đại tu hoặc sửa chữa động cơ'),
('Vệ sinh kim phun nhiên liệu', 250000, 'Vệ sinh bộ chế hoà khí / kim phun');

INSERT INTO parts (name, price, stock, description) VALUES
('Dầu nhớt Shell Helix 5W30',  180000, 50, 'Dầu động cơ tổng hợp, can 1L'),
('Lọc dầu động cơ',             45000, 30, 'Lọc dầu tiêu chuẩn'),
('Lọc gió động cơ',             85000, 25, 'Lọc không khí vào động cơ'),
('Má phanh trước (bộ 4)',       350000, 15, 'Má phanh đĩa trước'),
('Má phanh sau (bộ 4)',         280000, 15, 'Má phanh đĩa sau'),
('Bugi (bộ 4)',                 320000, 20, 'Bugi iridium cho xe 4 xi-lanh'),
('Dây curoa',                   220000, 10, 'Dây curoa cao su chịu nhiệt'),
('Nước làm mát (1L)',            65000, 40, 'Nước làm mát động cơ'),
('Bình ắc quy 45Ah',           950000,  5, 'Ắc quy khởi động tiêu chuẩn'),
('Lọc nhiên liệu',              95000, 20, 'Lọc xăng / dầu diesel'),
('Dầu hộp số tự động (1L)',    250000, 12, 'Dầu ATF cho hộp số tự động'),
('Đĩa phanh trước (đôi)',       780000,  8, 'Đĩa phanh thông gió');

-- 4 lần sửa đã xong, 2 đang sửa, 1 chờ xử lý
INSERT INTO repairs (car_id, customer_id, assigned_to, start_date, end_date, status, note) VALUES
(1, 1, 2, '2025-06-01', '2025-06-03', 'done',      'Thay dầu định kỳ + kiểm tra phanh'),
(3, 2, 2, '2025-06-05', '2025-06-07', 'done',      'Bảo dưỡng tổng thể 10.000 km'),
(4, 3, 3, '2025-06-10', '2025-06-12', 'done',      'Tiếng kêu lạ gầm xe'),
(6, 4, 2, '2025-06-15', '2025-06-16', 'done',      'Rửa xe + vệ sinh nội thất'),
(7, 5, 3, '2025-06-18', '2025-06-22', 'repairing', 'Xe khó nổ, nghi bugi và lọc nhiên liệu'),
(2, 1, 2, '2025-06-20', '2025-06-21', 'repairing', 'Thay lốp 2 bánh trước'),
(5, 3, 3, '2025-06-21',  NULL,        'pending',   'Đèn check engine sáng');

-- repair 1: Thay dầu + sửa phanh
INSERT INTO repair_items (repair_id, service_id, part_id, item_type, quantity, price) VALUES
(1, 1,    NULL, 'service', 1, 150000),
(1, NULL, 1,    'part',    4, 180000),
(1, NULL, 2,    'part',    1,  45000),
(1, 2,    NULL, 'service', 1, 300000),
(1, NULL, 4,    'part',    1, 350000);

-- repair 2: Bảo dưỡng tổng thể
INSERT INTO repair_items (repair_id, service_id, part_id, item_type, quantity, price) VALUES
(2, 3,    NULL, 'service', 1, 500000),
(2, NULL, 1,    'part',    4, 180000),
(2, NULL, 2,    'part',    1,  45000),
(2, NULL, 3,    'part',    1,  85000),
(2, NULL, 6,    'part',    1, 320000);

-- repair 3: Sửa điện + dây curoa
INSERT INTO repair_items (repair_id, service_id, part_id, item_type, quantity, price) VALUES
(3, 5,    NULL, 'service', 1, 400000),
(3, NULL, 7,    'part',    1, 220000);

-- repair 4: Rửa xe
INSERT INTO repair_items (repair_id, service_id, part_id, item_type, quantity, price) VALUES
(4, 4, NULL, 'service', 1, 120000);

-- Hóa đơn cho 4 lần sửa đã xong
INSERT INTO invoices (repair_id, total, discount, final_total, created_by) VALUES
(1, 1370000,  0,     1370000, 1),
(2, 1585000, 50000,  1535000, 1),
(3,  620000,  0,      620000, 1),
(4,  120000,  0,      120000, 1);

-- Nhắc bảo dưỡng sau mỗi lần sửa xong
INSERT INTO maintenance_reminders (car_id, customer_id, last_service_date, next_service_date) VALUES
(1, 1, '2025-06-03', '2025-12-03'),
(3, 2, '2025-06-07', '2025-12-07'),
(4, 3, '2025-06-12', '2025-12-12'),
(6, 4, '2025-06-16', '2025-12-16');


-- view

-- Phụ tùng sắp hết hàng (stock <= 5)
CREATE OR REPLACE VIEW v_low_stock_parts AS
SELECT id, name, price, stock
FROM parts
WHERE stock <= 5
ORDER BY stock ASC;


