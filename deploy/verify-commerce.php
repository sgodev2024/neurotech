<?php
require '/var/www/html/vendor/autoload.php';$app=require '/var/www/html/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Api\V1\CheckoutController;
$before=DB::table('sgo_orders')->count();$stock=DB::table('sgo_products')->sum('quantity');
$controller=app(CheckoutController::class);$session=app('session')->driver();$session->start();
function req($method,$data){global $session;$r=Illuminate\Http\Request::create('/api/v1/orders',$method,$data);$r->setLaravelSession($session);return $r;}
DB::beginTransaction();
try{
 $p=App\Models\SgoProduct::where('published',true)->where('quantity','>=',3)->firstOrFail();$sku=(string)($p->code?:$p->id);
 $controller->add(req('POST',['sku'=>$sku,'quantity'=>1]));
 $data=$controller->add(req('POST',['sku'=>$sku,'quantity'=>1]))->getData(true)['data'];if($data[0]['qty']!==2)throw new Exception('Cart merge failed');
 $controller->update(req('PATCH',['qty'=>3]),$p->id);
 try{$controller->update(req('PATCH',['qty'=>$p->quantity+1]),$p->id);throw new Exception('Stock protection missing');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){if($e->getStatusCode()!==409)throw $e;}
 $input=['items'=>[['sku'=>$sku,'quantity'=>2]],'shipping_method'=>'delivery','delivery_address'=>'QA rollback address','contact'=>['name'=>'QA rollback','phone'=>'0900000000'],'consent'=>true,'selected_cart_item_ids'=>[$p->id]];
 foreach(['COD'=>'cod','BANK'=>'bacs'] as $method=>$type){
  DB::table('config_payments')->where('type',$type)->update(['published'=>true]);
  $input['payment_method']=$method;
  $preview=$controller->preview(req('POST',$input))->getData(true)['data'];
  $input['preview_token']=$preview['token'];
  $response=$controller->store(req('POST',$input));if($response->getStatusCode()!==201)throw new Exception('Order failed');
  $order=$response->getData(true)['data'];if($order['items'][0]['qty']!==2||$order['subtotal']!=2*App\Services\ProductPrice::value($p))throw new Exception('Order totals failed');
  $controller->order(req('GET',[]),$order['id']);
 }
 if(App\Models\SgoProduct::find($p->id)->quantity!==$p->quantity-4)throw new Exception('Stock decrement failed');
 $controller->add(req('POST',['sku'=>$sku,'quantity'=>1]));$controller->update(req('DELETE',[]),$p->id);
 if($controller->cart(req('GET',[]))->getData(true)['data'])throw new Exception('Cart delete failed');
}finally{while(DB::transactionLevel()>0)DB::rollBack();}
if(DB::table('sgo_orders')->count()!==$before||DB::table('sgo_products')->sum('quantity')!=$stock)throw new Exception('Rollback failed');
echo json_encode(['passed'=>true,'cartAddMergeUpdateDelete'=>true,'stockProtected'=>true,'codAndBankOrders'=>true,'totalsAndStock'=>true,'rollback'=>true]);
