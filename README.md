# AGRI STORE — Hệ thống Quản lý Cửa hàng Vật tư Nông nghiệp (ERP / POS / Kho FEFO)

Phần mềm quản lý bán hàng và kho bãi chuyên biệt cho **cửa hàng vật tư nông nghiệp** (Phân bón, Thuốc bảo vệ thực vật, Hạt giống, Dụng cụ nông nghiệp), xây dựng trên nền tảng **PHP 8.2+ thuần (MVC + PSR-4)**, **PDO MySQL 8 (InnoDB)** và **Bootstrap 5**.

---

## 1. Công nghệ sử dụng

- **Backend:** PHP 8.2+, mô hình MVC thuần (không dùng Laravel), Composer PSR-4 (`App\`), PDO Prepared Statements.
- **Frontend:** HTML5, CSS3, JavaScript (ES6+), Bootstrap 5, Bootstrap Icons, AJAX Fetch API, Chart.js, DataTables.
- **Database:** MySQL 8.0+ (`InnoDB`, `utf8mb4_unicode_ci`), chuẩn hóa 42 bảng, hỗ trợ Transaction và xuất kho **FEFO** theo lô & hạn sử dụng.

---

## 2. Cấu trúc thư mục dự án

```text
app_agri_store/
├── app/
│   ├── Controllers/         # Xử lý request/response từng module
│   ├── Models/              # Nghiệp vụ & truy vấn PDO MySQL (Transaction, FEFO)
│   ├── Views/               # Giao diện Bootstrap 5 (layouts, pos, products, ...)
│   ├── Core/                # Router, Database, Controller, Model, Session
│   ├── Middleware/          # AuthMiddleware, RoleMiddleware, CsrfMiddleware
│   └── Helpers/             # Security, Validator, Format, Upload, AuditLogger
├── config/                  # Cấu hình app, database (đọc từ .env)
├── docs/                    # Tài liệu phân tích, kiến trúc, ERD & chi tiết bảng
│   ├── 01-phan-tich-yeu-cau.md
│   ├── 02-kien-truc-he-thong.md
│   └── 03-thiet-ke-database-erd.md
├── routes/                  # Định nghĩa toàn bộ route web & API AJAX
├── public/                  # Thư mục duy nhất cho phép truy cập từ trình duyệt
│   ├── assets/              # css, js, images
│   ├── uploads/             # Ảnh sản phẩm (đã chặn thực thi PHP)
│   ├── .htaccess
│   └── index.php            # Front Controller
├── database/
│   ├── agri_store.sql       # Schema hoàn chỉnh 42 bảng + dữ liệu mẫu
│   ├── migrations/          # Migration cập nhật database đã cài đặt
│   └── seeders/
│       └── sample_data.sql  # Script nạp lại dữ liệu mẫu kiểm thử
├── storage/
│   ├── logs/                # Nhật ký lỗi ứng dụng
│   ├── backups/             # File sao lưu database (.sql)
│   └── exports/             # File xuất Excel / PDF tạm thời
├── .env                     # Cấu hình môi trường thực tế (không commit Git)
├── .env.example             # Mẫu cấu hình môi trường
├── .gitignore
├── .htaccess                # Chặn truy cập trực tiếp vào app/, config/, storage/
├── composer.json
└── README.md
```

---

## 3. Yêu cầu hệ thống

- PHP `>= 8.2` với các extension: `pdo`, `pdo_mysql`, `mbstring`, `json`, `fileinfo`.
- MySQL `>= 8.0` (hoặc MariaDB tương đương hỗ trợ JSON & InnoDB, khuyến nghị **MySQL 8.0+**).
- Composer (để khởi tạo PSR-4 autoload và cài gói xuất Excel/PDF ở giai đoạn sau).
- Web Server: Apache (XAMPP / Laragon / LAMP) bật `mod_rewrite`, hoặc Nginx, hoặc PHP built-in server khi phát triển.

---

## 4. Hướng dẫn cài đặt và chạy (từ Giai đoạn 1)

### Bước 1: Tạo và nạp cơ sở dữ liệu MySQL 8

**Cách A — Dùng MySQL CLI:**
```bash
mysql -u root -p < database/agri_store.sql
```

**Cách B — Dùng phpMyAdmin / MySQL Workbench / Laragon HeidiSQL:**
1. Mở phpMyAdmin hoặc MySQL Workbench.
2. Tạo database mới tên `agri_store` (Collation `utf8mb4_unicode_ci`) hoặc import trực tiếp file `database/agri_store.sql` (file đã có sẵn câu lệnh `CREATE DATABASE IF NOT EXISTS agri_store`).
3. Kiểm tra đủ **42 bảng** và dữ liệu mẫu đã được nạp.
4. *(Tùy chọn)* Khi cần reset lại dữ liệu mẫu kiểm thử, chạy file `database/seeders/sample_data.sql`.

Nếu đang sử dụng database được tạo trước khi có giới hạn đăng nhập sai, chạy migration một lần: `mysql -u root -p agri_store < database/migrations/20261219_add_failed_login_attempts.sql`. Database mới đã có sẵn cột này trong schema.

### Bước 2: Cấu hình biến môi trường `.env`
Sao chép `.env.example` thành `.env` (đã tạo sẵn bản local mặc định) và chỉnh sửa thông số kết nối database phù hợp máy của bạn:
```ini
APP_URL=http://localhost:8000
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agri_store
DB_USERNAME=root
DB_PASSWORD=
```

### Bước 3: Cài đặt Composer Autoload
Tại thư mục gốc dự án:
```bash
composer install
```
*(Nếu chỉ khởi tạo autoload khi chưa cài thêm thư viện gợi ý Excel/PDF: `composer dump-autoload -o`)*

### Bước 4: Cấu hình Web Server trỏ vào thư mục `public/`

**Khi phát triển cục bộ (PHP Built-in Server - khuyến nghị khi dev):**
```bash
php -S localhost:8000 -t public
```

**Khi triển khai trên Apache (XAMPP / Laragon):**
Cấu hình VirtualHost với `DocumentRoot` trỏ thẳng vào `public/`:
```apache
<VirtualHost *:80>
    ServerName agristore.local
    DocumentRoot "D:/STUDY/Website/app_agri_store/public"
    <Directory "D:/STUDY/Website/app_agri_store/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

---

## 5. Tài khoản mẫu kiểm thử (sau khi hoàn thành Giai đoạn 2 - Đăng nhập)

Mật khẩu mặc định của tất cả tài khoản mẫu là: `password` *(khuyến nghị đổi ngay khi triển khai thực tế)*

| Tên đăng nhập | Vai trò | Mô tả quyền |
|---|---|---|
| `admin` | Admin | Toàn quyền hệ thống |
| `quanly` | Quản lý cửa hàng | Quản lý kinh doanh, kho, giá, báo cáo |
| `banhang` | Nhân viên bán hàng | POS bán hàng, khách hàng, trả hàng khách |
| `thukho` | Nhân viên kho | Nhập hàng, tồn kho, lô/HSD, chuyển kho, kiểm kê |
| `ketoan` | Nhân viên kế toán | Công nợ, thu chi, chi phí, báo cáo tài chính |

---

## 6. Tài liệu kỹ thuật (Giai đoạn 1)

- [01 - Phân tích yêu cầu hệ thống](docs/01-phan-tich-yeu-cau.md)
- [02 - Kiến trúc hệ thống & Bảo mật](docs/02-kien-truc-he-thong.md)
- [03 - Thiết kế Database & Sơ đồ ERD](docs/03-thiet-ke-database-erd.md)

---

## 7. Lộ trình triển khai 8 giai đoạn

- [x] **Giai đoạn 1:** Phân tích yêu cầu, kiến trúc MVC, thiết kế DB (42 bảng), ERD Mermaid, SQL hoàn chỉnh & dữ liệu mẫu, cấu trúc dự án, README.
- [x] **Giai đoạn 2:** Core MVC, Router, Database PDO, Auth, Middleware phân quyền, Layout Bootstrap 5 & Dashboard.
- [x] **Giai đoạn 3:** Danh mục, Đơn vị tính, Sản phẩm (đa ĐVT, hoạt chất, lịch sử giá), Nhà cung cấp, Khách hàng.
- [x] **Giai đoạn 4:** Nhập hàng, Quản lý lô/HSD, Quản lý tồn kho (FEFO), Lịch sử biến động kho.
- [x] **Giai đoạn 5:** POS bán hàng, Hóa đơn, Thanh toán, Trả hàng khách/NCC.
- [x] **Giai đoạn 6:** Công nợ (phân bổ nhiều chứng từ), Thu chi sổ quỹ, Chi phí, Chuyển kho, Kiểm kê kho.
- [x] **Giai đoạn 7:** Báo cáo thống kê, Xuất Excel/PDF, Nhật ký hoạt động, Sao lưu dữ liệu.
- [x] **Giai đoạn 8:** Kiểm thử toàn hệ thống, nghiệp vụ, bảo mật & hoàn thiện triển khai.
