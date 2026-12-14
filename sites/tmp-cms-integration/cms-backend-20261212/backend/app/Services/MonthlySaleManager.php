<?php

namespace App\Services;

use App\Models\PromotionProgram;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonthlySaleManager
{
    /** Serialize monthly writes from both the admin form and the scheduler. */
    private static function locked(Closure $callback)
    {
        return Cache::lock('monthly-sale:manage', 30)->block(10, function () use ($callback) {
            return DB::transaction($callback);
        });
    }

    public static function saveForPeriod(int $month, int $year, ?int $exceptId, Closure $save): PromotionProgram
    {
        return self::locked(function () use ($month, $year, $exceptId, $save) {
            $current = $exceptId !== null ? PromotionProgram::findOrFail($exceptId) : null;
            // Legacy duplicates remain editable without introducing another duplicate.
            if ($current && $current->is_monthly_sale && $current->month === $month && $current->year === $year) {
                return $save();
            }

            $exists = PromotionProgram::where('is_monthly_sale', true)
                ->where('month', $month)
                ->where('year', $year)
                ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'month' => "Đã có chương trình Sale tháng {$month}/{$year}. Vui lòng chỉnh sửa chương trình hiện có.",
                ]);
            }

            return $save();
        });
    }

    public static function ensureCurrentProgram(): PromotionProgram
    {
        $now = MonthlySaleService::now();

        return self::locked(function () use ($now) {
            // Include disabled programs: scheduled runs must never reactivate them.
            $existing = PromotionProgram::where('is_monthly_sale', true)
                ->where('month', $now->month)
                ->where('year', $now->year)
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->first();

            if ($existing) {
                return $existing;
            }

            $baseSlug = "sale-thang-{$now->month}-{$now->year}";
            $slug = $baseSlug;
            $suffix = 1;
            while (PromotionProgram::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $suffix++;
            }

            return PromotionProgram::create([
                'name' => MonthlySaleService::getDynamicTitle($now->month),
                'slug' => $slug,
                'is_monthly_sale' => true,
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfMonth()->toDateTimeString(),
                'end_date' => $now->copy()->endOfMonth()->toDateTimeString(),
                'is_active' => true,
                'show_on_home' => false,
                'show_on_homepage' => false,
                'sort_order' => 0,
                // Products and discounts are configured explicitly by the admin.
                'discount_percent' => null,
            ]);
        });
    }
}
