<?php

namespace App\Policies;

use App\Models\MembershipRegistration;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MembershipRegistrationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_membership::registration');
    }

    public function view(User $user, MembershipRegistration $membershipRegistration): bool
    {
        return $user->can('view_membership::registration');
    }

    public function create(User $user): bool
    {
        return $user->can('create_membership::registration');
    }

    public function update(User $user, MembershipRegistration $membershipRegistration): bool
    {
        return $user->can('update_membership::registration');
    }

    public function delete(User $user, MembershipRegistration $membershipRegistration): bool
    {
        return $user->can('delete_membership::registration');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_membership::registration');
    }

    public function forceDelete(User $user, MembershipRegistration $membershipRegistration): bool
    {
        return $user->can('force_delete_membership::registration');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_membership::registration');
    }

    public function restore(User $user, MembershipRegistration $membershipRegistration): bool
    {
        return $user->can('restore_membership::registration');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_membership::registration');
    }

    public function replicate(User $user, MembershipRegistration $membershipRegistration): bool
    {
        return $user->can('replicate_membership::registration');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_membership::registration');
    }
}
