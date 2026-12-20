<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Page;
use App\Models\SgoCategory;
use App\Models\SgoNews;
use App\Models\SgoProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StorefrontController extends Controller
{
    private function salesHotline(): ?string
    {
        $url = \App\Models\SgoContactChannel::where('icon', 'hotline')->value('url');
        $phone = preg_replace('/[^0-9+]/', '', preg_replace('/^tel:/i', '', $url ?? ''));
        return preg_match('/^\+?[0-9]{5,15}$/', $phone) ? $phone : null;
    }

    private function contactChannels(): array
    {
        $model=\App\Models\SgoContactChannel::class;
        $settings=$model::where('name',$model::SETTINGS_ROW_NAME)->value('url');
        $options=array_merge($model::DEFAULT_SETTINGS,json_decode($settings??'{}',true)?:[]);
        $channels=$model::published()->whereIn('icon',$model::fixedKeys())->orderBy('sort_order')->get()->filter(fn($c)=>preg_match('~^(https?://|tel:|mailto:|viber://|/(?!/))~i',$c->url??''))->take(5)->map(fn($c)=>['id'=>$c->icon,'name'=>$c->name,'url'=>$c->url])->values()->all();
        return ['items'=>$channels,'options'=>$options];
    }

    public function contentData(): array
    {
        $custom = DB::table('storefront_content')->where('status', 'published')->orderBy('id')->get()->map(fn ($c) => [
            'id' => $c->id, 'type' => $c->type, 'slug' => $c->slug, 'title' => $c->title, 'body' => $c->body, 'summary' => $c->summary,
            'image' => $c->image, 'videoUrl' => $c->video_url, 'topic' => $c->topic, 'categoryId' => $c->category_index,
            'status' => 'published', 'verified' => (bool) $c->verified, 'seoTitle' => $c->seo_title, 'seoDescription' => $c->seo_description, 'updatedAt' => $c->updated_at,
        ])->all();
        $rich=app(\App\Services\ProductDescription::class);
        $news = SgoNews::where('is_published', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))->get()->map(function ($c) use ($rich) {
            $html = $rich->html($c->content ?? '');
            $text = $rich->text($html);
            $summary = html_entity_decode(strip_tags($c->description_seo ?: mb_substr($text, 0, 200)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return [
                'id' => 'news-'.$c->id, 'type' => 'article', 'slug' => $c->slug,
                'title' => html_entity_decode($c->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'body' => $text, 'bodyHtml' => $html, 'summary' => trim($summary),
                'image' => $c->image ? showImage($c->image) : null, 'status' => 'published', 'verified' => false,
                'seoTitle' => $c->title_seo, 'seoDescription' => $summary, 'updatedAt' => $c->updated_at?->toIso8601String(),
            ];
        })->all();
        $allPages=Page::orderByDesc('id')->get()->unique(fn($c)=>\App\Services\StorefrontPages::slug($c->slug));
        $pages=$allPages->where('status',true)->map(function($c)use($rich){$html=$rich->html($c->content??'');return ['id'=>'page-'.$c->id,'type'=>'policy','slug'=>\App\Services\StorefrontPages::slug($c->slug),'title'=>$c->title,'body'=>$rich->text($html),'bodyHtml'=>$html,'status'=>'published','verified'=>false,'updatedAt'=>$c->updated_at?->toIso8601String()];})->all();
        $pageSlugs=$allPages->map(fn($c)=>\App\Services\StorefrontPages::slug($c->slug))->all();
        $custom=array_filter($custom,fn($c)=>$c['type']!=='policy'||!in_array($c['slug'],$pageSlugs,true));
        return collect([...$pages,...$custom,...$news])->unique(fn($c)=>$c['type'].'/'.$c['slug'])->values()->all();
    }

    public function content(Request $r)
    {
        $v = $r->validate(['type' => 'nullable|in:article,video,policy,landing,banner,handover', 'slug' => 'nullable|string|max:200']);

        return response()->json(['data' => collect($this->contentData())->filter(fn ($c) => (! isset($v['type']) || $c['type'] === $v['type']) && (! isset($v['slug']) || $c['slug'] === $v['slug']))->values()]);
    }

    public function routes()
    {
        $products = SgoProduct::query()->join('sgo_category', 'sgo_category.id', '=', 'sgo_products.category_id')
            ->where('sgo_products.published', true)
            ->get(['sgo_products.slug', 'sgo_category.slug as category_slug'])
            ->map(fn ($p) => ['slug' => $p->slug, 'url' => '/'.$p->category_slug.'/'.$p->slug]);
        $content = DB::table('storefront_content')->where('status', 'published')->get(['type', 'slug'])->all();
        $news = SgoNews::where('is_published', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->pluck('slug')->map(fn ($slug) => ['type' => 'article', 'slug' => $slug])->all();
        $cmsPages=Page::orderByDesc('id')->get(['id','slug','status'])->unique(fn($p)=>\App\Services\StorefrontPages::slug($p->slug));
        $pageSlugs=$cmsPages->map(fn($p)=>\App\Services\StorefrontPages::slug($p->slug))->all();
        $content=array_values(array_filter($content,fn($c)=>$c->type!=='policy'||!in_array($c->slug,$pageSlugs,true)));
        $pages=$cmsPages->where('status',true)->map(fn($p)=>['type'=>'policy','slug'=>\App\Services\StorefrontPages::slug($p->slug)])->values()->all();
        return response()->json(['data' => [
            'products' => $products, 'categories' => SgoCategory::get(['slug']),
            'brands' => Brand::get(['slug']), 'content' => [...$content, ...$news, ...$pages],
        ]])->header('Cache-Control', 'no-store');
    }

    public function bootstrap()
    {
        $categories = SgoCategory::orderBy('location')->orderBy('id')->get();
        $roots = $categories->whereNull('category_parent_id')->values();
        $taxonomy = $roots->map(fn ($c) => [$c->name, 0, $categories->where('category_parent_id', $c->id)->pluck('name')->implode('|')])->all();
        $coordinates = [];
        $childrenByParent = $categories->groupBy('category_parent_id');
        foreach ($roots as $i => $root) {
            $coordinates[$root->id] = ['cat' => $i, 'sub' => -1];
            foreach ($categories->where('category_parent_id', $root->id)->values() as $j => $child) {
                $coordinates[$child->id] = ['cat' => $i, 'sub' => $j];
                $frontier = [$child->id];
                $visited = [$root->id => true, $child->id => true];
                while ($frontier) {
                    $parent = array_pop($frontier);
                    foreach ($childrenByParent->get($parent, collect()) as $descendant) {
                        if (isset($visited[$descendant->id])) continue;
                        $visited[$descendant->id] = true;
                        $coordinates[$descendant->id] = ['cat' => $i, 'sub' => $j];
                        $frontier[] = $descendant->id;
                    }
                }
            }
        }
        $products = SgoProduct::with(['category', 'brand', 'images', 'attributeValues.attribute', 'promotion', 'promotionPrograms'])->where('published', true)->orderByDesc('is_featured')->orderBy('id')->get()->map(function ($p) use ($coordinates) {
            return array_merge(CatalogController::product($p), $coordinates[$p->category_id] ?? ['cat' => -1, 'sub' => -1], ['kind' => 'machine', 'compareGroup' => (string) $p->category_id]);
        });
        $brands = Brand::with('products:id,brand_id,category_id,image')->orderBy('name')->get()->map(fn ($b) => [
            'slug' => $b->slug, 'name' => $b->name, 'mark' => $b->name, 'tagline' => 'Thiết bị và sản phẩm', 'description' => $b->description ?? '',
            'categories' => $b->products->map(fn ($p) => $coordinates[$p->category_id]['cat'] ?? -1)->filter(fn ($i) => $i >= 0)->unique()->values(),
            'image' => $b->products->first()?->image ? showImage($b->products->first()->image) : '/brand/icon-192.png', 'color' => '#334b67', 'verified' => false,
        ]);

        return response()->json(['data' => [
            'products' => $products, 'categories' => $categories->map(fn ($c) => ['id' => $c->id, 'parentId' => $c->category_parent_id, 'name' => $c->name, 'slug' => $c->slug, 'description' => strip_tags($c->description ?? ''), 'seoTitle'=>$c->title_seo,'seoDescription'=>$c->description_seo]),
            'taxonomy' => $taxonomy, 'brands' => $brands, 'content' => $this->contentData(),
            'sliders' => \App\Models\Slider::orderByDesc('id')->get()->map(fn ($slide) => ['id' => $slide->id, 'image' => showImage($slide->url), 'alt' => 'Neurotech Care']),
            'settings' => ['business' => \App\Models\SgoConfig::first(['company_name','legal_representative','address','warehouse','phone','email','tax_code','copyright'])?->toArray(), 'paymentMethods' => \App\Models\ConfigPayment::where('published', true)->whereIn('type', ['cod', 'bacs'])->pluck('type')->map(fn ($type) => $type === 'cod' ? 'COD' : 'BANK')->values(), 'salesHotline'=>$this->salesHotline(), 'contactChannels'=>$this->contactChannels(), 'homeSections' => collect([['best', 'Sản phẩm nổi bật'], ...$roots->map(fn ($c, $i) => ['category-'.$i, $c->name])->all(), ['video', 'Video vận hành'], ['articles', 'Kiến thức máy xây dựng']])->map(fn ($v) => ['id' => $v[0], 'title' => $v[1], 'enabled' => true]), 'tracking' => ['gtm' => '', 'ga4' => '', 'ads' => '', 'meta' => ''], 'feedEnabled' => false],
            'indexable' => app(\App\Services\WebsiteAvailability::class)->status()['indexable'],
        ]])->header('Cache-Control','no-store');
    }
}
