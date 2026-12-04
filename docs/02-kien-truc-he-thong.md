# KIẾN TRÚC HỆ THỐNG — AGRI STORE

## 1. Mô hình kiến trúc tổng thể

AGRI STORE được thiết kế theo kiến trúc **MVC phân tầng kết hợp Service/Transaction Layer** trên nền tảng **PHP 8.2+ thuần (PSR-4)** và **MySQL 8 (InnoDB)**:

```mermaid
flowchart TB
    subgraph Client["Tầng Giao diện (Browser - Bootstrap 5 + JS)"]
        UI["HTML5 / CSS3 / Bootstrap 5 / Bootstrap Icons"]
        AJAX["Fetch API (AJAX JSON)"]
        Plugins["Chart.js & DataTables"]
    end

    subgraph Entry["Tầng Tiếp nhận (Public Entry Point)"]
        HT[".htaccess Rewrite"]
        IDX["public/index.php (Front Controller)"]
    end

    subgraph Core["Tầng Điều phối & Bảo mật (app/Core & app/Middleware)"]
        RTR["Router (URL -> Controller@Action)"]
        MW1["AuthMiddleware (Kiểm tra Session)"]
        MW2["RoleMiddleware (Kiểm tra Permission Backend)"]
        CSRF["CsrfMiddleware (Xác thực Token)"]
    end

    subgraph App["Tầng Ứng dụng (app/Controllers & app/Models)"]
        CTRL["Controllers (Validate Input, Điều phối, Render View / JSON)"]
        MOD["Models (Business Logic, FEFO, Transaction, Audit Log)"]
        HLP["Helpers (Auth, Response, Validator, Upload, Format, Export)"]
    end

    subgraph Data["Tầng Dữ liệu (MySQL 8 InnoDB)"]
        DB["Core/Database (PDO Singleton + Prepared Statements)"]
        MYSQL[("Database: agri_store")]
        STOR["storage/ (logs, backups, exports)"]
    end

    UI --> HT
    AJAX --> HT
    Plugins --> UI
    HT --> IDX
    IDX --> RTR
    RTR --> MW1 --> MW2 --> CSRF --> CTRL
    CTRL --> MOD
    CTRL --> HLP
    MOD --> DB
    DB --> MYSQL
    CTRL --> UI
    HLP --> STOR
```

---

## 2. Luồng xử lý một Request (Request Lifecycle)

```mermaid
sequenceDiagram
    actor User as Nhân viên / Quản lý
    participant Pub as public/index.php
    participant Router as Core/Router
    participant MW as Auth & Role Middleware
    participant Ctrl as Controller
    participant Model as Model (PDO Transaction)
    participant DB as MySQL 8 (agri_store)

    User->>Pub: HTTP Request (GET / POST / AJAX)
    Pub->>Pub: Nạp .env, Autoload PSR-4, Session bảo mật
    Pub->>Router: Dispatch URI + HTTP Method
    Router->>MW: Chạy Middleware theo route
    alt Chưa đăng nhập hoặc sai quyền / sai CSRF
        MW-->>User: Redirect /login hoặc trả 403 JSON
    else Hợp lệ
        MW->>Ctrl: Gọi Controller@method(params)
        Ctrl->>Ctrl: Validate & Sanitize dữ liệu đầu vào
        Ctrl->>Model: Thực thi nghiệp vụ
        Model->>DB: BEGIN TRANSACTION + Prepared Statements
        DB-->>Model: Kết quả / Commit / Rollback
        Model->>DB: Ghi audit_logs (nếu có thay đổi dữ liệu)
        Model-->>Ctrl: Dữ liệu trả về
        Ctrl-->>User: Render View (escape XSS) hoặc JSON Response
    end
```

---

## 3. Phân tầng mã nguồn (PSR-4 `App\`)

