<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{CatalogImportDraft, SgoProduct};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductPublicationController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless((int) auth('admin')->user()?->role_id === 1 && auth('admin')->user()?->is_active, 403);
            return $next($request);
        });
    }

    public function update(Request $request, SgoProduct $product)
    {
        $request->validate(['published' => 'required|boolean']);
        DB::transaction(function () use ($request, $product) {
            $product = SgoProduct::lockForUpdate()->findOrFail($product->id);
            if ($request->boolean('published')) {
                validator($product->getAttributes(), ['name'=>'required', 'slug'=>'required', 'code'=>'required', 'category_id'=>'required|exists:sgo_category,id'])->validate();
            }
            $product->update(['published'=>$request->boolean('published')]);
        });
        if ($request->expectsJson()) return response()->json(['published'=>$request->boolean('published'),'message'=>$request->boolean('published')?'Đã hiện sản phẩm trên website. Website sẽ cập nhật trong vài giây.':'Đã ẩn sản phẩm khỏi website. Website sẽ cập nhật trong vài giây.']);
        return back()->with('publication_success', $request->boolean('published') ? 'Đã xuất bản sản phẩm. Trang bán hàng sẽ cập nhật trong vài giây.' : 'Đã ẩn sản phẩm khỏi website.');
    }

    public function featured(Request $request, SgoProduct $product)
    {
        $v=$request->validate(['is_featured'=>'required|boolean']);
        $product->update(['is_featured'=>(bool)$v['is_featured']]);
        return response()->json(['is_featured'=>(bool)$product->is_featured,'message'=>'Đã cập nhật sản phẩm nổi bật.']);
    }

    public function bulk(Request $request)
    {
        $v=$request->validate(['ids'=>'required|array|min:1|max:500','ids.*'=>'required|integer|distinct|exists:sgo_products,id','published'=>'required|boolean']);
        $done=0;$errors=[];
        foreach($v['ids'] as $id){try{
            DB::transaction(function()use($id,$request){
                $product=SgoProduct::lockForUpdate()->findOrFail($id);
                if($request->boolean('published'))validator($product->getAttributes(),['name'=>'required','slug'=>'required','code'=>'required','category_id'=>'required|exists:sgo_category,id'])->validate();
                $product->update(['published'=>$request->boolean('published')]);
            });$done++;
        }catch(\Illuminate\Validation\ValidationException $e){$errors[]='#'.$id.': '.implode(' ',\Illuminate\Support\Arr::flatten($e->errors()));}}
        return response()->json(['message'=>'Đã xử lý '.$done.' sản phẩm. Lỗi: '.count($errors),'errors'=>$errors]);
    }

    public function preview(SgoProduct $product)
    {
        $specs = $product->attributeValues()->with('attribute')->get()->map(fn ($v)=>[$v->attribute?->name ?? 'Thông số',$v->value])->all();
        return response()->view('backend.product.private-preview', ['product'=>$product,'specs'=>$specs])
            ->header('X-Robots-Tag','noindex, nofollow')->header('Cache-Control','private, no-store');
    }
}
