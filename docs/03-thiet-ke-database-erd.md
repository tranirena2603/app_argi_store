# THIẾT KẾ CƠ SỞ DỮ LIỆU & SƠ ĐỒ ERD — AGRI STORE

- **Database:** `agri_store`
- **DBMS:** MySQL 8.0+
- **Storage Engine:** `InnoDB`
- **Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Quy ước kiểu dữ liệu:**
  - Tiền tệ (giá, thành tiền, công nợ, quỹ, chi phí): `DECIMAL(15,2)` — **tuyệt đối không dùng `FLOAT`/`DOUBLE`**.
  - Số lượng & hệ số quy đổi ĐVT: `DECIMAL(15,4)` để hỗ trợ bán lẻ chính xác (vd: `0.5000 kg`, `1 Bao = 50.0000 kg`).
  - Tỷ lệ phần trăm (thuế, chiết khấu): `DECIMAL(5,2)`.
  - Dữ liệu lịch sử/chứng từ: dùng trạng thái (`draft`, `confirmed`/`completed`, `cancelled`) và cờ hoạt động (`is_active`), **không xóa cứng bản ghi đã phát sinh giao dịch**.

---

## 1. Sơ đồ ERD tổng thể (Mermaid)

```mermaid
erDiagram
    stores ||--o{ warehouses : "quan_ly_kho"
    stores ||--o{ users : "co_nhan_vien"
    users ||--o{ user_roles : "gan_vai_tro"
    roles ||--o{ user_roles : "thuoc_vai_tro"
    roles ||--o{ role_permissions : "co_quyen"
    permissions ||--o{ role_permissions : "duoc_gan"
    users ||--o{ audit_logs : "thuc_hien"

    product_categories ||--o{ product_categories : "danh_muc_cha"
    product_categories ||--o{ products : "phan_loai"
    units ||--o{ products : "dvt_co_ban"
    products ||--o{ product_units : "quy_doi_dvt"
    units ||--o{ product_units : "don_vi_phu"
    products ||--o{ product_prices : "lich_su_gia"
    products ||--o{ product_images : "hinh_anh"

    suppliers ||--o{ product_batches : "cung_cap_lo"
    products ||--o{ product_batches : "chia_lo_hsd"
    warehouses ||--o{ warehouse_stocks : "luu_ton_kho"
    products ||--o{ warehouse_stocks : "ton_san_pham"
    product_batches ||--o{ warehouse_stocks : "ton_theo_lo"
    warehouses ||--o{ stock_transactions : "phat_sinh_the_kho"
    products ||--o{ stock_transactions : "bien_dong_sp"
    product_batches ||--o{ stock_transactions : "bien_dong_lo"

    suppliers ||--o{ purchase_receipts : "nhap_tu_ncc"
    warehouses ||--o{ purchase_receipts : "nhap_vao_kho"
    purchase_receipts ||--|{ purchase_details : "chi_tiet_nhap"
    products ||--o{ purchase_details : "sp_nhap"
    product_batches ||--o{ purchase_details : "lo_nhap"
    purchase_receipts ||--o{ purchase_payments : "thanh_toan_nhap"

    customers ||--o{ sales : "mua_hang"
    warehouses ||--o{ sales : "xuat_tu_kho"
    sales ||--|{ sale_details : "chi_tiet_ban"
    products ||--o{ sale_details : "sp_ban"
    product_batches ||--o{ sale_details : "lo_xuat_fefo"
    sales ||--o{ sale_payments : "thanh_toan_ban"

    warehouses ||--o{ stock_transfers : "kho_nguon_dich"
    stock_transfers ||--|{ stock_transfer_details : "chi_tiet_chuyen"
    warehouses ||--o{ stocktakes : "kiem_ke_kho"
    stocktakes ||--|{ stocktake_details : "chi_tiet_kiem_ke"

    sales ||--o{ sales_returns : "tra_hang_khach"
    sales_returns ||--|{ sales_return_details : "chi_tiet_tra_khach"
    purchase_receipts ||--o{ purchase_returns : "tra_hang_ncc"
    purchase_returns ||--|{ purchase_return_details : "chi_tiet_tra_ncc"

    cash_accounts ||--o{ payments : "nguon_tien"
    payments ||--o{ payment_allocations : "phan_bo_chung_tu"
    payments ||--o{ purchase_payments : "giao_dich_chi_nhap"
    payments ||--o{ sale_payments : "giao_dich_thu_ban"
    customers ||--o{ customer_debts : "so_cong_no_kh"
    suppliers ||--o{ supplier_debts : "so_cong_no_ncc"

    expense_categories ||--o{ expenses : "nhom_chi_phi"
    cash_accounts ||--o{ expenses : "chi_tu_quy"
    cash_accounts ||--o{ cash_transactions : "so_quy_thu_chi"
```

---

## 2. Mô tả quan hệ giữa các nhóm bảng

### 2.1. Nhóm Cửa hàng, Nhân sự & Phân quyền (RBAC)
- `stores` (1) — (N) `warehouses`: Một cửa hàng có thể quản lý nhiều kho (Kho chính, Kho phụ/Kho thuốc BVTV).
- `stores` (1) — (N) `users`: Nhân viên thuộc về cửa hàng để phục vụ in hóa đơn và quản lý ca làm việc.
- `users` (N) — (N) `roles` thông qua `user_roles`: Một nhân viên có thể kiêm nhiệm nhiều vai trò.
- `roles` (N) — (N) `permissions` thông qua `role_permissions`: Kiểm soát quyền chi tiết ở tầng Backend Middleware.

### 2.2. Nhóm Sản phẩm & Quy đổi Đơn vị tính
- `product_categories` tự tham chiếu `parent_id` để tạo cây danh mục (VD: `Thuốc bảo vệ thực vật` -> `Thuốc trừ sâu`, `Thuốc trừ bệnh`, `Thuốc trừ cỏ`).
- `products` gắn `base_unit_id` trỏ tới `units` (đơn vị cơ bản nhỏ nhất để quản lý tồn kho, VD: `Chai`, `Gói`, `Kg`).
- `product_units` lưu các đơn vị giao dịch mở rộng của sản phẩm với `conversion_rate` quy về đơn vị cơ bản (VD: `1 Bao = 50.0000 Kg`, `1 Thùng = 40.0000 Chai`).
- `product_prices` lưu vết lịch sử tăng/giảm giá nhập, giá bán lẻ, giá bán sỉ theo thời gian và người thay đổi.
- `product_images` lưu danh sách ảnh sản phẩm (hỗ trợ nhiều ảnh, đánh dấu ảnh đại diện `is_primary`).

