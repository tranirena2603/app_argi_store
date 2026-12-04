# TÀI LIỆU PHÂN TÍCH YÊU CẦU HỆ THỐNG — AGRI STORE

## 1. Tổng quan dự án
- **Tên hệ thống:** AGRI STORE — Phần mềm Quản lý Cửa hàng Vật tư Nông nghiệp (ERP / POS / Quản lý Kho).
- **Tên cơ sở dữ liệu:** `agri_store` (MySQL 8, InnoDB, `utf8mb4_unicode_ci`).
- **Mục tiêu:** Số hóa toàn diện quy trình vận hành của một cửa hàng/đại lý vật tư nông nghiệp thực tế: từ quản lý danh mục hàng hóa đặc thù (phân bón, thuốc BVTV, hạt giống, dụng cụ), nhập hàng theo lô & hạn sử dụng, bán hàng POS quy đổi đa đơn vị tính và xuất kho FEFO, quản lý công nợ nông dân/nhà cung cấp theo mùa vụ, thu chi quỹ tiền mặt/ngân hàng, đến báo cáo tài chính và nhật ký kiểm soát nội bộ.

---

## 2. Phân tích nghiệp vụ đặc thù ngành Vật tư Nông nghiệp

| Đặc thù thực tế | Giải pháp thiết kế trong AGRI STORE |
|---|---|
| **Thuốc BVTV & Phân bón có thông tin pháp lý riêng** | Sản phẩm lưu thêm: `active_ingredient` (Hoạt chất), `registration_number` (Số đăng ký lưu hành), `manufacturer` (Nhà sản xuất), `brand` (Thương hiệu). |
| **Mua sỉ - bán lẻ theo nhiều đơn vị tính (ĐVT)** | Ví dụ: Phân bón nhập **Bao (50kg)**, bán theo **Bao** hoặc **Kg**; Thuốc trừ sâu nhập **Thùng (40 chai)**, bán **Thùng / Hộp / Chai**. Tồn kho luôn chuẩn hóa về **ĐVT cơ bản** (`base_unit_id`) thông qua bảng `product_units` (`conversion_rate`). |
| **Quản lý chặt chẽ Lô sản xuất & Hạn sử dụng (HSD)** | Mọi lô nhập qua `product_batches` đều có `batch_code`, `manufacture_date`, `expiry_date`, `cost_price`. Hỗ trợ cảnh báo sắp hết hạn (mặc định 30 ngày) và đã hết hạn. |
| **Nguyên tắc xuất kho FEFO (First Expired First Out)** | Khi bán hàng POS hoặc xuất kho, hệ thống tự động ưu tiên chọn lô còn tồn có `expiry_date` gần nhất chưa hết hạn để tránh tồn đọng hàng cận date. |
| **Khách hàng nông dân mua chịu theo mùa vụ** | Bảng `customers` lưu `customer_type` (`retail`, `farmer`, `agent`, `cooperative`), `growing_area` (vùng trồng), `crop_type` (cây trồng), `season_note` (mùa vụ), `credit_limit` (hạn mức nợ), `opening_debt`, `current_debt` và sổ cái `customer_debts`. |
| **Thanh toán công nợ linh hoạt, phân bổ nhiều hóa đơn** | Nông dân thu hoạch xong thường trả một cục tiền cho nhiều hóa đơn mua chịu trước đó. Bảng `payments` + `payment_allocations` cho phép thu/chi một phần và phân bổ vào nhiều chứng từ. |
| **Trả hàng phân loại tình trạng hàng hóa** | Khi khách trả hàng (`sales_returns`), phân loại rõ `good` (tốt -> nhập lại kho bán tiếp), `damaged` (hư hỏng), `expired` (hết hạn -> ghi nhận riêng, không trộn vào hàng bán tốt). |
| **Bảo toàn dữ liệu lịch sử & kế toán** | Không dùng `FLOAT` cho tiền (`DECIMAL(15,2)` cho tiền, `DECIMAL(15,4)` cho số lượng/hệ số). Không xóa chứng từ đã phát sinh giao dịch; hủy chứng từ phải tạo bút toán đảo ngược kho, công nợ và quỹ trong cùng `DB Transaction`. |

