<?php
require '/var/www/html/vendor/autoload.php';$app=require '/var/www/html/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
$c=app(App\Http\Controllers\Admin\VideoController::class);$api=app(App\Http\Controllers\Api\V1\StorefrontController::class);$before=DB::table('storefront_content')->count();DB::beginTransaction();
try{
 $title='QA '.bin2hex(random_bytes(8));$r=Request::create('/admin/marketing/videos','POST',['title'=>$title,'video_url'=>'https://youtu.be/dQw4w9WgXcQ','status'=>'published']);$c->save($r);$row=DB::table('storefront_content')->where('title',$title)->first();if(!$row||$row->video_url!=='https://www.youtube.com/embed/dQw4w9WgXcQ')throw new Exception('Create failed');
 if(!collect($api->contentData())->contains('id',$row->id))throw new Exception('Published API missing');
 $r->merge(['status'=>'draft']);$c->save($r,$row->id);if(collect($api->contentData())->contains('id',$row->id))throw new Exception('Draft leaked');
 $r->merge(['video_url'=>'https://example.com/bad']);try{$c->save($r,$row->id);throw new Exception('Invalid URL accepted');}catch(Illuminate\Validation\ValidationException $e){}
 $c->destroy($row->id);if(DB::table('storefront_content')->where('id',$row->id)->exists())throw new Exception('Delete failed');
}finally{DB::rollBack();}
if(DB::table('storefront_content')->count()!==$before)throw new Exception('Rollback failed');echo json_encode(['passed'=>true,'createUpdateDelete'=>true,'publishedApi'=>true,'draftHidden'=>true,'invalidLinkRejected'=>true,'rollback'=>true]);
