<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\SgoProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
class ProductViewController extends Controller
{
 public function __invoke(Request $request, int $product)
 {
  $v=$request->validate(['visit_id'=>'required|uuid']);
  $p=SgoProduct::where('published',true)->findOrFail($product);
  if(preg_match('/bot|crawler|spider|preview|headless/i',$request->userAgent()??'')) return response()->noContent();
  $key='product-view:'.$p->id.':'.hash('sha256',$v['visit_id']);
  if(Cache::add($key,true,now()->addMinutes(30))) {
   try { SgoProduct::whereKey($p->id)->increment('view_count'); }
   catch(\Throwable $e){Cache::forget($key);throw $e;}
  }
  return response()->noContent()->header('Cache-Control','no-store');
 }
}
