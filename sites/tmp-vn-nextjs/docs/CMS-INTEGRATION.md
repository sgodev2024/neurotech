# Kết nối frontend Thái Minh với Laravel CMS

Đã triển khai ngày 12/12/2026 từ `cms-backend-20261212.zip`. ZIP gốc không bị chỉnh sửa. Bản backend dùng để tích hợp nằm ở `sites/tmp-cms-integration/cms-backend-20261212/backend`; frontend ở `sites/tmp-vn-nextjs`.

## Kết quả đã chạy thật

- Laravel chạy được PHP 8.3.28, đã cài dependency từ composer.lock và migrate toàn bộ schema vào SQLite **riêng** `database/integration.sqlite`.
- Đã seed cấu hình tối thiểu và tạo SKU `TMP-INTEGRATION-TEST` cùng một bài viết để kiểm thử. Không dùng database của dự án An Vinh hoặc server production.
- Next.js build thành công ở chế độ Node.js; không còn dùng static export cho chế độ CMS.
- Sản phẩm, danh mục, giá/giá khuyến mại, tồn kho và nội dung được đọc từ `/api/v1/storefront` với `no-store`. Slug mới trong CMS mở được mà không phải build lại frontend.
- Session cart, sửa/xóa dòng, xem trước thanh toán, tạo đơn và xem lại đơn đều gọi Laravel qua `/api/cms/*` của Next.js. Không dùng localStorage làm nguồn dữ liệu giỏ trong chế độ CMS.
- Order payload chỉ gửi SKU/số lượng, thông tin nhận hàng và token preview. Laravel tính lại giá, phí giao hàng, khóa tồn kho, trừ kho và lưu đơn. Bấm xác nhận lần thứ hai sau preview mới tạo đơn.
- BFF chuyển cookie session và CSRF về frontend host, giới hạn endpoint, chặn mutation khác Origin, giữ idempotency key khi retry. Không cần khóa quản trị trong JavaScript.
- Đã sửa backend `CheckoutController.php`: từ chối COD/BANK nếu phương thức chưa được bật trong CMS, ở cả preview và tạo đơn.
- Có 11 unit/content tests; script `scripts/check-cms-integration.mjs` đã qua 13 kiểm tra với Next.js + Laravel + database thật. Báo cáo ở `data/cms-integration-test.json`. Kiểm tra UI: sản phẩm → thêm giỏ → checkout preview → xác nhận → mã đơn, và bài viết từ CMS. SMTP chưa cấu hình; không gửi email ra ngoài.

## Cấu hình để trỏ vào backend của anh

Trong **frontend**, tạo `.env.local`:

```dotenv
CMS_BACKEND_URL=https://cms.example.com
CMS_MEDIA_URL=https://cms.example.com
```

`CMS_BACKEND_URL` chỉ là origin Laravel, không thêm `/api` và không chứa tài khoản/mật khẩu. Next.js server phải truy cập được origin đó. `CMS_MEDIA_URL` dùng cho ảnh đường dẫn tương đối; ảnh tuyệt đối do Laravel trả về cần đúng `APP_URL`/storage URL. Không đặt các biến này thành khóa `NEXT_PUBLIC_*` có chứa bí mật.

Trong **backend**, cấu hình `.env` theo database và domain thật:

```dotenv
APP_URL=https://cms.example.com
FRONTEND_URL=https://www.example.com
FRONTEND_ORIGINS=https://www.example.com
SESSION_COOKIE=tmp_cms_session
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
APP_ENV=production
APP_DEBUG=false
```

`SESSION_DOMAIN` để trống vì proxy gắn cookie vào host frontend. Chạy HTTPS cho frontend và CMS. Khi test HTTP localhost, dùng `SESSION_SECURE_COOKIE=false`. CMS đăng nhập quản trị bằng guard riêng; không chuyển route `/admin` qua proxy khách hàng. Không proxy `/api/orders` quản trị hoặc webhook thanh toán qua frontend.

```sh
# Backend, triển khai mới và database riêng đã cấu hình
composer install --prefer-dist --no-interaction
php artisan key:generate
php artisan migrate --force
php artisan db:seed
php artisan cms:create-admin
php artisan storage:link
php artisan optimize

# Frontend
npm ci
npm run build
npm start
```

Chỉ chạy `db:seed` khi khởi tạo database mới; không chạy lên database cũ để tránh ghi đè cấu hình id cố định. Với backend đã vận hành, dùng database/media và APP_KEY hiện có; **không key:generate**, **không db:seed**. Bản sửa PHP đi kèm không yêu cầu migration mới. Chạy clear/refresh config cache sau khi thay env. Đăng nhập `/admin/login`, kiểm tra sản phẩm đã xuất bản, SKU, giá, tồn kho, bật phương thức thanh toán trước khi thử đơn.

## Hợp đồng dữ liệu

