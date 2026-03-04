<?php

namespace App\Filament\Resources\Criterias\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CriteriasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('round.event.name')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('round.name')
                    ->label('Round')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('max_score')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('percentage')
                    ->numeric(decimalPlaces: 2)
                    ->suffix('%')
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
