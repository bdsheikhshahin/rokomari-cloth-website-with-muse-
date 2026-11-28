<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'facebook',
        'address',
        'delivery_area',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'phone', 'phone');
    }
}