| Giao diện | API |
|---|---|
| Trang chủ, danh mục, chi tiết | `GET /api/v1/storefront` |
| Tin tức, trang nội dung/chính sách | trường `content` của storefront |
| Khởi tạo CSRF | `GET /sanctum/csrf-cookie` |
| Giỏ hàng | `GET/POST /api/v1/cart`, `PATCH/DELETE /api/v1/cart/items/{id}` |
| Xác nhận giá/phí | `POST /api/v1/checkout/preview` |
| Đặt hàng | `POST /api/v1/orders`, `Idempotency-Key`, `preview_token` |
| Xem đơn | `GET /api/v1/orders/{code}` bằng đúng session đặt hàng |

Frontend chuẩn hóa URL sản phẩm về `/san-pham/{slug}`, danh mục về `/danh-muc/{slug}`, bài viết về `/tin-tuc/{slug}`, các trang khác về `/{slug}`. Các link website cũ trong nội dung CMS cần biên tập về cấu trúc này. Slug sản phẩm phải duy nhất ở frontend; mã SKU phải duy nhất và ổn định. Các trường hợp cùng slug khác danh mục cần được chuẩn hóa trước khi xuất bản.

Nội dung HTML CMS chỉ render các thuộc tính cho phép, loại script/style/iframe, event handler và URL `javascript:`. Giá `null` hiển thị liên hệ, không biến thành sản phẩm giá 0 để đặt hàng. Nếu bật CMS mà backend hỏng, frontend hiển thị lỗi; không tự lấy giá từ snapshot để tạo đơn.

## Các phần chưa có API trong backend này

- API catalogue trả `variants: []`: CMS chưa quản lý biến thể quy cách. Trước mắt mỗi quy cách cần SKU/sản phẩm riêng; frontend không gán variant snapshot vào SKU backend một cách suy đoán.
- Nhà thuốc, giấy công bố/phiếu kiểm nghiệm, tích điểm và đánh giá chưa có API/module tương ứng trong gói CMS. Nhà thuốc và kiểm nghiệm tiếp tục dùng snapshot từ bản clone, không cập nhật qua CMS. Tích điểm vẫn thông báo chưa kết nối; không cộng điểm giả.
- Chưa có database hoặc media của website đang vận hành trong ZIP. Không thể khôi phục catalogue thực tế chỉ từ mã nguồn. Bản local chứa SKU/bài viết kiểm thử; cần dùng DB/media thật hoặc nhập nội dung trong CMS.
- Header/footer nhận diện Thái Minh vẫn là tài nguyên giao diện gốc; logo, thông tin pháp lý và cấu hình layout chưa ánh xạ toàn bộ sang cấu hình CMS. Menu danh mục lấy từ CMS. Các trang chưa được tạo/xuất bản trong CMS hiển thị trạng thái chưa có nội dung.
- Chưa kiểm thử MySQL production, SMTP thật, thanh toán ngân hàng thật, tải ảnh qua domain production và tài khoản quản trị/CRUD/upload trên server của anh. Đã kiểm thử migration và luồng mua hàng trên SQLite riêng.

## Chạy local lại

PHP có sẵn tại `C:/laragon/bin/php/php-8.3.28-nts-Win32-vs16-x64/php.exe`. File `backend/local-runtime/php.ini` chỉ phục vụ local, không đổi cấu hình PHP toàn máy. Chạy server từ thư mục `backend/public`:

```powershell
& 'C:/laragon/bin/php/php-8.3.28-nts-Win32-vs16-x64/php.exe' -c ../local-runtime/php.ini -S 127.0.0.1:8080 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Trong frontend đã tạo `.env.local` trỏ `http://127.0.0.1:8080`; chạy `npm run dev` hoặc `npm run build` rồi `npm start`. Mở http://localhost:3100. Dùng thống nhất hostname `localhost` khi xem website để cookie/session không bị tách sang `127.0.0.1`.

Trong workspace có thể chạy `sites/tmp-cms-integration/Start-Local.ps1` để mở hai server ở chế độ nền sau khi đã cài dependency, cấu hình env và build. Bản ZIP bàn giao cũng có `Start-Local.ps1`; script không tạo database, không seed, không tạo tài khoản. Dừng process theo PID trong `local-runtime/` khi không dùng. CMS chưa có tài khoản quản trị mặc định: tạo tài khoản của anh bằng `php artisan cms:create-admin` trong backend.

Để xem bản clone snapshot cũ, bỏ trống/xóa biến `CMS_BACKEND_URL` và khởi động lại Next.js. Lệnh chạy và mô tả snapshot cũ lưu ở `docs/SNAPSHOT-20261205.md`; phần static export trong tài liệu cũ không áp dụng cấu hình tích hợp mới.

## Kiểm tra lại

```sh
npm test
npm run check
npm run build
```

Script integration tạo đơn thật **trong database kiểm thử**. Chỉ chạy khi backend chắc chắn là bản local cô lập và có SKU `TMP-INTEGRATION-TEST`:

```sh
node scripts/check-cms-integration.mjs
```

Không đưa `integration.sqlite`, `.env`, `.env.local`, APP_KEY, log/session hoặc vendor/node_modules vào gói source bàn giao. Dữ liệu kiểm thử không phải dữ liệu vận hành.
