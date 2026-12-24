<?php

namespace App\Policies;

use App\Models\ClassSchedule;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ClassSchedulePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_class::schedule');
    }

    public function view(User $user, ClassSchedule $classSchedule): bool
    {
        return $user->can('view_class::schedule');
    }

    public function create(User $user): bool
    {
        return $user->can('create_class::schedule');
    }

    public function update(User $user, ClassSchedule $classSchedule): bool
    {
        return $user->can('update_class::schedule');
    }

    public function delete(User $user, ClassSchedule $classSchedule): bool
    {
        return $user->can('delete_class::schedule');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_class::schedule');
    }

    public function forceDelete(User $user, ClassSchedule $classSchedule): bool
    {
        return $user->can('force_delete_class::schedule');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_class::schedule');
    }

    public function restore(User $user, ClassSchedule $classSchedule): bool
    {
        return $user->can('restore_class::schedule');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_class::schedule');
    }

    public function replicate(User $user, ClassSchedule $classSchedule): bool
    {
        return $user->can('replicate_class::schedule');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_class::schedule');
    }
}
