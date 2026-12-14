<?php

namespace App\Http\Requests\Product;

class UpdateProductRequest extends ProductMediaRequest
{
    protected function prepareForValidation(): void
    {
        $values=[];
        foreach (['price','import_price','discount_value'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $values[$field]=str_replace(['.', ' ', "\xc2\xa0"], '', $this->input($field));
            }
        }
        foreach (['import_price','quantity','discount_value'] as $field) {
            $value=$values[$field] ?? $this->input($field);
            if ($this->has($field) && ($value === null || $value === '')) $values[$field]=0;
        }
        $this->merge($values);
    }

    protected function productId(): ?int
    {
        $id = $this->route('id');

        return is_numeric($id) ? (int) $id : null;
    }
}
