<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'address_id',
        'shipping_address',
        'payment_method',
        'tracking_code',
        'total_amount',
        'shipping_amount',
        'discount_amount',
        'status',
        'payment_status',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:0',
        'shipping_amount' => 'decimal:0',
        'discount_amount' => 'decimal:0',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
