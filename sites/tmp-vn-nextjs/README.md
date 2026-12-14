# Thái Minh — Next.js + Laravel CMS

Đã tích hợp frontend với backend trong `cms-backend-20261212.zip` ngày 12/12/2026.

- Frontend: `sites/tmp-vn-nextjs`.
- Backend/CMS đã giải nén và kiểm thử: `sites/tmp-cms-integration/cms-backend-20261212/backend`.
- Hướng dẫn cấu hình, phạm vi và kiểm thử: [docs/CMS-INTEGRATION.md](docs/CMS-INTEGRATION.md).
- Báo cáo kiểm thử API/database thật: [data/cms-integration-test.json](data/cms-integration-test.json).

## Docker local (13/12/2026)

Stack Compose nằm tại `../tmp-cms-integration/compose.yaml`. Hướng dẫn và lệnh kiểm thử: [Docker local](../tmp-cms-integration/docker/README.md). Cổng Docker riêng: frontend 3118, CMS 8088; MySQL không publish ra host. Xem README ở gốc repository để biết trạng thái bàn giao Git và kiểm thử local.

## Chạy frontend trực tiếp

```sh
npm ci
# Tạo .env.local theo .env.example, trỏ tới Laravel đã cấu hình
npm run dev
```

Production cần Node.js 22 trở lên:

```sh
npm run build
npm start
```

Mở http://localhost:3100. Frontend dùng Next.js server và proxy `/api/cms/*`; không còn triển khai bằng cách chỉ upload thư mục `out/`.

## Đã kết nối

Sản phẩm, danh mục, nội dung bài viết/trang CMS, session giỏ hàng, sửa/xóa sản phẩm, preview giá/phí, tạo đơn có idempotency, đọc đơn theo session. Giá/tồn kho do Laravel kiểm tra; không dùng tổng tiền gửi từ trình duyệt.

## Cần phân biệt

ZIP không có database/media vận hành. Đã có môi trường kiểm thử SQLite riêng và stack Docker/MySQL với SKU, bài viết kiểm thử. Database sạch chưa có catalogue vận hành; xem docker/LOCAL-STATUS.md ở dự án tích hợp để biết blocker WSL hiện tại. Backend chưa có API tích điểm, nhà thuốc, kiểm nghiệm và đánh giá, nên các phần đó chưa được CMS quản lý. Bản backend chưa có biến thể quy cách; mỗi quy cách cần SKU riêng.

Để sử dụng backend đang vận hành, cấu hình `CMS_BACKEND_URL` và media/domain đúng theo tài liệu. Không chạy seed hoặc tạo APP_KEY mới lên database cũ.

## Kiểm tra

```sh
npm test
npm run check
npm run build
```

Tài liệu bản clone tĩnh ban đầu: [docs/SNAPSHOT-20261205.md](docs/SNAPSHOT-20261205.md).
