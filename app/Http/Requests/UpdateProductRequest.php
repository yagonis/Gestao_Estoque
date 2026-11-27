<?php

namespace App\Http\Requests;

class UpdateProductRequest extends StoreProductRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['quantity']);

        return array_map(fn (array $field) => ['sometimes', ...$field], $rules);
    }
}
