<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku', 'name', 'category', 'description', 'unit',
        'standard_cost', 'selling_price', 'lead_time_days',
        'reorder_point', 'safety_stock', 'status',
    ];

    protected function casts(): array
    {
        return [
            'standard_cost' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'lead_time_days' => 'integer',
            'reorder_point' => 'integer',
            'safety_stock' => 'integer',
        ];
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function forecasts(): HasMany
    {
        return $this->hasMany(DemandForecast::class);
    }

    public function materialRequirements(): HasMany
    {
        return $this->hasMany(MaterialRequirement::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }
}
