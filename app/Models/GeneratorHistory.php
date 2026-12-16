<?php

namespace App\Models;

use Database\Factories\GeneratorHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratorHistory extends Model
{
    /** @use HasFactory<GeneratorHistoryFactory> */
    use HasFactory;

    protected $fillable = [
        'generator',
        'generator_name',
        'settings',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'data' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
