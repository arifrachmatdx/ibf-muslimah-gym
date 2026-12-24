<?php

namespace App\Policies;

use App\Models\MemberScheduleBooking;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MemberScheduleBookingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_member::schedule::booking');
    }

    public function view(User $user, MemberScheduleBooking $memberScheduleBooking): bool
    {
        return $user->can('view_member::schedule::booking');
    }

    public function create(User $user): bool
    {
        return $user->can('create_member::schedule::booking');
    }

    public function update(User $user, MemberScheduleBooking $memberScheduleBooking): bool
    {
        return $user->can('update_member::schedule::booking');
    }

    public function delete(User $user, MemberScheduleBooking $memberScheduleBooking): bool
    {
        return $user->can('delete_member::schedule::booking');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_member::schedule::booking');
    }

    public function forceDelete(User $user, MemberScheduleBooking $memberScheduleBooking): bool
    {
        return $user->can('force_delete_member::schedule::booking');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_member::schedule::booking');
    }

    public function restore(User $user, MemberScheduleBooking $memberScheduleBooking): bool
    {
        return $user->can('restore_member::schedule::booking');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_member::schedule::booking');
    }

    public function replicate(User $user, MemberScheduleBooking $memberScheduleBooking): bool
    {
        return $user->can('replicate_member::schedule::booking');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_member::schedule::booking');
    }
}
