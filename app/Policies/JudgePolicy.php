<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Judge;
use Illuminate\Auth\Access\HandlesAuthorization;

class JudgePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Judge');
    }

    public function view(AuthUser $authUser, Judge $judge): bool
    {
        return $authUser->can('View:Judge');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Judge');
    }

    public function update(AuthUser $authUser, Judge $judge): bool
    {
        return $authUser->can('Update:Judge');
    }

    public function delete(AuthUser $authUser, Judge $judge): bool
    {
        return $authUser->can('Delete:Judge');
    }

    public function restore(AuthUser $authUser, Judge $judge): bool
    {
        return $authUser->can('Restore:Judge');
    }

    public function forceDelete(AuthUser $authUser, Judge $judge): bool
    {
        return $authUser->can('ForceDelete:Judge');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Judge');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Judge');
    }

    public function replicate(AuthUser $authUser, Judge $judge): bool
    {
        return $authUser->can('Replicate:Judge');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Judge');
    }

}