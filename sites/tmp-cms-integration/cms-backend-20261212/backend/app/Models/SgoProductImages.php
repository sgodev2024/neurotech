<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SgoProductImages extends Model
{
    use HasFactory;

    protected $table = 'sgo_product_image';

    protected $fillable = [
        'product_id',
        'image',
        'media_type',
        'mime_type',
        'thumbnail_path',
        'sort_order',
        'file_size',
    ];

    protected $attributes = [
        'media_type' => 'image',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'file_size' => 'integer',
    ];

    public $timestamps = true;

    public function product()
    {
        return $this->belongsTo(SgoProduct::class, 'product_id');
    }

    public function isImage(): bool
    {
        return $this->media_type === null || $this->media_type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->media_type === 'video';
    }

    public function getUrlAttribute(): ?string
    {
        if (! $this->image || ! Storage::disk('public')->exists($this->image)) {
            return null;
        }

        return Storage::disk('public')->url($this->image);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (! $this->thumbnail_path || ! Storage::disk('public')->exists($this->thumbnail_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->thumbnail_path);
    }
}
