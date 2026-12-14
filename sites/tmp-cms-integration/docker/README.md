# Docker local — Thái Minh

Stack riêng tên `thai-minh-local`: MySQL 8, Laravel/PHP 8.3 Apache, Next.js/Node 22. Cổng host chỉ bind loopback: frontend `http://localhost:3118`, CMS `http://localhost:8088/admin/login`. Không dùng cổng 3100/8080 của bản local trước.

## Khởi động

Từ `sites/tmp-cms-integration` trên PowerShell:

```powershell
./docker/setup.ps1
docker compose config --quiet
docker compose up -d --build --wait --wait-timeout 300
docker compose ps
```

Script setup tạo APP_KEY và mật khẩu DB ngẫu nhiên trong `.env` bị Git ignore; không thay `.env` của backend đã chạy trước. Compose không publish cổng database. Không copy env, SQLite hay vendor/node_modules host vào image.

MySQL chỉ nhập `02-cms-clean-ready.sql` khi volume `mysql_data` mới và rỗng. Không chạy db:seed sau import. Image backend build cả Vite assets của CMS; storage/session/upload nằm trong volume riêng. SMTP dùng log và PayOS tắt để test không gửi ra ngoài.

## Kiểm tra database sạch trước khi tạo dữ liệu kiểm thử

```powershell
docker compose cp docker/verify-database.php backend:/var/www/html/scripts/verify-database.php
docker compose cp database-package/cms-database-clean-20261212/expected-counts.json backend:/tmp/expected-counts.json
docker compose exec -T backend php scripts/verify-database.php /tmp/expected-counts.json
docker compose exec -T backend php artisan migrate:status
```

Kiểm tra 54 bảng và 70 migration. Đối chiếu số dòng phải được làm trước fixture hoặc nhập catalogue.

## Dữ liệu kiểm thử và luồng mua hàng

```powershell
docker compose exec -T backend php scripts/docker-local-fixture.php
$env:INTEGRATION_FRONTEND='http://localhost:3118'
node ../tmp-vn-nextjs/scripts/check-cms-integration.mjs
```

Fixture chỉ chấp nhận APP_ENV=local, MySQL host `db`, database `thai_minh_cms`; tạo SKU `TMP-INTEGRATION-TEST`, bài viết kiểm thử và bật COD cho test. Script integration tạo đơn trong database này, không dùng cho production. Kết quả ghi vào `../tmp-vn-nextjs/data/cms-integration-test.json`.

Tạo tài khoản quản trị của bạn bằng lệnh tương tác, không có mật khẩu mặc định:

```powershell
docker compose exec backend php artisan cms:create-admin
```

Sau đó kiểm tra đăng nhập, danh mục/sản phẩm, bài viết, upload ảnh và đơn hàng trong CMS. ZIP database sạch chưa có catalogue 38 sản phẩm; không xem fixture là dữ liệu vận hành. Tích điểm/nhà thuốc/kiểm nghiệm vẫn theo phạm vi tích hợp ghi trong tài liệu frontend.

## Vận hành local

```powershell
docker compose logs --tail 100 backend frontend db
docker compose stop
docker compose start
```

`docker compose down` giữ volume; **không dùng `down -v`** nếu muốn giữ dữ liệu. Không chạy prune để xử lý lỗi stack này. Chưa push Git hay deploy production. Khi duyệt local xong mới chuẩn bị cấu hình HTTPS, domain, database production, quản trị và secrets riêng.

## Kết quả phiên triển khai

Xem [LOCAL-STATUS.md](LOCAL-STATUS.md) trước khi nghiệm thu. Đã có tài khoản admin local với mật khẩu ngẫu nhiên trong `../local-runtime/docker-admin.json` (không đưa file này lên Git). Khi Docker chạy lại, có thể đăng nhập CMS bằng tài khoản đó.

`./docker/verify-local.ps1` chạy lại smoke test và đặt tồn kho SKU kiểm thử về 20. Chỉ thêm `-VerifyCleanBaseline` khi database vừa import và chưa có fixture/admin. Có thể chạy `node docker/check-cms-admin.mjs` để kiểm tra quản trị bằng tài khoản local; script chỉ thay trạng thái SKU kiểm thử và tải một ảnh nhỏ.

Compose dùng `CMS_FRONTEND_ORIGIN` để kiểm tra origin đúng cổng frontend ngoài Docker; khi đổi domain/cổng phải cập nhật biến này cùng FRONTEND_URL/FRONTEND_ORIGINS của backend.