### 2.3. Nhóm Kho hàng & Theo dõi Lô / Hạn sử dụng (FEFO)
- `product_batches` quản lý từng lô sản xuất (`batch_code`, `manufacture_date`, `expiry_date`, `cost_price`) của mỗi sản phẩm.
- `warehouse_stocks` lưu tồn kho hiện hành theo khóa duy nhất `(warehouse_id, product_id, batch_id)`.
- `stock_transactions` là **sổ cái tồn kho bất biến**, ghi nhận mọi phát sinh tăng/giảm kho (`quantity_before`, `quantity_change`, `quantity_after`) gắn `reference_type` và `reference_id` về chứng từ gốc.
- `stock_transfers` + `stock_transfer_details` xử lý luân chuyển đích danh lô hàng giữa kho nguồn và kho đích.
- `stocktakes` + `stocktake_details` ghi nhận kiểm kê định kỳ, chênh lệch thực tế so với sổ sách và sinh bút toán điều chỉnh vào `stock_transactions`.

### 2.4. Nhóm Nhập hàng, Bán hàng POS & Trả hàng
- `purchase_receipts` + `purchase_details`: Khi xác nhận phiếu nhập, hệ thống tạo/cập nhật `product_batches`, tăng `warehouse_stocks`, ghi `stock_transactions`, cập nhật giá vốn `products.cost_price`, ghi nợ `supplier_debts` (nếu chưa trả hết) và ghi thu chi `cash_transactions` (nếu có thanh toán).
- `sales` + `sale_details`: Mỗi dòng chi tiết lưu chính xác `batch_id`, `unit_id`, `conversion_rate`, `unit_price`, `cost_price` tại thời điểm bán. Khi xuất theo FEFO qua nhiều lô, chi tiết tách dòng theo từng lô để đảm bảo tính đúng giá vốn và truy xuất trả hàng.
- `sales_returns` + `sales_return_details`: Tham chiếu `sales` và `sale_details`, phân loại `condition_status` (`good`, `damaged`, `expired`) để quyết định nhập lại kho bán tiếp hay ghi nhận hàng hỏng/hết hạn, đồng thời hoàn tiền hoặc giảm trừ công nợ khách hàng.
- `purchase_returns` + `purchase_return_details`: Tham chiếu `purchase_receipts` và lô hàng tương ứng, xuất trả hàng cho NCC và thu hồi tiền hoặc giảm nợ phải trả NCC.

### 2.5. Nhóm Công nợ, Thanh toán & Tài chính (Thu chi - Chi phí)
- `cash_accounts`: Quản lý các quỹ tiền (Tiền mặt tại quầy, Tài khoản ngân hàng...).
- `payments` + `payment_allocations`: Cho phép lập chứng từ thu nợ khách hàng hoặc trả nợ NCC, hỗ trợ **thanh toán một phần** và **phân bổ một khoản tiền vào nhiều hóa đơn/phiếu nhập**.
- `customer_debts` & `supplier_debts`: Sổ cái công nợ ghi tăng (`debit_amount`), giảm (`credit_amount`), số dư trước và sau từng nghiệp vụ.
- `expense_categories` + `expenses`: Quản lý chi phí vận hành (mặt bằng, điện nước, vận chuyển, lương...).
- `cash_transactions`: Sổ quỹ hợp nhất mọi dòng tiền vào/ra từ bán hàng, nhập hàng, thu/trả nợ, trả hàng và chi phí vận hành.

---

## 3. Thiết kế chi tiết toàn bộ 42 bảng và cột

### Nhóm 1: Cửa hàng, Kho, Người dùng & Phân quyền

#### 1. `stores` — Thông tin cửa hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã định danh cửa hàng |
| `code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã cửa hàng (VD: `STORE01`) |
| `name` | `VARCHAR(150)` | NOT NULL | Tên cửa hàng |
| `phone` | `VARCHAR(20)` | NULL | Số điện thoại liên hệ |
| `email` | `VARCHAR(120)` | NULL | Email cửa hàng |
| `address` | `VARCHAR(255)` | NULL | Địa chỉ cửa hàng |
| `tax_code` | `VARCHAR(50)` | NULL | Mã số thuế |
| `logo_path` | `VARCHAR(255)` | NULL | Đường dẫn logo in hóa đơn |
| `invoice_footer` | `TEXT` | NULL | Lời cảm ơn / ghi chú chân trang hóa đơn |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Trạng thái hoạt động (1: hoạt động, 0: ngừng) |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Thời điểm tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Thời điểm cập nhật |

#### 2. `warehouses` — Danh sách kho hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã định danh kho |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Thuộc cửa hàng |
| `code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã kho (VD: `KHO-CHINH`, `KHO-BVTV`) |
| `name` | `VARCHAR(150)` | NOT NULL | Tên kho |
| `address` | `VARCHAR(255)` | NULL | Vị trí / địa chỉ kho |
| `manager_name` | `VARCHAR(120)` | NULL | Người phụ trách kho |
| `phone` | `VARCHAR(20)` | NULL | SĐT liên hệ kho |
| `is_default` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Kho mặc định khi nhập/bán |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Trạng thái hoạt động |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 3. `users` — Nhân viên & Tài khoản đăng nhập
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã định danh nhân viên |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Cửa hàng làm việc |
| `employee_code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã nhân viên (`NV001`) |
| `full_name` | `VARCHAR(120)` | NOT NULL | Họ và tên |
| `username` | `VARCHAR(60)` | NOT NULL, UNIQUE | Tên đăng nhập |
| `email` | `VARCHAR(120)` | NULL, UNIQUE | Email |
| `phone` | `VARCHAR(20)` | NULL, INDEX | Số điện thoại |
| `password_hash` | `VARCHAR(255)` | NOT NULL | Mật khẩu băm (`password_hash`) |
| `avatar` | `VARCHAR(255)` | NULL | Ảnh đại diện |
| `status` | `ENUM('active','inactive','locked')` | NOT NULL, DEFAULT `'active'`, INDEX | Trạng thái tài khoản |
| `failed_login_attempts` | `TINYINT UNSIGNED` | NOT NULL, DEFAULT 0 | Số lần nhập sai mật khẩu liên tiếp; khóa tài khoản khi đạt 10 |
| `last_login_at` | `DATETIME` | NULL | Lần đăng nhập gần nhất |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 4. `roles` — Vai trò người dùng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID vai trò |
| `code` | `VARCHAR(50)` | NOT NULL, UNIQUE | Mã vai trò (`admin`, `manager`, `cashier`, `warehouse`, `accountant`) |
| `name` | `VARCHAR(100)` | NOT NULL | Tên hiển thị tiếng Việt |
| `description` | `VARCHAR(255)` | NULL | Mô tả vai trò |
| `is_system` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Vai trò hệ thống (không cho xóa) |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 5. `user_roles` — Liên kết Nhân viên và Vai trò
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `user_id` | `BIGINT UNSIGNED` | PK(1), FK -> `users(id)` ON DELETE CASCADE | ID nhân viên |
| `role_id` | `BIGINT UNSIGNED` | PK(2), FK -> `roles(id)` ON DELETE CASCADE | ID vai trò |
| `assigned_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Thời điểm gán |

