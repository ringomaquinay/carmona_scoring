<?php

namespace App\Filament\Widgets;

use App\Models\Criteria;
use App\Models\Event;
use App\Models\Judge;
use App\Models\Participant;
use App\Models\Round;
use App\Models\Score;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Events', Event::query()->count()),
            Stat::make('Rounds', Round::query()->count()),
            Stat::make('Participants', Participant::query()->count()),
            Stat::make('Judges', Judge::query()->count()),
            Stat::make('Criteria', Criteria::query()->count()),
            Stat::make('Scores', Score::query()->count()),
        ];
    }
}
