<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\{CatalogCollectionProcessor,CatalogReviewService};
use App\Models\{CatalogImportDraft,SgoCategory};
class CatalogCollectionController extends Controller {
 public function __construct(){ $this->middleware(function($r,$next){abort_unless((int)auth('admin')->user()?->role_id===1&&auth('admin')->user()?->is_active,403);return $next($r);}); }
 public function index(){return view('backend.catalog-review.collections',['runs'=>DB::table('catalog_collection_runs')->latest('id')->paginate(20),'categories'=>SgoCategory::orderBy('name')->get()]);}
 public function store(Request $r,CatalogCollectionProcessor $processor){
  $v=$r->validate(['source_url'=>'nullable|url|max:2000','category_id'=>'required|exists:sgo_category,id','limit_count'=>'required|integer|min:1|max:2000','duplicate_mode'=>'required|in:skip,review']);
  $hasFiles=$r->hasFile('files')||$r->hasFile('file');
  if(!$r->filled('source_url')&&!$hasFiles)return back()->withErrors(['files'=>'Nhập URL danh mục hoặc chọn JSON.']);
  if($r->filled('source_url')&&$hasFiles)return back()->withErrors(['files'=>'Chỉ chọn URL hoặc JSON trong một đợt.']);
  $payload=null;
  if($hasFiles){
   $payloads=app(\App\Services\CatalogJsonFiles::class)->read($r,20480,2000);
   $products=[];
   foreach($payloads as $data)foreach($data['products'] as $item){
    $key=$item['internal']['source_url'];
    if(isset($products[$key])&&$products[$key]!==$item)return back()->withErrors(['files'=>'Có dữ liệu khác nhau cho cùng URL giữa các tệp: '.$key]);
    $products[$key]=$item;
   }
   if(count($products)>$v['limit_count'])return back()->withErrors(['limit_count'=>'Số sản phẩm trong JSON vượt giới hạn đợt. Tăng giới hạn hoặc chọn ít tệp hơn; hệ thống không cắt bỏ dữ liệu.']);
   $payload=['products'=>array_values($products)];
  }
  if(!$payload&&!in_array(parse_url($v['source_url'],PHP_URL_HOST),['mayxaydunghoangphuc.vn','www.mayxaydunghoangphuc.vn']))return back()->withErrors(['source_url'=>'Hiện hỗ trợ danh mục Hoàng Phúc; website khác có thể nhập JSON hàng loạt.']);
  $id=DB::transaction(function()use($v,$payload,$processor){$id=DB::table('catalog_collection_runs')->insertGetId(['source_url'=>$v['source_url']??null,'category_id'=>$v['category_id'],'actor_id'=>auth('admin')->id(),'limit_count'=>$v['limit_count'],'duplicate_mode'=>$v['duplicate_mode'],'created_at'=>now(),'updated_at'=>now()]);if($payload){foreach(array_slice($payload['products'],0,$v['limit_count']) as $item)$processor->enqueue($id,'product',$item['internal']['source_url'],['batch_id'=>'JSON #'.$id,'products'=>[$item]]);}else $processor->enqueue($id,'category',$v['source_url']);return $id;});
  return redirect()->route('admin.catalog-collections.show',$id);
 }
 public function show(int $run){$record=DB::table('catalog_collection_runs')->find($run);abort_unless($record,404);$tasks=DB::table('catalog_collection_tasks')->where('run_id',$run);return view('backend.catalog-review.collection',['run'=>$record,'counts'=>(clone $tasks)->select('status',DB::raw('count(*) as total'))->groupBy('status')->pluck('total','status'),'tasks'=>(clone $tasks)->orderBy('id')->paginate(50),'drafts'=>CatalogImportDraft::whereIn('id',(clone $tasks)->whereNotNull('draft_id')->pluck('draft_id'))->get()->keyBy('id')]);}
 public function retry(int $run){DB::table('catalog_collection_tasks')->where('run_id',$run)->where('status','failed')->update(['status'=>'pending','error'=>null]);return back()->with('success','Đã đưa các mục lỗi vào hàng chờ chạy lại.');}
 public function bulk(Request $r,int $run,CatalogReviewService $service){$v=$r->validate(['draft_ids'=>'required|array|max:100','draft_ids.*'=>'required|integer','action'=>'required|in:ready,import','data_confirmed'=>'sometimes|accepted','image_rights'=>'sometimes|accepted']);$allowed=DB::table('catalog_collection_tasks')->where('run_id',$run)->whereIn('draft_id',$v['draft_ids'])->pluck('draft_id')->unique();if($v['action']==='import'&&!$r->boolean('data_confirmed'))return back()->withErrors(['data_confirmed'=>'Cần xác nhận dữ liệu trước khi duyệt nhập.']);$done=0;$errors=[];
  foreach($allowed as $id){try{$d=CatalogImportDraft::findOrFail($id);if($d->status==='imported')continue;if($v['action']==='import')$service->approve($d,$d->revision,true,$r->boolean('image_rights'),auth('admin')->id());else{$input=$d->draft+['revision'=>$d->revision,'mode'=>$d->mode,'target_product_id'=>$d->target_product_id,'specifications_json'=>json_encode($d->draft['specifications']),'selected_fields'=>$d->selected_fields,'next_status'=>'ready'];$service->save($d,$input,null,auth('admin')->id());}$done++;}catch(\Throwable $e){$errors[]='#'.$id.': '.$e->getMessage();}}
  return back()->with('success','Đã xử lý '.$done.' hồ sơ.')->with('bulk_errors',$errors);
 }
}