#### 6. `permissions` — Danh mục quyền hạn chi tiết
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID quyền |
| `module` | `VARCHAR(50)` | NOT NULL, INDEX | Nhóm chức năng (`products`, `sales`, `purchases`...) |
| `code` | `VARCHAR(80)` | NOT NULL, UNIQUE | Mã quyền kiểm tra tại Backend (`sales.pos`, `products.edit`...) |
| `name` | `VARCHAR(120)` | NOT NULL | Tên quyền tiếng Việt |
| `description` | `VARCHAR(255)` | NULL | Mô tả |

#### 7. `role_permissions` — Ma trận phân quyền Vai trò - Quyền
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `role_id` | `BIGINT UNSIGNED` | PK(1), FK -> `roles(id)` ON DELETE CASCADE | ID vai trò |
| `permission_id` | `BIGINT UNSIGNED` | PK(2), FK -> `permissions(id)` ON DELETE CASCADE | ID quyền |

---

### Nhóm 2: Sản phẩm, Danh mục, Đơn vị tính & Giá

#### 8. `product_categories` — Danh mục sản phẩm
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID danh mục |
| `parent_id` | `BIGINT UNSIGNED` | NULL, FK -> `product_categories(id)` | Danh mục cha |
| `code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã danh mục |
| `name` | `VARCHAR(120)` | NOT NULL, INDEX | Tên danh mục |
| `description` | `TEXT` | NULL | Mô tả |
| `sort_order` | `INT` | NOT NULL, DEFAULT 0 | Thứ tự hiển thị |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Trạng thái |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 9. `units` — Đơn vị tính
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID đơn vị tính |
| `code` | `VARCHAR(20)` | NOT NULL, UNIQUE | Mã ĐVT (`KG`, `BAO`, `CHAI`, `GOI`, `THUNG`) |
| `name` | `VARCHAR(60)` | NOT NULL, UNIQUE | Tên đơn vị tính |
| `description` | `VARCHAR(255)` | NULL | Mô tả |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Trạng thái |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 10. `products` — Sản phẩm vật tư nông nghiệp
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID sản phẩm |
| `category_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_categories(id)` | Nhóm sản phẩm |
| `base_unit_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `units(id)` | Đơn vị tính cơ bản (đơn vị quản lý tồn kho) |
| `sku` | `VARCHAR(50)` | NOT NULL, UNIQUE | Mã sản phẩm |
| `barcode` | `VARCHAR(64)` | NULL, UNIQUE | Mã vạch chuẩn EAN/Code128 |
| `name` | `VARCHAR(200)` | NOT NULL, INDEX | Tên sản phẩm |
| `brand` | `VARCHAR(120)` | NULL, INDEX | Thương hiệu |
| `manufacturer` | `VARCHAR(150)` | NULL | Nhà sản xuất |
| `active_ingredient` | `VARCHAR(255)` | NULL, INDEX | Hoạt chất (đặc thù thuốc BVTV/phân bón) |
| `registration_number` | `VARCHAR(100)` | NULL | Số đăng ký lưu hành |
| `cost_price` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá nhập / giá vốn hiện tại theo ĐVT cơ bản |
| `retail_price` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá bán theo ĐVT cơ bản |
| `min_stock_level` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 0.0000 | Mức tồn kho tối thiểu cảnh báo |
| `track_batch` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Có quản lý theo lô / HSD không |
| `description` | `TEXT` | NULL | Mô tả, hướng dẫn sử dụng, liều lượng pha |
| `status` | `ENUM('active','inactive')` | NOT NULL, DEFAULT `'active'`, INDEX | `active`: đang kinh doanh, `inactive`: ngừng kinh doanh |
| `created_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người tạo |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 11. `product_units` — Quy đổi nhiều đơn vị tính
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID quy đổi |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` ON DELETE CASCADE | ID sản phẩm |
| `unit_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `units(id)` | ID đơn vị tính |
| `conversion_rate` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 1.0000 | Hệ số quy đổi ra `base_unit` (VD: 1 Bao = 50 Kg) |
| `barcode` | `VARCHAR(64)` | NULL, UNIQUE | Mã vạch riêng của đơn vị đóng gói (thùng/bao) |
| `sale_price` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá bán áp dụng cho đơn vị này |
| `is_base_unit` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Là đơn vị cơ bản (hệ số = 1) |
| `is_default_purchase` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | ĐVT gợi ý mặc định khi nhập hàng |
| `is_default_sale` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | ĐVT gợi ý mặc định khi bán hàng |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Trạng thái |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| *Ràng buộc* | `UNIQUE(product_id, unit_id)` | | Mỗi sản phẩm không trùng lặp cùng một ĐVT |

#### 12. `product_prices` — Lịch sử thay đổi giá
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID lịch sử giá |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` ON DELETE CASCADE | ID sản phẩm |
| `product_unit_id` | `BIGINT UNSIGNED` | NULL, FK -> `product_units(id)` ON DELETE SET NULL | ĐVT áp dụng (NULL = ĐVT cơ bản) |
| `price_type` | `ENUM('cost','retail')` | NOT NULL, INDEX | Loại giá (`cost`: giá nhập/vốn, `retail`: giá bán) |
| `old_price` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá trước khi đổi |
| `new_price` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá mới |
| `reason` | `VARCHAR(255)` | NULL | Lý do điều chỉnh giá |
| `changed_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người thay đổi |
| `effective_from` | `DATETIME` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Hiệu lực từ |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Thời điểm ghi nhận |

#### 13. `product_images` — Hình ảnh sản phẩm
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID hình ảnh |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` ON DELETE CASCADE | ID sản phẩm |
| `image_path` | `VARCHAR(255)` | NOT NULL | Đường dẫn file ảnh trong `public/uploads/products/` |
| `is_primary` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Ảnh đại diện chính |
| `sort_order` | `INT` | NOT NULL, DEFAULT 0 | Thứ tự hiển thị |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tải lên |

