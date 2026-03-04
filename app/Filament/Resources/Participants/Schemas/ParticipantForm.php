<?php

namespace App\Filament\Resources\Participants\Schemas;

use App\Models\Event;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ParticipantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('event_id')
                    ->label('Event')
                    ->options(Event::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('number')
                    ->required()
                    ->maxLength(50),
                TextInput::make('organization')
                    ->maxLength(255),
                FileUpload::make('photo')
                    ->image()
                    ->directory('participants')
                    ->visibility('public'),
            ]);
    }
}
