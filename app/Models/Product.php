<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';

    protected $fillable = [
        'name',
        'description',
        'price',
        'quantity',
        'category_id',
        'minimum_stock',
        'image',
        'barcode',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function imageUrl(): ?string
    {
        return $this->image ? route('products.image', ['filename' => basename($this->image)]) : null;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stock()
    {
        return $this->hasMany(Stock::class);
    }
}