---

### Nhóm 3: Đối tác (Nhà cung cấp & Khách hàng)

#### 14. `suppliers` — Nhà cung cấp
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID nhà cung cấp |
| `code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã NCC (`NCC001`) |
| `name` | `VARCHAR(180)` | NOT NULL, INDEX | Tên nhà cung cấp |
| `phone` | `VARCHAR(20)` | NULL, INDEX | Số điện thoại |
| `email` | `VARCHAR(120)` | NULL | Email |
| `address` | `VARCHAR(255)` | NULL | Địa chỉ |
| `tax_code` | `VARCHAR(50)` | NULL | Mã số thuế |
| `contact_person` | `VARCHAR(120)` | NULL | Người liên hệ |
| `bank_name` | `VARCHAR(120)` | NULL | Ngân hàng |
| `bank_account` | `VARCHAR(60)` | NULL | Số tài khoản |
| `opening_debt` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Nợ đầu kỳ phải trả NCC |
| `current_debt` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Công nợ hiện tại phải trả NCC |
| `notes` | `TEXT` | NULL | Ghi chú |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1, INDEX | Trạng thái hoạt động |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 15. `customers` — Khách hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID khách hàng |
| `code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã khách hàng (`KH001`) |
| `name` | `VARCHAR(180)` | NOT NULL, INDEX | Tên khách hàng |
| `phone` | `VARCHAR(20)` | NULL, INDEX | Số điện thoại |
| `email` | `VARCHAR(120)` | NULL | Email |
| `address` | `VARCHAR(255)` | NULL | Địa chỉ |
| `customer_type` | `ENUM('retail','farmer','agent','cooperative')` | NOT NULL, DEFAULT `'farmer'`, INDEX | Khách lẻ / Nông dân / Đại lý / Hợp tác xã |
| `tax_code` | `VARCHAR(50)` | NULL | Mã số thuế (nếu có) |
| `growing_area` | `VARCHAR(180)` | NULL | Vùng trồng / Ấp / Xã |
| `crop_type` | `VARCHAR(180)` | NULL | Loại cây trồng (Lúa, Sầu riêng, Rau màu...) |
| `season_note` | `VARCHAR(255)` | NULL | Ghi chú mùa vụ & lịch sử canh tác |
| `credit_limit` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Hạn mức cho phép mua nợ (0 = không giới hạn hoặc tùy cấu hình) |
| `opening_debt` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Nợ đầu kỳ phải thu khách |
| `current_debt` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Công nợ hiện tại phải thu |
| `is_walk_in` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Đánh dấu khách lẻ mặc định tại quầy |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1, INDEX | Trạng thái hoạt động |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

---

### Nhóm 4: Quản lý Kho theo Lô & Biến động Kho

#### 16. `product_batches` — Quản lý Lô hàng & Hạn sử dụng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID lô hàng |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | ID sản phẩm |
| `supplier_id` | `BIGINT UNSIGNED` | NULL, FK -> `suppliers(id)` | Nhà cung cấp của lô |
| `batch_code` | `VARCHAR(60)` | NOT NULL | Mã lô sản xuất |
| `manufacture_date` | `DATE` | NULL | Ngày sản xuất (NSX) |
| `expiry_date` | `DATE` | NULL, INDEX | Hạn sử dụng (HSD — đánh index phục vụ FEFO) |
| `cost_price` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá vốn đơn vị cơ bản của lô |
| `notes` | `VARCHAR(255)` | NULL | Ghi chú lô |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo lô |
| *Ràng buộc* | `UNIQUE(product_id, batch_code)` | | Mã lô duy nhất trên từng sản phẩm |

#### 17. `warehouse_stocks` — Tồn kho theo Kho, Sản phẩm và Lô
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID tồn kho |
| `warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | ID kho |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | ID sản phẩm |
| `batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_batches(id)` | ID lô hàng |
| `quantity` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 0.0000 | Số lượng tồn thực tế theo ĐVT cơ bản |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Lần biến động cuối |
| *Ràng buộc* | `UNIQUE(warehouse_id, product_id, batch_id)` | | Khóa duy nhất theo Kho + SP + Lô |

#### 18. `stock_transactions` — Sổ cái Lịch sử Biến động Kho
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID giao dịch kho |
| `transaction_code` | `VARCHAR(50)` | NOT NULL, UNIQUE | Mã giao dịch kho (`STK-...`) |
| `warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | ID kho |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | ID sản phẩm |
| `batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_batches(id)` | ID lô hàng |
| `transaction_type` | `ENUM('purchase_in','sale_out','transfer_out','transfer_in','sale_return_in','purchase_return_out','stocktake_adjust','manual_adjust','purchase_cancel_out','sale_cancel_in')` | NOT NULL, INDEX | Loại biến động kho |
| `reference_type` | `VARCHAR(50)` | NULL, INDEX | Bảng chứng từ gốc (`purchase_receipts`, `sales`...) |
| `reference_id` | `BIGINT UNSIGNED` | NULL | ID chứng từ gốc |
| `reference_code` | `VARCHAR(50)` | NULL | Số chứng từ gốc |
| `quantity_change` | `DECIMAL(15,4)` | NOT NULL | Lượng thay đổi (+ nhập, - xuất) theo ĐVT cơ bản |
| `quantity_before` | `DECIMAL(15,4)` | NOT NULL | Tồn trước giao dịch |
| `quantity_after` | `DECIMAL(15,4)` | NOT NULL | Tồn sau giao dịch |
| `unit_cost` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá vốn tại thời điểm biến động |
| `note` | `VARCHAR(255)` | NULL | Diễn giải |
| `created_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người thực hiện |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP, INDEX | Thời điểm phát sinh |

---

### Nhóm 5: Nhập hàng

#### 19. `purchase_receipts` — Phiếu nhập hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phiếu nhập |
| `receipt_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Số phiếu nhập (`PN-20261203-001`) |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Cửa hàng |
| `warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | Kho nhập |
| `supplier_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `suppliers(id)` | Nhà cung cấp |
| `receipt_date` | `DATETIME` | NOT NULL, INDEX | Ngày nhập hàng |
| `status` | `ENUM('draft','confirmed','cancelled')` | NOT NULL, DEFAULT `'draft'`, INDEX | Trạng thái phiếu |
| `subtotal` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng tiền hàng trước CK/thuế |
| `discount_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Chiết khấu chung phiếu |
| `tax_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng tiền thuế |
| `total_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng giá trị phải trả |
| `paid_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Đã thanh toán |
| `debt_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Còn nợ NCC |
| `payment_status` | `ENUM('unpaid','partial','paid')` | NOT NULL, DEFAULT `'unpaid'` | Trạng thái thanh toán |
| `note` | `TEXT` | NULL | Ghi chú |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập phiếu |
| `confirmed_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người xác nhận nhập kho |
| `confirmed_at` | `DATETIME` | NULL | Thời điểm xác nhận |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy phiếu |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 20. `purchase_details` — Chi tiết phiếu nhập hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID dòng nhập |
| `purchase_receipt_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `purchase_receipts(id)` ON DELETE CASCADE | Thuộc phiếu nhập |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | Sản phẩm |
| `unit_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `units(id)` | ĐVT nhập |
| `batch_id` | `BIGINT UNSIGNED` | NULL, FK -> `product_batches(id)` | Lô hàng được gán/tạo khi xác nhận |
| `batch_code` | `VARCHAR(60)` | NOT NULL | Mã lô nhập |
| `manufacture_date` | `DATE` | NULL | Ngày sản xuất |
| `expiry_date` | `DATE` | NULL | Hạn sử dụng |
| `quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng theo ĐVT nhập |
| `conversion_rate` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 1.0000 | Hệ số quy đổi về ĐVT cơ bản |
| `base_quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng quy đổi (`quantity * conversion_rate`) |
| `unit_price` | `DECIMAL(15,2)` | NOT NULL | Đơn giá theo ĐVT nhập |
| `discount_percent` | `DECIMAL(5,2)` | NOT NULL, DEFAULT 0.00 | % chiết khấu dòng |
| `discount_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền chiết khấu dòng |
| `tax_percent` | `DECIMAL(5,2)` | NOT NULL, DEFAULT 0.00 | % thuế dòng |
| `tax_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền thuế dòng |
| `line_total` | `DECIMAL(15,2)` | NOT NULL | Thành tiền dòng |

