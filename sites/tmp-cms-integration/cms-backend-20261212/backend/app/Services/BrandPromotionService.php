<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\PromotionProgram;
use App\Models\SgoProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BrandPromotionService
{
    public const PREVIEW_PRODUCT_LIMIT = 8;
    public const LOAD_MORE_PRODUCT_LIMIT = 12;

    public static function schemaReady(): bool
    {
        // Do not cache schema state across requests or a pending migration.
        return Schema::hasColumns('promotion_programs', [
            'is_brand_promotion', 'brand_id', 'show_in_menu',
        ]);
    }

    public static function activePrograms(): Builder
    {
        $query = PromotionProgram::query();

        if (!self::schemaReady()) {
            return $query->whereRaw('1 = 0');
        }

        $now = MonthlySaleService::now();

        return $query->brandPromotions()
            ->where('promotion_programs.is_active', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('promotion_programs.start_date')
                    ->orWhere('promotion_programs.start_date', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('promotion_programs.end_date')
                    ->orWhere('promotion_programs.end_date', '>=', $now);
            })
            ->whereHas('products', function ($query) {
                $query->where('sgo_products.price', '>', 0);
            });
    }

    /** Each promotion is an admin-created label, independent of product brands. */
    public static function menuPrograms(): Collection
    {
        return self::listedProgramsQuery()->get();
    }

    public static function listedPrograms(int $perPage = 12): LengthAwarePaginator
    {
        return self::listedProgramsQuery()->paginate($perPage);
    }

    /** Retain the existing provider API; the dropdown only queries label metadata. */
    public static function menuBrands(): Collection
    {
        return self::menuPrograms();
    }

    public static function listedBrands(int $perPage = 12): LengthAwarePaginator
    {
        return self::listedPrograms($perPage);
    }

    protected static function listedProgramsQuery(): Builder
    {
        if (!self::schemaReady()) {
            return PromotionProgram::query()->whereRaw('1 = 0');
        }

        return self::activePrograms()
            ->where('promotion_programs.show_in_menu', true)
            ->withCount(['products as total_valid_products_count' => function ($query) {
                $query->where('sgo_products.price', '>', 0);
            }])
            ->orderBy('promotion_programs.sort_order')
            ->orderByDesc('promotion_programs.id');
    }

    public static function eligibleProducts(PromotionProgram $program): BelongsToMany
    {
        return $program->products()
            ->where('sgo_products.price', '>', 0)
            ->orderBy('promotion_program_products.sort_order')
            ->orderByDesc('promotion_program_products.id');
    }

    public static function programsForBrand(Brand $brand, int $perPage = 6): LengthAwarePaginator
    {
        $programs = self::activePrograms()
            ->where('promotion_programs.brand_id', $brand->id)
            ->with('brand')
            ->withCount(['products as total_valid_products_count' => function ($query) {
                $query->where('sgo_products.price', '>', 0);
            }])
            ->orderBy('promotion_programs.sort_order')
            ->orderByDesc('promotion_programs.id')
            ->paginate($perPage);

        self::preparePreviews($programs->getCollection());

        return $programs;
    }

    /** Fetch bounded previews in one query, with shared eager loading. */
    public static function preparePreviews(iterable $programs, int $limit = self::PREVIEW_PRODUCT_LIMIT): void
    {
        $programs = collect($programs);

        if ($programs->isEmpty()) {
            return;
        }

        $union = null;
        foreach ($programs as $index => $program) {
            $preview = self::eligibleProducts($program)
                ->select([
                    'sgo_products.*',
                    'promotion_program_products.promotion_program_id as brand_promotion_id',
                    'promotion_program_products.sort_order as brand_offer_product_sort',
                    'promotion_program_products.id as brand_offer_product_id',
                ])
                ->limit(max(1, $limit))
                ->toBase();

            $part = DB::query()->fromSub($preview, 'brand_preview_' . $index)->select('*');
            $union = $union ? $union->unionAll($part) : $part;
        }

        $products = SgoProduct::query()
            ->fromSub($union, 'sgo_products')
            ->select('sgo_products.*')
            ->with(['category', 'brand', 'promotion'])
            ->orderBy('brand_promotion_id')
            ->orderBy('brand_offer_product_sort')
            ->orderByDesc('brand_offer_product_id')
            ->get()
            ->groupBy('brand_promotion_id');

        foreach ($programs as $program) {
            $preview = $products->get($program->id, collect());
            $program->home_products = $preview;
            $program->preview_products = $preview;
            $program->has_more_products = $program->total_valid_products_count > $preview->count();
            $program->next_offset = $preview->count();
        }
    }
}
