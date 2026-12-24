<?php

namespace App\Policies;

use App\Models\SessionFeedback;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SessionFeedbackPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_session::feedback');
    }

    public function view(User $user, SessionFeedback $sessionFeedback): bool
    {
        if ($user->can('view_session::feedback')) {
            return true;
        }

        if ($user->hasRole('trainer') && (int) $user->trainer?->id === (int) $sessionFeedback->trainer_id) {
            return true;
        }

        return $user->hasRole('member') && (int) $user->id === (int) $sessionFeedback->user_id;
    }

    public function create(User $user): bool
    {
        return $user->can('create_session::feedback');
    }

    public function update(User $user, SessionFeedback $sessionFeedback): bool
    {
        return $user->can('update_session::feedback');
    }

    public function delete(User $user, SessionFeedback $sessionFeedback): bool
    {
        return $user->can('delete_session::feedback');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_session::feedback');
    }

    public function forceDelete(User $user, SessionFeedback $sessionFeedback): bool
    {
        return $user->can('force_delete_session::feedback');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_session::feedback');
    }

    public function restore(User $user, SessionFeedback $sessionFeedback): bool
    {
        return $user->can('restore_session::feedback');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_session::feedback');
    }

    public function replicate(User $user, SessionFeedback $sessionFeedback): bool
    {
        return $user->can('replicate_session::feedback');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_session::feedback');
    }
}
