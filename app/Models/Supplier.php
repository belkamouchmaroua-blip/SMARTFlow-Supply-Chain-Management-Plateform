<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'code', 'name', 'contact_name', 'email', 'region',
        'rating', 'lead_time_days', 'status',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:1',
            'lead_time_days' => 'integer',
        ];
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
