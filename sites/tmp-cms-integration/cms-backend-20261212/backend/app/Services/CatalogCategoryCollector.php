<?php
namespace App\Services;
use Illuminate\Validation\ValidationException;
class CatalogCategoryCollector {
 public function discover(string $html,string $url):array {
  if(!in_array(parse_url($url,PHP_URL_HOST),['mayxaydunghoangphuc.vn','www.mayxaydunghoangphuc.vn'],true))throw ValidationException::withMessages(['source_url'=>'Chưa có bộ đọc danh mục cho website này. Dùng JSON hoặc URL sản phẩm.']);
  $dom=new \DOMDocument;$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$xp=new \DOMXPath($dom);
  $products=[];$pages=[];
  foreach($xp->query('//*[contains(concat(" ",normalize-space(@class)," ")," product-img ")]//a[@href]') as $a){$v=$this->absolute($a->getAttribute('href'),$url);if($v&&str_ends_with(parse_url($v,PHP_URL_PATH)??'','.html'))$products[]=$v;}
  foreach($xp->query('//*[contains(translate(@class,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"pagination")]//a[@href] | //a[@rel="next"]') as $a){$v=$this->absolute($a->getAttribute('href'),$url);if($v&&$v!==$url&&str_starts_with(parse_url($v,PHP_URL_PATH)??'',rtrim(parse_url($url,PHP_URL_PATH)??'','/')))$pages[]=$v;}
  if(!$products)throw ValidationException::withMessages(['source_url'=>'Không tìm thấy thẻ sản phẩm trong danh mục. Cấu trúc website có thể đã thay đổi.']);
  return ['products'=>array_values(array_unique($products)),'pages'=>array_values(array_unique($pages))];
 }
 private function absolute(string $href,string $base):?string {
  $href=html_entity_decode(trim($href));if(!$href||str_starts_with($href,'#'))return null;
  if(str_starts_with($href,'?'))$href=(parse_url($base,PHP_URL_PATH)?:'/').$href;
  if(str_starts_with($href,'/'))$href='https://'.parse_url($base,PHP_URL_HOST).$href;
  if(parse_url($href,PHP_URL_SCHEME)!=='https'||parse_url($href,PHP_URL_HOST)!==parse_url($base,PHP_URL_HOST))return null;
  return explode('#',$href)[0];
 }
}
