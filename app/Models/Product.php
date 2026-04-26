<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name', 'sku', 'category', 'stock', 'min_stock',
        'price', 'capital_price', 'photo', 'thumb', 'badge', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'stock' => 'integer',
        'min_stock' => 'integer',
        'price' => 'integer',
        'capital_price' => 'integer',
    ];

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ProductActivityLog::class);
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    public static function thumbFromCategory(string $category): string
    {
        return match($category) {
            'Minuman'         => 'drink',
            'Snack'           => 'chips',
            'Kebutuhan Rumah' => 'candy',
            default           => 'rice',
        };
    }
}
