<?php
// Local integration fixture only. Never points at an existing application database.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || basename(config('database.connections.sqlite.database')) !== 'integration.sqlite' || !app()->environment('local')) {
    throw new RuntimeException('Fixture is restricted to local integration.sqlite.');
}
$category = App\Models\SgoCategory::firstOrCreate(['slug'=>'kiem-thu-tich-hop'], ['name'=>'Kiểm thử tích hợp', 'location'=>0]);
$product = App\Models\SgoProduct::updateOrCreate(['code'=>'TMP-INTEGRATION-TEST'], [
    'name'=>'Sản phẩm kiểm thử tích hợp CMS', 'slug'=>'san-pham-kiem-thu-cms', 'price'=>190000,
    'quantity'=>20, 'category_id'=>$category->id, 'published'=>true, 'is_featured'=>true,
    'sell_mode'=>'PUBLIC_PRICE', 'stock_status'=>'IN_STOCK', 'unit'=>'Hộp', 'shipping_fee'=>15000,
    'description'=>'Sản phẩm giả lập dành riêng cho kiểm thử kết nối, không bán thực tế.',
]);
App\Models\ConfigPayment::where('type','cod')->update(['published'=>true]);
Illuminate\Support\Facades\DB::table('storefront_content')->updateOrInsert(['type'=>'article','slug'=>'kiem-thu-noi-dung-cms'],['id'=>'tmp-integration-article','title'=>'Bài viết kiểm thử từ CMS','body'=>'Nội dung lấy trực tiếp từ backend Laravel.','summary'=>'Kiểm tra cập nhật bài viết không cần build lại frontend.','status'=>'published','verified'=>false,'created_at'=>now(),'updated_at'=>now()]);
echo json_encode(['sku'=>$product->code,'id'=>$product->id],JSON_UNESCAPED_UNICODE).PHP_EOL;
