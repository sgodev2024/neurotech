<?php
require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$controller = app(App\Http\Controllers\Admin\ConfigController::class);
$path = tempnam('/tmp', 'banner-test');
file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aD1sAAAAASUVORK5CYII='));
$stored = [];
Illuminate\Support\Facades\DB::beginTransaction();
try {
 foreach (['health', 'partner'] as $topic) {
  $name = 'QA banner '.bin2hex(random_bytes(6));
  $request = Illuminate\Http\Request::create('/admin/config/banner', 'POST', ['title'=>$name,'link'=>'https://neurotechcare.vn/danh-muc/xuong-khop/','position'=>1,'status'=>'published']);
  $route = (new Illuminate\Routing\Route('POST','banner',[]))->name('admin.config.'.($topic==='partner'?'partner':'health').'-banners.save');
  $request->setRouteResolver(fn()=>$route);
  $request->files->set('image', new Illuminate\Http\UploadedFile($path,'test.png','image/png',null,true));
  $controller->saveHealthBanner($request);
  $row = Illuminate\Support\Facades\DB::table('storefront_content')->where('title',$name)->first();
  if (!$row || $row->topic!==$topic) throw new Exception('Create failed');
  $stored[] = ltrim(parse_url($row->image,PHP_URL_PATH),'/');
  if ($row->body!=='/danh-muc/xuong-khop/') throw new Exception('Internal normalization failed');
  $request->merge(['id'=>$row->id,'link'=>'https://example.com/catalog?x=1#details']);
  $request->files->remove('image');
  $controller->saveHealthBanner($request);
  if (Illuminate\Support\Facades\DB::table('storefront_content')->where('id',$row->id)->value('body')!=='https://example.com/catalog?x=1#details') throw new Exception('External URL failed');
  $request->merge(['link'=>'javascript:alert(1)']);
  try {$controller->saveHealthBanner($request);throw new Exception('Unsafe URL accepted');}
  catch (Illuminate\Validation\ValidationException $e) {}
 }
 echo json_encode(['passed'=>true,'imageUpload'=>true,'sameDomainUrl'=>true,'externalHttps'=>true,'healthAndPartner'=>true,'unsafeUrlRejected'=>true]);
} finally {
 Illuminate\Support\Facades\DB::rollBack();
 foreach ($stored as $image) Illuminate\Support\Facades\Storage::disk('public')->delete(preg_replace('~^storage/~','',$image));
 @unlink($path);
}
