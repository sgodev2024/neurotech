<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogImportBatch extends Model
{
    protected $guarded = ['id'];

    public function drafts()
    {
        return $this->hasMany(CatalogImportDraft::class, 'batch_id');
    }
}
