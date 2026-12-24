<?php

namespace App\Policies;

use App\Models\MembershipPackageChange;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MembershipPackageChangePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_membership::package::change');
    }

    public function view(User $user, MembershipPackageChange $membershipPackageChange): bool
    {
        return $user->can('view_membership::package::change');
    }

    public function create(User $user): bool
    {
        return $user->can('create_membership::package::change');
    }

    public function update(User $user, MembershipPackageChange $membershipPackageChange): bool
    {
        return $user->can('update_membership::package::change');
    }

    public function delete(User $user, MembershipPackageChange $membershipPackageChange): bool
    {
        return $user->can('delete_membership::package::change');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_membership::package::change');
    }

    public function forceDelete(User $user, MembershipPackageChange $membershipPackageChange): bool
    {
        return $user->can('force_delete_membership::package::change');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_membership::package::change');
    }

    public function restore(User $user, MembershipPackageChange $membershipPackageChange): bool
    {
        return $user->can('restore_membership::package::change');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_membership::package::change');
    }

    public function replicate(User $user, MembershipPackageChange $membershipPackageChange): bool
    {
        return $user->can('replicate_membership::package::change');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_membership::package::change');
    }
}
