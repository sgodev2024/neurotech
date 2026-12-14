<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromotionProgram;
use App\Models\Brand;
use App\Models\SgoProduct;
use App\Models\SgoCategory;
use App\Services\BrandPromotionService;
use App\Services\MonthlySaleManager;
use App\Services\MonthlySaleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PromotionProgramController extends Controller
{
    public function index(Request $request)
    {
        if ($this->isBrandRoute()) {
            $this->ensureBrandSchema();
            return $this->programList($request, false, true);
        }
        // Keep the existing monthly filter URL usable while separating the default list.
        return $this->programList($request, $request->input('type') === 'monthly');
    }

    public function monthlyIndex(Request $request)
    {
        return $this->programList($request, true);
    }

    private function programList(Request $request, bool $isMonthly, bool $isBrand = false)
    {
        $type = $isMonthly ? 'monthly' : 'regular';
        $title = $page = $isMonthly ? 'Sale theo tháng' : 'Ưu đãi theo chương trình';
        if ($isBrand) {
            $type = 'brand';
            $title = $page = 'Ưu đãi thương hiệu';
        }
        $indexRoute = $this->indexRoute($isMonthly, $isBrand);
        $routePrefix = $this->routePrefix($isBrand);

        $search = trim((string) $request->input('s', ''));
        $year = $isMonthly ? $request->input('year') : null;
        $month = $isMonthly ? $request->input('month') : null;
        $status = $request->input('status');
        $menu = $isBrand ? $request->input('menu') : null;
        $programs = PromotionProgram::query()
            ->when($isBrand, fn ($query) => $query->brandPromotions(), fn ($query) => $query->withoutBrandPromotions())
            ->where('is_monthly_sale', $isMonthly)
            ->withCount('products')
            ->when($isBrand, fn ($query) => $query->withCount([
                'products as eligible_products_count' => fn ($products) => $products
                    ->where('sgo_products.price', '>', 0),
            ]))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['0', '1'], true), function ($q) use ($status) {
                $q->where('is_active', (bool) $status);
            })
            ->when($isBrand && in_array($menu, ['0', '1'], true), fn ($query) => $query->where('show_in_menu', (bool) $menu))
            ->when(!empty($year), function ($q) use ($year) {
                $q->where('year', (int) $year);
            })
            ->when(!empty($month), function ($q) use ($month) {
                $q->where('month', (int) $month);
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('backend.promotion_program.index', compact(
            'title',
            'page',
            'programs',
            'search',
            'type',
            'year',
            'month',
            'status',
            'indexRoute',
            'routePrefix',
            'menu'
        ));
    }

    private function indexRoute(bool $isMonthly, bool $isBrand = false): string
    {
        if ($isBrand) {
            return 'admin.brand-promotions.index';
        }
        return $isMonthly ? 'admin.monthly-sales.index' : 'admin.promotion-programs.index';
    }

    private function isBrandRoute(): bool
    {
        return request()->routeIs('admin.brand-promotions.*');
    }

    private function ensureBrandSchema(): void
    {
        abort_unless(BrandPromotionService::schemaReady(), 503, 'Vui lòng chạy migration ưu đãi thương hiệu trước khi sử dụng chức năng này.');
    }

    private function routePrefix(bool $isBrand): string
    {
        return $isBrand ? 'admin.brand-promotions.' : 'admin.promotion-programs.';
    }

    private function findProgram($id): PromotionProgram
    {
        if ($this->isBrandRoute()) {
            $this->ensureBrandSchema();
            $program = PromotionProgram::brandPromotions()->find($id);
        } else {
            $program = PromotionProgram::withoutBrandPromotions()->find($id);
        }

        // The application's ModelNotFound handler redirects to the home page;
        // crossed or missing offer IDs must keep their normal HTTP 404 status.
        abort_unless($program, 404);
        return $program;
    }

    private function brandFieldRules(bool $isBrand): array
    {
        if (!$isBrand) {
            return ['is_brand_promotion' => 'missing', 'brand_id' => 'missing', 'show_in_menu' => 'missing'];
        }

        return [
            'is_brand_promotion' => 'nullable|in:1',
            'is_monthly_sale' => 'nullable|in:0',
            // Kept optional for old clients; the label itself is independent of product brands.
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'show_in_menu' => 'nullable|in:0,1',
            'show_on_home' => 'prohibited',
            'show_on_homepage' => 'prohibited',
            'month' => 'prohibited',
            'year' => 'prohibited',
            'discount_percent' => 'prohibited',
            'batch_discount_percent' => 'prohibited',
        ];
    }

    public function create(Request $request)
    {
        $isBrand = $this->isBrandRoute();
        if ($isBrand) {
            $this->ensureBrandSchema();
        }
        $isMonthly = !$isBrand && $request->input('type') === 'monthly';
        $type = $isMonthly ? 'monthly' : 'regular';
        $title = $isMonthly ? 'Thêm Sale theo tháng' : 'Thêm ưu đãi theo chương trình';
        $page = $isMonthly ? 'Sale theo tháng' : 'Ưu đãi theo chương trình';
        if ($isBrand) {
            $type = 'brand';
            $title = 'Thêm nhãn hàng ưu đãi';
            $page = 'Ưu đãi thương hiệu';
        }
        $indexRoute = $this->indexRoute($isMonthly, $isBrand);
        $routePrefix = $this->routePrefix($isBrand);
        $program = new PromotionProgram(['is_monthly_sale' => $isMonthly, 'show_in_menu' => $isBrand]);

        // Mặc định cho chương trình tháng mới: tháng & năm hiện tại
        $currentMonth = MonthlySaleService::getCurrentMonth();
        $currentYear = MonthlySaleService::getCurrentYear();

        return view('backend.promotion_program.form', compact('title', 'page', 'program', 'currentMonth', 'currentYear', 'type', 'indexRoute', 'routePrefix'));
    }

    public function store(Request $request)
    {
        $isBrand = $this->isBrandRoute();
        if ($isBrand) {
            $this->ensureBrandSchema();
        }
        $validated = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:promotion_programs,slug',
            'description' => 'nullable|string',
            'is_active' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer',
            'is_monthly_sale' => 'nullable|in:0,1',
            'show_on_home' => 'nullable',
            'show_on_homepage' => 'nullable',
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2020|max:2099',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'banner_url' => 'nullable|string|max:500',
        ], $this->brandFieldRules($isBrand)), [
            'name.required' => 'Vui lòng nhập tên chương trình ưu đãi.',
            'name.max' => 'Tên chương trình không được vượt quá 255 ký tự.',
            'slug.unique' => 'Đường dẫn (slug) đã tồn tại, vui lòng chọn đường dẫn khác.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
            'discount_percent.max' => 'Mức giảm giá không được vượt quá 100%.',
        ]);

        $rawSlug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);
        if (empty($rawSlug)) {
            $rawSlug = 'chuong-trinh-' . time();
        }

        $slug = $rawSlug;
        $counter = 1;
        while (PromotionProgram::where('slug', $slug)->exists()) {
            $slug = $rawSlug . '-' . $counter++;
        }

        $isMonthly = !$isBrand && !empty($validated['is_monthly_sale']);
        $month = $isMonthly ? ($validated['month'] ?? MonthlySaleService::getCurrentMonth()) : null;
        $year = $isMonthly ? ($validated['year'] ?? MonthlySaleService::getCurrentYear()) : null;

        // Tự động thiết lập thời gian bắt đầu và kết thúc tháng nếu chưa điền
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;
        if ($isMonthly && $month && $year) {
            if (empty($startDate)) {
                $startDate = Carbon::create($year, $month, 1, 0, 0, 0, MonthlySaleService::TIMEZONE)->toDateTimeString();
            }
            if (empty($endDate)) {
                $endDate = Carbon::create($year, $month, 1, 0, 0, 0, MonthlySaleService::TIMEZONE)->endOfMonth()->toDateTimeString();
            }
        }

        // Xử lý upload ảnh banner
        $bannerPath = null;
        if ($request->hasFile('banner') && function_exists('saveImage')) {
            $bannerPath = saveImage($request, 'banner', 'promotions');
        }

        $showOnHome = $request->has('show_on_home')
            ? $request->boolean('show_on_home')
            : $request->boolean('show_on_homepage');

        $attributes = [
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_active' => isset($validated['is_active']) ? (bool) $validated['is_active'] : true,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_monthly_sale' => $isMonthly,
            'show_on_home' => $showOnHome,
            'show_on_homepage' => $showOnHome,
            'month' => $month,
            'year' => $year,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'discount_percent' => isset($validated['discount_percent']) && $validated['discount_percent'] !== '' ? (float) $validated['discount_percent'] : null,
            'banner' => $bannerPath,
            'banner_url' => $validated['banner_url'] ?? null,
        ];

        if ($isBrand) {
            $attributes = array_merge($attributes, [
                'is_brand_promotion' => true,
                'brand_id' => $validated['brand_id'] ?? null,
                'show_in_menu' => $request->has('show_in_menu') ? $request->boolean('show_in_menu') : true,
                'show_on_home' => false,
                'show_on_homepage' => false,
                'discount_percent' => null,
            ]);
        }

        if ($isMonthly) {
            MonthlySaleManager::saveForPeriod($month, $year, null, fn () => PromotionProgram::create($attributes));
        } else {
            DB::transaction(fn () => PromotionProgram::create($attributes));
        }

        Cache::forget('active_promotion_programs');
        MonthlySaleService::clearCache($month, $year);

        return redirect()->route($this->indexRoute($isMonthly, $isBrand))
            ->with('success', $isBrand ? 'Đã tạo nhãn hàng ưu đãi. Nhấn Gán SP để chọn sản phẩm hiển thị.' : 'Tạo chương trình ưu đãi thành công!');
    }

    public function edit($id)
    {
        $title = 'Sửa chương trình ưu đãi';
        $program = $this->findProgram($id);
        $isBrand = $this->isBrandRoute();
        $type = $program->is_monthly_sale ? 'monthly' : 'regular';
        $page = $program->is_monthly_sale ? 'Sale theo tháng' : 'Ưu đãi theo chương trình';
        if ($isBrand) {
            $type = 'brand';
            $title = 'Sửa ưu đãi thương hiệu';
            $page = 'Ưu đãi thương hiệu';
        }
        $indexRoute = $this->indexRoute($program->is_monthly_sale, $isBrand);
        $routePrefix = $this->routePrefix($isBrand);

        $currentMonth = MonthlySaleService::getCurrentMonth();
        $currentYear = MonthlySaleService::getCurrentYear();

        return view('backend.promotion_program.form', compact('title', 'page', 'program', 'currentMonth', 'currentYear', 'type', 'indexRoute', 'routePrefix'));
    }

    public function update(Request $request, $id)
    {
        $program = $this->findProgram($id);
        $isBrand = $this->isBrandRoute();

        $validated = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:promotion_programs,slug,' . $id,
            'description' => 'nullable|string',
            'is_active' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer',
            'is_monthly_sale' => ['nullable', Rule::in([$program->is_monthly_sale ? 1 : 0])],
            'show_on_home' => 'nullable',
            'show_on_homepage' => 'nullable',
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2020|max:2099',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'banner_url' => 'nullable|string|max:500',
            'remove_banner' => 'nullable|in:0,1',
        ], $this->brandFieldRules($isBrand)), [
            'name.required' => 'Vui lòng nhập tên chương trình ưu đãi.',
            'name.max' => 'Tên chương trình không được vượt quá 255 ký tự.',
            'slug.unique' => 'Đường dẫn (slug) đã tồn tại, vui lòng chọn đường dẫn khác.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
            'discount_percent.max' => 'Mức giảm giá không được vượt quá 100%.',
        ]);

        $rawSlug = $request->has('slug')
            ? (!empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']))
            : $program->slug;
        if (empty($rawSlug)) {
            $rawSlug = $program->slug;
        }

        $slug = $rawSlug;
        $counter = 1;
        while (PromotionProgram::where('slug', $slug)->where('id', '!=', $id)->exists()) {
            $slug = $rawSlug . '-' . $counter++;
        }

        $isMonthly = $program->is_monthly_sale;
        $month = $isMonthly ? ($validated['month'] ?? $program->month ?? MonthlySaleService::getCurrentMonth()) : null;
        $year = $isMonthly ? ($validated['year'] ?? $program->year ?? MonthlySaleService::getCurrentYear()) : null;

        $startDate = $request->has('start_date') ? ($validated['start_date'] ?? null) : $program->start_date;
        $endDate = $request->has('end_date') ? ($validated['end_date'] ?? null) : $program->end_date;
        if ($isMonthly && $month && $year) {
            if (empty($startDate)) {
                $startDate = Carbon::create($year, $month, 1, 0, 0, 0, MonthlySaleService::TIMEZONE)->toDateTimeString();
            }
            if (empty($endDate)) {
                $endDate = Carbon::create($year, $month, 1, 0, 0, 0, MonthlySaleService::TIMEZONE)->endOfMonth()->toDateTimeString();
            }
        }

        // Xử lý upload ảnh banner
        $bannerPath = $program->banner;
        if (!empty($validated['remove_banner'])) {
            $bannerPath = null;
        } elseif ($request->hasFile('banner') && function_exists('saveImage')) {
            $bannerPath = saveImage($request, 'banner', 'promotions');
        }

        $oldMonth = $program->month;
        $oldYear = $program->year;

        $showOnHome = $request->has('show_on_home')
            ? $request->boolean('show_on_home')
            : ($request->has('show_on_homepage') ? $request->boolean('show_on_homepage') : (bool) $program->show_on_home);

        $attributes = [
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $request->has('description') ? ($validated['description'] ?? null) : $program->description,
            'is_active' => isset($validated['is_active']) ? (bool) $validated['is_active'] : (bool) $program->is_active,
            'sort_order' => (int) ($validated['sort_order'] ?? $program->sort_order),
            'is_monthly_sale' => $isMonthly,
            'show_on_home' => $showOnHome,
            'show_on_homepage' => $showOnHome,
            'month' => $month,
            'year' => $year,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'discount_percent' => $request->has('discount_percent') ? ($validated['discount_percent'] ?? null) : $program->discount_percent,
            'banner' => $bannerPath,
            'banner_url' => $request->has('banner_url') ? ($validated['banner_url'] ?? null) : $program->banner_url,
        ];

        if ($isBrand) {
            $attributes = array_merge($attributes, [
                'is_brand_promotion' => true,
                'brand_id' => $request->has('brand_id') ? ($validated['brand_id'] ?? null) : $program->brand_id,
                'show_in_menu' => $request->has('show_in_menu') ? $request->boolean('show_in_menu') : $program->show_in_menu,
                'show_on_home' => false,
                'show_on_homepage' => false,
                'discount_percent' => null,
            ]);
        }

        $save = function () use ($program, $attributes, $isBrand) {
            if ($isBrand) {
                $program = PromotionProgram::brandPromotions()->lockForUpdate()->findOrFail($program->id);
            }
            $program->update($attributes);
            return $program;
        };
        if ($isMonthly) {
            MonthlySaleManager::saveForPeriod($month, $year, (int) $id, $save);
        } else {
            DB::transaction($save);
        }

        Cache::forget('active_promotion_programs');
        MonthlySaleService::clearCache($month, $year);
        if ($oldMonth && $oldYear) {
            MonthlySaleService::clearCache($oldMonth, $oldYear);
        }

        return redirect()->route($this->indexRoute($isMonthly, $isBrand))
            ->with('success', 'Cập nhật chương trình ưu đãi thành công!');
    }

    public function destroy($id)
    {
        $program = $this->findProgram($id);
        $month = $program->month;
        $year = $program->year;

        // Chỉ xóa liên kết trong pivot và bản ghi chương trình, không xóa sản phẩm gốc
        DB::transaction(function () use ($program) {
            $program->products()->detach();
            $program->delete();
        });

        Cache::forget('active_promotion_programs');
        MonthlySaleService::clearCache($month, $year);

        return redirect()->route($this->indexRoute($program->is_monthly_sale, $this->isBrandRoute()))
            ->with('success', 'Xóa chương trình ưu đãi thành công!');
    }

    public function toggleStatus($id)
    {
        $program = $this->findProgram($id);
        $program->is_active = !$program->is_active;
        $program->save();

        Cache::forget('active_promotion_programs');
        MonthlySaleService::clearCache($program->month, $program->year);

        return redirect()->back()
            ->with('success', 'Đã chuyển trạng thái chương trình sang: ' . ($program->is_active ? 'Hiển thị' : 'Ẩn'));
    }

    public function products(Request $request, $id)
    {
        $program = $this->findProgram($id);
        $isBrand = $this->isBrandRoute();
        $title = 'Quản lý sản phẩm - ' . $program->name;
        $type = $program->is_monthly_sale ? 'monthly' : 'regular';
        $indexRoute = $this->indexRoute($program->is_monthly_sale, $isBrand);
        $routePrefix = $this->routePrefix($isBrand);
        $page = $program->is_monthly_sale ? 'Sale theo tháng' : 'Ưu đãi theo chương trình';
        if ($isBrand) {
            $type = 'brand';
            $page = 'Ưu đãi thương hiệu';
        }

        $searchAssigned = trim((string) $request->input('search_assigned', ''));
        $searchAvailable = trim((string) $request->input('search_available', ''));
        $availableBrandId = $isBrand ? $request->integer('available_brand_id') : 0;
        $availableCategoryId = $isBrand ? $request->integer('available_category_id') : 0;
        $availableBrands = $isBrand ? Brand::orderBy('name')->get(['id', 'name']) : collect();
        $availableCategories = $isBrand ? SgoCategory::orderBy('name')->get(['id', 'name']) : collect();
        $assignedProductIds = $isBrand ? $program->products()->pluck('sgo_products.id')->all() : [];

        // Danh sách sản phẩm hiện đã gán vào chương trình
        $assignedProducts = $program->products()
            ->with($isBrand ? ['category', 'brand', 'promotion'] : ['category', 'brand'])
            ->when($searchAssigned !== '', function ($q) use ($searchAssigned, $isBrand) {
                $q->where(function ($search) use ($searchAssigned, $isBrand) {
                    $search->where('sgo_products.name', 'like', "%{$searchAssigned}%");
                    if ($isBrand && ctype_digit(ltrim($searchAssigned, '#'))) {
                        $search->orWhere('sgo_products.id', (int) ltrim($searchAssigned, '#'));
                    }
                });
            })
            ->orderBy('promotion_program_products.sort_order', 'asc')
            ->orderBy('promotion_program_products.id', 'desc')
            ->paginate(12, ['*'], 'assigned_page')
            ->withQueryString();

        // Danh sách sản phẩm khả dụng chưa gán vào chương trình này
        $availableProducts = SgoProduct::query()
            ->with($isBrand ? ['category', 'brand', 'promotion'] : ['category', 'brand'])
            // Product brands are optional search filters, never the scope of this label.
            ->when($availableBrandId > 0, fn ($query) => $query->where('brand_id', $availableBrandId))
            ->when($availableCategoryId > 0, fn ($query) => $query->where('category_id', $availableCategoryId))
            ->whereDoesntHave('promotionPrograms', function ($q) use ($id) {
                $q->where('promotion_programs.id', $id);
            })
            ->when($searchAvailable !== '', function ($q) use ($searchAvailable, $isBrand) {
                $q->where(function ($search) use ($searchAvailable, $isBrand) {
                    $search->where('name', 'like', "%{$searchAvailable}%");
                    if ($isBrand && ctype_digit(ltrim($searchAvailable, '#'))) {
                        $search->orWhere('sgo_products.id', (int) ltrim($searchAvailable, '#'));
                    }
                });
            })
            ->latest('id')
            ->paginate(12, ['*'], 'available_page')
            ->withQueryString();

        if ($isBrand) {
            foreach ($availableProducts as $product) {
                MonthlySaleService::attachEffectiveDiscount($product);
            }
        }

        return view('backend.promotion_program.products', compact(
            'program',
            'title',
            'page',
            'assignedProducts',
            'availableProducts',
            'searchAssigned',
            'searchAvailable',
            'availableBrandId',
            'availableCategoryId',
            'availableBrands',
            'availableCategories',
            'assignedProductIds',
            'type',
            'indexRoute',
            'routePrefix'
        ));
    }

    public function addProducts(Request $request, $id)
    {
        $program = $this->findProgram($id);
        $isBrand = $this->isBrandRoute();

        // A single CSV field keeps large cross-page selections below PHP's input-variable limit.
        // Existing forms and integrations may continue posting an array.
        $rawProductIds = $request->input('product_ids');
        if ($isBrand && is_string($rawProductIds) && preg_match('/\A[1-9]\d*(?:,[1-9]\d*)*\z/', $rawProductIds)) {
            $request->merge(['product_ids' => explode(',', $rawProductIds)]);
        }

        $request->validate([
            'product_ids' => ['required', 'array', 'min:1', ...($isBrand ? [Rule::exists('sgo_products', 'id')] : [])],
            'product_ids.*' => ['required', 'integer', 'distinct', ...($isBrand ? [] : [Rule::exists('sgo_products', 'id')])],
            'batch_discount_percent' => $isBrand ? 'prohibited' : 'nullable|numeric|min:0|max:100',
            'discount_percent' => $isBrand ? 'prohibited' : 'nullable',
            ...($isBrand ? ['show_in_menu' => 'nullable|in:0,1'] : []),
        ], [
            'product_ids.required' => 'Vui lòng chọn ít nhất một sản phẩm để thêm vào chương trình.',
            'product_ids.min' => 'Vui lòng chọn ít nhất một sản phẩm.',
            'batch_discount_percent.max' => 'Mức giảm giá không được vượt quá 100%.',
        ]);

        $productIds = $request->input('product_ids', []);
        $discount = $request->input('batch_discount_percent');
        $menuAfterSave = $isBrand && $request->has('show_in_menu') ? $request->boolean('show_in_menu') : null;

        $syncData = [];
        foreach ($productIds as $pId) {
            $pivotAttributes = ['sort_order' => 0];
            if ($discount !== null && $discount !== '') {
                $pivotAttributes['discount_percent'] = (float) $discount;
            }
            $syncData[$pId] = $pivotAttributes;
        }

        // syncWithoutDetaching đảm bảo không trùng lặp và không ảnh hưởng sản phẩm đã có
        DB::transaction(function () use ($program, $syncData, $isBrand, $menuAfterSave) {
            if ($isBrand) {
                $locked = PromotionProgram::brandPromotions()->lockForUpdate()->findOrFail($program->id);
                $eligibleCount = SgoProduct::whereIn('id', array_keys($syncData))
                    ->lockForUpdate()->get(['id'])->count();
                if ($eligibleCount !== count($syncData)) {
                    throw ValidationException::withMessages(['product_ids' => 'Có sản phẩm không còn tồn tại. Vui lòng kiểm tra lại danh sách đã chọn.']);
                }
                // Existing assignments retain their pivot attributes when selected again.
                $newIds = array_diff(array_keys($syncData), $locked->products()->pluck('sgo_products.id')->all());
                $locked->products()->syncWithoutDetaching(array_intersect_key($syncData, array_flip($newIds)));
                if ($menuAfterSave !== null) {
                    $locked->update(['show_in_menu' => $menuAfterSave]);
                }
                return;
            }
            $program->products()->syncWithoutDetaching($syncData);
        });

        Cache::forget('active_promotion_programs');
        MonthlySaleService::clearCache($program->month, $program->year);

        return redirect()->route($this->routePrefix($isBrand) . 'products', $id)
            ->with('success', 'Đã thêm ' . count($productIds) . ' sản phẩm vào chương trình!')
            ->with('brand_product_selection_saved', $isBrand ? (int) $id : null);
    }

    public function updateProductDiscount(Request $request, $id, $productId)
    {
        $program = $this->findProgram($id);
        if ($this->isBrandRoute()) {
            $program->products()->findOrFail($productId);
            throw ValidationException::withMessages([
                'discount_percent' => 'Vui lòng cấu hình giảm giá tại trang chi tiết sản phẩm. Ưu đãi thương hiệu sử dụng mức giá đã cấu hình của sản phẩm.',
            ]);
        }

        $request->validate([
            'discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        $discount = $request->input('discount_percent');
        $val = ($discount !== null && $discount !== '') ? (float) $discount : null;

        $program->products()->updateExistingPivot($productId, [
            'discount_percent' => $val,
        ]);

        Cache::forget('active_promotion_programs');
        MonthlySaleService::clearCache($program->month, $program->year);

        return redirect()->back()
            ->with('success', 'Đã cập nhật mức giảm giá cho sản phẩm thành công!');
    }

    public function removeProduct($id, $productId)
    {
        $program = $this->findProgram($id);

        // Chỉ detach khỏi chương trình này, không xóa sản phẩm gốc hay chương trình khác
        $program->products()->detach($productId);

        Cache::forget('active_promotion_programs');
        MonthlySaleService::clearCache($program->month, $program->year);

        return redirect()->back()
            ->with('success', 'Đã gỡ sản phẩm khỏi chương trình thành công!');
    }
}
