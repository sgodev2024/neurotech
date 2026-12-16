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

## Sửa chế độ bảo trì — 15/12/2026

Nguyên nhân: frontend Next.js chưa dùng trạng thái bảo trì trong CMS. Đã bổ sung `proxy.ts` kiểm tra `/api/v1/site-status` mỗi request trang công khai, không cache. Khi bật hoặc không đọc được trạng thái CMS, trả trang thông báo 503 với Retry-After và noindex. API giữ phản hồi bảo trì JSON từ Laravel; CMS và tài nguyên tĩnh vẫn truy cập được.

Đã kiểm tra bằng form CMS: bật → 503 ở trang chủ/sản phẩm/tin tức/giỏ hàng/URL không tồn tại; tắt → 200 trở lại; CMS luôn truy cập được. Xác nhận trang chủ 503 và CMS 200 qua Cloudflare. Khôi phục maintenance=true theo trạng thái người dùng trước kiểm thử; không thay quyền lập chỉ mục. Báo cáo: `maintenance-smoke-report.json`.

## Admin xem trước khi bảo trì

Frontend xác thực phiên qua Laravel `/admin/maintenance-access`, chỉ cho admin đang hoạt động xem trước. Server fetch dữ liệu CMS chuyển cookie phiên của request, không cache. Đã kiểm tra admin 200 với dữ liệu CMS, khách/cookie giả 503 và đăng xuất trở lại 503. Bảo trì vẫn bật. Phiên nghiệm thu tạm đã đăng xuất; không đổi mật khẩu tài khoản hiện có.

## Nhận diện Neurotech Care

Đã áp dụng bảng màu navy #0B263D, đỏ #D9272E, nền trắng/xám; font Arial/Helvetica Neue hỗ trợ tiếng Việt. Header, footer, hero trang chủ, metadata/favicon, trang bảo trì và logo CMS dùng nhận diện mới. Bộ logo raster được xuất từ JPG người dùng cung cấp, giữ nguyên chữ và tỷ lệ, nền trắng. Xem public/brand/README.md trong frontend. Build cuối exit 0 và ba service healthy; logo-480.png HTTP 200. Chưa nghiệm thu trực quan toàn bộ trang responsive.

## Demo theo frontend đã duyệt

Đã triển khai 38 sản phẩm và 47 bài viết demo từ snapshot. Nhóm sản phẩm và nhóm bài viết tự chuyển độc lập sang dữ liệu xuất bản CMS, không cần build. Demo chỉ hiển thị, không nhận đặt hàng và không ghi DB. Đã kiểm tra HTML trang chủ/catalogue/chi tiết/bài viết bằng phiên admin; phiên đã đăng xuất, file phiên đã xóa. Build exit 0. Xem DEMO-CONTENT.md về quy tắc chuyển nguồn.

## Section tin tức theo bố cục demo

Đã thay grid cũ bằng ba tab chuyên mục, một bài nổi bật ảnh trái/nội dung phải và bốn bài nhỏ phía dưới; mobile xếp lại theo chiều dọc và hai cột. Ảnh, summary và thứ tự demo khôi phục từ section news-v2 trong snapshot trang chủ. Bộ demo hiện 54 bài sau khôi phục các bài ở trang chủ. Giữ nhận diện Neurotech Care. Bài nổi bật trong ảnh tham chiếu mới chưa có trong snapshot cũ. Build exit 0, frontend healthy và smoke test các trang demo đạt.

## Khôi phục trang chủ và sửa khối video — 16/12/2026

Trang chủ dùng lại HTML/CSS nguồn hiện tại thay component tổng hợp. Khi CMS có dữ liệu xuất bản, gắn tin tức/sản phẩm vào slot theo class nguồn. Logo/màu Neurotech Care được giữ; các thông tin pháp lý doanh nghiệp mẫu không được nhận làm thông tin Neurotech.

Khối video dùng component HomeVideos: danh sách 8 video có chiều cao theo khối bên trái qua ResizeObserver, cuộn riêng; mobile giới hạn 280px. Chọn mục đổi poster/tiêu đề; nhấn phát mở iframe YouTube trong khung 16:9. Chặn sự kiện nổi bọt tránh mở thêm modal cũ. Build/test/TypeScript đạt, container healthy; HTML production đã kiểm tra đủ 8 video và cấu trúc trang chủ nguồn. Công cụ UI không hoạt động nên chưa xác minh playback/responsive bằng trình duyệt thực tế.

## Slider danh mục và thương hiệu — 16/12/2026

