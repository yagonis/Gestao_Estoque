<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sales extends Model
{
    protected $table = 'sales';

    protected $fillable = [
        'user_id',
        'total_price',
        'sale_date',
        'status',
    ];

    protected function casts(): array
    {
        return ['total_price' => 'decimal:2'];
    }

    public function items()
    {
        return $this->hasMany(SalesItems::class, 'sale_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
