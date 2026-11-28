<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourierAccount extends Model
{
    protected $fillable = [
        'name',
        'provider',
        'api_key',
        'secret_key',
        'base_url',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'steadfast_account_id');
    }

    public function orderGroups(): HasMany
    {
        return $this->hasMany(OrderGroup::class, 'steadfast_account_id');
    }
}
