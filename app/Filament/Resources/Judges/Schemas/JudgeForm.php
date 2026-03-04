<?php

namespace App\Filament\Resources\Judges\Schemas;

use App\Models\Judge;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class JudgeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Judge User')
                    ->options(function (?Judge $record) {
                        return User::query()
                            ->whereHas('roles', fn ($query) => $query->where('name', 'judges'))
                            ->where(function ($query) use ($record) {
                                $query->whereDoesntHave('judge');

                                if ($record?->user_id) {
                                    $query->orWhereKey($record->user_id);
                                }
                            })
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (User $user) => [
                                $user->id => "{$user->name} ({$user->email})",
                            ]);
                    })
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (callable $set, ?int $state): void {
                        if (! $state) {
                            $set('name', null);
                            $set('email', null);
                            return;
                        }

                        $user = User::query()->find($state);

                        $set('name', $user?->name);
                        $set('email', $user?->email);
                    }),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->disabled(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->disabled(fn (string $operation): bool => $operation === 'create')
                    ->unique(ignoreRecord: true),
            ]);
    }
}