| Thành phần | Thư mục | Trách nhiệm |
|---|---|---|
| **Front Controller** | `public/index.php` | Điểm vào duy nhất của toàn ứng dụng; nạp cấu hình `.env`, khởi tạo session an toàn, xử lý exception toàn cục, gọi Router. |
| **Cấu hình** | `config/` | Tách biệt khỏi code nghiệp vụ: `database.php`, `app.php`, `constants.php`. Đọc từ `.env`. |
| **Định tuyến** | `routes/web.php` | Khai báo toàn bộ route giao diện và endpoint AJAX kèm danh sách Middleware (`auth`, `permission:...`, `csrf`). |
| **Core Framework** | `app/Core/` | `Database.php` (PDO singleton, helper transaction), `Router.php`, `Controller.php` (view rendering, JSON response), `Model.php` (CRUD cơ sở, query builder an toàn), `Session.php`, `Logger.php`. |
| **Middleware** | `app/Middleware/` | `AuthMiddleware.php` (kiểm tra đăng nhập + trạng thái user active), `RoleMiddleware.php` (kiểm tra quyền RBAC ở Backend), `CsrfMiddleware.php` (bảo vệ mọi POST/AJAX). |
| **Helpers** | `app/Helpers/` | `Security.php` (escape XSS, CSRF token, password hash), `Validator.php`, `Format.php` (tiền tệ VND, ngày VN), `Upload.php` (kiểm tra MIME/extension/size), `CodeGenerator.php` (sinh mã SP/HD/PN tự động), `AuditLogger.php`. |
| **Controllers** | `app/Controllers/` | Tiếp nhận request, kiểm tra input, gọi Model xử lý, trả HTML hoặc JSON chuẩn `{success, message, data, errors}`. |
| **Models** | `app/Models/` | Đóng gói truy vấn SQL (Prepared Statements 100%) và logic nghiệp vụ trọng yếu (FEFO, tính giá vốn, phân bổ công nợ, sổ quỹ, đảo chứng từ). |
| **Views** | `app/Views/` | Giao diện PHP + Bootstrap 5 theo layout `header`, `sidebar`, `navbar`, `footer`. Mọi biến hiển thị đều qua helper `e()`. |

---

## 4. Nguyên tắc thiết kế Giao dịch & Toàn vẹn Dữ liệu

1. **Quy tắc Bất biến Sổ kho (`stock_transactions`):**
   - Không có bất kỳ hàm nào được phép `UPDATE warehouse_stocks SET quantity = ...` một cách đơn lẻ.
   - Mọi thay đổi tồn kho đều phải đi qua một phương thức chuẩn (ví dụ `Inventory::adjustStock(...)`) để:
     1. Khóa dòng tồn kho bằng `SELECT ... FOR UPDATE` trong transaction.
     2. Kiểm tra điều kiện không âm kho khi xuất (`quantity_after >= 0`).
     3. Cập nhật `warehouse_stocks`.
     4. Ghi 1 bản ghi bất biến vào `stock_transactions` với `quantity_before`, `quantity_change`, `quantity_after`.

2. **Quy tắc Xuất kho FEFO (First Expired First Out):**
   - Khi bán hàng hoặc xuất kho không chỉ định lô:
     - Truy vấn các lô thuộc `(warehouse_id, product_id)` có `quantity > 0`.
     - Chỉ lấy lô chưa hết hạn khi bán hàng (`expiry_date IS NULL OR expiry_date >= CURDATE()`, tùy cấu hình cho phép hay chặn bán hàng hết hạn — mặc định chặn bán hàng đã hết hạn).
     - Sắp xếp `ORDER BY CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC, id ASC`.
     - Tự động trừ lần lượt từng lô cho đến đủ `base_quantity`, tách dòng chi tiết tương ứng để lưu chính xác `batch_id` và `cost_price`.

3. **Quy tắc Bất biến Sổ Công nợ & Sổ Quỹ:**
   - Công nợ hiện tại trên `customers.current_debt` / `suppliers.current_debt` luôn khớp tổng sổ cái `customer_debts` / `supplier_debts`.
   - Số dư quỹ trên `cash_accounts.current_balance` luôn khớp tổng sổ quỹ `cash_transactions`.
   - Khi hủy phiếu nhập hoặc hóa đơn đã xác nhận: **không xóa dòng dữ liệu gốc**, chuyển `status = 'cancelled'`, ghi `cancelled_by`, `cancelled_at`, `cancel_reason`, đồng thời tạo các giao dịch đảo ngược kho, công nợ và hoàn quỹ tương ứng trong cùng một transaction.

---

## 5. Kiến trúc Bảo mật

- **Chống truy cập file nội bộ:** Web root trỏ vào `public/`. File `.htaccess` ở gốc và trong `app/`, `config/`, `storage/` chặn truy cập trực tiếp qua HTTP.
- **Chống SQL Injection:** PDO cấu hình `ATTR_EMULATE_PREPARES => false`, mọi tham số dùng placeholder `?` hoặc `:name`.
- **Chống XSS:** Tất cả dữ liệu xuất ra View dùng `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')`.
- **Chống CSRF:** Sinh CSRF token theo session (`bin2hex(random_bytes(32))`), kiểm tra qua `hash_equals()` cho mọi form POST và header `X-CSRF-TOKEN` cho Fetch API.
- **Upload an toàn:** Kiểm tra `finfo_file()` MIME thực tế (`image/jpeg`, `image/png`, `image/webp`), kiểm tra đuôi file, giới hạn dung lượng (5MB), đổi tên file ngẫu nhiên (`bin2hex(random_bytes(16))`), và vô hiệu hóa thực thi PHP trong `public/uploads/.htaccess`.
- **Quản lý lỗi:** Khi `APP_DEBUG=false`, lỗi hệ thống được ghi vào `storage/logs/app-YYYY-MM-DD.log`, chỉ hiển thị thông báo thân thiện bằng tiếng Việt cho người dùng.
