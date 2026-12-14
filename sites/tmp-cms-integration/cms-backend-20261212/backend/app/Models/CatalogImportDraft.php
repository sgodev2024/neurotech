<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogImportDraft extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'source_data' => 'array', 'draft' => 'array', 'target_snapshot' => 'array',
        'selected_fields' => 'array', 'imported_at' => 'datetime',
    ];

    public function batch()
    {
        return $this->belongsTo(CatalogImportBatch::class, 'batch_id');
    }

    public function product()
    {
        return $this->belongsTo(SgoProduct::class, 'product_id');
    }

    public function events()
    {
        return $this->hasMany(CatalogImportEvent::class, 'draft_id')->orderByDesc('id');
    }
}
