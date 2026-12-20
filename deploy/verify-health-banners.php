<?php
require '/var/www/html/vendor/autoload.php';$app=require '/var/www/html/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$c=app(App\Http\Controllers\Admin\ConfigController::class);$api=app(App\Http\Controllers\Api\V1\StorefrontController::class);$id=(string)Illuminate\Support\Str::uuid();DB::beginTransaction();try{
 DB::table('storefront_content')->insert(['id'=>$id,'type'=>'banner','topic'=>'health','slug'=>$id,'title'=>'QA','body'=>'/san-pham/','image'=>'/cms-logo.svg','category_index'=>1,'status'=>'draft']);
 $r=Illuminate\Http\Request::create('/admin/config/health-banners','POST',['id'=>$id,'title'=>'QA health','link'=>'/danh-muc/tieu-hoa/','position'=>2,'status'=>'published']);$c->saveHealthBanner($r);
 $record=collect($api->contentData())->firstWhere('id',$id);if(!$record||$record['categoryId']!==2||$record['body']!=='/danh-muc/tieu-hoa/')throw new Exception('API contract failed');
 $r->merge(['status'=>'draft']);$c->saveHealthBanner($r);if(collect($api->contentData())->contains('id',$id))throw new Exception('Draft leaked');
 $r->merge(['link'=>'javascript:alert(1)']);try{$c->saveHealthBanner($r);throw new Exception('Bad URL accepted');}catch(Illuminate\Validation\ValidationException $e){}
 $c->deleteHealthBanner($id);if(DB::table('storefront_content')->where('id',$id)->exists())throw new Exception('Delete failed');
}finally{DB::rollBack();}echo json_encode(['passed'=>true,'editPublishHideDelete'=>true,'linkAndOrderApi'=>true,'rollback'=>true]);