Thay HTML slider phụ thuộc Slick chưa khởi tạo bằng HomeCarousels: danh mục hiển thị một banner trong viewport overflow hidden, chuyển bằng nút/dot; thương hiệu là hàng ngang 4 logo desktop, 2 mobile, cuộn riêng. Loại hai mục logo lặp do nguồn dùng cho carousel vô hạn. Đã kiểm tra asset đủ 6 banner/4 logo, build/TypeScript đạt, HTML production có slider mới và bỏ stack cũ; frontend healthy. Chưa kiểm tra trực quan bằng công cụ trình duyệt.

## Footer và sản phẩm nổi bật — 16/12/2026

Footer thống nhất dùng BrandFooter nền navy, logo gọn, ba nhóm liên kết, bản quyền/slogan và một dòng lưu ý; bỏ footer cũ cùng thông tin xã hội chưa cấu hình. Liên kết chính sách đã kiểm tra tồn tại trong route snapshot.

Sản phẩm nổi bật dùng cùng component với cả demo và CMS, tối đa 8 sản phẩm, desktop 4 cột x 2 hàng; tablet/mobile 2 cột, không cuộn ngang. Thêm nút Xem thêm sản phẩm đến /san-pham. Khi CMS ít hơn 8 sản phẩm chỉ hiện số sản phẩm thực tế, không trộn demo. Build/TypeScript đạt, production HTML xác nhận 8 thẻ, nút xem thêm và một footer mới; frontend healthy. Chưa nghiệm thu trực quan trên trình duyệt.

## Nâng cấp giao diện thẻ sản phẩm

Nền trung tính #F5F7FA, card trắng viền nhẹ bo 14px, ảnh vuông đồng đều, tên/quy cách/giá tách dòng; nút xem chi tiết dạng hàng ngang, hover có chiều sâu nhẹ. Giữ 8 sản phẩm, desktop 4 cột/mobile 2 cột và nút tới /san-pham. Build/TypeScript đạt, frontend healthy; kiểm tra HTML đủ card và liên kết. Chưa có kiểm tra trực quan trình duyệt.

## Nâng cấp cụm tin tức và video

Tin tức dùng NewsSection thống nhất cho demo/CMS: heading phân cấp, tab navy, bài nổi bật trong card ảnh trái/copy phải, bốn card phụ ảnh trên, nhãn chuyên mục và link đọc tiếp. Video đồng bộ viền/bo góc/spacing, trạng thái chọn có nền riêng, danh sách cuộn giữ chiều cao giới hạn. Mobile tin nổi bật xếp dọc, bài phụ hai cột và video một cột. Build/TypeScript đạt; HTML production xác nhận 1 bài nổi bật, 4 bài phụ, tab và 8 video; container healthy. Chưa nghiệm thu trực quan bằng trình duyệt.

## Trang danh mục sản phẩm mới

