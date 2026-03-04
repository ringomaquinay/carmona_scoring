<?php

namespace App\Filament\Pages;

use App\Models\Criteria;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Round;
use App\Models\Score;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class JudgeScoringPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Judge Scoring Page';

    protected static string|\UnitEnum|null $navigationGroup = 'Judge Workspace';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.judge-scoring-page';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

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
        $defaultEventId = $this->assignedEvents()->first()?->id;

        $this->form->fill([
            'event_id' => $defaultEventId,
            'round_id' => null,
            'participant_id' => null,
            'criteria_scores' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Judge Scoring Setup')
                    ->description('Select event, round, and participant to open the scoring sheet.')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('event_id')
                                ->label('Event')
                                ->options(fn () => $this->assignedEvents()->pluck('name', 'id')->all())
                                ->searchable()
                                ->live(),
                            Select::make('round_id')
                                ->label('Round')
                                ->options(function (callable $get) {
                                    $eventId = $get('event_id');
                                    if (! $eventId) {
                                        return [];
                                    }

                                    return $this->assignedRounds((int) $eventId)->pluck('name', 'id')->all();
                                })
                                ->searchable()
                                ->live(),
                            Select::make('participant_id')
                                ->label('Participant')
                                ->options(function (callable $get) {
                                    $eventId = $get('event_id');
                                    if (! $eventId) {
                                        return [];
                                    }

                                    return $this->eventParticipants((int) $eventId)
                                        ->mapWithKeys(fn (Participant $participant) => [
                                            $participant->id => "{$participant->number} - {$participant->name}",
                                        ])
                                        ->all();
                                })
                                ->searchable()
                                ->live(),
                        ]),
                        Placeholder::make('submitted_total')
                            ->label('Current Total Score')
                            ->content(fn (): string => number_format($this->currentSubmittedTotal(), 2)),
                    ]),

                Section::make('Scoring Sheet')
                    ->description('Enter judge scores using the scoring table.')
                    ->visible(fn (callable $get): bool => filled($get('event_id')) && filled($get('round_id')) && filled($get('participant_id')))
                    ->schema(fn (): array => $this->getScoringSheetSchema()),
            ]);
    }

    public function getScoringSheetSchema(): array
    {
        $criteria = $this->selectedCriteria();
        $rows = [];

        if ($criteria->isEmpty()) {
            return [
                Placeholder::make('no_criteria')
                    ->label('')
                    ->content('No criteria found for this round.'),
            ];
        }

        $rows[] = Grid::make(3)->schema([
            Placeholder::make('header_criteria')
                ->label('')
                ->content('Criteria'),
            Placeholder::make('header_max')
                ->label('')
                ->content('Max Score'),
            Placeholder::make('header_score')
                ->label('')
                ->content('Judge Score'),
        ]);

        foreach ($criteria as $criterion) {
            $rows[] = Grid::make(3)->schema([
                Placeholder::make("criteria_name_{$criterion->id}")
                    ->label('')
                    ->content($criterion->name),
                Placeholder::make("criteria_max_{$criterion->id}")
                    ->label('')
                    ->content(number_format((float) $criterion->max_score, 2)),
                TextInput::make("criteria_scores.{$criterion->id}")
                    ->label('')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue((float) $criterion->max_score)
                    ->step(0.01)
                    ->live(),
            ]);
        }

        $rows[] = Grid::make(3)->schema([
            Placeholder::make('total_label')
                ->label('')
                ->content('TOTAL'),
            Placeholder::make('total_max')
                ->label('')
                ->content(number_format((float) $criteria->sum('max_score'), 2)),
            Placeholder::make('total_value')
                ->label('')
                ->content(number_format($this->enteredTotal(), 2)),
        ]);

        $rows[] = Actions::make([
            Action::make('submit_scores')
                ->label('Submit Scores')
                ->color('primary')
                ->action('submitScores'),
            Action::make('submit_next')
                ->label('Submit & Next Participant')
                ->color('warning')
                ->action('submitAndNextParticipant'),
        ])->fullWidth();

        return $rows;
    }

    public function updatedDataEventId(): void
    {
        $this->data['round_id'] = null;
        $this->data['participant_id'] = null;
        $this->data['criteria_scores'] = [];
    }

    public function updatedDataRoundId(): void
    {
        $this->data['participant_id'] = null;
        $this->data['criteria_scores'] = [];
    }

    public function updatedDataParticipantId(): void
    {
        $this->loadExistingScores();
    }

    public function submitScores(): void
    {
        if (! $this->saveScores()) {
            return;
        }

        Notification::make()
            ->success()
            ->title('Scores submitted successfully.')
            ->send();
    }

    public function submitAndNextParticipant(): void
    {
        if (! $this->saveScores()) {
            return;
        }

        $nextParticipantId = $this->nextParticipantId();

        if (! $nextParticipantId) {
            Notification::make()
                ->success()
                ->title('Scores submitted. No next participant left in this event.')
                ->send();

            return;
        }

        $this->data['participant_id'] = $nextParticipantId;
        $this->loadExistingScores();

        Notification::make()
            ->success()
            ->title('Scores submitted and moved to next participant.')
            ->send();
    }

    public function enteredTotal(): float
    {
        return collect($this->data['criteria_scores'] ?? [])
            ->map(fn ($score): float => (float) ($score ?: 0))
            ->sum();
    }

    public function currentSubmittedTotal(): float
    {
        $judgeId = auth()->user()?->judge?->id;
        $eventId = $this->selectedEventId();
        $roundId = $this->selectedRoundId();
        $participantId = $this->selectedParticipantId();

        if (! $judgeId || ! $eventId || ! $roundId || ! $participantId) {
            return 0;
        }

        return (float) Score::query()
            ->where('event_id', $eventId)
            ->where('round_id', $roundId)
            ->where('participant_id', $participantId)
            ->where('judge_id', $judgeId)
            ->sum('score');
    }

    protected function saveScores(): bool
    {
        $judgeId = auth()->user()?->judge?->id;
        $eventId = $this->selectedEventId();
        $roundId = $this->selectedRoundId();
        $participantId = $this->selectedParticipantId();

        if (! $judgeId || ! $eventId || ! $roundId || ! $participantId) {
            Notification::make()->danger()->title('Please complete Event, Round, and Participant.')->send();
            return false;
        }

        $event = Event::query()->find($eventId);
        if (! $event || $event->isLocked()) {
            Notification::make()->danger()->title('Scoring is locked for this event.')->send();
            return false;
        }

        if (! $this->assignedRounds($eventId)->firstWhere('id', $roundId)) {
            Notification::make()->danger()->title('You are not assigned to this round.')->send();
            return false;
        }

        $criteria = $this->selectedCriteria();
        if ($criteria->isEmpty()) {
            Notification::make()->danger()->title('No criteria available for this round.')->send();
            return false;
        }

        $rules = [];
        foreach ($criteria as $criterion) {
            $rules["criteria_scores.{$criterion->id}"] = ['required', 'numeric', 'min:0', "max:{$criterion->max_score}"];
        }

        Validator::make($this->data ?? [], $rules)->validate();

        DB::transaction(function () use ($criteria, $eventId, $roundId, $participantId, $judgeId) {
            foreach ($criteria as $criterion) {
                Score::query()->updateOrCreate(
                    [
                        'event_id' => $eventId,
                        'round_id' => $roundId,
                        'participant_id' => $participantId,
                        'judge_id' => $judgeId,
                        'criteria_id' => $criterion->id,
                    ],
                    [
                        'score' => (float) data_get($this->data, "criteria_scores.{$criterion->id}", 0),
                    ]
                );
            }
        });

        return true;
    }

    protected function loadExistingScores(): void
    {
        $judgeId = auth()->user()?->judge?->id;
        $eventId = $this->selectedEventId();
        $roundId = $this->selectedRoundId();
        $participantId = $this->selectedParticipantId();
        $criteria = $this->selectedCriteria();

        if (! $judgeId || ! $eventId || ! $roundId || ! $participantId || $criteria->isEmpty()) {
            $this->data['criteria_scores'] = [];
            return;
        }

        $savedScores = Score::query()
            ->where('event_id', $eventId)
            ->where('round_id', $roundId)
            ->where('participant_id', $participantId)
            ->where('judge_id', $judgeId)
            ->pluck('score', 'criteria_id');

        $criteriaScores = [];
        foreach ($criteria as $criterion) {
            $criteriaScores[$criterion->id] = $savedScores[$criterion->id] ?? null;
        }

        $this->data['criteria_scores'] = $criteriaScores;
    }

    protected function assignedEvents(): Collection
    {
        $judgeId = auth()->user()?->judge?->id;

        if (! $judgeId) {
            return collect();
        }

        return Event::query()
            ->whereHas('judgeAssignments', fn ($query) => $query->where('judge_id', $judgeId))
            ->orderBy('event_date')
            ->get();
    }

    protected function assignedRounds(int $eventId): Collection
    {
        $judgeId = auth()->user()?->judge?->id;

        if (! $judgeId) {
            return collect();
        }

        return Round::query()
            ->where('event_id', $eventId)
            ->whereHas('judgeAssignments', fn ($query) => $query->where('judge_id', $judgeId))
            ->orderBy('round_order')
            ->get();
    }

    protected function eventParticipants(int $eventId): Collection
    {
        return Participant::query()
            ->where('event_id', $eventId)
            ->orderBy('number')
            ->orderBy('id')
            ->get();
    }

    protected function selectedCriteria(): Collection
    {
        $roundId = $this->selectedRoundId();
        if (! $roundId) {
            return collect();
        }

        return Criteria::query()
            ->where('round_id', $roundId)
            ->orderBy('id')
            ->get();
    }

    protected function nextParticipantId(): ?int
    {
        $eventId = $this->selectedEventId();
        $currentParticipantId = $this->selectedParticipantId();

        if (! $eventId || ! $currentParticipantId) {
            return null;
        }

        $participants = $this->eventParticipants($eventId)->values();
        $currentIndex = $participants->search(fn (Participant $participant) => $participant->id === $currentParticipantId);

        if ($currentIndex === false) {
            return null;
        }

        return $participants->get($currentIndex + 1)?->id;
    }

    protected function selectedEventId(): ?int
    {
        return data_get($this->data, 'event_id') ? (int) data_get($this->data, 'event_id') : null;
    }

    protected function selectedRoundId(): ?int
    {
        return data_get($this->data, 'round_id') ? (int) data_get($this->data, 'round_id') : null;
    }

    protected function selectedParticipantId(): ?int
    {
        return data_get($this->data, 'participant_id') ? (int) data_get($this->data, 'participant_id') : null;
    }
}
