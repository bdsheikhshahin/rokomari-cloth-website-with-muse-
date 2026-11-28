<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderGroup extends Model
{
    protected $fillable = [
        'name',
        'status',
        'sort_order',
        'steadfast_account_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function steadfastAccount(): BelongsTo
    {
        return $this->belongsTo(CourierAccount::class, 'steadfast_account_id');
    }
}