#### 21. `purchase_payments` — Lịch sử thanh toán theo phiếu nhập
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID |
| `purchase_receipt_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `purchase_receipts(id)` | Phiếu nhập |
| `payment_id` | `BIGINT UNSIGNED` | NULL, FK -> `payments(id)` | Chứng từ thanh toán tổng hợp |
| `cash_account_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `cash_accounts(id)` | Quỹ tiền chi |
| `payment_method` | `ENUM('cash','bank_transfer')` | NOT NULL, DEFAULT `'cash'` | Hình thức |
| `amount` | `DECIMAL(15,2)` | NOT NULL | Số tiền chi |
| `payment_date` | `DATETIME` | NOT NULL | Ngày thanh toán |
| `status` | `ENUM('confirmed','cancelled')` | NOT NULL, DEFAULT `'confirmed'` | Trạng thái khoản thanh toán |
| `note` | `VARCHAR(255)` | NULL | Ghi chú |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người thực hiện |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày ghi nhận |

---

### Nhóm 6: Bán hàng POS

#### 22. `sales` — Hóa đơn bán hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID hóa đơn |
| `invoice_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Số hóa đơn (`HD-20261203-001`) |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Cửa hàng |
| `warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | Kho xuất hàng |
| `customer_id` | `BIGINT UNSIGNED` | NULL, FK -> `customers(id)` | Khách hàng (hỗ trợ khách lẻ) |
| `sale_date` | `DATETIME` | NOT NULL, INDEX | Thời gian bán |
| `status` | `ENUM('draft','completed','cancelled')` | NOT NULL, DEFAULT `'completed'`, INDEX | Trạng thái hóa đơn |
| `subtotal` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng tiền hàng (sau CK dòng) |
| `item_discount_total` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng chiết khấu từng sản phẩm |
| `discount_type` | `ENUM('amount','percent')` | NOT NULL, DEFAULT `'amount'` | Kiểu CK toàn hóa đơn |
| `discount_value` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá trị CK nhập vào |
| `discount_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền CK toàn hóa đơn |
| `tax_percent` | `DECIMAL(5,2)` | NOT NULL, DEFAULT 0.00 | Thuế suất toàn hóa đơn (%) |
| `tax_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền thuế |
| `total_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng thanh toán |
| `total_cost` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng giá vốn tại thời điểm bán |
| `paid_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Khách đã thanh toán |
| `debt_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Khách mua nợ |
| `change_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền thối lại khách |
| `payment_status` | `ENUM('unpaid','partial','paid')` | NOT NULL, DEFAULT `'paid'`, INDEX | Trạng thái thu tiền |
| `payment_method` | `ENUM('cash','bank_transfer','mixed','credit')` | NOT NULL, DEFAULT `'cash'` | Phương thức thanh toán |
| `note` | `TEXT` | NULL | Ghi chú đơn hàng |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Nhân viên bán hàng |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy hóa đơn |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 23. `sale_details` — Chi tiết hóa đơn bán hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID dòng hóa đơn |
| `sale_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `sales(id)` ON DELETE CASCADE | Thuộc hóa đơn |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | Sản phẩm |
| `unit_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `units(id)` | ĐVT bán |
| `batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_batches(id)` | Lô đã xuất (theo FEFO) |
| `quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng theo ĐVT bán |
| `conversion_rate` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 1.0000 | Hệ số quy đổi tại thời điểm bán |
| `base_quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng quy đổi về ĐVT cơ bản |
| `unit_price` | `DECIMAL(15,2)` | NOT NULL | Giá bán tại thời điểm giao dịch (theo ĐVT bán) |
| `cost_price` | `DECIMAL(15,2)` | NOT NULL | Giá vốn tại thời điểm bán (theo ĐVT cơ bản) |
| `discount_percent` | `DECIMAL(5,2)` | NOT NULL, DEFAULT 0.00 | % chiết khấu dòng |
| `discount_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền chiết khấu dòng |
| `tax_percent` | `DECIMAL(5,2)` | NOT NULL, DEFAULT 0.00 | % thuế dòng |
| `tax_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền thuế dòng |
| `line_total` | `DECIMAL(15,2)` | NOT NULL | Thành tiền bán dòng |
| `line_cost` | `DECIMAL(15,2)` | NOT NULL | Tổng giá vốn dòng (`base_quantity * cost_price`) |

