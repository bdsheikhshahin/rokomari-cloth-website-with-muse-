<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaAttribution extends Model
{
    protected $fillable = [
        'order_id',
        'source_page',
        'attribution',
        'event_payload',
        'capi_status',
        'attempts',
        'http_code',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'attribution' => 'array',
            'event_payload' => 'array',
            'attempts' => 'integer',
            'http_code' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
