<?php

namespace App\Filament\Resources\Judges\Pages;

use App\Filament\Resources\Judges\JudgeResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateJudge extends CreateRecord
{
    protected static string $resource = JudgeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = User::query()
            ->whereKey($data['user_id'] ?? null)
            ->whereHas('roles', fn ($query) => $query->where('name', 'judges'))
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'user_id' => 'Please select a valid user with judges role.',
            ]);
        }

        $data['name'] = $user->name;
        $data['email'] = $user->email;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
