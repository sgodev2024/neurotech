# Neurotech Care production

Server: `123.31.31.39`. Thư mục: `/usr/share/nginx/html/neurotechcare.vn`.
Tên miền: `https://neurotechcare.vn`; CMS: `/admin/login`.

```sh
docker compose -f deploy/compose.production.yaml up -d --build --wait --wait-timeout 600
docker compose -f deploy/compose.production.yaml ps
```

Secrets riêng ở `deploy/.env` (mode 600), không commit. APP_KEY và mật khẩu DB được tạo ngẫu nhiên trên server. MySQL không publish cổng; frontend và backend bind loopback 3118/8088. Nginx chỉ proxy đến ứng dụng, không phục vụ thư mục mã nguồn.

Chứng chỉ Let's Encrypt: `/etc/letsencrypt/live/neurotechcare.vn/`, gồm cả www. Giữ ACME webroot `/var/lib/letsencrypt`. Kiểm tra `nginx -t` trước reload. Không thay SSL mode Cloudflare toàn zone.

SQL clean-ready chỉ nhập khi volume mới. Không chạy seed, migrate:fresh hoặc down -v trên dữ liệu vận hành. Dữ liệu sản phẩm/nội dung và SMTP/thanh toán phải được cấu hình trong CMS; không đưa fixture lên production.

Tạo admin tương tác nếu chưa có tài khoản:
```sh
docker compose -f deploy/compose.production.yaml exec backend php artisan cms:create-admin
```

Không dùng script checkout fixture local trên production. Báo cáo nghiệm thu triển khai được ghi riêng sau kiểm tra server.
