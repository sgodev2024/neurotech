<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Brand, CatalogImportBatch, CatalogImportDraft, SgoCategory, SgoProduct};
use App\Services\CatalogReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;

class CatalogReviewController extends Controller
{
    public function __construct(private CatalogReviewService $reviews)
    {
        $this->middleware(function ($request, $next) {
            abort_unless((int) auth('admin')->user()?->role_id === 1 && auth('admin')->user()?->is_active, 403);
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:draft,ready,rejected,imported', 'batch' => 'nullable|integer', 'q' => 'nullable|string|max:100', 'existing_product'=>'nullable|in:exists,missing', 'category_mapping'=>'nullable|in:mapped,unmapped']);
        $drafts = CatalogImportDraft::with('batch')
            ->when($request->filled('existing_product'),fn($q)=>$this->filterExistingProduct($q,$request->existing_product))->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('batch'), fn ($q) => $q->where('batch_id', $request->batch))
            ->when($request->filled('q'), fn ($q) => $q->where('draft->name', 'like', '%'.$request->q.'%'))
            ->when($request->category_mapping==='mapped',fn($q)=>$q->whereNotNull('draft->category_id')->where('draft->category_id','!=',''))
            ->when($request->category_mapping==='unmapped',fn($q)=>$q->where(fn($q)=>$q->whereNull('draft->category_id')->orWhere('draft->category_id','')))
            ->latest('id')->paginate(20)->withQueryString();

        $codes=$drafts->getCollection()->map(fn($d)=>$d->draft['code']??'')->filter();
        $slugs=$drafts->getCollection()->map(fn($d)=>$d->draft['slug']??'')->filter();
        $existingProducts=SgoProduct::whereIn('code',$codes)->orWhereIn('slug',$slugs)->get(['id','code','slug']);
        foreach($drafts as $d){$d->existing_products=$existingProducts->filter(fn($p)=>$p->code===($d->draft['code']??null)||$p->slug===($d->draft['slug']??null));}
        return view('backend.catalog-review.index', [
            'drafts' => $drafts, 'batches' => CatalogImportBatch::latest()->limit(100)->get(),
            'counts' => CatalogImportDraft::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    private function filterExistingProduct($query, string $mode): void
    {
        $callback=function($q){
            $q->selectRaw('1')->from('sgo_products as existing_product')
                ->where(function($match){
                    $match->whereColumn('existing_product.id','catalog_import_drafts.product_id')
                        ->orWhereColumn('existing_product.code','catalog_import_drafts.draft->code')
                        ->orWhereColumn('existing_product.slug','catalog_import_drafts.draft->slug');
                });
        };
        if($mode==='exists')$query->whereExists($callback);else $query->whereNotExists($callback);
    }

    public function bulk(Request $request)
    {
        $v=$request->validate([
            'action'=>'required|in:ready,import','scope'=>'required|in:selected,filtered',
            'draft_ids'=>'required_if:scope,selected|array|max:2000','draft_ids.*'=>'integer|distinct',
            'revisions'=>'nullable|array','revisions.*'=>'integer|min:1',
            'existing_product'=>'nullable|in:exists,missing', 'category_mapping'=>'nullable|in:mapped,unmapped','status'=>'nullable|in:draft,ready,rejected,imported','batch'=>'nullable|integer','q'=>'nullable|string|max:100',
            'data_confirmed'=>'accepted','image_rights'=>'sometimes|accepted',
            'cutoff'=>'required|date',
        ]);
        $query=CatalogImportDraft::query();
        if($v['scope']==='selected')$query->whereIn('id',$v['draft_ids']);
        else $query->when($request->filled('status'),fn($q)=>$q->where('status',$v['status']))
            ->when($request->filled('batch'),fn($q)=>$q->where('batch_id',$v['batch']))
            ->when($request->filled('q'),fn($q)=>$q->where('draft->name','like','%'.$v['q'].'%'))
            ->when($request->category_mapping==='mapped',fn($q)=>$q->whereNotNull('draft->category_id')->where('draft->category_id','!=',''))
            ->when($request->category_mapping==='unmapped',fn($q)=>$q->where(fn($q)=>$q->whereNull('draft->category_id')->orWhere('draft->category_id','')));
        if($v['scope']==='filtered' && $request->filled('existing_product'))$this->filterExistingProduct($query,$request->existing_product);
        if((clone $query)->count()>2000)return back()->withErrors(['bulk'=>'Tối đa 2.000 hồ sơ mỗi lần; hãy lọc theo đợt.']);
        $done=0;$skipped=0;$results=[];
        foreach($query->orderBy('id')->get() as $draft){
            if($draft->status==='imported'){$skipped++;continue;}
            try{
                if($v['action']==='import' && $draft->mode==='create'){
                    $existing=SgoProduct::where('code',$draft->draft['code'])->orWhere('slug',$draft->draft['slug'])->first();
                    if($existing){$skipped++;$results[]=['id'=>$draft->id,'message'=>'Đã có trong Sản phẩm #'.$existing->id.'. Bỏ qua tạo trùng; mở hồ sơ và chọn Cập nhật nếu cần.','skipped'=>true];continue;}
                }
                if($draft->updated_at->gt(\Illuminate\Support\Carbon::parse($v['cutoff'])) || ($v['scope']==='selected' && (int)($v['revisions'][$draft->id]??0)!==$draft->revision))throw ValidationException::withMessages(['revision'=>'Hồ sơ đã thay đổi; tải lại trang và kiểm tra trước khi duyệt.']);
                if($draft->status==='rejected' && $v['action']==='import')throw ValidationException::withMessages(['status'=>'Hồ sơ đang tạm giữ; mở hồ sơ và duyệt nội dung trước khi nhập.']);
                if($v['action']==='ready'||$draft->status!=='ready'){
                    $input=$draft->draft;
                    $input+=['revision'=>$draft->revision,'mode'=>$draft->mode,'target_product_id'=>$draft->target_product_id,'specifications_json'=>json_encode($draft->draft['specifications']),'selected_fields'=>$draft->selected_fields,'next_status'=>'ready'];
                    $draft=$this->reviews->save($draft,$input,null,auth('admin')->id());
                }
                if($v['action']==='import') $this->reviews->approve($draft,$draft->revision,true,$request->boolean('image_rights'),auth('admin')->id());
                $done++;$results[]=['id'=>$draft->id,'message'=>'Thành công'];
            }catch(ValidationException $e){$results[]=['id'=>$draft->id,'message'=>implode(' ',\Illuminate\Support\Arr::flatten($e->errors()))];}
            catch(\Throwable $e){report($e);$results[]=['id'=>$draft->id,'message'=>'Không xử lý được; hồ sơ được giữ nguyên. Kiểm tra lại hoặc liên hệ quản trị.'];}
        }
        return back()->with('success','Thành công: '.$done.' · Bỏ qua đã nhập / đã tồn tại: '.$skipped.' · Lỗi: '.count(array_filter($results,fn($r)=>$r['message']!=='Thành công' && empty($r['skipped']))))->with('bulk_results',$results);
    }

    public function store(Request $request)
    {
        $payloads = app(\App\Services\CatalogJsonFiles::class)->read($request, 5120, 50);
        $batches = DB::transaction(function () use ($payloads) {
            return array_map(fn ($payload) => $this->reviews->stage($payload, auth('admin')->id()), $payloads);
        });
        $params = count($batches) === 1 ? ['batch' => $batches[0]->id] : [];
        return redirect()->route('admin.catalog-review.index', $params)->with('success', 'Đã tiếp nhận '.count($payloads).' tệp JSON vào kho chờ duyệt. Hồ sơ giống hệt được bỏ qua; chưa thay đổi sản phẩm chính thức.');
    }

    public function receiveUrl(Request $request, \App\Services\CatalogSourceReader $reader)
    {
        $request->validate(['source_url' => 'required|url|max:2000']);
        $batch = $this->reviews->stage($reader->read(trim($request->source_url)), auth('admin')->id());
        return redirect()->route('admin.catalog-review.index', ['batch' => $batch->id])->with('success', 'Đã đọc URL vào kho chờ duyệt. Nội dung cần biên tập, ảnh nguồn chỉ lưu liên kết nội bộ. Chưa tạo sản phẩm.');
    }

    public function edit(Request $request, CatalogImportDraft $draft, \App\Services\CatalogCandidateFinder $finder)
    {
        $draft->load('batch', 'events', 'product');
        $request->validate(['match_q' => 'nullable|string|max:100', 'compare' => 'nullable|integer|exists:sgo_products,id']);
        $candidates = $finder->find($draft, $request->string('match_q')->toString());
        $comparison = $request->filled('compare') ? SgoProduct::with(['brand','attributeValues.attribute'])->find($request->compare) : null;
        $target = $draft->target_product_id ? SgoProduct::find($draft->target_product_id) : null;

        return view('backend.catalog-review.edit', [
            'draft' => $draft, 'values' => $draft->draft, 'categories' => SgoCategory::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(), 'candidates' => $candidates, 'target' => $target,
            'currentValues' => $target ? $this->reviews->snapshot($target) : null,
            'fields' => CatalogReviewService::FIELDS, 'words' => $this->reviews->wordCount($draft->draft['description']), 'comparison' => $comparison,
        ]);
    }

    public function update(Request $request, CatalogImportDraft $draft)
    {
        $request->validate(['image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240']);
        $this->reviews->save($draft, $request->all(), $request->file('image'), auth('admin')->id());

        return redirect()->route('admin.catalog-review.edit', $draft)->with('success', 'Đã lưu bản nháp và lịch sử. Chưa ghi vào bảng sản phẩm.');
    }

    public function approve(Request $request, CatalogImportDraft $draft)
    {
        $request->validate(['revision' => 'required|integer|min:1', 'data_confirmed' => 'accepted', 'image_rights' => 'sometimes|accepted']);
        $product = $this->reviews->approve($draft, (int) $request->revision, $request->boolean('data_confirmed'), $request->boolean('image_rights'), auth('admin')->id());

        return redirect()->route('admin.catalog-review.edit', $draft)->with('success', 'Đã nhập vào Sản phẩm #'.$product->id.'. Sản phẩm mới chưa xuất bản; sản phẩm cập nhật giữ trạng thái hiển thị cũ.');
    }

    public function preview(CatalogImportDraft $draft)
    {
        return response()->view('backend.catalog-review.preview', ['draft' => $draft, 'values' => $draft->draft, 'descriptionHtml' => $this->reviews->html($draft->draft['description'])])
            ->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'private, no-store');
    }

    public function sourceImage(CatalogImportDraft $draft, \App\Services\CatalogSourceImage $images)
    {
        if (!$images->download($draft, auth('admin')->id())) return back()->withErrors(['image'=>'Không tải được ảnh. Xem lý do trong lịch sử xử lý bên dưới; có thể thử lại hoặc tải ảnh thay thế.']);
        return back()->with('success','Đã tải ảnh vào kho riêng. Chọn Ảnh chính, lưu hồ sơ và xác nhận quyền sử dụng trước khi duyệt nhập. Sản phẩm đã nhập cần cập nhật ảnh ở module Sản phẩm.');
    }

    public function image(CatalogImportDraft $draft)
    {
        abort_unless($draft->image_path && str_starts_with($draft->image_path, 'catalog-review/') && Storage::disk('local')->exists($draft->image_path), 404);

        return response()->file(Storage::disk('local')->path($draft->image_path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function export(CatalogImportBatch $batch)
    {
        return response()->streamDownload(function () use ($batch) {
            echo json_encode(['batch_id' => $batch->id, 'name' => $batch->name, 'drafts' => $batch->drafts()->with('events')->get()->toArray()], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }, 'catalog-review-'.$batch->id.'.json', ['Content-Type' => 'application/json']);
    }
}
