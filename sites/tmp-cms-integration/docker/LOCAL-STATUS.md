# Trạng thái Docker local — 14/12/2026

**Image đã build thành công. Hiện Docker/WSL lỗi, chưa thể xác nhận hoàn tất nghiệm thu local. Chưa push Git/production.**

## Đã xác minh

- Frontend Next.js/Node 22 và CMS Laravel/PHP 8.3 Apache build thành công; 11 test frontend và TypeScript đạt.
- MySQL 8.0.46 nhập SQL clean-ready vào volume mới `thai-minh-local_mysql_data`. Trước fixture: đủ 54 bảng, số dòng khớp toàn bộ expected-counts, không thiếu migration trong bộ 70 migration. Báo cáo: `database-baseline-report.json`.
- Cả ba service từng đạt healthy sau build lần hai.
- CMS: đăng nhập quản trị; trang sản phẩm, danh mục, bài viết, đơn hàng, cấu hình trả 200; Vite assets phục vụ đúng; upload ảnh và URL storage hoạt động; ẩn/hiện sản phẩm cập nhật frontend ngay. Báo cáo: `admin-smoke-report.json`.
- Tạo tài khoản local trong `../local-runtime/docker-admin.json` (bị Git ignore), một sản phẩm/bài viết fixture và bật COD để kiểm thử. Đây chưa phải catalogue vận hành.

## Cấu hình và lỗi đã sửa

Frontend: http://localhost:3118 — cổng 3108 đang thuộc dự án tin-nhan-ota, không dừng dự án đó. CMS: http://localhost:8088/admin/login.

Bổ sung `CMS_FRONTEND_ORIGIN=http://localhost:3118` để proxy kiểm tra origin công khai thay vì cổng nội bộ 3000. Bản sửa đã build và service từng healthy. Không tắt kiểm tra origin/CSRF.

## Chưa hoàn tất

13 kiểm tra checkout/API trên Docker/MySQL chưa đạt trọn bộ. Lần đầu phát hiện origin 403; sau sửa, công cụ UI bị hết phiên, đến khi kiểm tra lại Docker đã lỗi I/O. Không dùng báo cáo SQLite cũ làm bằng chứng Docker. Chưa xác nhận hiển thị và thao tác bằng trình duyệt trên stack Docker.

## Blocker hiện tại

Sáng 14/12, log VM báo `I/O error, dev sde` rồi mất kết nối daemon. Restart Docker Desktop timeout; đã terminate riêng WSL docker-desktop và thử restart, vẫn báo `Wsl/Service/CreateInstance/E_FAIL`, error code 6, failure step 2. Chưa xác định nguyên nhân gốc của lỗi ổ đĩa ảo. Không reset/unregister Docker, không xóa image/volume và không sửa filesystem VHDX.

Cần khởi động lại Windows rồi mở Docker Desktop. Khi daemon phản hồi, tiếp tục từ thư mục `sites/tmp-cms-integration`:

```powershell
docker compose up -d --wait --wait-timeout 180
$env:INTEGRATION_FRONTEND='http://localhost:3118'
node ../tmp-vn-nextjs/scripts/check-cms-integration.mjs
node docker/check-cms-admin.mjs
```

Không chạy lại đối chiếu số dòng baseline sạch trên DB đã có fixture/admin; không xóa dữ liệu để làm báo cáo PASS. `verify-local.ps1` mặc định kiểm tra luồng với fixture; chỉ dùng `-VerifyCleanBaseline` trên DB mới chưa thêm dữ liệu. Chưa triển khai Git hoặc production.

## Bàn giao Git

Ngày 14/12/2026, người dùng yêu cầu push mã nguồn vào `https://github.com/sgodev2024/neurotech.git`. Bộ mã được chuẩn bị trên nhánh `codex/nextjs-cms-docker`, loại trừ secrets, tài khoản local, dependency và trạng thái runtime. Yêu cầu push Git không thay đổi kết quả kiểm thử Docker hoặc cho phép triển khai production.
