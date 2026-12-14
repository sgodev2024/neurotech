<?php

namespace App\Services;

use App\Models\{Attribute, AttributeValue, CatalogImportBatch, CatalogImportDraft, CatalogImportEvent, SgoCategory, SgoProduct};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class CatalogReviewService
{
    public const FIELDS = [
        'name' => 'Tên sản phẩm', 'slug' => 'Slug sản phẩm', 'category_id' => 'Danh mục',
        'price' => 'Giá & chế độ bán', 'description_short' => 'Mô tả ngắn',
        'description' => 'Mô tả sản phẩm', 'title_seo' => 'Tiêu đề SEO',
        'description_seo' => 'Mô tả SEO', 'brand_id' => 'Thương hiệu',
        'specifications' => 'Thông số kỹ thuật', 'image' => 'Ảnh chính', 'quantity' => 'Tồn kho',
    ];

    public function stage(array $payload, ?int $actor): CatalogImportBatch
    {
        Validator::make($payload, [
            'batch_id' => 'required|string|max:150', 'products' => 'required|array|min:1|max:50',
            'products.*.name' => 'required|string|max:255', 'products.*.model' => 'required|string|max:100',
            'products.*.price' => 'nullable|integer|min:1|max:99999999',
            'products.*.summary' => 'required|string|max:4000',
            'products.*.sections' => 'required|array|min:1|max:20',
            'products.*.sections.*.heading' => 'required|string|max:255',
            'products.*.sections.*.text' => 'required|string|max:30000',
            'products.*.specifications' => 'required|array|max:60',
            'products.*.specifications.*' => 'array|size:2',
            'products.*.specifications.*.*' => 'required|string|max:1000',
            'products.*.internal.source_url' => ['required', 'url', 'max:2000', 'regex:~^https?://~i'],
            'products.*.seo.title' => 'nullable|string|max:255',
            'products.*.seo.description' => 'nullable|string|max:1000',
            'products.*.seo.path' => 'nullable|string|max:1000',
        ])->validate();

        return DB::transaction(function () use ($payload, $actor) {
            $fingerprint = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));
            $batch = CatalogImportBatch::firstOrCreate(['fingerprint' => $fingerprint], ['name' => $payload['batch_id'], 'created_by' => $actor]);
            foreach ($payload['products'] as $item) {
                // Exact reuploads are idempotent. Changed source data gets a new
                // proposal instead of overwriting a previous review or product.
                $key = hash('sha256', $item['internal']['source_url'].'|'.json_encode($item, JSON_UNESCAPED_UNICODE));
                if (CatalogImportDraft::where('source_key', $key)->exists()) {
                    continue;
                }
                $categorySlug = explode('/', trim($item['seo']['path'] ?? '', '/'))[0] ?? '';
                $draft = CatalogImportDraft::create([
                    'batch_id' => $batch->id, 'source_key' => $key, 'source_url' => $item['internal']['source_url'],
                    'source_data' => $item,
                    'draft' => [
                        'name' => $item['name'], 'code' => Str::upper(Str::slug($item['model'])),
                        'slug' => Str::slug($item['name']), 'price' => $item['price'] ?? null,
                        'category_id' => app(CatalogCategoryMapper::class)->resolve($item),
                        'brand_id' => null, 'quantity' => 50, 'description_short' => $item['summary'],
                        'description' => implode("\n\n", array_map(fn ($s) => '## '.$s['heading']."\n\n".$s['text'], $item['sections'])),
                        'title_seo' => $item['seo']['title'] ?? $item['name'],
                        'description_seo' => $item['seo']['description'] ?? $item['summary'],
                        'specifications' => $item['specifications'],
                    ],
                    'selected_fields' => ['name', 'slug', 'category_id', 'price', 'description_short', 'description', 'title_seo', 'description_seo', 'specifications', 'image'],
                ]);
                $this->event($draft, $actor, 'staged', null, $draft->draft);
            }

            return $batch;
        });
    }

    public function save(CatalogImportDraft $draft, array $input, ?UploadedFile $image, int $actor): CatalogImportDraft
    {
        $validated = Validator::make($input, [
            'revision' => 'required|integer|min:1', 'mode' => 'required|in:create,update',
            'target_product_id' => 'nullable|integer|exists:sgo_products,id',
            'name' => 'required|string|max:255', 'code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'category_id' => 'nullable|integer|exists:sgo_category,id', 'brand_id' => 'nullable|integer|exists:brands,id',
            'price' => 'nullable|integer|min:1|max:99999999', 'quantity' => 'required|integer|min:0|max:100000000',
            'description_short' => 'required|string|max:4000', 'description' => 'required|string|max:100000',
            'title_seo' => 'required|string|max:255', 'description_seo' => 'required|string|max:1000',
            'specifications_json' => 'required|json', 'selected_fields' => 'nullable|array',
            'selected_fields.*' => ['string', Rule::in(array_keys(self::FIELDS))],
            'review_note' => 'nullable|string|max:4000', 'next_status' => 'required|in:draft,ready,rejected',
        ])->validate();
        $specs = json_decode($validated['specifications_json'], true);
        Validator::make(['specs' => $specs], ['specs' => 'required|array|max:60', 'specs.*' => 'array|size:2', 'specs.*.*' => 'required|string|max:1000'])->validate();
        Validator::make(['image' => $image], ['image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240'])->validate();
        $newPath = $image ? $image->store('catalog-review', 'local') : null;
        try {
            return DB::transaction(function () use ($draft, $validated, $specs, $newPath, $actor) {
                $draft = CatalogImportDraft::lockForUpdate()->findOrFail($draft->id);
                $this->editable($draft, (int) $validated['revision']);
                $before = $draft->draft;
                $target = $validated['mode'] === 'update' ? SgoProduct::find($validated['target_product_id'] ?? null) : null;
                if ($validated['mode'] === 'update' && ! $target) {
                    $this->fail('target_product_id', 'Chọn sản phẩm hiện có trước khi lưu chế độ cập nhật.');
                }
                $values = collect($validated)->only(['name', 'code', 'slug', 'category_id', 'brand_id', 'price', 'quantity', 'description_short', 'description', 'title_seo', 'description_seo'])->all();
                $values['specifications'] = $specs;
                if ($validated['next_status'] === 'ready') {
                    $this->contentCheck($values);
                }
                $draft->fill([
                    'draft' => $values, 'mode' => $validated['mode'], 'target_product_id' => $target?->id,
                    'target_snapshot' => $target ? $this->snapshot($target) : null,
                    'selected_fields' => array_values(array_unique($validated['selected_fields'] ?? [])),
                    'status' => $validated['next_status'], 'revision' => $draft->revision + 1,
                    'review_note' => $validated['review_note'] ?? null, 'reviewed_by' => $actor,
                ]);
                if ($newPath) {
                    $draft->image_path = $newPath;
                }
                $draft->save();
                $this->event($draft, $actor, $draft->status === 'ready' ? 'content_approved' : $draft->status, $before,
                    ['values' => $values, 'mode' => $draft->mode, 'target_product_id' => $draft->target_product_id, 'selected_fields' => $draft->selected_fields, 'image_path' => $draft->image_path], trim(($draft->review_note ?? '').' · '.$this->editorialStatus($values, $draft->status), ' ·'));

                return $draft;
            });
        } catch (\Throwable $e) {
            if ($newPath) Storage::disk('local')->delete($newPath);
            throw $e;
        }
    }

    public function approve(CatalogImportDraft $draft, int $revision, bool $dataConfirmed, bool $imageRights, int $actor): SgoProduct
    {
        $copied = null;
        try {
            return DB::transaction(function () use ($draft, $revision, $dataConfirmed, $imageRights, $actor, &$copied) {
                $draft = CatalogImportDraft::lockForUpdate()->findOrFail($draft->id);
                // Idempotent retries return the same record, never create another product.
                if ($draft->status === 'imported') return SgoProduct::findOrFail($draft->product_id);
                $this->editable($draft, $revision);
                if ($draft->status !== 'ready') $this->fail('approval', 'Duyệt nội dung trước khi duyệt nhập.');
                if (! $dataConfirmed) $this->fail('data_confirmed', 'Xác nhận đã kiểm tra dữ liệu bán hàng trước khi nhập.');
                $values = $draft->draft;
                $this->contentCheck($values);
                $selected = $draft->selected_fields ?? [];
                $product = $draft->mode === 'update' ? SgoProduct::lockForUpdate()->findOrFail($draft->target_product_id) : new SgoProduct;
                if ($product->exists && $this->snapshot($product) !== $draft->target_snapshot) {
                    $this->fail('approval', 'Sản phẩm đã thay đổi sau lần duyệt. Mở lại bản nháp và lưu để đối chiếu trước khi nhập.');
                }
                if ($product->exists && ! $selected) $this->fail('selected_fields', 'Chọn ít nhất một trường cập nhật.');
                $before = $product->exists ? $this->snapshot($product) : null;
                $all = ! $product->exists;
                $changes = $all ? $values : collect($values)->only($selected)->all();
                unset($changes['specifications']);
                if (! $all) unset($changes['code']);
                if (array_key_exists('price', $changes)) {
                    $changes['sell_mode'] = $changes['price'] === null ? 'QUOTE_ONLY' : 'PUBLIC_PRICE';
                    $changes['price'] ??= 0;
                }
                if (array_key_exists('quantity', $changes)) $changes['stock_status'] = $changes['quantity'] > 0 ? 'IN_STOCK' : 'OUT_OF_STOCK';
                if ($all) $changes += ['published' => false, 'unit' => 'Máy'];
                $product->fill($changes);
                Validator::make($product->getAttributes(), [
                    'code' => ['required', Rule::unique('sgo_products', 'code')->ignore($product->id)],
                    'slug' => ['required', Rule::unique('sgo_products', 'slug')->ignore($product->id)],
                    'category_id' => 'required|exists:sgo_category,id',
                ])->validate();
                if (in_array('image', $selected, true)) {
                    if (! $imageRights || ! $draft->image_path || ! Storage::disk('local')->exists($draft->image_path)) {
                        $this->fail('image_rights', 'Ảnh được chọn phải có file và được xác nhận quyền sử dụng.');
                    }
                    $bytes = Storage::disk('local')->get($draft->image_path);
                    $ext = ProductImageName::extension($bytes);
                    if (!$ext) throw new \RuntimeException('Unsupported product image format.');
                    $copied = 'products_main_images/'.ProductImageName::make($product->name, $ext);
                    if (! Storage::disk('public')->put($copied, Storage::disk('local')->get($draft->image_path))) {
                        throw new \RuntimeException('Không lưu được ảnh sản phẩm.');
                    }
                    $product->image = $copied;
                }
                $product->description = array_key_exists('description', $changes) ? $this->html($values['description']) : $product->description;
                $product->save();
                if ($all || in_array('specifications', $selected, true)) $this->syncSpecs($product, $values['specifications']);
                $draft->update(['status' => 'imported', 'product_id' => $product->id, 'imported_at' => now(), 'reviewed_by' => $actor, 'revision' => $draft->revision + 1]);
                $this->event($draft, $actor, 'imported', $before, $this->snapshot($product), 'Đã xác nhận dữ liệu. Trạng thái xuất bản không được tự bật.');

                return $product;
            });
        } catch (\Throwable $e) {
            if ($copied) Storage::disk('public')->delete($copied);
            throw $e;
        }
    }

    public function snapshot(SgoProduct $product): array
    {
        return ['product' => $product->only(array_merge(array_keys(self::FIELDS), ['id', 'code', 'published', 'sell_mode', 'stock_status'])),
            'specifications' => DB::table('product_attribute_values')->where('sgo_product_id', $product->id)->orderBy('attribute_id')->orderBy('attribute_value_id')->get(['attribute_id', 'attribute_value_id'])->map(fn ($r) => (array) $r)->all()];
    }

    public function wordCount(string $text): int
    {
        $body = preg_replace('/^## .+$/mu', '', $text);
        return count(preg_split('/\s+/u', trim($body), -1, PREG_SPLIT_NO_EMPTY));
    }

    public function editorialStatus(array $values, string $status): string
    {
        if ($this->wordCount($values['description'] ?? '') < 800) return 'Nội dung cần bổ sung';
        return in_array($status, ['ready', 'imported'], true) ? 'Đã duyệt nội dung' : 'Chưa biên tập';
    }

    public function html(string $text): string
    {
        return implode("\n", array_map(function ($block) {
            if (str_starts_with($block, '## ')) return '<h2>'.e(substr($block, 3)).'</h2>';
            return '<p>'.nl2br(e($block)).'</p>';
        }, preg_split('/\n\s*\n/u', str_replace("\r\n", "\n", trim($text)), -1, PREG_SPLIT_NO_EMPTY)));
    }

    private function contentCheck(array $values): void
    {
        if ($this->wordCount($values['description']) === 0) $this->fail('description', 'Bổ sung nội dung mô tả sản phẩm; không chỉ nhập tiêu đề.');
        if (preg_match('/website nguồn|dữ liệu nguồn|thu thập dữ liệu|theo nguồn|bản mẫu|cấu hình|trao đổi/iu', $values['description'].' '.$values['description_short'])) {
            $this->fail('description', 'Bỏ ghi chú nguồn và cách viết không phù hợp khỏi nội dung công khai.');
        }
    }

    private function editable(CatalogImportDraft $draft, int $revision): void
    {
        if ($draft->status === 'imported') $this->fail('revision', 'Bản nháp đã nhập. Chỉnh sửa tiếp tại module Sản phẩm.');
        if ($draft->revision !== $revision) $this->fail('revision', 'Bản nháp đã được thay đổi. Tải lại trang trước khi tiếp tục.');
    }

    private function syncSpecs(SgoProduct $product, array $specs): void
    {
        $pivot = [];
        foreach ($specs as [$name, $value]) {
            $attribute = Attribute::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
            $entry = AttributeValue::firstOrCreate(['attribute_id' => $attribute->id, 'value' => $value], ['slug' => Str::slug($value)]);
            $pivot[$attribute->id] = ['attribute_value_id' => $entry->id];
        }
        $product->attributes()->sync($pivot);
    }

    private function event(CatalogImportDraft $draft, ?int $actor, string $action, ?array $before, ?array $after, ?string $note = null): void
    {
        CatalogImportEvent::create(['draft_id' => $draft->id, 'actor_id' => $actor, 'action' => $action, 'before_data' => $before, 'after_data' => $after, 'note' => $note]);
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
