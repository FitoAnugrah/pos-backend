<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductActivityLog extends Model
{
    protected $fillable = ['product_id', 'type', 'description', 'actor'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
