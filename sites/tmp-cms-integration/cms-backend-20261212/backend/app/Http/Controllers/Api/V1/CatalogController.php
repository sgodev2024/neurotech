<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\SgoCategory;
use App\Models\SgoProduct;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public static function product(SgoProduct $p): array
    {
        $category = $p->category;
        $description = app(\App\Services\ProductDescription::class);
        $descriptionHtml = $description->html($p->description ?? '');

        $price = \App\Services\ProductPrice::value($p);
        $listPrice = $p->price !== null && $p->price > 0 && $p->sell_mode !== 'QUOTE_ONLY' ? (int) round($p->price) : null;

        return [
            'id' => $p->id, 'sku' => $p->code ?: (string) $p->id, 'name' => $p->name, 'slug' => $p->slug,
            'categoryId' => $p->category_id, 'categorySlug' => $category?->slug,
            'categoryPath' => $category ? '/'.$category->slug : null,
            'url' => $category ? '/'.$category->slug.'/'.$p->slug : null,
            'price' => $price,
            'listPrice' => $listPrice,
            'salePrice' => $listPrice !== null && $price !== null && $price < $listPrice ? $price : null,
            'sellMode' => ($p->price === null || $p->price <= 0) ? 'QUOTE_ONLY' : $p->sell_mode,
            'status' => $p->stock_status ?: ($p->quantity > 0 ? 'IN_STOCK' : 'OUT_OF_STOCK'),
            'featured' => (bool) $p->is_featured, 'published' => (bool) $p->published, 'verified' => false, 'unit' => $p->unit,
            'available' => (int) $p->quantity, 'spec' => $p->description_short ?? '',
            'description' => $description->text($descriptionHtml), 'descriptionHtml' => $descriptionHtml,
            'brand' => $p->brand?->name ?? '', 'brandSlug' => $p->brand?->slug ?? '',
            'images' => collect([showImage($p->image)])->merge($p->images->filter(fn ($media) => $media->isImage())->pluck('image'))->filter()->unique()->values()->map(fn ($image) => ['url' => showImage($image), 'alt' => $p->name])->all(),
            'videos' => $p->images->filter(fn ($media) => $media->isVideo() && $media->url)
                ->sortBy('sort_order')->values()->map(fn ($media) => [
                    'url' => $media->url,
                    'mimeType' => $media->mime_type,
                    'poster' => $media->thumbnail_url,
                ])->all(),
            'attributes' => $p->attributeValues->mapWithKeys(fn ($v) => [$v->attribute?->name ?? (string) $v->attribute_id => $v->value])->all(),
            'shippingFee' => $p->shipping_fee === null ? null : (int) $p->shipping_fee,
            'vatRate' => null, 'documents' => [], 'variants' => [], 'compatibleIds' => [],
            'seo' => ['title' => $p->title_seo, 'description' => $p->description_seo, 'indexable' => false],
            'updatedAt' => $p->updated_at?->toIso8601String(),
        ];
    }

    public function index(Request $r)
    {
        $v = $r->validate(['q' => 'nullable|string|max:150', 'category' => 'nullable|string|max:160', 'brand' => 'nullable|string|max:160', 'sort' => 'nullable|in:related,new,price-asc,price-desc', 'page' => 'nullable|integer|min:1', 'per_page' => 'nullable|integer|min:1|max:48', 'attributes' => 'nullable|array', 'attributes.*' => 'integer']);
        $q = SgoProduct::with(['category', 'brand', 'images', 'attributeValues.attribute'])->where('published', true);
        if (! empty($v['q'])) {
            $q->where(fn ($q) => $q->where('name', 'like', '%'.$v['q'].'%')->orWhere('code', 'like', '%'.$v['q'].'%'));
        }
        if (! empty($v['category'])) {
            $c = SgoCategory::where('slug', $v['category'])->firstOrFail();
            $q->whereIn('category_id', $c->allChildrenIds()->push($c->id)->unique());
        }
        if (! empty($v['brand'])) {
            $q->whereHas('brand', fn ($q) => $q->where('slug', $v['brand']));
        }
        foreach ($v['attributes'] ?? [] as $id) {
            $q->whereHas('attributeValues', fn ($q) => $q->where('attribute_values.id', $id));
        }
        match ($v['sort'] ?? 'related') {
            'price-asc' => $q->orderByRaw('price IS NULL')->orderBy('price'),
            'price-desc' => $q->orderByRaw('price IS NULL')->orderByDesc('price'),
            'new' => $q->orderByDesc('id'),
            default => $q->orderByDesc('is_featured')->orderByDesc('id'),
        };
        $p = $q->paginate($v['per_page'] ?? 24);

        return response()->json(['data' => $p->getCollection()->map(fn ($p) => self::product($p)), 'meta' => ['page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'has_more' => $p->hasMorePages()]]);
    }

    public function show(string $sku)
    {
        $p = SgoProduct::with(['category', 'brand', 'images', 'attributeValues.attribute'])->where('published', true)->where('code', $sku)->firstOrFail();

        return response()->json(['data' => self::product($p)]);
    }

    public function categories()
    {
        return response()->json(['data' => SgoCategory::orderBy('location')->orderBy('id')->get()->map(fn ($c) => ['id' => $c->id, 'parentId' => $c->category_parent_id, 'name' => $c->name, 'slug' => $c->slug, 'description' => $c->description, 'url' => '/'.$c->slug])]);
    }

    public function filters(string $slug)
    {
        $c = SgoCategory::where('slug', $slug)->firstOrFail();
        $ids = $c->allChildrenIds()->push($c->id)->unique();
        $products = SgoProduct::with(['attributeValues.attribute', 'brand'])->where('published', true)->whereIn('category_id', $ids)->get();
        $attributes = $products->flatMap->attributeValues->unique('id')->groupBy('attribute_id')->map(fn ($values) => ['id' => $values->first()->attribute_id, 'name' => $values->first()->attribute?->name, 'values' => $values->map(fn ($v) => ['id' => $v->id, 'label' => $v->value])->values()])->values();

        return response()->json(['data' => ['attributes' => $attributes, 'brands' => $products->pluck('brand')->filter()->unique('id')->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'slug' => $b->slug])->values()]]);
    }

    public function suggestions(Request $r)
    {
        $v = $r->validate(['q' => 'required|string|min:2|max:150']);
        $items = SgoProduct::with('category')->where('published', true)->where(fn ($q) => $q->where('name', 'like', '%'.$v['q'].'%')->orWhere('code', 'like', '%'.$v['q'].'%'))->orderBy('name')->limit(8)->get();

        return response()->json(['data' => $items->map(fn ($p) => ['sku' => $p->code, 'name' => $p->name, 'url' => $p->category ? '/'.$p->category->slug.'/'.$p->slug : null])]);
    }

    public function brands()
    {
        return response()->json(['data' => Brand::orderBy('name')->get(['id', 'name', 'slug'])]);
    }
}
