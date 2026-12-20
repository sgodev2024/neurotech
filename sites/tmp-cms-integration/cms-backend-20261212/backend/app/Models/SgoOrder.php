<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SgoOrder extends Model
{
    use HasFactory, \Illuminate\Database\Eloquent\SoftDeletes;
    protected $table = 'sgo_orders';
    protected $casts = ['shipping_fee_pending'=>'boolean'];
    // Legacy columns are non-null on a fresh SQLite DB; both API and Blade use fullname.
    protected $attributes = ['first_name'=>'','last_name'=>'','country'=>'VN','city'=>'','email'=>''];

    protected $fillable = [
        'fullname',
        'address',
        'phone',
        'email',
        'notes',
        'total_price',
        'payment_method',
        'status',
        'code',
        'reason',
        'payment_status',
        'deposit_amount',
        'user_id',
        'province_code',
        'province_name',
        'district_code',
        'district_name',
        'commune_code',
        'commune_name',
        'address_line',
        'address_schema',
    ];
    protected static function newFactory()
    {
        return OrderFactory::new();
    }

    public function products()
    {
        return $this->belongsToMany(SgoProduct::class, 'order_product', 'order_id', 'product_id')->withPivot(['p_name', 'p_image', 'p_price', 'p_qty', 'p_sku', 'p_unit', 'p_spec']);
    }

    public function transactionHistories()
    {
        return $this->hasMany(TransactionHistory::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withDefault([
            'name' => 'Khách vãng lai',
        ]);
    }

    public function getCustomerDisplayNameAttribute(): string
    {
        $userName = $this->user_id ? $this->user?->name : null;

        return $userName ?: $this->fullname ?: 'Khách vãng lai';
    }
    public function getDisplayAddressAttribute(): string
    {
        if ($this->address_schema === 'new_2_level') {
            return collect([
                $this->address_line,
                $this->commune_name,
                $this->province_name,
            ])->filter()->implode(', ');
        }

        return (string) ($this->address ?? '');
    }

    public $timestamps = true;
}
