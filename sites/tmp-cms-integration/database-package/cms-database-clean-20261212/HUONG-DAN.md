# Database sạch cho backend CMS — 12/12/2026

Nguồn cấu trúc: database production hiện tại của An Vinh, lấy bằng SHOW CREATE TABLE chỉ đọc. Đủ **54 bảng**, **70 migration**, khớp chính xác tên migration của gói backend `cms-backend-20261212` đã bàn giao.

## Chọn file nào?
- `02-cms-clean-ready.sql`: dùng cho website mới, gồm schema và dữ liệu khởi tạo sạch. Đây là file khuyên dùng.
- `01-schema-only.sql`: chỉ cấu trúc, các bảng đều rỗng, dành cho lập trình viên tự thiết kế khởi tạo. KHÔNG nhập hai file nối tiếp vào cùng database.

## Có gì trong bản dùng ngay?
- 70 bản ghi migration để Laravel biết schema đã được áp dụng.
- 76 ngân hàng từ danh mục tĩnh trong backend. Đây là danh mục tên/mã ngân hàng, KHÔNG phải tài khoản nhận tiền.
- Một cấu hình Website CMS trung tính; hotline/email/địa chỉ/logo/SMTP/tài khoản thanh toán để trống.
- Ba phương thức thanh toán khởi tạo, đều tắt để cấu hình lại trước khi dùng.
- Các bảng địa giới giữ dữ liệu nền nếu nguồn có. Nguồn hiện tại có 0 tỉnh, 0 huyện, 0 xã; địa chỉ website đang dựa trên AddressKit, không coi đây là danh mục địa giới offline đầy đủ.
- Các bảng khác RỖNG: users, sản phẩm, danh mục, thương hiệu, nội dung, đơn hàng, báo giá, liên hệ, phân quyền tự tạo, giao dịch, lịch sử SEO, token, hàng đợi và lịch sử tìm kiếm.

## Cài vào website mới
1. Tạo database MySQL 8 MỚI, tên riêng, charset utf8mb4/collation utf8mb4_unicode_ci. Không chọn database An Vinh hoặc website đang hoạt động.
2. Trong phpMyAdmin: chọn database mới → Import → chọn `02-cms-clean-ready.sql` → Go. Hoặc dùng CLI bên dưới (mật khẩu nhập tương tác):
```sh
mysql --default-character-set=utf8mb4 -u NEW_DB_USER -p NEW_DB_NAME < 02-cms-clean-ready.sql
```
3. Giải nén bộ backend đã bàn giao, tạo `.env` từ `.env.example`, điền DB mới và domain mới. Tạo APP_KEY mới, không dùng khóa của An Vinh.
4. Sau khi cài dependency của backend:
```sh
php artisan key:generate
php artisan migrate:status
php artisan cms:create-admin
php artisan storage:link
php artisan optimize:clear
```
5. Vào `/admin/login`, cấu hình thương hiệu, hotline, email, footer, ngân hàng/QR và SMTP. Thêm sản phẩm/nội dung mới. Chỉ bật thanh toán và lập chỉ mục sau khi đã cấu hình đúng.

Không chạy `db:seed` sau khi nhập file dùng ngay: seeder của gói trước có thể cập nhật lại cấu hình mẫu. Không chạy `migrate:fresh` trên database đã dùng. Các bản cập nhật sau chạy `php artisan migrate` như bình thường.
File schema-only không có lịch sử migration: không chạy migrate trực tiếp trên đó vì Laravel sẽ tạo trùng bảng; nên dùng file dùng ngay hoặc tự quản lý baseline.

## Giới hạn và tái sử dụng
Giữ tên bảng sgo_*/anvinh_* để tương thích backend. Không đổi tên hàng loạt. Không có tài khoản/mật khẩu admin mặc định, phải tạo bằng cms:create-admin. Không có dữ liệu media, ngân hàng nhận tiền, credential SMTP/API hoặc dữ liệu khách hàng. SQL không có lệnh xóa bảng/dữ liệu cũ và không tự chọn database; vẫn chỉ nhập vào database mới.
Xem `VALIDATION.json` cho kết quả kiểm thử nhập trên MySQL. Mỗi website cần domain, APP_KEY, database user, mật khẩu và cấu hình tích hợp riêng.
