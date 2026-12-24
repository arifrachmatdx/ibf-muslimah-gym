<?php

namespace App\Policies;

use App\Models\Trainer;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TrainerPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_trainer');
    }

    public function view(User $user, Trainer $trainer): bool
    {
        return $user->can('view_trainer');
    }

    public function create(User $user): bool
    {
        return $user->can('create_trainer');
    }

    public function update(User $user, Trainer $trainer): bool
    {
        return $user->can('update_trainer');
    }

    public function delete(User $user, Trainer $trainer): bool
    {
        return $user->can('delete_trainer');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_trainer');
    }

    public function forceDelete(User $user, Trainer $trainer): bool
    {
        return $user->can('force_delete_trainer');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_trainer');
    }

    public function restore(User $user, Trainer $trainer): bool
    {
        return $user->can('restore_trainer');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_trainer');
    }

    public function replicate(User $user, Trainer $trainer): bool
    {
        return $user->can('replicate_trainer');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_trainer');
    }
}
