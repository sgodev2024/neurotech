<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Imports\ProductsImport;
use App\Jobs\GenerateProductDescription;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\ProductAttributeValue;
use App\Models\PromotionProgram;
use App\Models\SgoCategory;
use App\Models\SgoFuel;
use App\Models\SgoOrigin;
use App\Models\SgoProduct;
use App\Models\SgoProductImages;
use App\Models\SgoPromotion;
use App\Services\ProductMediaService;
use App\Services\BrandPromotionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\File;
use Throwable;
use Illuminate\Validation\ValidationException;


class ProductController extends Controller
{
    public function __construct(private ProductMediaService $productMediaService) {}

    private function regularPromotionIds(Request $request): array
    {
        if (!$request->has('has_promotion_programs')) {
            return [];
        }

        $request->validate([
            'promotion_program_ids' => 'nullable|array',
            'promotion_program_ids.*' => 'integer|min:1|distinct',
        ]);
        $ids = array_map('intval', $request->input('promotion_program_ids') ?? []);
        $validCount = PromotionProgram::withoutBrandPromotions()->whereIn('id', $ids)->count();
        if ($validCount !== count($ids)) {
            throw ValidationException::withMessages([
                'promotion_program_ids' => 'Vui lòng chọn chương trình hợp lệ. Sản phẩm ưu đãi thương hiệu được gán tại mục Ưu đãi thương hiệu.',
            ]);
        }

        return $ids;
    }

    private function syncRegularPromotions(SgoProduct $product, array $ids): void
    {
        // Saving a product's discount must not detach its curated brand offers.
        if (BrandPromotionService::schemaReady()) {
            $brandIds = $product->promotionPrograms()->where('is_brand_promotion', true)
                ->pluck('promotion_programs.id')->all();
            $ids = array_values(array_unique(array_merge($ids, $brandIds)));
        }
        $product->promotionPrograms()->sync($ids);
    }

    public function modifyProduct(Request $request)
    {
        // Loại bỏ dấu chấm trong giá trị price
        $request->merge([
            'price' => str_replace('.', '', $request->price),
            'discount_value' => ($request->discount_value !== null && $request->discount_value !== '') ? str_replace('.', '', $request->discount_value) : 0
        ]);

        $rule = $request->discount_type == 'amount' ? 'nullable|numeric|min:0' : 'nullable|numeric|min:0|max:100';

        $credentials = Validator::make(
            $request->all(),
            [
                'id' => 'required|exists:sgo_products,id',
                'name' => 'required|string|max:255',
                'price' => 'required|numeric',
                'quantity' => 'required|integer',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'discount_type' => 'nullable|in:percentage,amount',
                'discount_value' => $rule
            ],
            __('request.messages'),
            [
                'discount_value' => 'Giá trị giảm',
            ]
        );

        if ($credentials->fails()) {
            return response()->json([
                'success' => false,
                'message' => $credentials->errors()->first()
            ]);
        }
        $credentials =  $credentials->validated();

        try {
            if ($request->hasFile('image')) {
                $credentials['image'] = saveImages($request, 'image', 'products_main_images', 500, 500);
            }

            SgoProduct::find($credentials['id'])->update($credentials);
            Cache::flush();

            return response()->json(['success' => true, 'message' => 'Cập nhật thành công.']);
        } catch (Exception $e) {
            Log::info($e->getMessage());
            return response()->json(['success' => false, 'message' => 'Có lỗi xảy ra. vui lòng thử lại sau!']);
        }
    }


    public function getCategories()
    {
        // Kiểm tra cache trước
        $categories = Cache::remember('sorted_categories', now()->addMinutes(30), function () {
            // Lấy tất cả các danh mục từ cơ sở dữ liệu
            $categories = DB::table('sgo_category')->get();

            // Sắp xếp danh mục
            return $this->sortCategories($categories);
        });

        return response()->json($categories);
    }

    public function getAttributes()
    {
        $attributes = Attribute::query()->latest()->get();
        return response()->json($attributes);
    }

    public function getValues($id)
    {
        $values = AttributeValue::where('attribute_id', $id)->get();
        return response()->json($values);
    }

