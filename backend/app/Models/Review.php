<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['product_id', 'name', 'title', 'text', 'rating', 'is_approved', 'ip'];

    protected $casts = ['is_approved' => 'boolean', 'rating' => 'integer'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
