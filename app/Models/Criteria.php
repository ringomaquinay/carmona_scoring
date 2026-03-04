<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Criteria extends Model
{
    protected $table = 'criteria';

    protected $fillable = [
        'round_id',
        'name',
        'max_score',
        'percentage',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}