    private function sortCategories($categories, $parentId = null, $level = 0)
    {
        $result = [];

        foreach ($categories as $category) {
            if ($category->category_parent_id == $parentId) {
                $category->level = $level;
                $result[] = $category;

                // Gọi đệ quy để lấy danh mục con
                $children = $this->sortCategories($categories, $category->id, $level + 1);
                $result = array_merge($result, $children);
            }
        }

        return $result;
    }

    public function index(Request $request)
    {
        // $dbImages = SgoProduct::pluck('image')->toArray(); // Giả sử cột ảnh là 'image'

        // // Bước 2: Lấy danh sách ảnh từ thư mục
        // $directory = public_path('storage/products');
        // $folderImages = [];

        // if (File::exists($directory)) {
        //     $files = File::files($directory);
        //     foreach ($files as $file) {
        //         if (in_array($file->getExtension(), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        //             $folderImages[] = 'products/' . $file->getFilename(); // Thêm prefix để so sánh
        //         }
        //     }
        // }

        // // Bước 3: So sánh và xóa ảnh không có trong DB
        // foreach ($folderImages as $image) {
        //     if (!in_array($image, $dbImages)) {
        //         // Bước 4: Xóa ảnh khỏi thư mục
        //         File::delete($directory . '/' . basename($image)); // Chỉ lấy tên file để xóa
        //     }
        // }

        // return 'Cleanup completed!';

        $page = 'Sản phẩm';
        $title = 'Danh sách sản phẩm';

        if ($request->ajax()) {
            // if (isset($request->order)) dd($request->order[0]);

            $query = SgoProduct::select([
                'id',
                'name',
                'price',
                'quantity',
                'import_price',
                'category_id',
                'view_count',
                'published',
                'is_featured',
                'discount_value',
                'discount_type',
                'discount_start_date',
                'discount_end_date',
                'promotions_id',
                'sell_mode',
                'image',
            ])
                ->when(!empty($request->order), function ($q) use ($request) {
                    // Sắp xếp theo yêu cầu từ DataTables
                    return $q->orderBy($request->order[0]['name'], $request->order[0]['dir']);
                }, function ($q) {
                    // Nếu không có yêu cầu order từ DataTables, mặc định lấy mới nhất
                    return $q->latest();
                })
                ->when($request->featured === 'featured', fn($q) => $q->where('is_featured', true))
                ->when($request->featured === 'regular', fn($q) => $q->where(fn($q) => $q->where('is_featured', false)->orWhereNull('is_featured')))
                ->when($request->publication === 'published', fn($q)=>$q->where('published',true))
                ->when($request->publication === 'unpublished', fn($q)=>$q->where(fn($q)=>$q->where('published',false)->orWhereNull('published')))
                ->when($request->catalogue, fn($q) => $q->where('category_id', $request->catalogue))
                ->when($request->attributeId, fn($q) => $q->whereHas('attributes', fn($q) => $q->where('attribute_id', $request->attributeId)))
                ->when($request->attributeValueId, fn($q) => $q->whereHas('attributeValues', fn($q) => $q->where('attribute_value_id', $request->attributeValueId)))
                ->with(['category', 'attributes', 'attributeValues', 'promotion', 'promotionPrograms']);

            return datatables()->eloquent($query) // Thay vì of($query)
                ->editColumn('price', fn($row) => number_format($row->price, 0, ',', '.'))
                ->editColumn('import_price', fn($row) => number_format($row->import_price, 0, ',', '.'))
                ->addColumn('effective_price', function($row) {
                    $price = \App\Services\ProductPrice::value($row);
                    return $row->price > 0 && $price !== null && $price < $row->price ? $price : null;
                })
                ->removeColumn('promotion')->removeColumn('promotion_programs')
                ->addColumn('category_id', fn($row) => $row->category->name ?? '')
                ->addColumn('checkbox', fn($row) => '<input type="checkbox" class="row-checkbox" value="' . $row->id . '" />')
                ->rawColumns(['checkbox'])
                ->addIndexColumn()
                ->make(true);
        }

        return view('backend.product.index', compact('page', 'title'));
    }

    public function add()
    {
        $page = 'Sản phẩm';
        $title = 'Thêm sản phẩm';
        $categories = SgoCategory::query()->whereNull('category_parent_id')->with('childrens')->get();
        $attributes = Attribute::query()->pluck('name', 'id');
        $brands = Brand::query()->pluck('name', 'id');
        $promotions = SgoPromotion::pluck('name', 'id');
        $promotionPrograms = PromotionProgram::withoutBrandPromotions()->where('is_active', true)->orderBy('sort_order')->get();
        return view('backend.product.add', compact('categories', 'promotions', 'page', 'title', 'attributes', 'brands', 'promotionPrograms'));
    }

