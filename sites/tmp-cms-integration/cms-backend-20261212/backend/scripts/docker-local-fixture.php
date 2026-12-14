<?php
// Deliberately restricted to this isolated Docker Compose database.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!app()->environment('local') || config('database.default')!=='mysql' || config('database.connections.mysql.host')!=='db' || config('database.connections.mysql.database')!=='thai_minh_cms') {
    throw new RuntimeException('Only the isolated local Docker database is supported.');
}
$category=App\Models\SgoCategory::firstOrCreate(['slug'=>'kiem-thu-tich-hop'],['name'=>'Kiểm thử tích hợp','location'=>0]);
$product=App\Models\SgoProduct::updateOrCreate(['code'=>'TMP-INTEGRATION-TEST'],[
    'name'=>'Sản phẩm kiểm thử tích hợp CMS','slug'=>'san-pham-kiem-thu-cms','price'=>190000,'quantity'=>20,
    'category_id'=>$category->id,'published'=>true,'is_featured'=>true,'sell_mode'=>'PUBLIC_PRICE',
    'stock_status'=>'IN_STOCK','unit'=>'Hộp','shipping_fee'=>15000,
    'description'=>'Sản phẩm riêng cho kiểm thử Docker, không bán thực tế.',
]);
App\Models\ConfigPayment::where('type','cod')->update(['published'=>true]);
Illuminate\Support\Facades\DB::table('storefront_content')->updateOrInsert(['type'=>'article','slug'=>'kiem-thu-noi-dung-cms'],[
    'id'=>'tmp-integration-article','title'=>'Bài viết kiểm thử từ CMS','body'=>'Nội dung lấy trực tiếp từ Laravel trong Docker.',
    'summary'=>'Kiểm thử kết nối Docker local.','status'=>'published','verified'=>false,'created_at'=>now(),'updated_at'=>now(),
]);
echo json_encode(['sku'=>$product->code,'id'=>$product->id]).PHP_EOL;
