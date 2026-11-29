<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialRequirement extends Model
{
    protected $fillable = [
        'product_id', 'source', 'gross_requirement', 'on_hand',
        'scheduled_receipts', 'net_requirement', 'planned_order_qty',
        'needed_by', 'status',
    ];

    protected function casts(): array
    {
        return [
            'gross_requirement' => 'integer',
            'on_hand' => 'integer',
            'scheduled_receipts' => 'integer',
            'net_requirement' => 'integer',
            'planned_order_qty' => 'integer',
            'needed_by' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
