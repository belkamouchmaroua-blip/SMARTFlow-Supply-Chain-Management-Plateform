<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    protected $fillable = [
        'shipment_number', 'sales_order_id', 'carrier', 'origin',
        'destination', 'status', 'dispatched_at', 'eta',
        'tracking_number', 'freight_cost',
    ];

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'eta' => 'date',
            'freight_cost' => 'decimal:2',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }
}
