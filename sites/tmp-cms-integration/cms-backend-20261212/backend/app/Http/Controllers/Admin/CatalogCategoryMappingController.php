<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{CatalogImportDraft,SgoCategory};
use App\Services\CatalogCategoryMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CatalogCategoryMappingController extends Controller {
 public function __construct(){ $this->middleware(function($r,$next){abort_unless((int)auth('admin')->user()?->role_id===1&&auth('admin')->user()?->is_active,403);return $next($r);}); }
 public function index(CatalogCategoryMapper $mapper){
  $groups=[];$mappings=DB::table('catalog_category_mappings')->get()->keyBy('source_key');
  CatalogImportDraft::orderBy('id')->chunkById(100,function($drafts)use(&$groups,$mapper,$mappings){foreach($drafts as $d){$s=$mapper->source($d->source_data);if(!$s)continue;$key=$s['source_key'];if(!isset($groups[$key]))$groups[$key]=$s+['total'=>0,'missing'=>0,'category_id'=>$mappings[$key]->category_id??$mapper->resolve($d->source_data),'saved'=>isset($mappings[$key])];$groups[$key]['total']++;if($d->status!=='imported'&&empty($d->draft['category_id']))$groups[$key]['missing']++;}});
  return view('backend.catalog-review.category-mappings',['groups'=>$groups,'categories'=>SgoCategory::orderBy('name')->get()]);
 }
 public function save(Request $r,CatalogCategoryMapper $mapper){
  $v=$r->validate(['mappings'=>'required|array|max:2000','mappings.*'=>'nullable|integer|exists:sgo_category,id']);
  $known=[];CatalogImportDraft::orderBy('id')->chunkById(100,function($ds)use(&$known,$mapper){foreach($ds as $d){$s=$mapper->source($d->source_data);if($s)$known[$s['source_key']]=$s;}});
  DB::transaction(function()use($v,$known){foreach($v['mappings'] as $key=>$id){if(!$id||!isset($known[$key]))continue;DB::table('catalog_category_mappings')->updateOrInsert(['source_key'=>$key],$known[$key]+['category_id'=>$id,'updated_at'=>now(),'created_at'=>now()]);}});
  $count=$mapper->apply(auth('admin')->id());
  return back()->with('success','Đã lưu ánh xạ và tự gán danh mục cho '.$count.' hồ sơ chưa có danh mục. Giữ nguyên danh mục đã chọn và sản phẩm đã nhập. Hồ sơ thay đổi cần duyệt lại.');
 }
 public function apply(CatalogCategoryMapper $mapper){$count=$mapper->apply(auth('admin')->id());return back()->with('success','Đã gán danh mục cho '.$count.' hồ sơ. Giữ nguyên danh mục đã chọn và sản phẩm đã nhập. Hồ sơ thay đổi cần duyệt lại.');}
}
