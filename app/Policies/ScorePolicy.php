<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Score;
use Illuminate\Auth\Access\HandlesAuthorization;

class ScorePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Score');
    }

    public function view(AuthUser $authUser, Score $score): bool
    {
        return $authUser->can('View:Score');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Score');
    }

    public function update(AuthUser $authUser, Score $score): bool
    {
        return $authUser->can('Update:Score');
    }

    public function delete(AuthUser $authUser, Score $score): bool
    {
        return $authUser->can('Delete:Score');
    }

    public function restore(AuthUser $authUser, Score $score): bool
    {
        return $authUser->can('Restore:Score');
    }

    public function forceDelete(AuthUser $authUser, Score $score): bool
    {
        return $authUser->can('ForceDelete:Score');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Score');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Score');
    }

    public function replicate(AuthUser $authUser, Score $score): bool
    {
        return $authUser->can('Replicate:Score');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Score');
    }

}