#### 24. `sale_payments` — Lịch sử thu tiền hóa đơn bán
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID |
| `sale_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `sales(id)` | Hóa đơn |
| `payment_id` | `BIGINT UNSIGNED` | NULL, FK -> `payments(id)` | Phiếu thu tổng hợp (nếu thu nợ sau) |
| `cash_account_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `cash_accounts(id)` | Quỹ tiền nhận |
| `payment_method` | `ENUM('cash','bank_transfer')` | NOT NULL, DEFAULT `'cash'` | Hình thức |
| `amount` | `DECIMAL(15,2)` | NOT NULL | Số tiền thực nhận áp cho hóa đơn |
| `payment_date` | `DATETIME` | NOT NULL | Ngày thu |
| `status` | `ENUM('confirmed','cancelled')` | NOT NULL, DEFAULT `'confirmed'` | Trạng thái khoản thu |
| `note` | `VARCHAR(255)` | NULL | Ghi chú |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người thu |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |

---

### Nhóm 7: Chuyển kho & Kiểm kê kho

#### 25. `stock_transfers` — Phiếu chuyển kho
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phiếu chuyển kho |
| `transfer_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Số phiếu chuyển (`CK-20261203-001`) |
| `from_warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | Kho nguồn |
| `to_warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | Kho đích |
| `transfer_date` | `DATETIME` | NOT NULL, INDEX | Ngày chuyển |
| `status` | `ENUM('draft','completed','cancelled')` | NOT NULL, DEFAULT `'draft'`, INDEX | Trạng thái |
| `note` | `TEXT` | NULL | Ghi chú |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập |
| `confirmed_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người xác nhận |
| `confirmed_at` | `DATETIME` | NULL | Thời điểm xác nhận |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

*(Ràng buộc `CHECK (from_warehouse_id <> to_warehouse_id)`)*

#### 26. `stock_transfer_details` — Chi tiết chuyển kho
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID chi tiết |
| `stock_transfer_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stock_transfers(id)` ON DELETE CASCADE | Phiếu chuyển |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | Sản phẩm |
| `batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_batches(id)` | Lô hàng chuyển |
| `unit_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `units(id)` | ĐVT chuyển |
| `quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng chuyển |
| `conversion_rate` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 1.0000 | Hệ số quy đổi |
| `base_quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng cơ bản |
| `note` | `VARCHAR(255)` | NULL | Ghi chú |

#### 27. `stocktakes` — Phiếu kiểm kê kho
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phiếu kiểm kê |
| `stocktake_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Số phiếu kiểm kê (`KK-20261203-001`) |
| `warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | Kho kiểm kê |
| `stocktake_date` | `DATETIME` | NOT NULL, INDEX | Ngày kiểm kê |
| `status` | `ENUM('draft','completed','cancelled')` | NOT NULL, DEFAULT `'draft'`, INDEX | Trạng thái |
| `note` | `TEXT` | NULL | Ghi chú đợt kiểm kê |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập |
| `confirmed_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người duyệt cân bằng kho |
| `confirmed_at` | `DATETIME` | NULL | Thời điểm cân bằng |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 28. `stocktake_details` — Chi tiết kiểm kê theo lô
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID dòng kiểm kê |
| `stocktake_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stocktakes(id)` ON DELETE CASCADE | Phiếu kiểm kê |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | Sản phẩm |
| `batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_batches(id)` | Lô kiểm kê |
| `system_quantity` | `DECIMAL(15,4)` | NOT NULL | Tồn hệ thống (ĐVT cơ bản) |
| `actual_quantity` | `DECIMAL(15,4)` | NOT NULL | Tồn đếm thực tế (ĐVT cơ bản) |
| `difference_quantity` | `DECIMAL(15,4)` | NOT NULL | Chênh lệch (`actual - system`) |
| `unit_cost` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá vốn đơn vị |
| `difference_value` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giá trị chênh lệch |
| `reason` | `VARCHAR(255)` | NULL | Lý do lệch (hao hụt, vỡ, thất thoát...) |

---

### Nhóm 8: Trả hàng (Khách hàng & Nhà cung cấp)

