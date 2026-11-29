<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiInsight extends Model
{
    protected $fillable = [
        'type', 'title', 'description', 'module', 'impact',
        'confidence', 'severity', 'status', 'actionable',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'decimal:2',
            'actionable' => 'boolean',
        ];
    }
}
