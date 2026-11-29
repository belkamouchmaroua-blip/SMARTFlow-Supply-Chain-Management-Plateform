<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrder extends Model
{
    protected $fillable = [
        'work_order_number', 'product_id', 'quantity', 'completed_quantity',
        'start_date', 'due_date', 'status', 'priority',
        'production_line', 'supervisor', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'completed_quantity' => 'integer',
            'start_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
