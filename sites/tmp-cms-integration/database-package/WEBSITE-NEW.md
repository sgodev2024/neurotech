# Database dành cho website mới

Đã kiểm tra file `cms-database-clean-20261212.zip` ngày 12/12/2026. Bản này đã sạch, không cần xóa dữ liệu website cũ.

## File sử dụng

Nhập **chỉ** `cms-database-clean-20261212/02-cms-clean-ready.sql` vào một database MySQL mới và rỗng, ví dụ `thai_minh_cms`. Không nhập thêm file schema-only vào cùng database.

Đối chiếu tĩnh: 54 bảng, 70 migration khớp toàn bộ tên migration backend. Dữ liệu INSERT chỉ nằm trong bốn bảng: migrations (70), banks (76 tên/mã ngân hàng công khai), config_payments (3 phương thức), sgo_config (1 cấu hình trung tính). Không có tài khoản người dùng, sản phẩm, khách hàng hoặc đơn hàng. Đã import độc lập vào MySQL 8.0.46 Docker ngày 13/12/2026: 54 bảng khớp số dòng expected-counts và đủ 70 migration trước khi tạo fixture/admin. Database SQLite kiểm thử được giữ nguyên. Xem `../docker/database-baseline-report.json`.

Tất cả checksum trong MANIFEST.json khớp các file nhận được. Riêng sql_sha256 ghi trong VALIDATION.json khác checksum SQL hiện tại, nên không coi báo cáo PASS đi kèm là bằng chứng kiểm thử runtime của chính file SQL này. Xem LOCAL-AUDIT.json để biết kết quả kiểm tra độc lập.

## Sau khi import

Trong backend `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=thai_minh_cms
DB_USERNAME=thai_minh_cms
DB_PASSWORD=DIEN_MAT_KHAU_RIENG
APP_URL=http://127.0.0.1:8080
FRONTEND_URL=http://localhost:3100
FRONTEND_ORIGINS=http://localhost:3100
SESSION_COOKIE=tmp_cms_session
SESSION_DOMAIN=
```

Tạo database/user riêng trước và thay password mẫu. Giữ nguyên APP_KEY của bản website mới đã khởi tạo; nếu triển khai một bản hoàn toàn mới chưa có APP_KEY thì chạy key:generate một lần.

```sh
php artisan optimize:clear
php artisan migrate:status
php artisan cms:create-admin
php artisan storage:link
```

**Không chạy db:seed hoặc migrate:fresh sau khi nhập bản clean-ready.** Kiểm tra 70 migration đã Ran. Tạo tài khoản admin bằng lệnh tương tác; không có tài khoản mặc định. Cấu hình thương hiệu, nội dung, SMTP và ngân hàng trong CMS. Chỉ bật thanh toán sau khi hoàn tất cấu hình.

Frontend `.env.local` giữ `CMS_BACKEND_URL=http://127.0.0.1:8080`, khởi động lại Next.js sau khi đổi cấu hình. Khi chuyển sang database sạch, frontend sẽ chưa có sản phẩm/bài viết cho đến khi nhập trong CMS. Dữ liệu 38 sản phẩm từ bản clone chưa tự động có trong database MySQL này.

Stack Docker riêng đã được cấu hình dùng MySQL host `db`, database `thai_minh_cms`, frontend cổng 3118 và CMS cổng 8088. Cấu hình 3100/8080 phía trên dành cho cách chạy ngoài Docker. Xem `../docker/LOCAL-STATUS.md` để biết tình trạng kiểm thử và blocker Docker/WSL hiện tại.
