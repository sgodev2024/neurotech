<?php

namespace App\Models;

use App\Models\SgoCategory;
use App\Models\SgoFuel;
use App\Models\SgoOrigin;
use App\Models\SgoPromotion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SgoProduct extends Model
{
    use HasFactory;
    protected $table = 'sgo_products';

    protected $fillable = [
        'code',
        'sell_mode',
        'stock_status',
        'unit',
        'published',
        'is_featured',
        'shipping_fee',
        'name',
        'slug',
        'price',
        'quantity',
        'category_id',
        'description_short',
        'description',
        'promotions_id',
        'origin_id',
        'fuel_id',
        'title_seo',
        'description_seo',
        'keyword_seo',
        'image',
        'import_price',
        'tags',
        'discount_type',
        'discount_value',
        'discount_end_date',
        'discount_start_date',
        'brand_id',
        'module'
    ];


    public $timestamps = true;
    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->slug)) $model->slug = Str::slug($model->name); //echo "<pre>";print_r($model);die();
        });

        static::updating(function ($model) {
            if (empty($model->slug)) $model->slug = Str::slug($model->name);
        });

        // Keep ordinary stock states in sync with inventory, preserving explicit special states.
        static::saving(function ($product) {
            // An empty optional discount means no discount, including on updates.
            if ($product->discount_value === null || $product->discount_value === '') {
                $product->discount_value = 0;
            }
            if ($product->isDirty('quantity') && !in_array($product->stock_status, ['PREORDER', 'DISCONTINUED'], true)) {
                $product->stock_status = (int) $product->quantity > 0 ? 'IN_STOCK' : 'OUT_OF_STOCK';
            }
        });

        static::deleting(function ($product) {
            if (\Illuminate\Support\Facades\DB::table('order_product')->where('product_id', $product->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['ids' => 'Sản phẩm đã có trong đơn hàng. Hãy ẩn sản phẩm thay vì xóa để giữ lịch sử mua bán.']);
            }
            \Illuminate\Support\Facades\DB::table('product_attribute_values')->where('sgo_product_id', $product->id)->delete();
        });
        static::deleted(function () {
            Cache::put('catalog_version', (string) Str::uuid());
            Cache::forget('home_data');
            Cache::forget('categories');
        });

        static::saved(function () {
            Cache::put('catalog_version', (string) Str::uuid());
            Cache::forget('home_data');
            Cache::forget('categories');
        });
    }
    public function category()
    {
        return $this->belongsTo(SgoCategory::class, 'category_id');
    }

    public function promotion()
    {
        return $this->belongsTo(SgoPromotion::class, 'promotions_id');
    }

    // public function origin()
    // {
    //     return $this->belongsTo(SgoOrigin::class, 'origin_id');
    // }

    // public function fuel()
    // {
    //     return $this->belongsTo(SgoFuel::class, 'fuel_id');
    // }

    public function images()
    {
        return $this->hasMany(SgoProductImages::class, 'product_id', 'id')
            ->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END, sort_order ASC, id ASC');
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'product_attribute_values', 'sgo_product_id', 'attribute_id')
            ->withPivot('attribute_value_id');
    }

    public function attributeValues()
    {
        return $this->belongsToMany(AttributeValue::class, 'product_attribute_values', 'sgo_product_id', 'attribute_value_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function promotionPrograms()
    {
        return $this->belongsToMany(PromotionProgram::class, 'promotion_program_products', 'product_id', 'promotion_program_id')
            ->withPivot(['sort_order', 'discount_percent'])
            ->withTimestamps();
    }

    protected $casts = [
        'published' => 'boolean',
        'discount_end_date' => 'datetime',
        'discount_start_date' => 'datetime',
    ];
}
