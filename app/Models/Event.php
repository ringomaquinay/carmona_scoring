<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'name',
        'description',
        'event_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class)->orderBy('round_order');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function judgeAssignments(): HasMany
    {
        return $this->hasMany(JudgeAssignment::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function leaderboardQuery(): Builder
    {
        $judgeTotalsSubQuery = Score::query()
            ->select([
                'event_id',
                'participant_id',
                'judge_id',
            ])
            ->selectRaw('SUM(score) as judge_total')
            ->where('event_id', $this->id)
            ->groupBy([
                'event_id',
                'participant_id',
                'judge_id',
            ]);

        return Participant::query()
            ->select([
                'participants.id',
                'participants.event_id',
                'participants.name',
                'participants.number',
                'participants.organization',
                'participants.photo',
                'participants.created_at',
                'participants.updated_at',
            ])
            ->selectRaw('COALESCE(AVG(judge_totals.judge_total), 0) as average_score')
            ->selectRaw('COALESCE(COUNT(judge_totals.judge_id), 0) as judges_count')
            ->selectRaw("COALESCE(GROUP_CONCAT(FORMAT(judge_totals.judge_total, 2) ORDER BY judge_totals.judge_id SEPARATOR ', '), '-') as judge_scores")
            ->where('participants.event_id', $this->id)
            ->leftJoinSub($judgeTotalsSubQuery, 'judge_totals', function ($join) {
                $join->on('judge_totals.participant_id', '=', 'participants.id')
                    ->on('judge_totals.event_id', '=', 'participants.event_id');
            })
            ->groupBy([
                'participants.id',
                'participants.event_id',
                'participants.name',
                'participants.number',
                'participants.organization',
                'participants.photo',
                'participants.created_at',
                'participants.updated_at',
            ])
            ->orderByDesc('average_score')
            ->orderByDesc('judges_count')
            ->orderBy('participants.number');
    }
}
