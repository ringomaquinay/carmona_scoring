<?php

namespace App\Filament\Pages;

use App\Models\Criteria;
use App\Models\Event;
use App\Models\JudgeAssignment;
use App\Models\Round;
use App\Models\Score;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class JudgeScoring extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $navigationLabel = 'Score Participant';

    protected static string|\UnitEnum|null $navigationGroup = 'Judge Workspace';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.judge-scoring';

    public ?int $eventId = null;

    public ?int $roundId = null;

    public ?int $participantId = null;

    /** @var array<string, float|int|string|null> */
    public array $criteriaScores = [];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isJudge() ?? false;
    }

    public function mount(): void
    {
        $judgeId = auth()->user()?->judge?->id;
        if (! $judgeId) {
            return;
        }

        $requestedEventId = request()->integer('event');
        $requestedRoundId = request()->integer('round');
        $requestedParticipantId = request()->integer('participant');

        $assignmentQuery = JudgeAssignment::query()
            ->where('judge_id', $judgeId)
            ->with(['event', 'round']);

        $assignment = null;

        if ($requestedEventId && $requestedRoundId) {
            $assignment = (clone $assignmentQuery)
                ->where('event_id', $requestedEventId)
                ->where('round_id', $requestedRoundId)
                ->first();
        }

        if (! $assignment) {
            $assignment = $assignmentQuery->first();
        }

        if (! $assignment) {
            return;
        }

        $this->eventId = $assignment->event_id;
        $this->roundId = $assignment->round_id;

        $participants = $this->eventParticipants();
        if ($participants->isEmpty()) {
            return;
        }

        $participant = $participants->firstWhere('id', $requestedParticipantId) ?? $participants->first();
        $this->participantId = $participant?->id;
        $this->loadExistingScores();
    }

    public function updatedParticipantId(): void
    {
        $this->loadExistingScores();
    }

    public function submitScores(): void
    {
        $judge = auth()->user()?->judge;

        if (! $judge || ! $this->eventId || ! $this->roundId || ! $this->participantId) {
            Notification::make()->title('Complete the selection first.')->danger()->send();
            return;
        }

        $event = Event::query()->findOrFail($this->eventId);

        if ($event->isLocked()) {
            Notification::make()->title('Scoring is locked for this event.')->danger()->send();
            return;
        }

        $isAssigned = JudgeAssignment::query()
            ->where('event_id', $this->eventId)
            ->where('round_id', $this->roundId)
            ->where('judge_id', $judge->id)
            ->exists();

        if (! $isAssigned) {
            Notification::make()->title('You are not assigned to this round.')->danger()->send();
            return;
        }

        $criteria = $this->roundCriteria();

        if ($criteria->isEmpty()) {
            Notification::make()->title('No criteria configured for this round.')->danger()->send();
            return;
        }

        $rules = [];
        $attributes = [];
        foreach ($criteria as $criterion) {
            $key = "criteriaScores.{$criterion->id}";
            $rules[$key] = ['required', 'numeric', 'min:0', "max:{$criterion->max_score}"];
            $attributes[$key] = $criterion->name;
        }

        Validator::make(
            ['criteriaScores' => $this->criteriaScores],
            $rules,
            [],
            $attributes
        )->validate();

        DB::transaction(function () use ($criteria, $judge) {
            foreach ($criteria as $criterion) {
                Score::query()->updateOrCreate(
                    [
                        'event_id' => $this->eventId,
                        'round_id' => $this->roundId,
                        'participant_id' => $this->participantId,
                        'judge_id' => $judge->id,
                        'criteria_id' => $criterion->id,
                    ],
                    [
                        'score' => (float) ($this->criteriaScores[$criterion->id] ?? 0),
                    ]
                );
            }
        });

        Notification::make()->title('Scores submitted successfully.')->success()->send();
        $this->redirect(JudgeDashboard::getUrl());
    }

    public function assignedEvents()
    {
        $judgeId = auth()->user()?->judge?->id;

        if (! $judgeId) {
            return Event::query()->whereRaw('1 = 0');
        }

        return Event::query()
            ->whereHas('judgeAssignments', fn ($query) => $query->where('judge_id', $judgeId))
            ->orderBy('event_date');
    }

    public function assignedRounds()
    {
        $judgeId = auth()->user()?->judge?->id;

        if (! $judgeId || ! $this->eventId) {
            return Round::query()->whereRaw('1 = 0');
        }

        return Round::query()
            ->where('event_id', $this->eventId)
            ->whereHas('judgeAssignments', fn ($query) => $query->where('judge_id', $judgeId))
            ->orderBy('round_order');
    }

    public function eventParticipants()
    {
        if (! $this->eventId) {
            return collect();
        }

        return Event::query()
            ->find($this->eventId)
            ?->participants()
            ->orderBy('number')
            ->get() ?? collect();
    }

    public function roundCriteria()
    {
        if (! $this->roundId) {
            return collect();
        }

        return Criteria::query()
            ->where('round_id', $this->roundId)
            ->orderBy('id')
            ->get();
    }

    public function judgeTotalForCurrentSelection(): float
    {
        $judgeId = auth()->user()?->judge?->id;
        if (! $judgeId || ! $this->eventId || ! $this->roundId || ! $this->participantId) {
            return 0;
        }

        return Score::judgeTotalForParticipant($this->eventId, $this->roundId, $this->participantId, $judgeId);
    }

    public function currentEventName(): string
    {
        return Event::query()->find($this->eventId)?->name ?? '-';
    }

    public function currentRoundName(): string
    {
        return Round::query()->find($this->roundId)?->name ?? '-';
    }

    public function currentParticipantLabel(): string
    {
        $participant = $this->eventParticipants()->firstWhere('id', $this->participantId);
        if (! $participant) {
            return '-';
        }

        return "{$participant->number} - {$participant->name}";
    }

    protected function loadExistingScores(): void
    {
        $judgeId = auth()->user()?->judge?->id;

        if (! $judgeId || ! $this->eventId || ! $this->roundId || ! $this->participantId) {
            $this->criteriaScores = [];
            return;
        }

        $savedScores = Score::query()
            ->where('event_id', $this->eventId)
            ->where('round_id', $this->roundId)
            ->where('participant_id', $this->participantId)
            ->where('judge_id', $judgeId)
            ->pluck('score', 'criteria_id');

        $criteriaScores = [];
        foreach ($this->roundCriteria() as $criterion) {
            $criteriaScores[$criterion->id] = $savedScores[$criterion->id] ?? null;
        }

        $this->criteriaScores = $criteriaScores;
    }
}
