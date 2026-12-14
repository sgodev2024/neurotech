<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use App\Models\{CatalogImportDraft,SgoProduct};
class CatalogCollectionProcessor {
 public function enqueue(int $run,string $kind,string $url,?array $payload=null):void{DB::table('catalog_collection_tasks')->insertOrIgnore(['run_id'=>$run,'kind'=>$kind,'url'=>$url,'url_hash'=>hash('sha256',$url),'payload'=>$payload?json_encode($payload,JSON_UNESCAPED_UNICODE):null,'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);}
 public function tick():bool {
  DB::table('catalog_collection_tasks')->where('status','running')->where('started_at','<',now()->subMinutes(5))->update(['status'=>'pending','error'=>'Khôi phục tác vụ bị gián đoạn.']);
  $task=DB::transaction(function(){$t=DB::table('catalog_collection_tasks')->where('status','pending')->orderBy('id')->lockForUpdate()->first();if($t)DB::table('catalog_collection_tasks')->where('id',$t->id)->update(['status'=>'running','started_at'=>now(),'attempts'=>$t->attempts+1]);return $t;});
  if(!$task)return false;
  try{$run=DB::table('catalog_collection_runs')->find($task->run_id);$reader=app(CatalogSourceReader::class);
   if($task->kind==='category'){
    $found=app(CatalogCategoryCollector::class)->discover($reader->fetchHtml($task->url),$task->url);
    foreach($found['products'] as $url){if(DB::table('catalog_collection_tasks')->where('run_id',$run->id)->where('kind','product')->count()>=$run->limit_count)break;$this->enqueue($run->id,'product',$url);}
    foreach($found['pages'] as $url){if(DB::table('catalog_collection_tasks')->where('run_id',$run->id)->where('kind','category')->count()>=100)throw new \RuntimeException('Đạt giới hạn 100 trang. Tạo đợt bổ sung để tiếp tục.');$this->enqueue($run->id,'category',$url);}
   }else{
    $payload=$task->payload?json_decode($task->payload,true):$reader->read($task->url);$payload['batch_id']='Đợt thu thập #'.$run->id;
    $p=$payload['products'][0];
    $slug=\Illuminate\Support\Str::slug($p['name']);$existing=SgoProduct::where('slug',$slug)->orWhere('code',\Illuminate\Support\Str::upper(\Illuminate\Support\Str::slug($p['model'])))->exists();
    if($existing&&$run->duplicate_mode==='skip'){DB::table('catalog_collection_tasks')->where('id',$task->id)->update(['status'=>'skipped','updated_at'=>now()]);return true;}
    $before=CatalogImportDraft::max('id')??0;$batch=app(CatalogReviewService::class)->stage($payload,$run->actor_id);
    $key=hash('sha256',$p['internal']['source_url'].'|'.json_encode($p,JSON_UNESCAPED_UNICODE));$draft=CatalogImportDraft::where('source_key',$key)->firstOrFail();
    if($draft->id>$before){$values=$draft->draft;$values['category_id']=$run->category_id;$draft->update(['draft'=>$values]);}
    DB::table('catalog_collection_tasks')->where('id',$task->id)->update(['draft_id'=>$draft->id]);
   }
   DB::table('catalog_collection_tasks')->where('id',$task->id)->update(['status'=>'done','error'=>null,'updated_at'=>now()]);
  }catch(\Throwable $e){DB::table('catalog_collection_tasks')->where('id',$task->id)->update(['status'=>'failed','error'=>mb_substr($e->getMessage(),0,2000),'updated_at'=>now()]);}
  return true;
 }
}
