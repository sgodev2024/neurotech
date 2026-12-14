<?php
namespace App\Services;
use App\Models\{CatalogImportDraft,CatalogImportEvent};
use Illuminate\Support\Facades\{DB,Storage};
class CatalogSourceImage
{
 public function tick():bool {
  $draft=CatalogImportDraft::whereNull('image_path')->whereDoesntHave('events',fn($q)=>$q->whereIn('action',['source_image_loaded','source_image_failed','source_image_loading']))->whereNotNull('source_data->internal->image_reference')->orderBy('id')->first();
  if(!$draft)return false;
  $this->download($draft,null);return true;
 }
 public function download(CatalogImportDraft $draft,?int $actor):bool {
  if($draft->image_path&&Storage::disk('local')->exists($draft->image_path))return true;
  $url=$draft->source_data['internal']['image_reference']??null;
  try {
   $bytes=$this->fetch((string)$url);$ext=ProductImageName::extension($bytes);
   if(!$ext||!in_array($ext,['jpg','jpeg','png','webp']))throw new \RuntimeException('Ảnh phải là JPG, PNG hoặc WebP thực tế.');
   $info=@getimagesizefromstring($bytes);
   if(!$info||$info[0]*$info[1]>40000000)throw new \RuntimeException('Kích thước ảnh không hợp lệ hoặc quá lớn.');
   $path='catalog-review/source-'.$draft->id.'-'.substr(hash('sha256',$bytes),0,16).'.'.$ext;
   if(!Storage::disk('local')->put($path,$bytes))throw new \RuntimeException('Không lưu được ảnh vào kho riêng.');
   DB::transaction(function()use($draft,$path,$actor){
    $d=CatalogImportDraft::lockForUpdate()->findOrFail($draft->id);
    if($d->image_path)return;
    $d->update(['image_path'=>$path,'revision'=>$d->revision+1]);
    $this->event($d,$actor,'source_image_loaded','Đã tải ảnh nguồn vào kho riêng; chưa thay ảnh sản phẩm chính thức.');
   });return true;
  }catch(\Throwable $e){$this->event($draft,$actor,'source_image_failed',mb_substr($e->getMessage(),0,500));return false;}
 }
 public function fetch(string $url):string {
  $p=parse_url($url);$host=strtolower($p['host']??'');
  if(($p['scheme']??'')!=='https'||!in_array($host,config('catalog_review.source_hosts'),true)||isset($p['user'])||isset($p['pass'])||(isset($p['port'])&&$p['port']!==443))throw new \RuntimeException('URL ảnh phải dùng HTTPS và thuộc website nguồn được phép.');
  $ips=array_column(dns_get_record($host,DNS_A)?:[],'ip');
  if(!$ips)throw new \RuntimeException('Không phân giải được máy chủ ảnh.');
  foreach($ips as $ip)if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))throw new \RuntimeException('Không nhận địa chỉ ảnh nội bộ.');
  $body='';$curl=curl_init($url);
  curl_setopt_array($curl,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'AnVinh-CatalogReview/1.0',CURLOPT_WRITEFUNCTION=>function($c,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>10*1024*1024)return 0;$body.=$chunk;return strlen($chunk);}]);
  $ok=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
  if($ok===false||$status!==200)throw new \RuntimeException('Không tải được ảnh (HTTP '.$status.'); kiểm tra URL hoặc tải ảnh thay thế.');
  return $body;
 }
 private function event($d,$actor,$action,$note):void {CatalogImportEvent::create(['draft_id'=>$d->id,'actor_id'=>$actor,'action'=>$action,'note'=>$note,'created_at'=>now()]);}
}
