<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandForecast extends Model
{
    protected $fillable = [
        'product_id', 'period', 'forecasted_demand', 'actual_demand',
        'model', 'confidence', 'trend',
    ];

    protected function casts(): array
    {
        return [
            'forecasted_demand' => 'integer',
            'actual_demand' => 'integer',
            'confidence' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
