<?php

namespace App\Filament\Resources\Scores\Schemas;

use App\Models\Criteria;
use App\Models\Event;
use App\Models\Judge;
use App\Models\Participant;
use App\Models\Round;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ScoreForm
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
                    ->live()
                    ->required(),
                Select::make('participant_id')
                    ->label('Participant')
                    ->options(function (callable $get) {
                        $eventId = $get('event_id');
                        if (! $eventId) {
                            return [];
                        }

                        return Participant::query()
                            ->where('event_id', $eventId)
                            ->orderBy('number')
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->required(),
                Select::make('judge_id')
                    ->label('Judge')
                    ->options(Judge::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('criteria_id')
                    ->label('Criteria')
                    ->options(function (callable $get) {
                        $roundId = $get('round_id');
                        if (! $roundId) {
                            return [];
                        }

                        return Criteria::query()
                            ->where('round_id', $roundId)
                            ->orderBy('id')
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->required(),
                TextInput::make('score')
                    ->numeric()
                    ->required()
                    ->minValue(0),
            ]);
    }
}