#### 29. `sales_returns` — Phiếu khách trả hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phiếu trả |
| `return_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Mã phiếu trả (`THK-20261203-001`) |
| `sale_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `sales(id)` | Hóa đơn gốc |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Cửa hàng |
| `warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | Kho nhận lại hàng |
| `customer_id` | `BIGINT UNSIGNED` | NULL, FK -> `customers(id)` | Khách hàng |
| `return_date` | `DATETIME` | NOT NULL, INDEX | Ngày trả hàng |
| `status` | `ENUM('draft','completed','cancelled')` | NOT NULL, DEFAULT `'completed'`, INDEX | Trạng thái |
| `total_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng giá trị hàng trả |
| `refund_method` | `ENUM('cash','bank_transfer','reduce_debt','mixed')` | NOT NULL, DEFAULT `'cash'` | Hình thức hoàn trả |
| `cash_account_id` | `BIGINT UNSIGNED` | NULL, FK -> `cash_accounts(id)` | Quỹ tiền hoàn lại (nếu hoàn tiền) |
| `refund_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền hoàn trả trực tiếp cho khách |
| `debt_reduced_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền trừ vào công nợ khách |
| `reason` | `TEXT` | NULL | Lý do trả hàng |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập |
| `confirmed_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người xác nhận |
| `confirmed_at` | `DATETIME` | NULL | Thời điểm xác nhận |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 30. `sales_return_details` — Chi tiết khách trả hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID |
| `sales_return_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `sales_returns(id)` ON DELETE CASCADE | Phiếu trả |
| `sale_detail_id` | `BIGINT UNSIGNED` | NULL, FK -> `sale_details(id)` | Dòng hóa đơn gốc |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | Sản phẩm |
| `batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_batches(id)` | Lô hàng trả |
| `unit_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `units(id)` | ĐVT trả |
| `quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng trả |
| `conversion_rate` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 1.0000 | Hệ số quy đổi |
| `base_quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng cơ bản |
| `unit_price` | `DECIMAL(15,2)` | NOT NULL | Đơn giá hoàn trả |
| `cost_price` | `DECIMAL(15,2)` | NOT NULL | Giá vốn tại thời điểm bán |
| `line_total` | `DECIMAL(15,2)` | NOT NULL | Thành tiền hoàn trả |
| `condition_status` | `ENUM('good','damaged','expired')` | NOT NULL, DEFAULT `'good'` | Tình trạng (`good`: tốt nhập kho bán lại, `damaged`: hư hỏng, `expired`: hết hạn) |

#### 31. `purchase_returns` — Phiếu trả hàng Nhà cung cấp
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phiếu trả NCC |
| `return_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Mã phiếu trả (`THN-20261203-001`) |
| `purchase_receipt_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `purchase_receipts(id)` | Phiếu nhập gốc |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Cửa hàng |
| `warehouse_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `warehouses(id)` | Kho xuất trả |
| `supplier_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `suppliers(id)` | Nhà cung cấp |
| `return_date` | `DATETIME` | NOT NULL, INDEX | Ngày trả |
| `status` | `ENUM('draft','completed','cancelled')` | NOT NULL, DEFAULT `'completed'`, INDEX | Trạng thái |
| `total_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tổng giá trị trả NCC |
| `settlement_method` | `ENUM('cash','bank_transfer','reduce_debt','mixed')` | NOT NULL, DEFAULT `'reduce_debt'` | Hoàn tiền hoặc giảm nợ NCC |
| `cash_account_id` | `BIGINT UNSIGNED` | NULL, FK -> `cash_accounts(id)` | Quỹ nhận tiền hoàn lại |
| `refund_received_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền NCC hoàn lại |
| `debt_reduced_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền giảm trừ nợ NCC |
| `reason` | `TEXT` | NULL | Lý do trả |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập |
| `confirmed_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người xác nhận |
| `confirmed_at` | `DATETIME` | NULL | Thời điểm xác nhận |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 32. `purchase_return_details` — Chi tiết trả hàng Nhà cung cấp
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID |
| `purchase_return_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `purchase_returns(id)` ON DELETE CASCADE | Phiếu trả NCC |
| `purchase_detail_id` | `BIGINT UNSIGNED` | NULL, FK -> `purchase_details(id)` | Dòng nhập gốc |
| `product_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `products(id)` | Sản phẩm |
| `batch_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `product_batches(id)` | Lô xuất trả |
| `unit_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `units(id)` | ĐVT trả |
| `quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng trả |
| `conversion_rate` | `DECIMAL(15,4)` | NOT NULL, DEFAULT 1.0000 | Hệ số quy đổi |
| `base_quantity` | `DECIMAL(15,4)` | NOT NULL | Số lượng cơ bản |
| `unit_price` | `DECIMAL(15,2)` | NOT NULL | Đơn giá trả |
| `line_total` | `DECIMAL(15,2)` | NOT NULL | Thành tiền |
| `reason` | `VARCHAR(255)` | NULL | Lý do |

---

### Nhóm 9: Quỹ tiền, Thanh toán & Công nợ

#### 33. `cash_accounts` — Tài khoản tiền mặt & ngân hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID tài khoản quỹ |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Cửa hàng |
| `code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã quỹ (`CASH-01`, `BANK-VCB`) |
| `name` | `VARCHAR(120)` | NOT NULL | Tên tài khoản quỹ |
| `account_type` | `ENUM('cash','bank')` | NOT NULL, DEFAULT `'cash'` | Tiền mặt / Ngân hàng |
| `bank_name` | `VARCHAR(120)` | NULL | Tên ngân hàng |
| `account_number` | `VARCHAR(60)` | NULL | Số tài khoản |
| `account_holder` | `VARCHAR(120)` | NULL | Chủ tài khoản |
| `opening_balance` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Số dư đầu kỳ |
| `current_balance` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Số dư hiện tại |
| `is_default` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Quỹ mặc định |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Trạng thái |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 34. `payments` — Chứng từ thu/chi công nợ
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phiếu thanh toán |
| `payment_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Số chứng từ (`TT-20261203-001`) |
| `payment_type` | `ENUM('customer_receipt','supplier_payment')` | NOT NULL, INDEX | Thu nợ KH / Trả nợ NCC |
| `partner_type` | `ENUM('customer','supplier')` | NOT NULL | Loại đối tác |
| `partner_id` | `BIGINT UNSIGNED` | NOT NULL, INDEX | ID khách hàng hoặc NCC |
| `cash_account_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `cash_accounts(id)` | Quỹ thu/chi |
| `payment_method` | `ENUM('cash','bank_transfer')` | NOT NULL, DEFAULT `'cash'` | Hình thức |
| `payment_date` | `DATETIME` | NOT NULL, INDEX | Ngày thanh toán |
| `total_amount` | `DECIMAL(15,2)` | NOT NULL | Tổng tiền thanh toán |
| `allocated_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Số tiền đã phân bổ vào chứng từ |
| `unallocated_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tiền dư chưa phân bổ |
| `status` | `ENUM('confirmed','cancelled')` | NOT NULL, DEFAULT `'confirmed'` | Trạng thái |
| `note` | `TEXT` | NULL | Ghi chú |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 35. `payment_allocations` — Phân bổ thanh toán cho nhiều hóa đơn / phiếu nhập
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phân bổ |
| `payment_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `payments(id)` ON DELETE CASCADE | Chứng từ thanh toán |
| `reference_type` | `ENUM('sale','purchase_receipt')` | NOT NULL, INDEX | Loại chứng từ được trừ nợ |
| `reference_id` | `BIGINT UNSIGNED` | NOT NULL, INDEX | ID hóa đơn hoặc phiếu nhập |
| `allocated_amount` | `DECIMAL(15,2)` | NOT NULL | Số tiền phân bổ cho chứng từ này |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày phân bổ |

#### 36. `customer_debts` — Sổ cái công nợ khách hàng
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID bút toán công nợ |
| `customer_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `customers(id)` | Khách hàng |
| `transaction_date` | `DATETIME` | NOT NULL, INDEX | Ngày phát sinh |
| `reference_type` | `ENUM('opening','sale','payment','sales_return','sale_cancel','adjustment')` | NOT NULL, INDEX | Nguồn phát sinh |
| `reference_id` | `BIGINT UNSIGNED` | NULL | ID chứng từ nguồn |
| `reference_code` | `VARCHAR(50)` | NULL | Mã chứng từ nguồn |
| `debit_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Phát sinh tăng nợ |
| `credit_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Phát sinh giảm nợ |
| `balance_before` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Nợ trước giao dịch |
| `balance_after` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Nợ sau giao dịch |
| `note` | `VARCHAR(255)` | NULL | Diễn giải |
| `created_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người thực hiện |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày ghi sổ |

