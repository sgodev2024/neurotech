<?php
require '/var/www/html/vendor/autoload.php';
$app=require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Bus;
use App\Models\SgoProduct;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Controllers\Admin\ProductController;
$before=SgoProduct::count();
DB::beginTransaction();
try {
    Bus::fake(); // No external AI jobs during this rollback-only test.
    $name='QA rollback '.bin2hex(random_bytes(6));
    $request=StoreProductRequest::create('/admin/product/store','POST',[
        'name'=>$name,'price'=>1000000,'quantity'=>50,
        'category_id'=>App\Models\SgoCategory::value('id'),
        'discount_type'=>'percentage','discount_value'=>null,
    ]);
    $request->setContainer($app)->setRedirector(app('redirect'));
    $request->setLaravelSession(app('session')->driver());
    $request->validateResolved();
    app(ProductController::class)->store($request);
    $product=SgoProduct::where('name',$name)->firstOrFail();
    if ((float)$product->discount_value!==0.0 || (int)$product->quantity!==50) throw new Exception('Create assertion failed');
    $product->discount_value=15;$product->save();
    if ((float)$product->fresh()->discount_value!==15.0) throw new Exception('Discount preservation failed');
    $product->discount_value=null;$product->save();
    if ((float)$product->fresh()->discount_value!==0.0) throw new Exception('Update reset failed');
} finally {
    while(DB::transactionLevel()>0) DB::rollBack();
}
if(SgoProduct::count()!==$before)throw new Exception('Unexpected persisted test product');
echo json_encode(['passed'=>true,'controllerCreate'=>true,'emptyDiscountIsZero'=>true,'existingDiscountPreserved'=>true,'updateClearDiscount'=>true,'testProductRolledBack'=>true]);
