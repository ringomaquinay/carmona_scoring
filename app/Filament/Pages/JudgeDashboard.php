<?php

namespace App\Filament\Pages;

use App\Models\JudgeAssignment;
use App\Models\Participant;
use App\Models\Score;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class JudgeDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Judge Dashboard';

    protected static string|\UnitEnum|null $navigationGroup = 'Judge Workspace';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.judge-dashboard';

    /**
     * @var array<string, array<int>>
     */
    public array $scoredParticipantIdsByAssignment = [];

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('judges') ?? false;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('judges') ?? false;
    }

    public function mount(): void
    {
        $this->buildScoredParticipantMap();
    }

    public function assignments(): Collection
    {
        $judgeId = auth()->user()?->judge?->id;

        if (! $judgeId) {
            return collect();
        }

        return JudgeAssignment::query()
            ->with(['event', 'round'])
            ->where('judge_id', $judgeId)
            ->orderBy('event_id')
            ->orderBy('round_id')
            ->get();
    }

    public function participantsForAssignment(JudgeAssignment $assignment): Collection
    {
        return Participant::query()
            ->where('event_id', $assignment->event_id)
            ->orderBy('number')
            ->orderBy('id')
            ->get();
    }

    public function isParticipantScored(JudgeAssignment $assignment, Participant $participant): bool
    {
        $key = $this->assignmentKey($assignment->event_id, $assignment->round_id);

        return in_array($participant->id, $this->scoredParticipantIdsByAssignment[$key] ?? [], true);
    }

    protected function buildScoredParticipantMap(): void
    {
        $judgeId = auth()->user()?->judge?->id;
        if (! $judgeId) {
            $this->scoredParticipantIdsByAssignment = [];
            return;
        }

        $assignments = $this->assignments();
        $roundCriteriaCounts = $assignments
            ->pluck('round')
            ->filter()
            ->mapWithKeys(fn ($round) => [$round->id => $round->criteria()->count()]);

        $map = [];

        foreach ($assignments as $assignment) {
            $criteriaCount = (int) ($roundCriteriaCounts[$assignment->round_id] ?? 0);
            $key = $this->assignmentKey($assignment->event_id, $assignment->round_id);

            if ($criteriaCount === 0) {
                $map[$key] = [];
                continue;
            }

            $participantIds = Score::query()
                ->where('event_id', $assignment->event_id)
                ->where('round_id', $assignment->round_id)
                ->where('judge_id', $judgeId)
                ->groupBy('participant_id')
                ->havingRaw('COUNT(DISTINCT criteria_id) >= ?', [$criteriaCount])
                ->pluck('participant_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $map[$key] = $participantIds;
        }

        $this->scoredParticipantIdsByAssignment = $map;
    }

    protected function assignmentKey(int $eventId, int $roundId): string
    {
        return "{$eventId}:{$roundId}";
    }
}
