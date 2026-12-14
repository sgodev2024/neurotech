# Backend + giao diện CMS — bản xuất 12/12/2026

## Phạm vi
Nguồn: thư mục `an-vinh/backend` đang có trong workspace. Đây là bản chụp mã nguồn local, chưa đối chiếu trực tiếp với server production.
Laravel 10, giao diện CMS Blade trong `resources/views/backend`, trang đăng nhập trong `resources/views/auth`; CSS/JS/font trong `public/backend` và `public/auth`. Backend API, email/PDF, migrations và lockfiles được giữ lại.
Không kèm Next.js giao diện bán hàng. CMS không cần Next.js để đăng nhập/quản trị; các liên kết Xem website cần FRONTEND_URL của website mới.
Không kèm database, sản phẩm, đơn hàng, khách hàng, media upload, vendor, node_modules, log, session, cache hoặc thông tin đăng nhập của website cũ.

## Cài đặt website mới
1. Chuẩn bị PHP 8.3, Composer 2, Node.js 22 và MySQL 8. Bật pdo_mysql, mbstring, zip, gd, intl, bcmath, exif, dom/xml và fileinfo.
2. Trong `backend`, sao chép `.env.example` thành `.env`. Tạo database và user RIÊNG; cấu hình DB, APP_URL, FRONTEND_URL, FRONTEND_ORIGINS. Không dùng database đang chạy của website khác.
3. Chạy:
```sh
composer install --prefer-dist --no-interaction
php artisan key:generate
npm ci
npm run build
php artisan migrate
php artisan db:seed
php artisan cms:create-admin
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8080
```
4. Truy cập http://localhost:8080/admin/login bằng tài khoản vừa tạo. Không có tài khoản hay mật khẩu mặc định.
5. Trong CMS cấu hình lại tên công ty, logo, hotline, liên hệ, footer, SMTP và ngân hàng/QR. Thêm danh mục, thương hiệu, sản phẩm, bài viết theo website mới. Phương thức thanh toán mặc định chưa bật; phải nhập thông tin hợp lệ rồi bật.
6. Cấu hình SMTP, gửi test và kiểm tra email đơn hàng trên website mới. Mặc định MAIL_MAILER=log để tránh gửi ngoài khi chưa cấu hình.

Chỉ chạy db:seed khi khởi tạo database mới: seeder mặc định cập nhật các dòng cấu hình id cố định, không dùng để nâng cấp website đã có dữ liệu.

## Đưa lên server
Document root phải là `backend/public`, không phải gốc backend. PHP cần ghi được storage và bootstrap/cache. Cấu hình HTTPS, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true và domain thực. Chạy composer install --no-dev và php artisan optimize sau khi cấu hình xong. Không phục vụ `.env` công khai.
Nếu frontend ở cùng domain, reverse proxy /admin, /api, /sanctum và tài nguyên CMS về Laravel; frontend công khai là ứng dụng riêng. Tham khảo `ARCHITECTURE.txt`.

## Những gì đã điều chỉnh trong bản xuất
- Gỡ các lệnh import dữ liệu/demo An Vinh; giữ nguyên phần nghiệp vụ, routes và database schema để tránh làm hỏng tính tương thích.
- Thay seeder bằng cấu hình tối thiểu, bỏ tài khoản/mật khẩu mẫu và catalogue mẫu.
- Thêm cms:create-admin để nhập tài khoản mới tương tác, không ghi đè tài khoản đã có.
- Logo trang đăng nhập và sidebar đổi thành WEBSITE CMS; APP_NAME/FRONTEND_URL cấu hình qua env.
- Bỏ đoạn cấu hình credential cũ nằm trong comment; tạo env mẫu trống.
- Tắt connector CKFinder standalone (bản cũ cho phép truy cập không xác thực), bỏ license/domain mẫu. Upload qua các route CMS có xác thực; nếu cần CKFinder riêng phải tích hợp xác thực và license hợp lệ.

## Giới hạn cần biết
Đây là bộ mã nguồn tái sử dụng từ dự án hiện tại, chưa phải CMS độc lập mọi ngành. Một số tên bảng `sgo_*`, `anvinh_*`, API và các mẫu email/PDF vẫn giữ hợp đồng cũ. Tìm tên thương hiệu/domain cũ trước khi triển khai website mới, nhất là mẫu báo giá/email và nội dung mặc định; không đổi tên bảng hàng loạt.
Các trình soạn thảo, file manager và thư viện giao diện giữ nguyên bản đang có; rà soát license và cập nhật dependency trước khi đưa vào dự án mới. Không hiểu license MIT của Laravel là license của toàn bộ thư viện đi kèm.
Máy hiện tại không có PHP CLI và Docker daemon đang tắt: bản xuất đã kiểm tra cấu trúc/checksum/archive, chưa chạy migrate từ database trắng hoặc smoke-test CMS. Cần thực hiện các bước cài đặt và kiểm thử đăng nhập, CRUD sản phẩm, upload, SMTP, phân quyền trên môi trường thử trước khi dùng production.
