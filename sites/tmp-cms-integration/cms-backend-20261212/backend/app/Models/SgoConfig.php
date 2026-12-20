<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SgoConfig extends Model
{
    use HasFactory;
    protected $table = 'sgo_config';
    protected $fillable = [
        'company_name',
        'legal_representative',
        'address',
        'warehouse',
        'phone',
        'email',
        'tax_code',
        'link_fb',
        'link_ig',
        'link_youtube',
        'zalo_number',
        'path',
        'title_seo',
        'description_seo',
        'keywords_seo',
        'content',
        'introduct_title',
        'introduction',
        'icon',
        'support',
        'copyright',
        'copyright2',
        'maintenance_mode',
        'search_indexing_enabled',
        'footer_column_1_title',
        'footer_column_2_title',
        'footer_column_1_links',
        'footer_column_2_links',
        'service_sections',
        'smtp_config'
    ];

    protected $casts = [
        'introduction' => 'array',
        'support' => 'array',
        'maintenance_mode' => 'boolean',
        'search_indexing_enabled' => 'boolean',
        'footer_column_1_links' => 'array',
        'footer_column_2_links' => 'array',
        'service_sections' => 'array',
        'smtp_config' => 'array'
    ];

    public $timestamps = true;

    public static function boot()
    {
        parent::boot();

        static::saved(function () {
            Cache::forget('site_settings');
        });
    }
}