---

## 3. Tác nhân & Ma trận phân quyền (RBAC)

| Vai trò (`roles`) | Mã vai trò | Phạm vi quyền hạn chính |
|---|---|---|
| **Admin** | `admin` | Toàn quyền hệ thống: cấu hình cửa hàng, nhân viên, phân quyền, sao lưu DB, xem nhật ký audit, duyệt/hủy mọi chứng từ. |
| **Quản lý cửa hàng** | `manager` | Quản lý sản phẩm, giá, nhập/bán/trả hàng, kho, chuyển kho, kiểm kê, công nợ, thu chi, chi phí, xem tất cả báo cáo (kể cả lợi nhuận). |
| **Nhân viên bán hàng** | `cashier` | Truy cập POS bán hàng, tạo hóa đơn, in hóa đơn, tìm sản phẩm, quản lý khách hàng, thu tiền bán hàng & tạo phiếu trả hàng khách (theo quyền). |
| **Nhân viên kho** | `warehouse` | Xem tồn kho, nhập hàng, chuyển kho, kiểm kê kho, theo dõi lô/HSD/cảnh báo tồn tối thiểu, trả hàng NCC. Không xem báo cáo lợi nhuận/tài chính nhạy cảm. |
| **Nhân viên kế toán** | `accountant` | Quản lý công nợ khách hàng/NCC, thu chi quỹ tiền mặt/ngân hàng, chi phí vận hành, đối chiếu báo cáo doanh thu - lợi nhuận - công nợ - xuất Excel/PDF. |

> **Nguyên tắc bảo mật:** Mọi route API và trang giao diện đều phải đi qua `AuthMiddleware` (kiểm tra phiên đăng nhập) và `RoleMiddleware` (kiểm tra mã quyền `permission_code` ở Backend), tuyệt đối không chỉ ẩn menu trên UI.

---

## 4. Danh mục 15 nhóm chức năng nghiệp vụ & 20 menu chính

