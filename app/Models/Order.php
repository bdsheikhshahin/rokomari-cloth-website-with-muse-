<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'customer_name',
        'phone',
        'customer_facebook',
        'order_source',
        'staff_user_id',
        'messenger_raw_text',
        'messenger_screenshot_path',
        'address',
        'delivery_area',
        'order_key',
        'note',
        'subtotal',
        'delivery_charge',
        'manual_adjustment',
        'adjustment_note',
        'total',
        'advance_payment_required',
        'advance_payment_status',
        'advance_payment_last4',
        'advance_payment_submitted_at',
        'steadfast_consignment_id',
        'steadfast_tracking_code',
        'steadfast_status',
        'steadfast_invoice',
        'steadfast_booked_at',
        'steadfast_last_error',
        'steadfast_account_id',
        'steadfast_account_name',
        'courier_type',
        'courier_status',
        'courier_booked_at',
        'status',
        'merged_into_id',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'manual_adjustment' => 'decimal:2',
            'total' => 'decimal:2',
            'advance_payment_required' => 'integer',
            'advance_payment_submitted_at' => 'datetime',
            'steadfast_booked_at' => 'datetime',
            'courier_booked_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(OrderActivity::class);
    }

    public function attributions(): HasMany
    {
        return $this->hasMany(MetaAttribution::class);
    }

    public function metaEvents(): HasMany
    {
        return $this->hasMany(MetaEvent::class);
    }

    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'merged_into_id');
    }

    public function steadfastAccount(): BelongsTo
    {
        return $this->belongsTo(CourierAccount::class, 'steadfast_account_id');
    }
}