#### 37. `supplier_debts` — Sổ cái công nợ nhà cung cấp
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID bút toán công nợ NCC |
| `supplier_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `suppliers(id)` | Nhà cung cấp |
| `transaction_date` | `DATETIME` | NOT NULL, INDEX | Ngày phát sinh |
| `reference_type` | `ENUM('opening','purchase_receipt','payment','purchase_return','purchase_cancel','adjustment')` | NOT NULL, INDEX | Nguồn phát sinh |
| `reference_id` | `BIGINT UNSIGNED` | NULL | ID chứng từ nguồn |
| `reference_code` | `VARCHAR(50)` | NULL | Mã chứng từ nguồn |
| `debit_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Tăng nợ phải trả NCC |
| `credit_amount` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Giảm nợ phải trả NCC |
| `balance_before` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Nợ trước giao dịch |
| `balance_after` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Nợ sau giao dịch |
| `note` | `VARCHAR(255)` | NULL | Diễn giải |
| `created_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người thực hiện |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày ghi sổ |

---

### Nhóm 10: Chi phí & Sổ quỹ Thu chi

#### 38. `expense_categories` — Danh mục chi phí
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID loại chi phí |
| `code` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã loại chi phí |
| `name` | `VARCHAR(120)` | NOT NULL | Tên loại chi phí (Mặt bằng, Điện nước, Lương...) |
| `description` | `VARCHAR(255)` | NULL | Mô tả |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT 1 | Trạng thái |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 39. `expenses` — Phiếu chi phí vận hành
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID phiếu chi phí |
| `expense_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Mã phiếu chi (`CP-20261203-001`) |
| `store_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `stores(id)` | Cửa hàng |
| `expense_category_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `expense_categories(id)` | Loại chi phí |
| `cash_account_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `cash_accounts(id)` | Quỹ tiền chi |
| `expense_date` | `DATETIME` | NOT NULL, INDEX | Ngày chi |
| `amount` | `DECIMAL(15,2)` | NOT NULL | Số tiền chi |
| `payment_method` | `ENUM('cash','bank_transfer')` | NOT NULL, DEFAULT `'cash'` | Hình thức chi |
| `recipient` | `VARCHAR(150)` | NULL | Người nhận tiền |
| `description` | `TEXT` | NULL | Nội dung chi phí |
| `status` | `ENUM('confirmed','cancelled')` | NOT NULL, DEFAULT `'confirmed'` | Trạng thái |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Ngày cập nhật |

#### 40. `cash_transactions` — Sổ quỹ Thu Chi tổng hợp
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID giao dịch quỹ |
| `transaction_code` | `VARCHAR(40)` | NOT NULL, UNIQUE | Mã phiếu thu/chi (`PT-...` / `PC-...`) |
| `cash_account_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `cash_accounts(id)` | Tài khoản tiền |
| `transaction_type` | `ENUM('in','out')` | NOT NULL, INDEX | `in`: Phiếu thu, `out`: Phiếu chi |
| `category` | `ENUM('sale','customer_debt','purchase','supplier_debt','expense','sales_return','purchase_return','other_in','other_out')` | NOT NULL, INDEX | Phân loại nghiệp vụ thu/chi |
| `reference_type` | `VARCHAR(50)` | NULL, INDEX | Bảng chứng từ liên quan |
| `reference_id` | `BIGINT UNSIGNED` | NULL | ID chứng từ |
| `reference_code` | `VARCHAR(50)` | NULL | Số chứng từ |
| `amount` | `DECIMAL(15,2)` | NOT NULL | Số tiền thu/chi |
| `balance_before` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Số dư trước |
| `balance_after` | `DECIMAL(15,2)` | NOT NULL, DEFAULT 0.00 | Số dư sau |
| `transaction_date` | `DATETIME` | NOT NULL, INDEX | Ngày giao dịch |
| `payer_receiver` | `VARCHAR(150)` | NULL | Người nộp / người nhận |
| `description` | `TEXT` | NULL | Diễn giải |
| `status` | `ENUM('confirmed','cancelled')` | NOT NULL, DEFAULT `'confirmed'` | Trạng thái |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users(id)` | Người lập |
| `cancelled_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người hủy |
| `cancelled_at` | `DATETIME` | NULL | Thời điểm hủy |
| `cancel_reason` | `VARCHAR(255)` | NULL | Lý do hủy |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Ngày tạo |

---

### Nhóm 11: Hệ thống & Nhật ký Hoạt động

#### 41. `audit_logs` — Nhật ký hoạt động hệ thống
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID nhật ký |
| `user_id` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` ON DELETE SET NULL | Người thao tác |
| `username` | `VARCHAR(60)` | NULL | Lưu snapshot tên đăng nhập |
| `action` | `VARCHAR(40)` | NOT NULL, INDEX | Hành động (`login`, `login_failed`, `lock_account`, `create`, `update`, `delete`, `confirm`, `cancel`, `adjust`, `export`, `backup`) |
| `table_name` | `VARCHAR(80)` | NOT NULL, INDEX | Bảng dữ liệu tác động |
| `record_id` | `BIGINT UNSIGNED` | NULL, INDEX | ID bản ghi |
| `old_values` | `JSON` | NULL | Dữ liệu trước khi sửa |
| `new_values` | `JSON` | NULL | Dữ liệu sau khi sửa |
| `ip_address` | `VARCHAR(45)` | NULL | Địa chỉ IP (IPv4/IPv6) |
| `user_agent` | `VARCHAR(255)` | NULL | Trình duyệt / thiết bị |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP, INDEX | Thời điểm thực hiện |

#### 42. `settings` — Cài đặt hệ thống
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID cấu hình |
| `setting_key` | `VARCHAR(80)` | NOT NULL, UNIQUE | Khóa cấu hình (`expiry_warning_days`, `default_tax_percent`...) |
| `setting_value` | `TEXT` | NULL | Giá trị cấu hình |
| `setting_group` | `VARCHAR(50)` | NOT NULL, DEFAULT `'general'`, INDEX | Nhóm cấu hình (`store`, `inventory`, `pos`, `print`) |
| `description` | `VARCHAR(255)` | NULL | Mô tả tham số |
| `updated_by` | `BIGINT UNSIGNED` | NULL, FK -> `users(id)` | Người cập nhật cuối |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Thời điểm cập nhật |
