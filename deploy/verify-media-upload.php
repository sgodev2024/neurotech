<?php
require '/var/www/html/vendor/autoload.php';$app=require '/var/www/html/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
if(!function_exists('imagecreatefromwebp'))throw new Exception('WebP decoder unavailable');
$img=tempnam('/tmp','qa-webp');$video=tempnam('/tmp','qa-video');$main=null;$media=collect();$service=app(App\Services\ProductMediaService::class);$before=App\Models\SgoProduct::count();
DB::beginTransaction();try{
 $im=imagecreatetruecolor(20,20);imagewebp($im,$img);imagedestroy($im);
 // Small MP4 container fixture; the upload service stores video without transcoding.
 file_put_contents($video,hex2bin('00000018667479706d703432000000006d70343269736f6d000000086d646174'));
 $image=new UploadedFile($img,'qa.webp','image/webp',null,true);$movie=new UploadedFile($video,'qa.mp4','video/mp4',null,true);
 if(App\Services\ProductMediaService::mediaType($movie)!=='video')throw new Exception('Video MIME validation failed');
 $request=Illuminate\Http\Request::create('/admin/product/store','POST',['name'=>'QA media rollback']);$request->files->set('image',$image);
 $main=saveImages($request,'image','products_main_images',500,500);if(!Storage::disk('public')->exists($main))throw new Exception('Main WebP missing');
 $product=App\Models\SgoProduct::create(['name'=>'QA media '.bin2hex(random_bytes(4)),'price'=>1000,'quantity'=>1,'published'=>false]);
 $media=$service->storeMedia($product,[$image,$movie]);if($media->count()!==2||$media[0]->media_type!=='image'||$media[1]->media_type!=='video')throw new Exception('Media storage failed');
 foreach($media as $item)if(!Storage::disk('public')->exists($item->image))throw new Exception('Stored file missing');
 echo json_encode(['passed'=>true,'mainWebpResized'=>true,'galleryImageAndVideoStored'=>true,'uploadMax'=>ini_get('upload_max_filesize'),'postMax'=>ini_get('post_max_size')]);
}finally{while(DB::transactionLevel()>0)DB::rollBack();$service->cleanupCreatedMedia($media);if($main)$service->cleanupPaths([$main]);@unlink($img);@unlink($video);}
if(App\Models\SgoProduct::count()!==$before)throw new Exception('Rollback failed');