    public function edit($id)
    {
        $page = 'Sản phẩm';
        $title = 'Sửa sản phẩm';
        $categories = SgoCategory::query()->whereNull('category_parent_id')->with('childrens')->latest()->get();
        $promotions = SgoPromotion::pluck('name', 'id');
        $allAttributes = Attribute::pluck('name', 'id')->all();
        $brands = Brand::query()->pluck('name', 'id');
        $promotionPrograms = PromotionProgram::withoutBrandPromotions()->where('is_active', true)->orderBy('sort_order')->get();


        $attributes = ProductAttributeValue::query()
            ->join('attributes', 'product_attribute_values.attribute_id', '=', 'attributes.id')
            ->where('sgo_product_id', $id)
            ->get([
                'product_attribute_values.attribute_id',
                'product_attribute_values.attribute_value_id',
                'attributes.name as attribute_name'
            ])
            ->keyBy('attribute_id') // <-- Chuyển về dạng key-value
            ->toArray();

        $allAttributeValues = AttributeValue::get()->groupBy('attribute_id')->map(function ($values) {
            return $values->pluck('value', 'id');
        })->toArray();

        $product = SgoProduct::query()->with(['attributeValues', 'brand', 'promotionPrograms'])->findOrFail($id);
        $productProgramIds = $product->promotionPrograms->pluck('id')->toArray();

        $images = $product->images;
        return view('backend.product.edit', compact('categories', 'promotions', 'product', 'page', 'title', 'images', 'attributes', 'allAttributeValues', 'allAttributes', 'brands', 'promotionPrograms', 'productProgramIds'));
    }

