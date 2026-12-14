<?php
namespace App\Services;
use App\Models\SgoOrder;
use App\Models\SgoProduct;
use App\Models\QuoteRequest;
class DashboardMetrics
{
 public function forYear(int $year): array
 {
  $orders=SgoOrder::whereYear('created_at',$year)->get(['id','status','total_price','created_at']);
  $completed=$orders->where('status','completed');
  $lines=\Illuminate\Support\Facades\DB::table('order_product as op')->leftJoin('sgo_products as p','p.id','=','op.product_id')->whereIn('op.order_id',$completed->pluck('id'))->get(['op.order_id','op.p_qty','p.import_price']);
  $costComplete=$lines->isNotEmpty() && !$lines->contains(fn($l)=>$l->import_price===null || $l->import_price<=0) && $lines->pluck('order_id')->unique()->count()===$completed->count();
  $cost=$lines->sum(fn($l)=>(float)$l->import_price*(int)$l->p_qty);
  $revenue=(float)$completed->sum('total_price');
  return ['orders'=>$orders->count(),'pending'=>$orders->where('status','pending')->count(),'completed'=>$completed->count(),'cancelled'=>$orders->where('status','cancelled')->count(),'orderValue'=>(float)$orders->where('status','!=','cancelled')->sum('total_price'),'revenue'=>$revenue,'profit'=>$completed->isEmpty()?0:($costComplete?$revenue-$cost:null),'costComplete'=>$costComplete,'stockUnits'=>(int)SgoProduct::where('quantity','>',0)->sum('quantity'),'stockProducts'=>SgoProduct::where('quantity','>',0)->count(),'products'=>SgoProduct::count(),'quotes'=>QuoteRequest::whereYear('created_at',$year)->count()];
 }
}
