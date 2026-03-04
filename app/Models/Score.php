<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Score extends Model
{
    protected $fillable = [
        'event_id',
        'round_id',
        'participant_id',
        'judge_id',
        'criteria_id',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Score $score) {
            $criteria = Criteria::query()->find($score->criteria_id);
            $event = Event::query()->find($score->event_id);

            if (! $criteria || ! $event) {
                throw ValidationException::withMessages([
                    'score' => 'Invalid criteria or event.',
                ]);
            }

            $participant = Participant::query()->find($score->participant_id);

            if (! $participant) {
                throw ValidationException::withMessages([
                    'score' => 'Invalid participant.',
                ]);
            }

            if ($event->isLocked()) {
                throw ValidationException::withMessages([
                    'score' => 'Scoring is locked for this event.',
                ]);
            }

            if ((float) $score->score > (float) $criteria->max_score) {
                throw ValidationException::withMessages([
                    'score' => "Score cannot exceed {$criteria->max_score}.",
                ]);
            }

            if ((int) $criteria->round_id !== (int) $score->round_id) {
                throw ValidationException::withMessages([
                    'score' => 'Criteria does not belong to the selected round.',
                ]);
            }

            if ((int) $participant->event_id !== (int) $score->event_id) {
                throw ValidationException::withMessages([
                    'score' => 'Participant does not belong to the selected event.',
                ]);
            }

            $isAssigned = JudgeAssignment::query()
                ->where('event_id', $score->event_id)
                ->where('round_id', $score->round_id)
                ->where('judge_id', $score->judge_id)
                ->exists();

            if (! $isAssigned) {
                throw ValidationException::withMessages([
                    'score' => 'Judge is not assigned to this event round.',
                ]);
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function judge(): BelongsTo
    {
        return $this->belongsTo(Judge::class);
    }

    public function criteria(): BelongsTo
    {
        return $this->belongsTo(Criteria::class);
    }

    public static function judgeTotalForParticipant(int $eventId, int $roundId, int $participantId, int $judgeId): float
    {
        return (float) static::query()
            ->where('event_id', $eventId)
            ->where('round_id', $roundId)
            ->where('participant_id', $participantId)
            ->where('judge_id', $judgeId)
            ->sum('score');
    }

    public static function participantAverageQuery(int $eventId): Builder
    {
        return static::query()
            ->select('participant_id')
            ->selectRaw('AVG(score) as average_score')
            ->where('event_id', $eventId)
            ->groupBy('participant_id');
    }
}
