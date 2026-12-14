<?php

namespace App\Services;

use App\Models\SgoProduct;

class ProductPrice
{
    public static function value(SgoProduct $p): ?int
    {
        if ($p->price === null || $p->sell_mode === 'QUOTE_ONLY') {
            return null;
        }
        if (hasCustomDiscount($p->discount_start_date, $p->discount_end_date, $p->discount_value)) {
            return max(0, (int) round(calculateAmount($p->price, $p->discount_value, $p->discount_type !== 'amount')));
        }
        if (hasDiscount($p->promotion)) {
            return max(0, (int) round(calculateAmount($p->price, $p->promotion->discount)));
        }

        return max(0, (int) round(MonthlySaleService::getEffectivePriceForCart($p)));
    }
}
