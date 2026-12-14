<?php

namespace App\Services;

use App\Http\Controllers\Api\V1\StorefrontController;
use App\Models\Brand;
use App\Models\SgoCategory;
use App\Models\SgoProduct;
use Illuminate\Support\Facades\DB;

class SeoUrlInventory
{
    public function entries(): array
    {
        $rows = [];
        $add = function ($path, $type, $title, $updated = null) use (&$rows) {
            if (preg_match('~^/(?!/)[^?#\s]*$~u', $path)) {
                $rows[$path] = ['path' => $path, 'type' => $type, 'title' => $title, 'updated' => $updated];
            }
        };
        foreach (['' => 'Trang chủ', 'san-pham' => 'Sản phẩm', 'san-pham-noi-bat' => 'Sản phẩm nổi bật', 'thuong-hieu' => 'Thương hiệu', 'kien-thuc' => 'Kiến thức', 'video' => 'Video', 'lien-he' => 'Liên hệ', 'gioi-thieu' => 'Giới thiệu'] as $slug => $name) {
            $add('/'.$slug, 'page', $name);
        }
        foreach (SgoProduct::where('published', true)->with('category')->get() as $p) {
            if ($p->category && $p->slug) {
                $add('/'.$p->category->slug.'/'.$p->slug, 'product', $p->name, $p->updated_at);
            }
        }
        foreach (SgoCategory::all() as $c) {
            $add('/'.$c->slug, 'category', $c->name, $c->updated_at);
        }
        foreach (Brand::all() as $b) {
            $add('/thuong-hieu/'.$b->slug, 'brand', $b->name, $b->updated_at);
        }
        foreach (app(StorefrontController::class)->contentData() as $c) {
            $prefix = ['article' => 'kien-thuc', 'video' => 'video', 'policy' => 'chinh-sach', 'landing' => 'giai-phap'][$c['type']] ?? null;
            if ($prefix) {
                $add('/'.$prefix.'/'.$c['slug'], $c['type'], $c['title'], $c['updatedAt'] ?? null);
            }
        }

        return array_values($rows);
    }

    public function sync(): int
    {
        $entries = $this->entries();
        DB::transaction(function () use ($entries) {
            DB::table('seo_index_urls')->whereNotIn('path', array_column($entries, 'path'))->update(['active' => false]);
            foreach ($entries as $e) {
                $old = DB::table('seo_index_urls')->where('path', $e['path'])->first();
                $changed = $old && (! $old->active || (string) $old->content_updated_at !== (string) ($e['updated'] ? \Carbon\Carbon::parse($e['updated'])->format('Y-m-d H:i:s') : null));
                $values = ['type' => $e['type'], 'title' => $e['title'], 'active' => true, 'content_updated_at' => $e['updated'], 'updated_at' => now()];
                if (! $old || $changed) {
                    $values += ['check_status' => 'unchecked', 'checked_at' => null, 'details' => null, 'http_status' => null];
                }if ($old) {
                    DB::table('seo_index_urls')->where('id', $old->id)->update($values);
                } else {
                    DB::table('seo_index_urls')->insert($values + ['path' => $e['path'], 'created_at' => now()]);
                }
            }
        });

        return count($entries);
    }

    public function sitemap()
    {
        $status = app(WebsiteAvailability::class)->status();
        $entries = $status['indexable'] && ! $status['maintenance'] ? $this->entries() : [];
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($entries as $e) {
            $xml .= '<url><loc>'.htmlspecialchars(rtrim(config('app.url'), '/').$e['path'], ENT_XML1).'</loc>';
            if ($e['updated']) {
                $xml .= '<lastmod>'.\Carbon\Carbon::parse($e['updated'])->toAtomString().'</lastmod>';
            }$xml .= '</url>';
        }$xml .= '</urlset>';

        return response($xml,200,['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }
}
