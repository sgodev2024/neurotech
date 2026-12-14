<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuoteRequest extends Model
{
    protected $table = 'anvinh_rfqs';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $casts = ['contact' => 'array', 'items' => 'array', 'context' => 'array', 'consent' => 'boolean'];

    public const STATUSES = ['NEW' => 'Mới tiếp nhận', 'ASSIGNED' => 'Đã phân công', 'CONTACTED' => 'Đã liên hệ', 'QUOTED' => 'Đã báo giá', 'NEGOTIATING' => 'Đang thương lượng', 'WON' => 'Thành công', 'LOST' => 'Không thành công', 'EXPIRED' => 'Hết hạn'];

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