ProductCatalogue thay layout danh mục cũ ở /san-pham, /danh-muc/* và /tim-kiem: breadcrumb/heading riêng, sidebar danh mục với số lượng, tìm tên/SKU không dấu, sắp xếp giá/tên, 12 sản phẩm/trang, reset trang khi thay filter, trạng thái rỗng. Card đồng bộ trang chủ; desktop ba cột cạnh sidebar, mobile hai cột và danh mục thu gọn. Giữ nguồn demo/CMS và liên kết chi tiết. Build/TypeScript đạt, HTML production xác nhận 12 card, toolbar/phân trang và danh mục con hoạt động; frontend healthy. Chưa kiểm tra thao tác trực quan bằng trình duyệt.

## Điều hướng dùng chung Next.js

Thay menu snapshot/trang con bằng components/navigation/SiteHeader.tsx và SiteHeader.module.css. Website render một header dùng chung trước nội dung đã parse; bỏ HTML header cũ. Dùng next/link, active route theo trang và danh mục con, dropdown giới thiệu/sản phẩm lấy category CMS, icon tìm kiếm/cart, form tìm kiếm, badge số lượng cart, menu mobile. Có aria-expanded/controls, skip link, Escape/click outside. Bỏ các link mạng xã hội đơn vị mẫu khỏi header.

Build/TypeScript đạt, production HTML kiểm tra 10 loại trang (home/catalogue/category/product/news/article/cart/quality/pharmacy/points) chỉ một header mới và không còn header cũ; frontend healthy. Chưa nghiệm thu trực quan và thao tác trình duyệt thực tế.

## Điều chỉnh khung trang và sidebar catalogue

Khung chính tăng từ 1230px lên 1320px gồm gutter 32px mỗi bên; chiều rộng sử dụng tối đa 1256px. Đồng bộ catalogue/footer và section trang chủ; header riêng hiện 1290px. Sidebar desktop từ 235px lên 280px (250px dưới 1100px), sticky top24, max-height viewport-48px và cuộn riêng; mobile static/collapsible. Bỏ khối slogan dưới danh mục, chuẩn select bằng appearance none và chevron riêng. Build exit0, ba service healthy; smoke catalogue đạt và xác nhận không còn khối note. Chưa kiểm tra cuộn/select trực quan trong trình duyệt.

Logo CMS được giới hạn khung 54px trong toolbar70px, chừa nút menu; sửa cả sidebar/mobile và link về admin. Backend image rebuild exit0 và healthy; kiểm tra ba trang CMS đã đạt trước rebuild.

## Dropdown sắp xếp catalogue

Thay select native bằng SortDropdown React/CSS Modules: trigger đồng bộ 50px, menu trắng bo góc/shadow, lựa chọn có checkmark. Hỗ trợ ArrowUp/Down, Home/End, Enter/Space, Escape, Tab và click outside. Chọn giá/tên giữ callback sắp xếp và reset trang. Build/TypeScript đạt; HTML production xác nhận listbox trigger và bỏ select cũ, smoke catalogue/category đạt. Chưa kiểm tra tương tác trực quan bằng trình duyệt.

## Nút đặt mua tại catalogue

Thẻ catalogue có nút Xem chi tiết và Đặt mua. ProductPurchase gọi API cart qua CSRF hiện có, quantity1, cập nhật badge bằng callback; chặn bấm lặp khi busy. Demo/thiếu backendId không gửi API, chỉ thông báo chưa mở bán; quote/out-of-stock hiển thị thông báo phù hợp. Có link giỏ sau thêm thành công. Build/TypeScript và HTML catalogue 12 cặp nút đạt, frontend healthy. Chưa thử đặt hàng với SKU production thực tế (catalogue CMS vẫn trống).

## Trang chi tiết sản phẩm

ProductDetail.tsx/CSS Modules thay phần chi tiết tối giản cho mọi SKU. Có breadcrumb, gallery/thumbnails/phóng to, giá và quy cách demo, trạng thái demo/CMS, số lượng, thêm giỏ bằng API CMS với quantity, thông báo và link giỏ; mô tả/thông số có sẵn và 4 sản phẩm liên quan ưu tiên cùng danh mục. Không tạo thông tin công dụng hoặc chứng nhận mới. Demo chặn mua; CMS dùng giá/tồn thực tế, chưa hỗ trợ variants CMS. Responsive một cột mobile. Build/TypeScript đạt, HTML Khương Thảo Đan Gold xác nhận gallery/2 quy cách/quantity/purchase/related, frontend healthy. Chưa kiểm thử trực quan và click bằng trình duyệt.

## Trang tin tức và chi tiết bài viết

NewsPages.tsx và CSS Modules mới cho /tin-tuc và /tin-tuc/{slug}: bài nổi bật, lọc 3 nhóm, tìm không dấu, phân trang 9 bài; trang đọc gồm ảnh cover, chuyên mục, tiêu đề, chia sẻ clipboard, nội dung đã sanitize và 3 bài liên quan. 47 body demo được tách khỏi .post-detail wrapper cũ để bỏ sidebar/heading trùng. CMS vẫn ưu tiên và nội dung được render qua danh sách tag/attribute giới hạn.

Build exit0 và frontend healthy. Kiểm tra HTTP/HTML trang listing và bài hoi-thao-tap-huan-co-van-hoc-duong-mo-hinh-tien-phong-cham-soc-suc-khoe-tinh-than-hoc-sinh đạt: header chung, search/phân trang, detail một H1, link chia sẻ và bài liên quan. Phiên admin tạm đã đăng xuất/xóa. Chưa nghiệm thu trực quan/click trên trình duyệt.

## Đồng bộ card bài liên quan

Sửa selector .related h2 quá rộng thành heading trực tiếp của section. Card liên quan giữ type scale danh sách (19px desktop,16px tablet), clamp3 dòng và vùng mô tả cân đối. Mobile dùng card dọc cùng listing, 2 cột/1 cột theo breakpoint. Build/TypeScript đạt; cấu trúc listing/detail giữ nguyên.

## Trang đảm bảo chất lượng mới

QualityPage và CSS Modules thay nội dung main snapshot bằng hero/breadcrumb, hướng dẫn3 bước, thông báo nguồn demo và khu tra cứu. Giữ Quality component tìm số lô/mã mẫu/tên sản phẩm, details hồ sơ, giấy công bố, gallery ảnh/PDF, lọc năm/phân trang. Card/typography/spacing đồng bộ với catalogue/tin tức, responsive2 cột tài liệu mobile. Không thêm chứng nhận/công dụng mới; dữ liệu chưa quản lý qua CMS. Build/TypeScript đạt; HTTP/HTML xác nhận trang mới một H1/header chung, catalog JSON tải40 hồ sơ/891 phiếu. Chưa kiểm tra click/scroll trực quan bằng trình duyệt.
