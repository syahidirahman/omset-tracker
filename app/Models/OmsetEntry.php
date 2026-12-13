<?php

namespace App\Models;

use Database\Factories\OmsetEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OmsetEntry extends Model
{
    /** @use HasFactory<OmsetEntryFactory> */
    use HasFactory;

    protected $fillable = ['date', 'omset'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'omset' => 'decimal:2',
        ];
    }
}