### Ánh xạ 20 Menu trên Sidebar với nhóm nghiệp vụ:
1. **Tổng quan** (`/dashboard`): KPI doanh thu ngày/tháng, giá trị tồn kho, công nợ phải thu/phải trả, thu-chi, lợi nhuận gộp, biểu đồ Chart.js, top bán chạy, cảnh báo hết hàng & cận HSD.
2. **Sản phẩm** (`/products`): CRUD, ngừng kinh doanh, mã SKU tự động/thủ công, barcode, ảnh, hoạt chất, số ĐKLH, đa ĐVT & quy đổi, lịch sử thay đổi giá.
3. **Danh mục sản phẩm** (`/categories`): Cây danh mục (Phân bón, Thuốc BVTV -> Thuốc trừ sâu/trừ bệnh/trừ cỏ, Hạt giống, Dụng cụ, Vật tư khác).
4. **Đơn vị tính** (`/units`): Quản lý danh mục ĐVT chuẩn (Kg, Bao, Chai, Gói, Lít, Thùng, Hộp, Cái...).
5. **Nhà cung cấp** (`/suppliers`): Hồ sơ NCC, MST, nợ đầu kỳ, công nợ hiện tại, lịch sử nhập & thanh toán.
6. **Khách hàng** (`/customers`): Hồ sơ khách lẻ/nông dân/đại lý/HTX, vùng trồng, cây trồng, mùa vụ, hạn mức nợ, lịch sử mua & trả nợ.
7. **Nhập hàng** (`/purchases`): Tạo phiếu nhập nhiều dòng, ĐVT nhập quy đổi tự động, mã lô, NSX, HSD, chiết khấu, thuế, thanh toán ngay hoặc ghi nợ, in phiếu, hủy phiếu đúng quy trình.
8. **Bán hàng (POS)** (`/sales`): Màn hình POS tìm nhanh/quét barcode, giỏ hàng đa ĐVT, tự động chọn lô FEFO, chiết khấu dòng/hóa đơn, thuế, khách lẻ/khách quen, thanh toán hỗn hợp hoặc bán chịu, in/xuất PDF hóa đơn, lịch sử & hủy hóa đơn.
9. **Quản lý kho** (`/inventory`): Tồn theo sản phẩm, theo kho, theo lô; biến động `stock_transactions`; cảnh báo dưới tồn tối thiểu, sắp hết hạn, đã hết hạn; điều chỉnh kho; xuất Excel tồn kho.
10. **Chuyển kho** (`/transfers`): Chuyển đích danh sản phẩm & lô hàng từ kho nguồn sang kho đích trong 1 transaction.
11. **Kiểm kê kho** (`/stocktakes`): Tạo phiếu kiểm kê theo kho, so sánh tồn hệ thống vs thực tế, tự động sinh giao dịch điều chỉnh kho khi xác nhận.
12. **Trả hàng** (`/returns`): Trả hàng khách (từ hóa đơn gốc, chọn lô, phân loại tốt/hỏng/hết hạn, hoàn tiền/trừ nợ) và Trả hàng NCC (từ phiếu nhập gốc, hoàn tiền/trừ nợ NCC).
13. **Công nợ** (`/debts`): Sổ cái công nợ khách hàng & NCC, báo cáo nợ quá hạn/theo đối tác, thu/chi trả nợ phân bổ nhiều chứng từ.
14. **Thu chi** (`/cash`): Quản lý tài khoản tiền mặt & ngân hàng, lập phiếu thu/phiếu chi, sổ quỹ, báo cáo thu chi theo ngày/tháng/năm.
15. **Chi phí** (`/expenses`): Phân loại chi phí (mặt bằng, điện nước, vận chuyển, lương, phát sinh), hạch toán giảm quỹ.
16. **Báo cáo thống kê** (`/reports`): 10 báo cáo chuyên sâu, lọc theo khoảng thời gian, xuất Excel & PDF.
17. **Quản lý nhân viên** (`/users`): Hồ sơ nhân viên, tài khoản, gán cửa hàng/vai trò, khóa/mở khóa, đổi mật khẩu.
18. **Phân quyền** (`/roles`): Ma trận vai trò — quyền hạn (`roles` <-> `permissions`).
19. **Cài đặt hệ thống** (`/settings`): Thông tin cửa hàng, mẫu chân trang hóa đơn, số ngày cảnh báo HSD, cấu hình mã chứng từ, sao lưu database (`.sql`).
20. **Nhật ký hoạt động** (`/audit-logs`): Tra cứu lịch sử thao tác (`old_values`, `new_values`, user, IP, thời gian).

---

## 5. Yêu cầu phi chức năng
- **Hiệu năng:** Truy vấn danh sách dùng DataTables/phân trang, đánh index trên các khóa tra cứu (`sku`, `barcode`, `expiry_date`, `sale_date`, `receipt_date`, `reference_id`).
- **Toàn vẹn dữ liệu:** Tất cả thao tác tác động đồng thời >= 2 đối tượng (kho, công nợ, tiền, chứng từ) bắt buộc bọc trong `PDO::beginTransaction()` ... `commit()` / `rollBack()`, dùng `SELECT ... FOR UPDATE` khi trừ tồn kho POS/chuyển kho/trả hàng để chống race condition.
- **Bảo mật:** PDO Prepared Statements 100%, `password_hash(PASSWORD_BCRYPT/ARGON2ID)`, escape XSS (`htmlspecialchars`), CSRF Token cho toàn bộ POST/PUT/DELETE/AJAX, validate MIME + size file upload, không truy cập ngoài `public/`.
