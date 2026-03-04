<?php

namespace App\Filament\Resources\Criterias\Schemas;

use App\Models\Round;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CriteriaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('round_id')
                    ->label('Round')
                    ->options(
                        Round::query()
                            ->with('event')
                            ->orderBy('event_id')
                            ->orderBy('round_order')
                            ->get()
                            ->mapWithKeys(fn (Round $round) => [
                                $round->id => "{$round->event?->name} - {$round->name}",
                            ])
                    )
                    ->searchable()
                    ->required(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('max_score')
                    ->numeric()
                    ->required()
                    ->minValue(0),
                TextInput::make('percentage')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(100),
            ]);
    }
}
