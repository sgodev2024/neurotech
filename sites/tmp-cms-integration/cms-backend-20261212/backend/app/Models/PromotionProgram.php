<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PromotionProgram extends Model
{
    use HasFactory;

    protected $table = 'promotion_programs';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
        'sort_order',
        'is_monthly_sale',
        'is_brand_promotion',
        'brand_id',
        'show_in_menu',
        'show_on_home',
        'show_on_homepage',
        'month',
        'year',
        'start_date',
        'end_date',
        'banner',
        'banner_url',
        'discount_percent',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'is_monthly_sale' => 'boolean',
        'is_brand_promotion' => 'boolean',
        'brand_id' => 'integer',
        'show_in_menu' => 'boolean',
        'show_on_home' => 'boolean',
        'show_on_homepage' => 'boolean',
        'month' => 'integer',
        'year' => 'integer',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'discount_percent' => 'decimal:2',
    ];

    public static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            // Đồng bộ theo trường vừa được thay đổi, kể cả khi model đã được tải từ database.
            $homeChanged = $model->isDirty('show_on_home');
            $homepageChanged = $model->isDirty('show_on_homepage');

            if ($homepageChanged && !$homeChanged) {
                $model->attributes['show_on_home'] = $model->attributes['show_on_homepage'];
            } elseif ($homeChanged || array_key_exists('show_on_home', $model->attributes)) {
                $model->attributes['show_on_homepage'] = $model->attributes['show_on_home'];
            } elseif (array_key_exists('show_on_homepage', $model->attributes)) {
                $model->attributes['show_on_home'] = $model->attributes['show_on_homepage'];
            }

            if (empty($model->slug)) {
                $baseSlug = Str::slug($model->name);
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->where('id', '!=', $model->id ?? 0)->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }
                $model->slug = $slug;
            }
        });

        static::saved(function ($model) {
            Cache::forget('active_promotion_programs');
            Cache::forget('active_monthly_sale');
            Cache::forget('home_campaign_programs');
            Cache::forget('all_campaign_programs_index');
            if ($model->month && $model->year) {
                Cache::forget("monthly_sale_home_{$model->year}_{$model->month}");
            }
        });

        static::deleted(function ($model) {
            Cache::forget('active_promotion_programs');
            Cache::forget('active_monthly_sale');
            Cache::forget('home_campaign_programs');
            Cache::forget('all_campaign_programs_index');
            if ($model->month && $model->year) {
                Cache::forget("monthly_sale_home_{$model->year}_{$model->month}");
            }
        });
    }

    public function products()
    {
        return $this->belongsToMany(SgoProduct::class, 'promotion_program_products', 'promotion_program_id', 'product_id')
            ->withPivot(['sort_order', 'discount_percent'])
            ->withTimestamps();
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    /** Keep the existing sale and event surfaces separate during rollout. */
    public function scopeWithoutBrandPromotions(Builder $query): Builder
    {
        if (Schema::hasColumn($this->getTable(), 'is_brand_promotion')) {
            $query->where($this->qualifyColumn('is_brand_promotion'), false);
        }

        return $query;
    }

    public function scopeBrandPromotions(Builder $query): Builder
    {
        if (!Schema::hasColumn($this->getTable(), 'is_brand_promotion')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($this->qualifyColumn('is_brand_promotion'), true)
            ->where($this->qualifyColumn('is_monthly_sale'), false);
    }
}
