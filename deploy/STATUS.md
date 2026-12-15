# Production — 15/12/2026

Đã triển khai tại `/usr/share/nginx/html/neurotechcare.vn` trên server `123.31.31.39`.

- Website: https://neurotechcare.vn
- CMS: https://neurotechcare.vn/admin/login
- Docker project `neurotechcare`: frontend, backend, MySQL đều healthy; build exit 0.
- HTTPS Let's Encrypt gồm www, hạn 15/03/2027, đã có lịch gia hạn và hook reload Nginx. HTTP và www chuyển hướng 301 về tên miền HTTPS chuẩn.
- Đã xác minh HTTP 200 trang chủ, danh sách sản phẩm, tin tức, giỏ hàng và CMS; HTTP 200 trang chủ/CMS qua Cloudflare.
- Database sạch MySQL 8.0.46: đủ 54 bảng, số dòng khớp, đủ 70 migration trước khi tạo admin. Không nhập dữ liệu fixture hoặc đơn hàng local.
- Đăng nhập admin production và các mục sản phẩm/danh mục/tin tức/đơn hàng/cấu hình đạt. CSS/JS CMS và logo phục vụ đúng.
- Proxy từ frontend đến Laravel: thiếu CSRF trả 419, sai origin trả 403, token hợp lệ đến validation 422 mà không tạo dữ liệu. Báo cáo: `production-smoke-report.json`.

Đã tạo admin với email `admin@neurotechcare.vn`; mật khẩu ngẫu nhiên nằm trong `deploy/admin-credentials.json` trên server (mode 600), không commit. Bản bàn giao local nằm ở `sites/tmp-cms-integration/local-runtime/neurotechcare-production-admin.json` của workspace gốc.

Catalogue và bài viết CMS hiện trống theo database chuẩn. Cần nhập nội dung, cấu hình thương hiệu, SMTP và thanh toán. Chưa chạy một đơn hàng thật trên production; chưa nghiệm thu toàn bộ luồng checkout qua trình duyệt. Không coi các kiểm tra HTTP/session này là bằng chứng mọi chức năng nghiệp vụ đã hoàn tất.
