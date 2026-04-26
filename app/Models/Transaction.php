<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        'invoice_number', 'member_id', 'cashier_id', 'customer_name',
        'payment_method', 'subtotal', 'discount', 'tax_amount', 'total',
        'cash_received', 'change', 'points_earned', 'status', 'notes',
    ];

    protected $casts = [
        'subtotal'      => 'integer',
        'discount'      => 'integer',
        'tax_amount'    => 'integer',
        'total'         => 'integer',
        'cash_received' => 'integer',
        'change'        => 'integer',
        'points_earned' => 'integer',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    /**
     * Generate a unique invoice number like #TRX-20260425-0001
     */
    public static function generateInvoiceNumber(): string
    {
        $today = now()->format('Ymd');
        $prefix = "TRX-{$today}-";
        $last = static::where('invoice_number', 'like', "%{$prefix}%")
                       ->orderBy('id', 'desc')
                       ->first();
        $nextNum = $last
            ? ((int) substr($last->invoice_number, -4)) + 1
            : 1;
        return '#' . $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }
}
