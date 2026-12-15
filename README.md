# Neurotech — Next.js + Laravel CMS

Frontend dựa trên giao diện tmp.vn, tích hợp CMS Laravel và database MySQL sạch. Bộ mã gồm giao diện, CMS/API, tài nguyên tĩnh, migrations, SQL khởi tạo và Docker Compose.

## Chạy local bằng Docker

Yêu cầu Docker Desktop đang Running và PowerShell 7 để chạy script setup.

```powershell
cd sites/tmp-cms-integration
./docker/setup.ps1
docker compose up -d --build --wait --wait-timeout 300
docker compose exec backend php artisan cms:create-admin
```

- Frontend: http://localhost:3118
- CMS: http://localhost:8088/admin/login
- MySQL chỉ truy cập trong mạng Docker, dữ liệu lưu trong volume riêng.

Script setup tự tạo secret trong `.env`; repository không chứa mật khẩu hoặc tài khoản quản trị local. Lệnh tạo admin hỏi thông tin tương tác. SQL clean-ready chỉ được import khi volume MySQL mới và rỗng. Không chạy `db:seed`, `migrate:fresh` hoặc `docker compose down -v` trên dữ liệu cần giữ.

Database sạch chưa có catalogue vận hành. Thêm sản phẩm/nội dung trong CMS hoặc tạo dữ liệu kiểm thử theo [hướng dẫn Docker](sites/tmp-cms-integration/docker/README.md). Không coi SKU kiểm thử là sản phẩm bán thực tế.

## Cấu trúc

| Đường dẫn | Nội dung |
| --- | --- |
| `sites/tmp-vn-nextjs` | Next.js, proxy CMS, giao diện và tài nguyên bản clone |
| `sites/tmp-cms-integration/cms-backend-20261212/backend` | Laravel, CMS Blade, API và migrations |
| `sites/tmp-cms-integration/compose.yaml` | MySQL 8, PHP 8.3 Apache, Node 22 |
| `sites/tmp-cms-integration/database-package` | Schema và SQL clean-ready đã đối chiếu |
| `sites/tmp-cms-integration/docker` | Setup, kiểm thử và báo cáo local |

## Trạng thái kiểm thử

Hai image đã build thành công; 11 test frontend và TypeScript đạt. SQL đã nhập vào MySQL 8.0.46, đủ 54 bảng và 70 migration, số dòng baseline khớp trước khi tạo fixture. Kiểm thử HTTP CMS đăng nhập, các mục quản trị, upload ảnh và ẩn/hiện sản phẩm đã đạt.

Kiểm thử checkout đầy đủ trên Docker và nghiệm thu bằng trình duyệt **chưa hoàn tất**: máy local gặp lỗi I/O ổ đĩa ảo Docker và `Wsl/Service/CreateInstance/E_FAIL`. Bản sửa origin công khai đã build; không coi báo cáo SQLite trước đó là kết quả Docker. Chi tiết: [LOCAL-STATUS.md](sites/tmp-cms-integration/docker/LOCAL-STATUS.md).

API tích điểm, nhà thuốc, kiểm nghiệm và đánh giá chưa có trong backend hiện tại; các phần đó còn dùng dữ liệu giao diện đã chụp. Backend chưa hỗ trợ biến thể quy cách; mỗi quy cách cần SKU riêng. Xem [phạm vi tích hợp](sites/tmp-vn-nextjs/docs/CMS-INTEGRATION.md).

Đã triển khai production ngày 15/12/2026 tại https://neurotechcare.vn, CMS https://neurotechcare.vn/admin/login. Xem [báo cáo production](deploy/STATUS.md) và [hướng dẫn vận hành](deploy/README.md). Domain/HTTPS và secrets riêng đã cấu hình; catalogue còn trống, SMTP/thanh toán và nghiệm thu checkout đầy đủ cần hoàn tất trước khi nhận đơn thực tế.