    public function store(StoreProductRequest $request)
    {
        if (!$request->filled('quantity')) $request->merge(['quantity' => 50]);
        $regularPromotionIds = $this->regularPromotionIds($request);
        $rule = $request->discount_type == 'amount' ? 'nullable|numeric|min:0' : 'nullable|numeric|min:0|max:100';
        // lt:price
        $validated  = $request->validate(
            [
                'name' => 'nullable|unique:sgo_products',
                'price' => 'nullable|numeric',
                'import_price' => 'nullable|numeric|min:0',
                'quantity' => 'nullable|integer|min:0',
                'category_id' => 'nullable',
                'promotions_id' => 'nullable',
                'description_short' => 'nullable',
                'description' => 'nullable',
                'title_seo' => 'nullable',
                'description_seo' => 'nullable',
                'keyword_seo' => 'nullable',
                'image' => 'nullable|mimes:jpeg,png,gif,svg,webp,jfif|max:2048',
                'attribute_id' => 'nullable|array',
                'attribute_id.*' => 'exists:attributes,id',
                'attribute_value_id' => 'nullable|array',
                'attribute_value_id.*' => 'exists:attribute_values,id',
                'brand_id' => 'nullable|exists:brands,id',
                'tags' => 'nullable',
                'discount_type' => 'nullable|in:percentage,amount',
                'discount_value' => $rule,
                'discount_start_date' => 'nullable|date',
                'discount_end_date' => 'nullable|date|after_or_equal:discount_start_date',
                'module' => 'nullable',
                'unit' => 'sometimes|required|string|max:30'
            ],
            __('request.messages'),
            [
                'name' => 'Tên sản phẩm',
                'price' => 'Giá sản phẩm',
                'import_price' => 'Giá nhập sản phẩm',
                'quantity' => 'Số lượng sản phẩm',
                'category_id' => 'Danh mục sản phẩm',
                'promtions_id' => 'Chương trình khuyến mãi',
                'description_short' => 'Mô tả ngắn của sản phẩm',
                'description' => 'Mô tả sản phẩm',
                'title_seo' => 'Tiêu đề SEO sản phẩm',
                'description_seo' => 'Mô tả SEO sản phẩm',
                'keyword_seo' => 'Từ khóa SEO sản phẩm',
                'image' => 'Ảnh sản phẩm',
                'discount_value' => 'Giá trị giảm',
            ]
        );

        $createdMedia = collect();
        $newMainImagePath = null;

        try {
            DB::beginTransaction();

            $attributeValueIds = $validated['attribute_value_id'] ?? [];
            $productData = collect($validated)->except(['attribute_id', 'attribute_value_id'])->all();
            $validated['name'] = $productData['name'] ?? '';

            $prompt = "Viết nội dung chuẩn SEO cho sản phẩm '" . $validated['name'] . "' có độ dài từ 1500-3000 từ với các heading:
            - Thông số kỹ thuật
            - Ưu nhược điểm sản phẩm
            - Ứng dụng trong công việc
            - Đánh giá sản phẩm
            - Nơi mua hàng uy tín
        ";

            $request->merge([
                'prompt' => $prompt
            ]);

            if (!empty($productData['discount_end_date']) && empty($productData['discount_start_date'])) {
                $productData['discount_start_date'] = now();
            }

            if ($request->hasFile('image')) {
                $newMainImagePath = saveImages($request, 'image', 'products_main_images', 500, 500);

                if (!$newMainImagePath || !Storage::disk('public')->exists($newMainImagePath)) {
                    throw new Exception('Product main image could not be stored.');
                }

                $productData['image'] = $newMainImagePath;
            }
            $product = SgoProduct::create($productData);

            if ($request->has('has_promotion_programs')) {
                $this->syncRegularPromotions($product, $regularPromotionIds);
                Cache::forget('active_promotion_programs');
            }

            GenerateProductDescription::dispatch($product, $request->prompt);

            $createdMedia = $this->productMediaService->storeMedia(
                $product,
                $request->mediaFiles(),
                $request->mediaTokens()
            );

            if ($request->has('media_order')) {
                $this->productMediaService->syncMediaOrder(
                    $product,
                    $request->mediaOrder(),
                    $createdMedia
                );
            }

            if (!empty($attributeValueIds)) {
                $data = [];

                foreach ($attributeValueIds as $attributeId => $attributeValueId) {
                    if ($attributeValueId) {
                        $data[] = [
                            'sgo_product_id' => $product->id,
                            'attribute_id' => $attributeId,
                            'attribute_value_id' => $attributeValueId,
                        ];
                    }
                }

                if (!empty($data)) {
                    ProductAttributeValue::insert($data);
                }
            }

            /*if ($request->attribute_id) {
                $data = [];
                foreach ($request->attribute_id as $key => $attributeId) {
                    $data[] = [
                        'sgo_product_id' => $product->id,
                        'attribute_id' => $attributeId,
                        'attribute_value_id' => $request->attribute_value_id[$key]
                    ];
                }

                ProductAttributeValue::insert($data);
            } else {
                // Nếu không có thuộc tính nào được chọn, thêm các thuộc tính mặc định
                $defaultAttributes = [
                    ['attribute_id' => 26, 'attribute_value_id' => 44], // Nguồn điện 220V
                    ['attribute_id' => 23, 'attribute_value_id' => 45], // Bảo hành 6 tháng
                    ['attribute_id' => 21, 'attribute_value_id' => 28], // Xuất xứ Trung Quốc
                ];

                foreach ($defaultAttributes as $default) {
                    ProductAttributeValue::create([
                        'sgo_product_id' => $product->id,
                        'attribute_id' => $default['attribute_id'],
                        'attribute_value_id' => $default['attribute_value_id']
                    ]);
                }
            }*/

            toastr()->success('Thêm sản phẩm mới thành công');

            DB::commit();

            return redirect()->route('admin.product.index');
        } catch (Throwable $e) {
            DB::rollBack();

            $this->productMediaService->cleanupCreatedMedia($createdMedia);
            if ($newMainImagePath) {
                $this->productMediaService->cleanupPaths([$newMainImagePath]);
            }

            toastr()->error('Đã có lỗi xảy ra. Vui lòng thử lại sau!');

            Log::error('Failed to create new product: ' . $e->getMessage());

            return back()->withInput();
        }
    }
    public function update(UpdateProductRequest $request, $id)
    {
        // dd($request->attribute_id);

        $product = SgoProduct::findOrFail($id);
        $regularPromotionIds = $this->regularPromotionIds($request);
        // lt:price
        $rule = $request->discount_type == 'amount' ? 'nullable|numeric|min:0' : 'nullable|numeric|min:0|max:100';

        $validated  = $request->validate(
            [
                'name' => 'required|unique:sgo_products,name,' . $id,
                'price' => 'nullable|numeric',
                'import_price' => 'nullable|numeric|min:0',
                'quantity' => 'nullable|integer|min:0',
                'category_id' => 'required',
                'promotions_id' => 'nullable',
                'description_short' => 'nullable',
                'description' => 'nullable',
                'title_seo' => 'nullable',
                'description_seo' => 'nullable',
                'keyword_seo' => 'nullable',
                'image' => 'nullable|mimes:jpeg,png,gif,svg,webp,jfif|max:2048',
                'attribute_id' => 'nullable|array',
                'attribute_id.*' => 'exists:attributes,id',
                'attribute_value_id' => 'nullable|array',
                'attribute_value_id.*' => 'exists:attribute_values,id',
                'brand_id' => 'nullable|exists:brands,id',
                'tags' => 'nullable',
                'discount_type' => 'nullable|in:percentage,amount',
                'discount_value' => $rule,
                'discount_start_date' => 'nullable|date',
                'discount_end_date' => 'nullable|date|after_or_equal:discount_start_date',
                'module' => 'nullable',
                'unit' => 'sometimes|required|string|max:30'
            ],
            __('request.messages'),
            [
                'name' => 'Tên sản phẩm',
                'import_price' => 'Giá nhập sản phẩm',
                'quantity' => 'Số lượng sản phẩm',
                'category_id' => 'Danh mục sản phẩm',
                'promtions_id' => 'Chương trình khuyến mãi',
                'description_short' => 'Mô tả ngắn của sản phẩm',
                'description' => 'Mô tả sản phẩm',
                'title_seo' => 'Tiêu đề SEO sản phẩm',
                'description_seo' => 'Mô tả SEO sản phẩm',
                'keyword_seo' => 'Từ khóa SEO sản phẩm',
                'image' => 'Ảnh sản phẩm',
                'discount_value' => 'Giá trị giảm'
            ]
        );

        $createdMedia = collect();
        $removedMedia = collect();
        $newMainImagePath = null;
        $oldMainImagePath = null;

        DB::beginTransaction();
        try {
            $attributeValueIds = $validated['attribute_value_id'] ?? [];
            $productData = collect($validated)->except(['attribute_id', 'attribute_value_id'])->all();

            // Xử lý ngày tháng đúng định dạng
            if (!empty($productData['discount_start_date'])) {
                $productData['discount_start_date'] = Carbon::parse($productData['discount_start_date'])->format('Y-m-d H:i:s');
            }

            if (!empty($productData['discount_end_date'])) {
                $productData['discount_end_date'] = Carbon::parse($productData['discount_end_date'])->format('Y-m-d H:i:s');
            }

            if (!empty($productData['discount_end_date']) && empty($productData['discount_start_date'])) {
                $productData['discount_start_date'] = now()->format('Y-m-d H:i:s');
            }

            // dd($validated);

            if ($request->hasFile('image')) {
                $oldMainImagePath = $product->image;
                $newMainImagePath = saveImages($request, 'image', 'products_main_images', 500, 500);

                if (!$newMainImagePath || !Storage::disk('public')->exists($newMainImagePath)) {
                    throw new Exception('Product main image could not be stored.');
                }

                $productData['image'] = $newMainImagePath;
            }

            $removedMedia = $this->productMediaService->removeUnretainedMedia(
                $product,
                $request->input('retained_media_ids', []),
                $request->boolean('media_management_present')
            );

            $createdMedia = $this->productMediaService->storeMedia(
                $product,
                $request->mediaFiles(),
                $request->mediaTokens()
            );

            if ($request->has('media_order') || $request->boolean('media_management_present')) {
                $this->productMediaService->syncMediaOrder(
                    $product,
                    $request->mediaOrder(),
                    $createdMedia
                );
            }

            $product->update($productData);

            if ($request->has('has_promotion_programs')) {
                $this->syncRegularPromotions($product, $regularPromotionIds);
                Cache::forget('active_promotion_programs');
            }

            // if ($request->has('brand_id')) {
            //     $product->brands()->sync($request->brand_id);
            // }

            if ($request->attribute_id) {

                ProductAttributeValue::where('sgo_product_id', $product->id)->delete();

                $data = [];
                foreach ($attributeValueIds as $key => $attributeValueId) {
                    if ($attributeValueId) {
                        $data[] = [
                            'sgo_product_id' => $product->id,
                            'attribute_id' => $key,
                            'attribute_value_id' => $attributeValueId,
                        ];
                    }
                }

                if (!empty($data)) {
                    ProductAttributeValue::insert($data);
                }
            }

            toastr()->success('Cập nhập phẩm mới thành công');

            DB::commit();

            if ($oldMainImagePath && $oldMainImagePath !== $newMainImagePath) {
                $this->productMediaService->cleanupPaths([$oldMainImagePath], true);
            }
            $this->productMediaService->cleanupMediaFiles($removedMedia);

            return redirect()->route('admin.product.index');
        } catch (Throwable $e) {
            DB::rollBack();

            $this->productMediaService->cleanupCreatedMedia($createdMedia);
            if ($newMainImagePath) {
                $this->productMediaService->cleanupPaths([$newMainImagePath]);
            }

            Log::error('Failed to update product: ' . $e->getMessage());
            return back()->withInput()->withErrors(['product' => 'Không lưu được sản phẩm. Vui lòng thử lại hoặc liên hệ quản trị viên.']);
        }
    }

