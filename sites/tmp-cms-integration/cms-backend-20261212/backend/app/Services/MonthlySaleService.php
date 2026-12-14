<?php

namespace App\Services;

use App\Models\PromotionProgram;
use App\Models\SgoProduct;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MonthlySaleService
{
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public const HOME_PRODUCT_LIMIT = 8;
    public const LOAD_MORE_PRODUCT_LIMIT = 12;

    /**
     * Lấy thời gian hiện tại theo múi giờ quy định (hỗ trợ Carbon::setTestNow trong test).
     */
    public static function now(): Carbon
    {
        return Carbon::now(self::TIMEZONE);
    }

    /**
     * Lấy tháng hiện tại (1 - 12).
     */
    public static function getCurrentMonth(): int
    {
        return (int) self::now()->month;
    }

    /**
     * Lấy năm hiện tại (ví dụ: 2026).
     */
    public static function getCurrentYear(): int
    {
        return (int) self::now()->year;
    }

    /**
     * Sinh tiêu đề động: "Siêu ưu đãi Sale tháng {N}".
     */
    public static function getDynamicTitle(?int $month = null): string
    {
        $m = $month ?? self::getCurrentMonth();
        return "Siêu ưu đãi Sale tháng {$m}";
    }

    /**
     * Tìm chương trình Sale tháng đang có hiệu lực.
     */
    public static function getActiveProgram(?int $month = null, ?int $year = null): ?PromotionProgram
    {
        $now = self::now();
        $targetMonth = $month ?? (int) $now->month;
        $targetYear = $year ?? (int) $now->year;

        return PromotionProgram::query()
            ->withoutBrandPromotions()
            ->where('is_active', true)
            ->where('is_monthly_sale', true)
            ->where('month', $targetMonth)
            ->where('year', $targetYear)
            ->where(function ($q) use ($now) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $now);
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->first();
    }

    /**
     * Lấy dữ liệu Sale hoàn chỉnh cho trang chủ theo thời gian hiện tại.
     */
    public static function getSaleDataForHome(?int $month = null, ?int $year = null): array
    {
        $now = self::now();
        $targetMonth = $month ?? (int) $now->month;
        $targetYear = $year ?? (int) $now->year;

        // Đọc mới để chương trình và giá hiển thị không vượt qua thời gian hiệu lực.
        $program = self::getActiveProgram($targetMonth, $targetYear);
        $title = self::getDynamicTitle($targetMonth);
        $totalValidProductsCount = 0;

        if ($program) {
            $totalValidProductsCount = $program->products()
                ->where('sgo_products.price', '>', 0)
                ->count();

            $products = self::orderHomeProducts($program->products(), $program)
                ->where('sgo_products.price', '>', 0)
                ->with(['category', 'brand', 'promotion'])
                ->limit(self::HOME_PRODUCT_LIMIT)
                ->get();

            // Gán thông tin discount tính toán được vào từng product nếu cần
            foreach ($products as $product) {
                self::attachEffectiveDiscount($product, $program);
            }

            $program->total_valid_products_count = $totalValidProductsCount;
            $program->has_more_products = $totalValidProductsCount > $products->count();
            $program->next_offset = $products->count();
        } else {
            // Yêu cầu 3.2: Không có chương trình tháng này thì trả về rỗng, không lấy tháng khác
            $products = collect();
        }

        return [
            'title' => $title,
            'program' => $program,
            'products' => $products,
            'banner' => $program?->banner,
            'banner_url' => $program?->banner_url,
            'currentMonth' => $targetMonth,
            'currentYear' => $targetYear,
            'total_valid_products_count' => $totalValidProductsCount,
            'has_more_products' => $totalValidProductsCount > $products->count(),
            'next_offset' => $products->count(),
        ];
    }

    /** Sort the monthly section by its displayed sale price before pagination. */
    public static function orderHomeProducts(BelongsToMany $query, PromotionProgram $program): BelongsToMany
    {
        if ($program->is_monthly_sale) {
            $now = Carbon::now();

            // Match attachEffectiveDiscount: custom price, active voucher,
            // product's program discount, program discount, then regular price.
            $query->orderByRaw(<<<'SQL'
                CASE
                    WHEN sgo_products.discount_value > 0
                        AND (sgo_products.discount_start_date IS NULL OR sgo_products.discount_start_date <= ?)
                        AND (sgo_products.discount_end_date IS NULL OR sgo_products.discount_end_date >= ?)
                    THEN CASE WHEN sgo_products.discount_type = 'amount'
                        THEN sgo_products.discount_value
                        ELSE sgo_products.price - sgo_products.price * sgo_products.discount_value / 100.0
                    END
                    ELSE COALESCE(
                        (SELECT sgo_products.price - sgo_products.price * COALESCE(sgo_promotions.discount, 0) / 100.0
                         FROM sgo_promotions
                         WHERE sgo_promotions.id = sgo_products.promotions_id
                            AND (sgo_promotions.start_date IS NULL OR sgo_promotions.start_date <= ?)
                            AND sgo_promotions.end_date >= ?
                         LIMIT 1),
                        CASE
                            WHEN promotion_program_products.discount_percent > 0
                                THEN ROUND(sgo_products.price * (1 - promotion_program_products.discount_percent / 100.0))
                            WHEN ? > 0
                                THEN ROUND(sgo_products.price * (1 - ? / 100.0))
                            ELSE sgo_products.price
                        END
                    )
                END ASC
                SQL, [$now, $now, $now, $now, (float) $program->discount_percent, (float) $program->discount_percent]);
        }

        // Keep equal-price products stable across the initial list and later batches.
        return $query->orderBy('promotion_program_products.sort_order', 'asc')
            ->orderBy('promotion_program_products.id', 'desc');
    }

    /**
     * Tính toán và gán thuộc tính discount hiệu lực cho sản phẩm trong ngữ cảnh chương trình.
     */
    public static function attachEffectiveDiscount(SgoProduct $product, ?PromotionProgram $program = null): void
    {
        // 1. Kiểm tra custom discount trên sản phẩm
        $hasCustom = $product->price > 0
            && function_exists('hasCustomDiscount')
            && hasCustomDiscount($product->discount_start_date, $product->discount_end_date, $product->discount_value);

        if ($hasCustom) {
            $pct = function_exists('calculateDiscountPercentage')
                ? calculateDiscountPercentage($product->price, $product->discount_value, $product->discount_type)
                : 0;
            $nowPrice = function_exists('calculateAmount')
                ? calculateAmount($product->price, $product->discount_value, $product->discount_type !== 'amount')
                : $product->price;

            $product->effective_discount_pct = $pct > 0 ? (float) $pct : null;
            $product->effective_price = (float) $nowPrice;
            return;
        }

        // 2. Kiểm tra voucher promotion
        $hasPromo = $product->price > 0
            && function_exists('hasDiscount')
            && hasDiscount($product->promotion);

        if ($hasPromo) {
            $pct = (float) ($product->promotion->discount ?? 0);
            $nowPrice = function_exists('calculateAmount')
                ? calculateAmount($product->price, $pct)
                : $product->price;

            $product->effective_discount_pct = $pct > 0 ? $pct : null;
            $product->effective_price = (float) $nowPrice;
            return;
        }

        // 3. Kiểm tra discount từ pivot trong chương trình
        $pivotPct = isset($product->pivot->discount_percent) && $product->pivot->discount_percent > 0
            ? (float) $product->pivot->discount_percent
            : null;

        // 4. Kiểm tra discount từ chính chương trình Sale tháng
        $programPct = $program && $program->discount_percent > 0
            ? (float) $program->discount_percent
            : null;

        $appliedPct = $pivotPct ?? $programPct;

        if ($appliedPct !== null && $appliedPct > 0) {
            $product->effective_discount_pct = $appliedPct;
            $product->effective_price = round($product->price * (1 - ($appliedPct / 100)));
            return;
        }

        // Mặc định: Không có giảm giá
        $product->effective_discount_pct = null;
        $product->effective_price = (float) $product->price;
    }

    /**
     * Lấy giá bán thực tế của sản phẩm (hỗ trợ cho Cart / Checkout).
     */
    public static function getEffectivePriceForCart(SgoProduct $product): float
    {
        // 1. Custom discount
        if (function_exists('hasCustomDiscount') && hasCustomDiscount($product->discount_start_date, $product->discount_end_date, $product->discount_value)) {
            return (float) calculateAmount($product->price, $product->discount_value, $product->discount_type !== 'amount');
        }

        // 2. Voucher promotion
        if (function_exists('hasDiscount') && hasDiscount($product->promotion)) {
            return (float) calculateAmount($product->price, $product->promotion->discount);
        }

        // 3. Kiểm tra xem sản phẩm có nằm trong chương trình Monthly Sale hiện tại có cấu hình % giảm giá không
        $activeProgram = app(CatalogPricingContext::class)->monthlyProgram();
        $membership = $activeProgram ? ($product->relationLoaded('promotionPrograms')
            ? $product->promotionPrograms->firstWhere('id', $activeProgram->id)
            : $product->promotionPrograms()->where('promotion_programs.id', $activeProgram->id)->first()) : null;
        if ($activeProgram && ($activeProgram->discount_percent > 0 || $membership)) {
            $pivot = $membership?->pivot;
            $pct = ($pivot && $pivot->discount_percent > 0)
                ? (float) $pivot->discount_percent
                : ($activeProgram->discount_percent > 0 ? (float) $activeProgram->discount_percent : null);

            if ($pct !== null && $pct > 0) {
                return (float) round($product->price * (1 - ($pct / 100)));
            }
        }

        return (float) $product->price;
    }

    /**
     * Lấy danh sách các chương trình ưu đãi sự kiện hiển thị trên Trang chủ (Khu vực 2: "ƯU ĐÃI THEO CHƯƠNG TRÌNH").
     */
    public static function getHomeCampaignPrograms(int $productLimit = 8): Collection
    {
        $now = self::now();
        $productLimit = max(1, $productLimit);

        $programs = PromotionProgram::query()
            ->withoutBrandPromotions()
            ->where('is_active', true)
            ->where('is_monthly_sale', false)
            ->where(function ($q) {
                $q->where('show_on_home', true)
                    ->orWhere('show_on_homepage', true);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $now);
            })
            ->whereHas('products', function ($q) {
                $q->where('sgo_products.price', '>', 0);
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        foreach ($programs as $prog) {
            // Tải sản phẩm hiển thị trên trang chủ (tối đa $productLimit, mặc định 8)
            $prods = $prog->products()
                ->where('sgo_products.price', '>', 0)
                ->with(['category', 'brand', 'promotion'])
                ->orderBy('promotion_program_products.sort_order', 'asc')
                ->orderBy('promotion_program_products.id', 'desc')
                ->take($productLimit)
                ->get();

            foreach ($prods as $p) {
                self::attachEffectiveDiscount($p, $prog);
            }

            $prog->home_products = $prods;
            $prog->total_valid_products_count = $prog->products()->where('sgo_products.price', '>', 0)->count();
            $prog->has_more_products = $prog->total_valid_products_count > $prods->count();
            $prog->next_offset = $prods->count();
        }

        return $programs->filter(function ($prog) {
            return $prog->home_products->isNotEmpty();
        })->values();
    }

    /**
     * Lấy danh sách tất cả các chương trình ưu đãi đang hiệu lực cho Trang tổng hợp (/uu-dai).
     * Lưu ý: Không lọc theo show_on_home (vì trang tổng hợp hiển thị toàn bộ chương trình đang hoạt động).
     */
    public static function getAllCampaignPrograms(int $perPage = 6, int $productLimit = 8)
    {
        $now = self::now();
        $productLimit = max(1, $productLimit);

        $programs = PromotionProgram::query()
            ->withoutBrandPromotions()
            ->where('is_active', true)
            ->where('is_monthly_sale', false)
            ->where(function ($q) use ($now) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $now);
            })
            ->whereHas('products', function ($q) {
                $q->where('sgo_products.price', '>', 0);
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        foreach ($programs as $prog) {
            $prods = $prog->products()
                ->where('sgo_products.price', '>', 0)
                ->with(['category', 'brand', 'promotion'])
                ->orderBy('promotion_program_products.sort_order', 'asc')
                ->orderBy('promotion_program_products.id', 'desc')
                ->take($productLimit)
                ->get();

            foreach ($prods as $p) {
                self::attachEffectiveDiscount($p, $prog);
            }

            $prog->home_products = $prods;
            $prog->preview_products = $prods;
            $prog->total_valid_products_count = $prog->products()->where('sgo_products.price', '>', 0)->count();
            $prog->has_more_products = $prog->total_valid_products_count > $prods->count();
        }

        return $programs;
    }

    /**
     * Xóa toàn bộ cache Sale tháng và chương trình ưu đãi trang chủ.
     */
    public static function clearCache(?int $month = null, ?int $year = null): void
    {
        Cache::forget('active_monthly_sale');
        Cache::forget('home_campaign_programs');
        Cache::forget('all_campaign_programs_index');
        if ($month && $year) {
            Cache::forget("monthly_sale_home_{$year}_{$month}");
        } else {
            $y = self::getCurrentYear();
            for ($m = 1; $m <= 12; $m++) {
                Cache::forget("monthly_sale_home_{$y}_{$m}");
                Cache::forget("monthly_sale_home_" . ($y - 1) . "_{$m}");
                Cache::forget("monthly_sale_home_" . ($y + 1) . "_{$m}");
            }
        }
    }
}
