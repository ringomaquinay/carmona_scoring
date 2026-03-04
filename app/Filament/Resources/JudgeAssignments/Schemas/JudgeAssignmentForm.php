<?php

namespace App\Filament\Resources\JudgeAssignments\Schemas;

use App\Models\Event;
use App\Models\Judge;
use App\Models\Round;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class JudgeAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('event_id')
                    ->label('Event')
                    ->options(Event::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->live()
                    ->required(),
                Select::make('round_id')
                    ->label('Round')
                    ->options(function (callable $get) {
                        $eventId = $get('event_id');
                        if (! $eventId) {
                            return [];
                        }

                        return Round::query()
                            ->where('event_id', $eventId)
                            ->orderBy('round_order')
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->required(),
                Select::make('judge_id')
                    ->label('Judge')
                    ->options(Judge::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
            ]);
    }
}
