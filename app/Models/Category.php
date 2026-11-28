<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'code_prefix',
        'mode',
        'status',
        'advance_delivery_required',
        'messenger_url',
        'whatsapp_number',
        'help_order_title',
        'help_order_video',
        'help_product_title',
        'help_product_video',
        'help_product_text',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'advance_delivery_required' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }
}
