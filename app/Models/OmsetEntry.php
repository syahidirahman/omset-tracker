<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OmsetEntry extends Model
{
    protected $fillable = ['date', 'omset'];

    protected $casts = [
        'date'  => 'date',
        'omset' => 'decimal:2',
    ];
}