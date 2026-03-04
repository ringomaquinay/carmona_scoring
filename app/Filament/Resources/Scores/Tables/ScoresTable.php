<?php

namespace App\Filament\Resources\Scores\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ScoresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event.name')
                    ->label('Event')
                    ->searchable(),
                TextColumn::make('round.name')
                    ->label('Round')
                    ->searchable(),
                TextColumn::make('participant.name')
                    ->label('Participant')
                    ->searchable(),
                TextColumn::make('judge.name')
                    ->label('Judge')
                    ->searchable(),
                TextColumn::make('criteria.name')
                    ->label('Criteria')
                    ->searchable(),
                TextColumn::make('score')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
