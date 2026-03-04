<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\JudgeAssignment;
use Illuminate\Auth\Access\HandlesAuthorization;

class JudgeAssignmentPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:JudgeAssignment');
    }

    public function view(AuthUser $authUser, JudgeAssignment $judgeAssignment): bool
    {
        return $authUser->can('View:JudgeAssignment');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:JudgeAssignment');
    }

    public function update(AuthUser $authUser, JudgeAssignment $judgeAssignment): bool
    {
        return $authUser->can('Update:JudgeAssignment');
    }

    public function delete(AuthUser $authUser, JudgeAssignment $judgeAssignment): bool
    {
        return $authUser->can('Delete:JudgeAssignment');
    }

    public function restore(AuthUser $authUser, JudgeAssignment $judgeAssignment): bool
    {
        return $authUser->can('Restore:JudgeAssignment');
    }

    public function forceDelete(AuthUser $authUser, JudgeAssignment $judgeAssignment): bool
    {
        return $authUser->can('ForceDelete:JudgeAssignment');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:JudgeAssignment');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:JudgeAssignment');
    }

    public function replicate(AuthUser $authUser, JudgeAssignment $judgeAssignment): bool
    {
        return $authUser->can('Replicate:JudgeAssignment');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:JudgeAssignment');
    }

}