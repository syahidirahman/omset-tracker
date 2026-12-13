<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OmsetTarget extends Model
{
    protected $fillable = [
        'daily_target',
        'monthly_target',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'daily_target' => 'decimal:2',
            'monthly_target' => 'decimal:2',
        ];
    }
}
