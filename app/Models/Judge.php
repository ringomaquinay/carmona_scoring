<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Judge extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'email',
    ];

    protected static function booted(): void
    {
        static::creating(function (Judge $judge) {
            if ($judge->user_id) {
                return;
            }

            $user = User::query()->where('email', $judge->email)->first();

            if (! $user) {
                $user = User::query()->create([
                    'name' => $judge->name,
                    'email' => $judge->email,
                    'role' => 'judges',
                    'password' => Hash::make(Str::password()),
                ]);
            }

            $user->assignRole('judges');

            $judge->user_id = $user->id;
        });

        static::saved(function (Judge $judge) {
            $judge->user()->update([
                'name' => $judge->name,
                'email' => $judge->email,
                'role' => 'judges',
            ]);

            $judge->user?->assignRole('judges');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function judgeAssignments(): HasMany
    {
        return $this->hasMany(JudgeAssignment::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'judge_assignments')
            ->withPivot(['round_id'])
            ->withTimestamps();
    }
}
