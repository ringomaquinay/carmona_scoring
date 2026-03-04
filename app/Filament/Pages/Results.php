<?php

namespace App\Filament\Pages;

use App\Models\Event;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class Results extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Results';

    protected static string|\UnitEnum|null $navigationGroup = 'Judge Workspace';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.results';

    public ?int $eventId = null;

    public function mount(): void
    {
        $this->eventId = $this->availableEvents()->first()?->id;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'judges', 'viewer']) ?? false;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'judges', 'viewer']) ?? false;
    }

    public function availableEvents()
    {
        $user = Filament::auth()->user();

        if (! $user) {
            return Event::query()->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return Event::query()->orderBy('event_date');
        }

        $judgeId = $user->judge?->id;

        if (! $judgeId) {
            return Event::query()->whereRaw('1 = 0');
        }

        return Event::query()
            ->whereHas('judgeAssignments', fn ($query) => $query->where('judge_id', $judgeId))
            ->orderBy('event_date');
    }

    public function leaderboard(): Collection
    {
        if (! $this->eventId) {
            return collect();
        }

        $event = Event::query()->find($this->eventId);

        if (! $event) {
            return collect();
        }

        return $event->leaderboardQuery()->get();
    }
}
