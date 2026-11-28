<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdSpend extends Model
{
    protected $fillable = [
        'date',
        'source_page',
        'amount_bdt',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount_bdt' => 'decimal:2',
        ];
    }
}