    public function delete($id)
    {
        $product = SgoProduct::findOrFail($id);
        $mainImagePath = $product->image;
        $media = $product->images()->get();
        DB::beginTransaction();

        try {
            $product->delete();
            DB::commit();

            $this->productMediaService->cleanupPaths([$mainImagePath], true);
            $this->productMediaService->cleanupMediaFiles($media);

            return response()->json([
                'status' => true,
                'message' => 'Xóa sản phẩm thành công'
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('Failed to delete this Product: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e instanceof \Illuminate\Validation\ValidationException ? collect($e->errors())->flatten()->first() : 'Xóa sản phẩm thất bại',
            ]);
        }
    }


    public function changeSelect(Request $request)
    {
        if ($request->selectedId) {
            $attrbuteValues = AttributeValue::query()->where('attribute_id', $request->selectedId)->pluck('value', 'id')->all();

            return response()->json($attrbuteValues);
        }
    }

    public function handleChangePrice(Request $request, string $id)
    {
        $price = str_replace('.', '', $request->input('price'));

        $request->validate([
            'price' => ['required', 'numeric', 'min:0']
        ]);

        $product = SgoProduct::findOrFail($id);

        if ($price < $product->import_price) {
            return response()->json([
                'status' => false,
                'message' => 'Giá bán phải lớn hơn giá nhập!',
                'price' => formatAmount($product->price) . ' VND'
            ]);
        }

        $product->price = $price;
        $product->save();

        return response()->json(['status' => true, 'message' => 'Giá đã được cập nhật', 'price' => formatAmount($product->price) . ' VND']);
    }

    public function importData(Request $request)
    {
        Excel::import(new ProductsImport, $request->file('file'));
    }

    /**
     * Cập nhật thứ tự sắp xếp ảnh trong album (AJAX Drag & Drop).
     */
    public function sortImages(Request $request, $id)
    {
        $product = SgoProduct::findOrFail($id);
        $imageIds = $request->input('image_ids', []);

        if (!is_array($imageIds) || empty($imageIds)) {
            return response()->json(['success' => false, 'message' => 'Dữ liệu thứ tự ảnh không hợp lệ.'], 400);
        }

        $sort = 1;
        foreach ($imageIds as $imgId) {
            SgoProductImages::where('product_id', $product->id)
                ->where('id', $imgId)
                ->update(['sort_order' => $sort++]);
        }

        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật thứ tự ảnh album thành công.',
        ]);
    }

    /**
     * Xóa ảnh album qua AJAX và tự động đánh lại thứ tự các ảnh còn lại.
     */
    public function deleteImageAjax($id)
    {
        $image = SgoProductImages::findOrFail($id);
        $productId = $image->product_id;

        if (!empty($image->image)) {
            deleteImage($image->image);
        }
        $image->delete();

        // Đánh lại số thứ tự liên tục cho các ảnh còn lại
        $remaining = SgoProductImages::where('product_id', $productId)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $sort = 1;
        foreach ($remaining as $img) {
            $img->update(['sort_order' => $sort++]);
        }

        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa ảnh khỏi album.',
            'remaining_count' => $remaining->count(),
        ]);
    }
}
