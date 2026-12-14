<?php
namespace App\Services;
use App\Models\{SgoCategory,CatalogImportDraft,CatalogImportEvent};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class CatalogCategoryMapper {
 public function source(array $item):?array {
  $host=strtolower(parse_url($item['internal']['source_url']??'',PHP_URL_HOST)??'');
  $cats=$item['internal']['source_categories']??[];$cat=is_array($cats)?end($cats):false;
  $slug=$cat?trim(parse_url($cat['url']??'',PHP_URL_PATH)??'','/'):explode('/',trim($item['seo']['path']??'','/'))[0];
  if(!$host||!$slug||$slug==='chua-phan-loai')return null;
  return ['source_key'=>hash('sha256',$host.'|'.$slug),'source_host'=>$host,'source_slug'=>$slug,'source_name'=>$cat['name']??$slug];
 }
 public function resolve(array $item):?int {
  $source=$this->source($item);if(!$source)return null;
  $mapped=DB::table('catalog_category_mappings')->where('source_key',$source['source_key'])->value('category_id');
  if($mapped)return (int)$mapped;
  $matches=SgoCategory::get(['id','slug','name'])->filter(fn($c)=>$c->slug===$source['source_slug']||Str::slug($c->name)===Str::slug($source['source_name']));
  return $matches->count()===1?(int)$matches->first()->id:null;
 }
 public function apply(?int $actor):int {
  $count=0;
  CatalogImportDraft::where('status','!=','imported')->orderBy('id')->chunkById(100,function($drafts)use($actor,&$count){foreach($drafts as $draft){DB::transaction(function()use($draft,$actor,&$count){
   $d=CatalogImportDraft::lockForUpdate()->find($draft->id);if(!$d||$d->status==='imported'||!empty($d->draft['category_id']))return;
   $id=$this->resolve($d->source_data);if(!$id)return;$before=$d->draft;$values=$before;$values['category_id']=$id;
   $d->update(['draft'=>$values,'revision'=>$d->revision+1,'status'=>$d->status==='ready'?'draft':$d->status]);
   CatalogImportEvent::create(['draft_id'=>$d->id,'actor_id'=>$actor,'action'=>'category_mapped','before_data'=>$before,'after_data'=>$values,'note'=>'Tự gán danh mục; cần duyệt lại hồ sơ.','created_at'=>now()]);$count++;
  });}});return $count;
 }
}
