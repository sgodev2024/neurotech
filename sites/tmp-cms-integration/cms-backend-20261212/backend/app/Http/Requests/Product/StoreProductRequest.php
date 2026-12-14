<?php

namespace App\Http\Requests\Product;

class StoreProductRequest extends ProductMediaRequest
{
    protected function productId(): ?int
    {
        return null;
    }
}
